"""Versioned SQL upgrades. DDL may commit implicitly: failed migrations require
operator recovery, and are never blindly retried. No destructive default."""
import argparse
import hashlib
import os
from pathlib import Path
import re
import sys
import mysql.connector
from dotenv import load_dotenv

DB_DIR = Path(__file__).resolve().parent
ROOT = DB_DIR.parent


def statements(sql):
    """Split project SQL, respecting quoted semicolons and comments."""
    out, buf, quote, i = [], [], None, 0
    while i < len(sql):
        ch = sql[i]
        if quote:
            buf.append(ch)
            if ch == '\\' and i + 1 < len(sql):
                i += 1
                buf.append(sql[i])
            elif ch == quote:
                if i + 1 < len(sql) and sql[i + 1] == quote:
                    i += 1
                    buf.append(sql[i])
                else:
                    quote = None
        elif sql.startswith('--', i) or ch == '#':
            end = sql.find('\n', i)
            i = len(sql) if end < 0 else end
            buf.append('\n')
            continue
        elif sql.startswith('/*', i):
            end = sql.find('*/', i + 2)
            if end < 0:
                raise ValueError('Unclosed SQL comment')
            i = end + 2
            buf.append(' ')
            continue
        elif ch in "'\"`":
            quote = ch
            buf.append(ch)
        elif ch == ';':
            if ''.join(buf).strip():
                out.append(''.join(buf).strip())
            buf = []
        else:
            buf.append(ch)
        i += 1
    if quote:
        raise ValueError('Unclosed SQL string')
    if ''.join(buf).strip():
        out.append(''.join(buf).strip())
    return out


def migration_files():
    return sorted((DB_DIR / 'migrations').glob('[0-9][0-9][0-9][0-9]_*.sql'))


def checksum(path):
    digest = hashlib.sha256(path.read_bytes())
    if path.name.startswith('0002_'):
        digest.update((DB_DIR / 'backfill_versions.py').read_bytes())
    return digest.hexdigest()


def snapshot_sql():
    return ('-- GENERATED from database/migrations/*.sql. Do not edit.\n'
            '-- Reference replay for an EMPTY selected database; no DROP, no seed.\n'
            '-- Use python database/setup_db.py for tracked upgrades and data steps.\n\n'
            + '\n\n'.join(p.read_text().rstrip() for p in migration_files()) + '\n')


def normalize_type(value):
    value = re.sub(r"'\s*,\s*'", "','", value.lower())
    return re.sub(r'\b(tinyint|smallint|mediumint|int|bigint)\(\d+\)', r'\1', value)


def verify_baseline(cursor):
    """Refuse unknown v1 schemas, checking types, keys and relationships."""
    sql = migration_files()[0].read_text()
    expected = {}
    for stmt in statements(sql):
        table = re.search(r'CREATE TABLE `(\w+)`', stmt).group(1)
        cols = {}
        for name, declaration in re.findall(r'^\s*`(\w+)` (.+)$', stmt, re.M):
            typ = re.match(r'(?:ENUM\([^)]*\)|DECIMAL\([^)]*\)|VARCHAR\(\d+\)|CHAR\(\d+\)|[A-Z]+)(?: UNSIGNED)?', declaration).group(0)
            cols[name] = normalize_type(typ)
        expected[table] = cols
    cursor.execute('SELECT TABLE_NAME,ENGINE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')
    actual = {r[0]: r for r in cursor.fetchall() if r[0] != 'schema_migrations'}
    if set(actual) != set(expected):
        raise ValueError('Existing schema is not the supported v1 baseline; review manually.')
    for table, cols in expected.items():
        if str(actual[table][1]).lower() != 'innodb' or not str(actual[table][2]).startswith('utf8mb4'):
            raise ValueError('Unexpected engine/charset: ' + table)
        cursor.execute('SELECT COLUMN_NAME,COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', (table,))
        got = {n: normalize_type(t) for n, t in cursor.fetchall()}
        if got != cols:
            differences = {n: (cols.get(n), got.get(n)) for n in set(cols) | set(got) if cols.get(n) != got.get(n)}
            raise ValueError('Baseline column drift: ' + table + ' ' + str(differences))
    unique = {
        'users': [('user_id',), ('email',)], 'exams': [('exam_id',), ('exam_code',)],
        'questions': [('question_id',)], 'question_options': [('option_id',)],
        'exam_attempts': [('attempt_id',)], 'student_answers': [('student_answer_id',), ('attempt_id', 'question_id')],
        'classes': [('class_id',), ('class_code',)], 'class_members': [('class_member_id',), ('class_id', 'user_id')],
        'class_exams': [('class_exam_id',), ('class_id', 'exam_id')],
    }
    for table, keys in unique.items():
        cursor.execute('SELECT INDEX_NAME,COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s AND NON_UNIQUE=0 ORDER BY INDEX_NAME,SEQ_IN_INDEX', (table,))
        grouped = {}
        for index, column in cursor.fetchall():
            grouped.setdefault(index, []).append(column)
        if sorted(tuple(v) for v in grouped.values()) != sorted(keys):
            raise ValueError('Baseline unique-key drift: ' + table)
    cursor.execute("SELECT COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='credits'")
    if str(cursor.fetchone()[0]).strip("'") != '20':
        raise ValueError('Unexpected credit default')
    for stmt in statements(sql):
        table = re.search(r'CREATE TABLE `(\w+)`', stmt).group(1)
        wanted = sorted(re.findall(r'FOREIGN KEY \(`(\w+)`\) REFERENCES `(\w+)`\(`(\w+)`\) ON DELETE (CASCADE|SET NULL)', stmt))
        cursor.execute('SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME=%s AND k.REFERENCED_TABLE_NAME IS NOT NULL', (table,))
        if sorted(cursor.fetchall()) != wanted:
            raise ValueError('Baseline foreign-key drift: ' + table)
    cursor.execute("SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='student_answers'")
    if not {'student_answers_ibfk_2', 'student_answers_ibfk_3'}.issubset({r[0] for r in cursor.fetchall()}):
        raise ValueError('Unexpected answer foreign-key names; review migration before applying.')


def seed_v1(conn, cursor, database):
    for table in ['users', 'exams', 'classes', 'exam_attempts']:
        cursor.execute('SELECT COUNT(*) FROM ' + table)
        if cursor.fetchone()[0]:
            raise ValueError('Refusing to seed a non-empty database; rows are preserved.')
    sql = (DB_DIR / 'seed.sql').read_text().replace('`vizo_saas`', '`' + database + '`')
    for stmt in statements(sql):
        cursor.execute(stmt)
    conn.commit()


def upgrade(conn, database, seed=False, status=False):
    c = conn.cursor()
    lock = 'vizo-migrations:' + hashlib.sha256(database.encode()).hexdigest()[:40]
    c.execute('SELECT GET_LOCK(%s,10)', (lock,))
    if c.fetchone()[0] != 1:
        raise ValueError('Another migration runner is active.')
    try:
        c.execute('SET time_zone = %s', ('+00:00',))
        c.execute('SET SESSION lock_wait_timeout=15')
        c.execute('SHOW TABLES')
        tables = {r[0] for r in c.fetchall()}
        if tables and 'schema_migrations' not in tables:
            verify_baseline(c)
        if status and 'schema_migrations' not in tables:
            print('No migration history; ' + ('v1 adoption available.' if tables else 'empty database.'))
            return
        if not status:
            c.execute("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(120) PRIMARY KEY,checksum CHAR(64) NOT NULL,status ENUM('running','applied','failed') NOT NULL,started_at DATETIME NOT NULL,finished_at DATETIME NULL,error_message VARCHAR(1000) NULL) ENGINE=InnoDB")
            conn.commit()
        c.execute('SELECT version,checksum,status FROM schema_migrations ORDER BY version')
        applied = {v: (h, s) for v, h, s in c.fetchall()}
        files = migration_files()
        if set(applied) - {p.name for p in files}:
            raise ValueError('Database is newer than this checkout or migration files are missing.')
        for p in files:
            if p.name in applied:
                digest, state = applied[p.name]
                if digest != checksum(p):
                    raise ValueError('Migration checksum drift: ' + p.name)
                if state != 'applied':
                    raise ValueError('Incomplete migration requires operator recovery: ' + p.name)
        if status:
            for p in files:
                print(p.name, applied.get(p.name, ('', 'pending'))[1])
            return
        if seed and len(applied) > 1:
            raise ValueError('Seeding requires a fresh database or an empty v1 baseline.')
        if tables and not applied:
            verify_baseline(c)
            p = files[0]
            c.execute("INSERT INTO schema_migrations VALUES(%s,%s,'applied',UTC_TIMESTAMP(),UTC_TIMESTAMP(),NULL)", (p.name, checksum(p)))
            conn.commit()
            applied[p.name] = (checksum(p), 'applied')
            print('Adopted verified v1 baseline; no rows changed.')
        for p in files:
            if p.name in applied:
                if p == files[0] and seed:
                    seed_v1(conn, c, database)
                continue
            c.execute("INSERT INTO schema_migrations VALUES(%s,%s,'running',UTC_TIMESTAMP(),NULL,NULL)", (p.name, checksum(p)))
            conn.commit()
            try:
                for stmt in statements(p.read_text()):
                    c.execute(stmt)
                conn.commit()
                if p.name.startswith('0001_') and seed:
                    seed_v1(conn, c, database)
                if p.name.startswith('0002_'):
                    from backfill_versions import run
                    run(conn)
                c.execute("UPDATE schema_migrations SET status='applied',finished_at=UTC_TIMESTAMP() WHERE version=%s", (p.name,))
                conn.commit()
                print('Applied', p.name)
            except Exception as e:
                conn.rollback()
                c.execute("UPDATE schema_migrations SET status='failed',error_message=%s WHERE version=%s", (str(e)[:1000], p.name))
                conn.commit()
                raise
    finally:
        c.execute('SELECT RELEASE_LOCK(%s)', (lock,))
        c.fetchone()
        c.close()


def main(argv=None):
    load_dotenv(ROOT / '.env')
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--status', action='store_true')
    parser.add_argument('--seed', action='store_true', help='Demo seed into an empty v1 baseline only')
    parser.add_argument('--reset-test-database', action='store_true', help='DROP only a local/test database ending in _test')
    parser.add_argument('--write-snapshot', action='store_true')
    parser.add_argument('--check-snapshot', action='store_true')
    args = parser.parse_args(argv)
    if args.write_snapshot:
        (DB_DIR / 'schema.sql').write_text(snapshot_sql())
        return 0
    if args.check_snapshot:
        return 0 if (DB_DIR / 'schema.sql').read_text() == snapshot_sql() else 1
    database = os.getenv('DB_NAME') or 'vizo_saas'
    conn = None
    try:
        if not re.fullmatch(r'[A-Za-z0-9_]{1,64}', database):
            raise ValueError('Invalid DB_NAME')
        if args.reset_test_database and ((os.getenv('APP_ENV') or '') not in {'local', 'test'} or not database.endswith('_test')):
            raise ValueError('Reset is restricted to local/test databases ending in _test.')
        if args.seed and (os.getenv('APP_ENV') or '') not in {'local', 'test'}:
            raise ValueError('Demo seed is restricted to local/test environments.')
        conn = mysql.connector.connect(host=os.getenv('DB_HOST') or '127.0.0.1', port=int(os.getenv('DB_PORT') or 3306), user=os.getenv('DB_USER') or 'root', password=os.getenv('DB_PASS') or os.getenv('DB_PASSWORD') or '')
        c = conn.cursor()
        if args.status:
            c.execute('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=%s', (database,))
            if not c.fetchone()[0]:
                print('Database does not exist; all migrations are pending.')
                c.close()
                return 0
        if args.reset_test_database:
            c.execute('DROP DATABASE IF EXISTS `' + database + '`')
        if not args.status:
            c.execute('CREATE DATABASE IF NOT EXISTS `' + database + '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
        c.execute('USE `' + database + '`')
        c.close()
        upgrade(conn, database, seed=args.seed, status=args.status)
        return 0
    except Exception as e:
        print('Migration stopped:', e, file=sys.stderr)
        return 1
    finally:
        if conn is not None and conn.is_connected():
            conn.close()


if __name__ == '__main__':
    raise SystemExit(main())
