import os
from pathlib import Path

ENVIRONMENT = os.getenv("ENVIRONMENT", "local")
DATABASE_URL = os.getenv("DATABASE_URL", "")

# Bandera global para saber si estamos usando PostgreSQL
IS_POSTGRES = ENVIRONMENT == "production" or DATABASE_URL.startswith("postgresql") or DATABASE_URL.startswith("postgres")

BASE_DIR = Path(__file__).resolve().parent
SQLITE_PATH = BASE_DIR.parent / "database.db"

def get_connection():
    if IS_POSTGRES:
        import psycopg
        from psycopg.rows import dict_row
        
        # Render suele usar "postgres://" en sus URLs viejas, psycopg exige "postgresql://"
        url = DATABASE_URL.replace("postgres://", "postgresql://")
        connection = psycopg.connect(url, row_factory=dict_row)
        return connection
    else:
        import sqlite3
        connection = sqlite3.connect(SQLITE_PATH)
        connection.row_factory = sqlite3.Row
        connection.execute("PRAGMA foreign_keys = ON")
        return connection
