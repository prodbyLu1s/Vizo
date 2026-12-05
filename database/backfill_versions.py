"""One-time v1 data conversion. Never infer historical classroom attribution."""
import hashlib
import json
import secrets


def snapshot_from_rows(exam, questions, options):
    grouped = {}
    for o in options:
        grouped.setdefault(o['question_id'], []).append({
            'id': o['option_id'], 'content': o['option_content'],
            'option_label': o['option_label'], 'is_correct': int(o['is_correct'] or 0),
        })
    return {
        'snapshot_schema': 1, 'title': exam['title'],
        'duration_minutes': int(exam['duration_minutes']),
        'questions': [{
            'id': q['question_id'], 'content': q['content'],
            'points': format(q['points'] or 0, '.2f'),
            'options': grouped.get(q['question_id'], []),
        } for q in questions],
    }


def run(conn):
    c = conn.cursor(dictionary=True)
    try:
        c.execute('SELECT * FROM exams ORDER BY exam_id')
        exams = c.fetchall()
        c.execute('SELECT * FROM questions ORDER BY exam_id, question_id')
        questions = c.fetchall()
        c.execute('SELECT * FROM question_options ORDER BY question_id, option_label')
        options = c.fetchall()
        versions = {}
        for e in exams:
            qs = [q for q in questions if q['exam_id'] == e['exam_id']]
            ids = {q['question_id'] for q in qs}
            s = snapshot_from_rows(e, qs, [o for o in options if o['question_id'] in ids])
            raw = json.dumps(s, ensure_ascii=False, separators=(',', ':'))
            digest = hashlib.sha256(raw.encode()).hexdigest()
            c.execute('INSERT INTO exam_versions(exam_id,version_number,title,duration_minutes,question_count,snapshot_json,content_hash,published_at) VALUES(%s,1,%s,%s,%s,%s,%s,UTC_TIMESTAMP())',
                      (e['exam_id'], e['title'], e['duration_minutes'], len(qs), raw, digest))
            versions[e['exam_id']] = c.lastrowid
            refs = [(versions[e['exam_id']], q['id'], o['id']) for q in s['questions'] for o in q['options']]
            refs += [(versions[e['exam_id']], q['id'], None) for q in s['questions'] if not q['options']]
            if refs:
                c.executemany('INSERT INTO exam_version_items(version_id,question_id,option_id) VALUES(%s,%s,%s)', refs)
        c.execute('SELECT ce.*, e.exam_code FROM class_exams ce JOIN exams e ON e.exam_id=ce.exam_id ORDER BY ce.class_exam_id')
        assignments = c.fetchall()
        counts = {}
        for a in assignments:
            counts[a['exam_id']] = counts.get(a['exam_id'], 0) + 1
        reserved = {a['exam_code'] for a in assignments if counts[a['exam_id']] == 1}
        for a in assignments:
            code = a['exam_code'] if counts[a['exam_id']] == 1 else None
            if code is None:
                while True:
                    code = 'ROOM-' + secrets.token_hex(4).upper()
                    if code not in reserved:
                        break
            reserved.add(code)
            c.execute('UPDATE class_exams SET version_id=%s,room_code=%s WHERE class_exam_id=%s',
                      (versions[a['exam_id']], code, a['class_exam_id']))
        # Even a single present-day assignment does not prove historical origin.
        for exam_id, version_id in versions.items():
            c.execute("UPDATE exam_attempts SET version_id=%s, attribution_status='legacy_unattributed' WHERE exam_id=%s", (version_id, exam_id))
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        c.close()
