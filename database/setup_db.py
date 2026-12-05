import os
import re
from pathlib import Path
import mysql.connector
from mysql.connector import Error
from dotenv import load_dotenv
DB_DIR = Path(__file__).resolve().parent
ROOT_DIR = DB_DIR.parent # Thư mục gốc của dự án

# Nạp các biến môi trường từ tệp .env
load_dotenv(ROOT_DIR / '.env')

def execute_sql_script(cursor, script_path: Path, database_name="vizo_saas"):
    if not re.fullmatch(r"[A-Za-z0-9_]{1,64}", database_name):
        raise ValueError("DB_NAME chi duoc gom chu, so va dau gach duoi")
    if not script_path.exists():
        raise FileNotFoundError(f"Khong tim thay file SQL: {script_path}")
    print(f"Thuc thi script SQL: {script_path}")
    lines = []
    with open(script_path, 'r', encoding='utf-8') as file:
        for line in file:
            # Bỏ qua các dòng trống và các dòng comment
            stripped_line = line.strip()
            if stripped_line and not stripped_line.startswith('--'):
                lines.append(stripped_line)
    sql_contents = '\n'.join(lines)
    sql_contents = sql_contents.replace('`vizo_saas`', f'`{database_name}`').replace('USE vizo_saas;', f'USE `{database_name}`;')
    for statement in sql_contents.split(';'):
        stmt = statement.strip()
        if stmt:  # Bỏ qua các câu lệnh trống
            cursor.execute(stmt)


def create_database():
    database_name = os.getenv("DB_NAME") or "vizo_saas"
    conn = None
    cursor = None
    try:
        # Kết nối đến MySQL server
        conn = mysql.connector.connect(
            host=os.getenv('DB_HOST') or "127.0.0.1",
            port=int(os.getenv('DB_PORT') or 3306),
            user=os.getenv('DB_USER') or "root",
            password=os.getenv('DB_PASS') or os.getenv('DB_PASSWORD', "")
            # Khi nao muon tao database moi, co the bo comment dong duoi va dat ten database mong muon
            # database=os.getenv('DB_NAME', "vizo_saas")
        )

        if conn.is_connected(): # Neu ket noi thanh cong
            print("Ket noi MySQL thanh cong")
            cursor = conn.cursor()
            cursor.execute("SET time_zone = '+00:00'")

            # 1.Nap cau truc database tu file SQL schema.sql
            execute_sql_script(cursor, ROOT_DIR / 'database' / 'schema.sql', database_name)

            # 2. Nap du lieu mau tu file SQL seed.sql
            execute_sql_script(cursor, ROOT_DIR / 'database' / 'seed.sql', database_name)

            conn.commit()  # Lưu các thay đổi vào cơ sở dữ liệu
            print("Da nap cau truc va du lieu mau vao co so du lieu")
            return True
    except Error as e:
        print(f"Loi khi ket noi MySQL: {e}")
        return False
    except Exception as e:
        print(f"Loi khi thuc thi script SQL: {e}")
        return False
    finally:
        if cursor:
            cursor.close()
        if conn and conn.is_connected():
            conn.close()
            print("Da dong ket noi MySQL")

if __name__ == "__main__":
    raise SystemExit(0 if create_database() else 1)