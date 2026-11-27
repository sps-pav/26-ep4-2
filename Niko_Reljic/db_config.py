from pathlib import Path
import sqlite3
from contextlib import contextmanager

ROOT = Path(__file__).resolve().parent
DB_PATH = ROOT / 'databaze' / 'slayworld.db'

@contextmanager
def connect():
    db = sqlite3.connect(DB_PATH, timeout=5)
    try:
        db.execute('PRAGMA foreign_keys = ON')
        db.executescript((ROOT / 'databaze' / 'schema.sql').read_text(encoding='utf-8'))
        with db:
            yield db
    finally:
        db.close()

if __name__ == '__main__':
    with connect() as db:
        print('Databaze pripravena:', DB_PATH)
