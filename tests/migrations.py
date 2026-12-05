"""Destructive fixtures ONLY in named disposable test databases, never user data."""
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'database'))
from migrate import statements
import mysql.connector

if os.getenv('DB_NAME') != 'vizo_ui_test' or os.getenv('VIZO_RUN_DB_TESTS') != '1':
    raise SystemExit('Set DB_NAME=vizo_ui_test and VIZO_RUN_DB_TESTS=1 to run isolated DB fixtures.')


class Migrations(unittest.TestCase):
    def setUp(self):
        self.name = 'vizo_upgrade_test'
        self.conn = mysql.connector.connect(host=os.getenv('DB_HOST'),port=int(os.getenv('DB_PORT','3306')),user=os.getenv('DB_USER'),password=os.getenv('DB_PASS') or '')
        self.c = self.conn.cursor()
        self.c.execute('DROP DATABASE IF EXISTS ' + self.name)
        self.c.execute('CREATE DATABASE ' + self.name + ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')
        self.c.execute('USE ' + self.name)
        self.c.execute("SET time_zone='+00:00'")

    def tearDown(self):
        self.c.execute('DROP DATABASE IF EXISTS ' + self.name)
        self.c.close()
        self.conn.close()

    def call(self, *args, root=ROOT, env=None, success=True):
        result = subprocess.run([sys.executable,str(root/'database/setup_db.py'),*args],env={**os.environ,'DB_NAME':self.name,**(env or {})},capture_output=True,text=True,timeout=30)
        self.assertEqual(result.returncode,0 if success else 1,result.stdout+result.stderr)
        return result.stdout+result.stderr

    def baseline(self, ambiguous=False):
        for stmt in statements((ROOT/'database/migrations/0001_initial.sql').read_text()):
            self.c.execute(stmt)
        sql=(ROOT/'database/seed.sql').read_text().replace('`vizo_saas`','`'+self.name+'`')
        for stmt in statements(sql):
            self.c.execute(stmt)
        if ambiguous:
            self.c.execute('INSERT INTO class_exams(class_id,exam_id) VALUES(2,1)')
        self.conn.commit()

    def old_rows(self):
        result={}
        for stmt in statements((ROOT/'database/migrations/0001_initial.sql').read_text()):
            import re
            table=re.search(r'CREATE TABLE `(\w+)`',stmt).group(1)
            columns=re.findall(r'^\s*`(\w+)` ',stmt,re.M)
            self.c.execute('SELECT '+','.join('`'+n+'`' for n in columns)+' FROM '+table+' ORDER BY 1')
            result[table]=self.c.fetchall()
        return result

    def test_empty_database_can_upgrade_without_seed(self):
        self.call()
        self.c.execute('SELECT COUNT(*) FROM users')
        self.assertEqual(self.c.fetchone()[0],0)
        self.c.execute("SELECT COUNT(*) FROM schema_migrations WHERE status='applied'")
        self.assertEqual(self.c.fetchone()[0],3)

    def test_status_does_not_create_a_missing_database(self):
        self.c.execute('DROP DATABASE ' + self.name)
        self.call('--status')
        self.c.execute('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=%s',(self.name,))
        self.assertEqual(self.c.fetchone()[0],0)

    def test_status_does_not_adopt_or_mutate_a_v1_database(self):
        self.baseline();before=self.old_rows();self.conn.commit()
        self.call('--status')
        self.assertEqual(self.old_rows(),before)
        self.c.execute("SHOW TABLES LIKE 'schema_migrations'")
        self.assertEqual(self.c.fetchall(),[])

    def test_explicit_seed_works_on_empty_install(self):
        self.call('--seed')
        self.c.execute('SELECT COUNT(*) FROM users')
        self.assertEqual(self.c.fetchone()[0],5)
        self.c.execute('SELECT COUNT(*) FROM exam_versions')
        self.assertEqual(self.c.fetchone()[0],3)

    def test_v1_adoption_preserves_every_original_column(self):
        self.baseline()
        before=self.old_rows()
        self.conn.commit()
        self.call()
        self.conn.commit()
        self.assertEqual(self.old_rows(),before)
        self.c.execute('SELECT COUNT(*) FROM exam_attempts WHERE class_exam_id IS NULL AND attribution_status=\'legacy_unattributed\'')
        self.assertEqual(self.c.fetchone()[0],2)
        self.c.execute('SELECT room_code FROM class_exams WHERE class_exam_id=1')
        self.assertEqual(self.c.fetchone()[0],'VIZO-PHP01')

    def test_second_run_is_a_noop(self):
        self.baseline();self.call()
        before=self.old_rows();self.conn.commit()
        self.call()
        self.assertEqual(self.old_rows(),before)
        self.c.execute('SELECT COUNT(*) FROM exam_versions')
        self.assertEqual(self.c.fetchone()[0],3)

    def test_ambiguous_assignments_get_distinct_rooms_without_guessing_attempts(self):
        self.baseline(ambiguous=True);self.call()
        self.c.execute('SELECT room_code FROM class_exams WHERE exam_id=1')
        codes=[r[0] for r in self.c.fetchall()]
        self.assertEqual(len(set(codes)),2);self.assertNotIn('VIZO-PHP01',codes)
        self.c.execute('SELECT COUNT(*) FROM exam_attempts WHERE class_exam_id IS NOT NULL')
        self.assertEqual(self.c.fetchone()[0],0)

    def test_unknown_schema_is_not_adopted(self):
        self.baseline();self.c.execute('ALTER TABLE classes MODIFY class_name VARCHAR(80) NOT NULL')
        self.call(success=False)
        self.c.execute("SHOW TABLES LIKE 'schema_migrations'")
        self.assertEqual(self.c.fetchall(),[])
        self.c.execute('SELECT COUNT(*) FROM users');self.assertEqual(self.c.fetchone()[0],5)

    def test_seed_refuses_existing_rows(self):
        self.baseline();self.call()
        before=self.old_rows();self.conn.commit()
        self.call('--seed',success=False)
        self.assertEqual(self.old_rows(),before)

    def test_production_reset_is_rejected_before_touching_data(self):
        self.baseline();before=self.old_rows();self.conn.commit()
        self.call('--reset-test-database',env={'APP_ENV':'production'},success=False)
        self.assertEqual(self.old_rows(),before)

    def test_changed_applied_migration_checksum_is_rejected(self):
        self.call()
        with tempfile.TemporaryDirectory() as t:
            root=Path(t);shutil.copytree(ROOT/'database',root/'database',ignore=shutil.ignore_patterns('__pycache__'))
            p=root/'database/migrations/0003_require_versions.sql';p.write_text(p.read_text()+'\n-- changed\n')
            self.assertIn('checksum drift',self.call(root=root,success=False))

    def test_partial_ddl_failure_is_recorded_and_not_replayed(self):
        self.call()
        with tempfile.TemporaryDirectory() as t:
            root=Path(t);shutil.copytree(ROOT/'database',root/'database',ignore=shutil.ignore_patterns('__pycache__'))
            (root/'database/migrations/0004_failure.sql').write_text('CREATE TABLE partial_fixture(id INT); INVALID SQL;')
            self.call(root=root,success=False)
            self.assertIn('operator recovery',self.call(root=root,success=False))
            self.c.execute("SELECT status FROM schema_migrations WHERE version='0004_failure.sql'")
            self.assertEqual(self.c.fetchone()[0],'failed')

    def test_saved_answers_cannot_be_erased_by_question_or_option_delete(self):
        self.baseline();self.call()
        for sql in ['DELETE FROM question_options WHERE option_id=2','DELETE FROM questions WHERE question_id=1','DELETE FROM exams WHERE exam_id=1']:
            with self.assertRaises(mysql.connector.Error):self.c.execute(sql)
            self.conn.rollback()
        self.c.execute('SELECT score FROM exam_attempts WHERE attempt_id=1')
        self.assertEqual(float(self.c.fetchone()[0]),8)


if __name__=='__main__':
    unittest.main(verbosity=2)
