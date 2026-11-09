import os
from database.database import get_connection, ENVIRONMENT

# Intentamos obtener DATABASE_URL de forma segura de database.py, o recurrimos a os.getenv
try:
    from database.database import DATABASE_URL
except ImportError:
    DATABASE_URL = os.getenv("DATABASE_URL", "")

# ===========================================
# CONFIGURACIÓN DE TIPOS SEGÚN EL MOTOR (AUTO-DETECTABLE)
# ===========================================
IS_POSTGRES = ENVIRONMENT == "production" or DATABASE_URL.startswith("postgresql") or DATABASE_URL.startswith("postgres")

# En Postgres usamos SERIAL, en SQLite INTEGER PRIMARY KEY AUTOINCREMENT
PK_AUTO = "SERIAL PRIMARY KEY" if IS_POSTGRES else "INTEGER PRIMARY KEY AUTOINCREMENT"

# ===========================================
# USUARIOS
# ===========================================
def create_tables_users():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(
                f"""
                CREATE TABLE IF NOT EXISTS users (
                    id {PK_AUTO},
                    rut TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    lastname TEXT NOT NULL,
                    username TEXT NOT NULL UNIQUE,
                    email TEXT NOT NULL UNIQUE,
                    password_hash TEXT NOT NULL,
                    role TEXT NOT NULL,
                    house TEXT DEFAULT NULL,
                    status TEXT NOT NULL DEFAULT 'Activo',
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
                """
            )
            
            # ------------------------------------------------------------
            # TOKENS DE RECUPERACIÓN DE CONTRASEÑA
            # ------------------------------------------------------------
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS password_reset_tokens (
                    id {PK_AUTO},
                    user_id INTEGER NOT NULL,
                    token_hash TEXT NOT NULL UNIQUE,
                    expires_at TEXT NOT NULL,
                    used INTEGER NOT NULL DEFAULT 0,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

                    FOREIGN KEY (user_id)
                        REFERENCES users(id)
                        ON DELETE CASCADE
                )
            """)
            connection.commit()
    finally:
        connection.close()


# ===========================================
# CATASTRO TÉCNICO
# ===========================================
SERIAL_NUMBERS_TEMPORARY = (
    "pendiente",
    "por verificar",
    "no disponible",
    "sin número de serie",
)


# ===========================================
# COMPUTADORAS
# ===========================================
def create_table_computers():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS computers (
                    id {PK_AUTO},
                    technical_id TEXT NOT NULL UNIQUE,
                    category TEXT NOT NULL,
                    brand_model TEXT NOT NULL,
                    serial_number TEXT NOT NULL,
                    house TEXT NOT NULL,
                    processor TEXT NOT NULL,
                    ram TEXT NOT NULL,
                    storage TEXT NOT NULL,
                    operating_system TEXT NOT NULL,
                    location TEXT NOT NULL,
                    operational_status TEXT NOT NULL DEFAULT 'Activo',
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)

            cursor.execute("""
                CREATE UNIQUE INDEX IF NOT EXISTS
                idx_computers_serial_number
                ON computers (lower(trim(serial_number)))
                WHERE lower(trim(serial_number)) NOT IN (
                    'pendiente',
                    'por verificar',
                    'no disponible',
                    'sin número de serie'
                )
            """)
            connection.commit()
    finally:
        connection.close()


# ===========================================
# IMPRESORAS
# ===========================================
def create_table_printers():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS printers (
                    id {PK_AUTO},
                    technical_id TEXT NOT NULL UNIQUE,
                    category TEXT NOT NULL,
                    brand_model TEXT NOT NULL,
                    serial_number TEXT NOT NULL,
                    house TEXT NOT NULL,
                    printing_technology TEXT NOT NULL,
                    supported_formats TEXT NOT NULL,
                    connectivity TEXT NOT NULL,
                    consumables TEXT NOT NULL,
                    location TEXT NOT NULL,
                    operational_status TEXT NOT NULL DEFAULT 'Activo',
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)

            cursor.execute("""
                CREATE UNIQUE INDEX IF NOT EXISTS
                idx_printers_serial_number
                ON printers (lower(trim(serial_number)))
                WHERE lower(trim(serial_number)) NOT IN (
                    'pendiente',
                    'por verificar',
                    'no disponible',
                    'sin número de serie'
                )
            """)
            connection.commit()
    finally:
        connection.close()


# ===========================================
# PANTALLAS
# ===========================================
def create_table_screens():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS screens (
                    id {PK_AUTO},
                    technical_id TEXT NOT NULL UNIQUE,
                    category TEXT NOT NULL,
                    brand_model TEXT NOT NULL,
                    serial_number TEXT NOT NULL,
                    house TEXT NOT NULL,
                    inches_resolution TEXT NOT NULL,
                    connectivity TEXT NOT NULL,
                    included_accessories TEXT DEFAULT NULL,
                    installation_type TEXT NOT NULL,
                    location TEXT NOT NULL,
                    operational_status TEXT NOT NULL DEFAULT 'Activo',
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)

            cursor.execute("""
                CREATE UNIQUE INDEX IF NOT EXISTS
                idx_screens_serial_number
                ON screens (lower(trim(serial_number)))
                WHERE lower(trim(serial_number)) NOT IN (
                    'pendiente',
                    'por verificar',
                    'no disponible',
                    'sin número de serie'
                )
            """)
            connection.commit()
    finally:
        connection.close()


# ===========================================
# TELÉFONOS
# ===========================================
def create_table_phones():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS phones (
                    id {PK_AUTO},
                    technical_id TEXT NOT NULL UNIQUE,
                    phone_type TEXT NOT NULL
                        CHECK (phone_type IN ('Fijo', 'Inteligente')),
                    category TEXT NOT NULL,
                    brand_model TEXT NOT NULL,
                    serial_number TEXT NOT NULL,
                    house TEXT NOT NULL,
                    phone_number TEXT DEFAULT NULL,
                    imei TEXT DEFAULT NULL,
                    operating_system TEXT DEFAULT NULL,
                    connectivity TEXT NOT NULL,
                    location TEXT NOT NULL,
                    operational_status TEXT NOT NULL DEFAULT 'Activo',
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)

            cursor.execute("""
                CREATE UNIQUE INDEX IF NOT EXISTS
                idx_phones_serial_number
                ON phones (lower(trim(serial_number)))
                WHERE lower(trim(serial_number)) NOT IN (
                    'pendiente',
                    'por verificar',
                    'no disponible',
                    'sin número de serie'
                )
            """)

            cursor.execute("""
                CREATE UNIQUE INDEX IF NOT EXISTS
                idx_phones_imei
                ON phones (trim(imei))
                WHERE imei IS NOT NULL
                  AND trim(imei) <> ''
            """)
            connection.commit()
    finally:
        connection.close()


# ===========================================
# VIDEOVIGILANCIA
# ===========================================
def create_table_video_surveillances():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS video_surveillances (
                    id {PK_AUTO},
                    technical_id TEXT NOT NULL UNIQUE,
                    category TEXT NOT NULL,
                    brand_model TEXT NOT NULL,
                    serial_number TEXT NOT NULL,
                    house TEXT NOT NULL,
                    channels TEXT NOT NULL,
                    location TEXT NOT NULL,
                    operational_status TEXT NOT NULL DEFAULT 'Activo',
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)

            cursor.execute("""
                CREATE UNIQUE INDEX IF NOT EXISTS
                idx_video_surveillances_serial_number
                ON video_surveillances (lower(trim(serial_number)))
                WHERE lower(trim(serial_number)) NOT IN (
                    'pendiente',
                    'por verificar',
                    'no disponible',
                    'sin número de serie'
                )
            """)
            connection.commit()
    finally:
        connection.close()


# ===========================================
# ACCESORIOS
# ===========================================
def create_table_accessories():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS accessories (
                    id {PK_AUTO},
                    technical_id TEXT NOT NULL UNIQUE,
                    category TEXT NOT NULL,
                    brand_model TEXT NOT NULL,
                    house TEXT NOT NULL,
                    quantity INTEGER NOT NULL DEFAULT 0
                        CHECK (quantity >= 0),
                    location TEXT NOT NULL,
                    operational_status TEXT NOT NULL DEFAULT 'Activo',
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)
            connection.commit()
    finally:
        connection.close()


def create_tables_cadastre():
    create_table_computers()
    create_table_printers()
    create_table_screens()
    create_table_phones()
    create_table_video_surveillances()
    create_table_accessories()


# ===========================================
# ATENCIÓN SOCIAL
# ===========================================
def create_tables_beneficiaries():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS beneficiaries (
                    id {PK_AUTO},
                    rut TEXT NOT NULL UNIQUE,
                    name TEXT NOT NULL,
                    lastname TEXT NOT NULL,
                    phone TEXT DEFAULT NULL,
                    address TEXT DEFAULT NULL,
                    commune TEXT DEFAULT NULL,
                    house TEXT NOT NULL,
                    social_situation TEXT NOT NULL,
                    program TEXT DEFAULT NULL,
                    status TEXT NOT NULL DEFAULT 'Activo' CHECK (status IN ('Activo', 'Inactivo')),
                    priority TEXT NOT NULL DEFAULT 'Normal' CHECK (priority IN ('Baja', 'Normal', 'Alta', 'Urgente')),
                    observations TEXT DEFAULT NULL,
                    registration_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    update_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)

            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS beneficiary_attentions (
                    id {PK_AUTO},
                    beneficiary_id INTEGER NOT NULL,
                    location_type TEXT NOT NULL CHECK (location_type IN ('Sede', 'Parroquia')),
                    site_name TEXT DEFAULT NULL,
                    parish_name TEXT DEFAULT NULL,
                    address TEXT DEFAULT NULL,
                    request TEXT NOT NULL,
                    reason TEXT DEFAULT NULL,
                    attention_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    responsible_user_id INTEGER DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE CASCADE,
                    FOREIGN KEY (responsible_user_id) REFERENCES users(id) ON DELETE SET NULL,
                    CHECK (
                        (location_type = 'Sede' AND site_name IS NOT NULL)
                        OR
                        (location_type = 'Parroquia' AND parish_name IS NOT NULL)
                    )
                )
            """)

            cursor.execute("CREATE INDEX IF NOT EXISTS idx_beneficiaries_name ON beneficiaries (lastname, name)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_beneficiaries_status ON beneficiaries (status)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_beneficiaries_house ON beneficiaries (house)")
            cursor.execute("""
                CREATE INDEX IF NOT EXISTS idx_attentions_beneficiary_date 
                ON beneficiary_attentions (beneficiary_id, attention_date DESC, id DESC)
            """)
            connection.commit()
    finally:
        connection.close()


# ===========================================
# INVENTARIO - PRODUCTOS
# ===========================================
def create_products_table():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS products (
                    id {PK_AUTO},
                    name TEXT NOT NULL,
                    category TEXT NOT NULL,
                    house TEXT NOT NULL,
                    stock INTEGER NOT NULL DEFAULT 0
                        CHECK (stock >= 0),
                    expiration_date TEXT DEFAULT NULL,
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                )
            """)

            # Migración adaptada para verificar columnas en SQLite o PostgreSQL
            if IS_POSTGRES:
                cursor.execute("""
                    SELECT column_name FROM information_schema.columns 
                    WHERE table_name='products'
                """)
                columns = {row["column_name"] for row in cursor.fetchall()}
            else:
                columns = {row["name"] for row in cursor.execute("PRAGMA table_info(products)").fetchall()}

            if "house" not in columns:
                cursor.execute("ALTER TABLE products ADD COLUMN house TEXT NOT NULL DEFAULT 'Administración central'")

            if "created_at" not in columns:
                cursor.execute("ALTER TABLE products ADD COLUMN created_at TIMESTAMP")
                cursor.execute("UPDATE products SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL")

            if "updated_at" not in columns:
                cursor.execute("ALTER TABLE products ADD COLUMN updated_at TIMESTAMP")
                cursor.execute("UPDATE products SET updated_at = CURRENT_TIMESTAMP WHERE updated_at IS NULL")

            cursor.execute("CREATE INDEX IF NOT EXISTS idx_products_name ON products (name)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_products_category ON products (category)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_products_house ON products (house)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_products_expiration ON products (expiration_date)")

            connection.commit()
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


# ===========================================
# INVENTARIO - MOVIMIENTOS
# ===========================================
def create_inventory_movements_table():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS inventory_movements (
                    id {PK_AUTO},
                    product_id INTEGER NOT NULL,
                    movement_type TEXT NOT NULL CHECK (movement_type IN ('entrada', 'salida')),
                    quantity INTEGER NOT NULL CHECK (quantity > 0),
                    beneficiary_id INTEGER DEFAULT NULL,
                    responsible_user_id INTEGER DEFAULT NULL,
                    movement_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    observations TEXT DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
                    FOREIGN KEY (beneficiary_id) REFERENCES beneficiaries(id) ON DELETE SET NULL,
                    FOREIGN KEY (responsible_user_id) REFERENCES users(id) ON DELETE SET NULL
                )
            """)

            if IS_POSTGRES:
                cursor.execute("""
                    SELECT column_name FROM information_schema.columns 
                    WHERE table_name='inventory_movements'
                """)
                columns = {row["column_name"] for row in cursor.fetchall()}
            else:
                columns = {row["name"] for row in cursor.execute("PRAGMA table_info(inventory_movements)").fetchall()}

            if "responsible_user_id" not in columns:
                cursor.execute("""
                    ALTER TABLE inventory_movements
                    ADD COLUMN responsible_user_id INTEGER DEFAULT NULL
                    REFERENCES users(id) ON DELETE SET NULL
                """)

            if "observations" not in columns:
                cursor.execute("ALTER TABLE inventory_movements ADD COLUMN observations TEXT DEFAULT NULL")

            if "created_at" not in columns:
                cursor.execute("ALTER TABLE inventory_movements ADD COLUMN created_at TIMESTAMP")
                cursor.execute("UPDATE inventory_movements SET created_at = COALESCE(movement_date, CURRENT_TIMESTAMP) WHERE created_at IS NULL")

            cursor.execute("CREATE INDEX IF NOT EXISTS idx_inventory_movements_product ON inventory_movements (product_id, movement_date DESC, id DESC)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_inventory_movements_date ON inventory_movements (movement_date DESC)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_inventory_movements_type ON inventory_movements (movement_type)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_inventory_movements_beneficiary ON inventory_movements (beneficiary_id)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_inventory_movements_responsible ON inventory_movements (responsible_user_id)")

            connection.commit()
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


def create_tables_inventory():
    create_products_table()
    create_inventory_movements_table()


# ===========================================
# FINANZAS Y RRHH
# ===========================================
def create_tables_finance():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS generated_documents (
                    id {PK_AUTO},
                    user_id INTEGER NOT NULL,
                    module TEXT NOT NULL CHECK (module IN ('finanzas', 'rrhh')),
                    document_type TEXT NOT NULL,
                    related_id INTEGER DEFAULT NULL,
                    filename TEXT NOT NULL,
                    storage_path TEXT NOT NULL,
                    mime_type TEXT NOT NULL DEFAULT 'application/pdf' CHECK (mime_type = 'application/pdf'),
                    file_size INTEGER NOT NULL CHECK (file_size > 0),
                    sha256 TEXT NOT NULL CHECK (length(sha256) = 64),
                    status TEXT NOT NULL DEFAULT 'Generado' CHECK (
                        status IN ('Generado', 'Pendiente', 'Aprobado', 'Rechazado', 'Anulado')
                    ),
                    created_at TIMESTAMP NOT NULL,
                    updated_at TIMESTAMP DEFAULT NULL,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
                )
            """)

            cursor.execute("CREATE INDEX IF NOT EXISTS idx_generated_documents_user ON generated_documents(user_id)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_generated_documents_module ON generated_documents(module, document_type)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_generated_documents_created ON generated_documents(created_at)")

            connection.commit()
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


# ============================================================
# FORMACIÓN
# ============================================================
def create_tables_training():
    connection = get_connection()
    try:
        with connection.cursor() if IS_POSTGRES else connection as cursor:
            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS courses (
                    id {PK_AUTO},
                    title TEXT NOT NULL,
                    category TEXT NOT NULL,
                    modality TEXT NOT NULL CHECK (modality IN ('Online', 'Presencial', 'Híbrido')),
                    duration INTEGER NOT NULL CHECK (duration > 0),
                    description TEXT NOT NULL,
                    image_url TEXT DEFAULT NULL,
                    is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                    created_at TIMESTAMP NOT NULL
                )
            """)

            cursor.execute(f"""
                CREATE TABLE IF NOT EXISTS course_enrollments (
                    id {PK_AUTO},
                    course_id INTEGER NOT NULL,
                    first_name TEXT NOT NULL,
                    last_name TEXT NOT NULL,
                    rut TEXT NOT NULL,
                    rsh_percentage INTEGER DEFAULT NULL CHECK (
                        rsh_percentage IS NULL OR rsh_percentage BETWEEN 0 AND 100
                    ),
                    id_card_path TEXT DEFAULT NULL,
                    email TEXT DEFAULT NULL,
                    phone TEXT DEFAULT NULL,
                    enrollment_status TEXT NOT NULL DEFAULT 'Pendiente' CHECK (
                        enrollment_status IN ('Pendiente', 'Aprobado', 'Rechazado', 'En Curso', 'Completado')
                    ),
                    enrolled_at TIMESTAMP NOT NULL,
                    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE RESTRICT
                )
            """)

            cursor.execute("CREATE INDEX IF NOT EXISTS idx_courses_active ON courses(is_active)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_enrollments_course ON course_enrollments(course_id)")
            cursor.execute("CREATE INDEX IF NOT EXISTS idx_enrollments_status ON course_enrollments(enrollment_status)")

            connection.commit()
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()
