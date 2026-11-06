from database.auth import hash_password
from database.database import get_connection
from datetime import datetime, timezone

# ============================================================
# CREATE — Crear usuario (se usará desde un endpoint POST)
# ============================================================
def create_user(rut: str, name: str, lastname: str, username: str, email: str, password: str, role: str, house: str | None = None, status: str = "Activo"):
    connection = get_connection()
    try:
        password_hash = hash_password(password)
        cursor = connection.execute(
            """
            INSERT INTO users (
                rut,
                name,
                lastname,
                username,
                email,
                password_hash,
                role,
                house,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            """,
            (rut, name, lastname, username, email, password_hash, role, house, status)
        )
        connection.commit()
        return cursor.lastrowid
    finally:
        connection.close()

# ============================================================
# READ — Consultar usuario por nombre de usuario
#
# NOTA:
# Esta función ya existía. Es una consulta a la base de datos,
# pero por sí sola NO crea un endpoint HTTP GET.
# Se utiliza, por ejemplo, durante el inicio de sesión.
# ============================================================
def get_user_by_username(username: str):
    connection = get_connection()
    try:
        user = connection.execute(
            """
            SELECT *
            FROM users
            WHERE username = %s
            """,
            (username,)
        ).fetchone()

        return dict(user) if user else None

    finally:
        connection.close()

# ============================================================
# READ — Consultar usuario por ID
#
# NOTA:
# Esta función también ya existía. Es la operación de lectura
# que podrá utilizar un endpoint GET /api/users/{user_id}.
# ============================================================
def get_user_by_id(user_id: int):
    connection = get_connection()
    try:
        user = connection.execute(
            """
            SELECT
                id,
                rut,
                name,
                lastname,
                username,
                email,
                role,
                house,
                status,
                created_at
            FROM users
            WHERE id = %s
            """,
            (user_id,)
        ).fetchone()
        return dict(user) if user else None
    finally:
        connection.close()

# ============================================================
# READ — Consultar todos los usuarios
#
# NOTA:
# Esta función ya existía. Es la consulta que podrá utilizar
# un endpoint GET /api/users.
# ============================================================
def get_all_users():
    connection = get_connection()
    try:
        users = connection.execute(
            """
            SELECT
                id,
                rut,
                name,
                lastname,
                username,
                email,
                role,
                house,
                status,
                created_at
            FROM users
            ORDER BY id ASC
            """
        ).fetchall()
        return [dict(user) for user in users]
    finally:
        connection.close()

# ============================================================
# READ — Obtener usuarios por sede
# ============================================================
def get_users_by_house(house: str):
    connection = get_connection()

    try:
        users = connection.execute(
            """
            SELECT
                id,
                rut,
                name,
                lastname,
                username,
                email,
                role,
                house,
                status,
                created_at
            FROM users
            WHERE house = %s
            ORDER BY id ASC
            """,
            (house,)
        ).fetchall()

        return [
            dict(user)
            for user in users
        ]

    finally:
        connection.close()

# ============================================================
# READ — Obtener usuarios de administración central
# ============================================================
def get_central_users():
    connection = get_connection()

    try:
        users = connection.execute(
            """
            SELECT
                id,
                rut,
                name,
                lastname,
                username,
                email,
                role,
                house,
                status,
                created_at
            FROM users
            WHERE house IS NULL
            ORDER BY id ASC
            """
        ).fetchall()

        return [
            dict(user)
            for user in users
        ]

    finally:
        connection.close()

# ============================================================
# CONTRASEÑAS — Obtener hash de contraseña de un usuario por ID
# ============================================================
def get_user_password_hash(user_id: int):
    connection = get_connection()

    try:
        cursor = connection.execute(
            """
            SELECT password_hash
            FROM users
            WHERE id = %s
            """,
            (user_id,)
        )

        row = cursor.fetchone()

        if row is None:
            return None

        return row["password_hash"]

    finally:
        connection.close()

# ============================================================
# UPDATE — Actualizar usuario (se usará desde un endpoint PUT)
#
# Actualiza los datos recibidos. La contraseña es opcional:
# si se proporciona, se guarda como hash, nunca como texto plano.
# Devuelve True si encontró y actualizó el usuario.
# ============================================================
def update_user(user_id: int, rut: str, name: str, lastname: str, username: str, email: str, role: str, house: str | None = None, status: str = "Activo", password: str | None = None):
    connection = get_connection()
    try:
        if password:
            password_hash = hash_password(password)
            cursor = connection.execute(
                """
                UPDATE users
                SET
                    rut = %s,
                    name = %s,
                    lastname = %s,
                    username = %s,
                    email = %s,
                    role = %s,
                    house = %s,
                    status = %s,
                    password_hash = %s
                WHERE id = %s
                """,
                (
                    rut,
                    name,
                    lastname,
                    username,
                    email,
                    role,
                    house,
                    status,
                    password_hash,
                    user_id
                )
            )
        else:
            cursor = connection.execute(
                """
                UPDATE users
                SET
                    rut = %s,
                    name = %s,
                    lastname = %s,
                    username = %s,
                    email = %s,
                    role = %s,
                    house = %s,
                    status = %s
                WHERE id = %s
                """,
                (
                    rut,
                    name,
                    lastname,
                    username,
                    email,
                    role,
                    house,
                    status,
                    user_id
                )
            )
        connection.commit()
        return cursor.rowcount > 0
    finally:
        connection.close()


# ============================================================
# DELETE — Eliminar usuario (se usará desde un endpoint DELETE)
#
# Devuelve True si se eliminó un registro, False si no existía.
# ============================================================
def delete_user(user_id: int):
    connection = get_connection()
    try:
        cursor = connection.execute(
            """
            DELETE FROM users
            WHERE id = ?
            """,
            (user_id,)
        )
        connection.commit()
        return cursor.rowcount > 0
    finally:
        connection.close()

# ============================================================
# TOKENS DE RECUPERACIÓN
# ============================================================

def create_password_reset_record(
    user_id: int,
    token_hash: str,
    expires_at: str,
    created_at: str
) -> bool:

    connection = get_connection()

    try:

        # Invalidar tokens anteriores del mismo usuario.
        connection.execute(
            """
            UPDATE password_reset_tokens
            SET used = 1
            WHERE user_id = ?
            AND used = 0
            """,
            (user_id,)
        )

        connection.execute(
            """
            INSERT INTO password_reset_tokens (
                user_id,
                token_hash,
                expires_at,
                created_at
            )
            VALUES (?, ?, ?, ?)
            """,
            (
                user_id,
                token_hash,
                expires_at,
                created_at
            )
        )

        connection.commit()

        return True

    finally:
        connection.close()


# ============================================================
# BUSCAR TOKEN DE RECUPERACIÓN
# ============================================================

def get_password_reset_token(token_hash: str):
    connection = get_connection()
    try:
        cursor = connection.execute(
            """
            SELECT
                id,
                user_id,
                token_hash,
                expires_at,
                used,
                created_at
            FROM password_reset_tokens
            WHERE token_hash = ?
            LIMIT 1
            """,
            (token_hash,)
        )
        row = cursor.fetchone()
        return dict(row) if row else None

    finally:
        connection.close()


# ============================================================
# MARCAR TOKEN COMO UTILIZADO
# ============================================================

def consume_password_reset_token(
    token_id: int
) -> bool:

    connection = get_connection()

    try:

        cursor = connection.execute(
            """
            UPDATE password_reset_tokens
            SET used = 1
            WHERE id = ?
            AND used = 0
            """,
            (token_id,)
        )

        connection.commit()

        return cursor.rowcount > 0

    finally:
        connection.close()

# ============================================================
# OBTENER USUARIO POR CORREO
# ============================================================

def get_user_by_email(email: str):
    connection = get_connection()
    try:

        cursor = connection.execute(
            """
            SELECT *
            FROM users
            WHERE LOWER(email) = LOWER(?)
            LIMIT 1
            """,
            (email,)
        )
        return cursor.fetchone()
    finally:
        connection.close()

# ============================================================
# UPDATE — Actualizar contraseña de un usuario por ID
# ============================================================
def update_user_password(user_id: int, new_password_hash: str) -> bool:
    connection = get_connection()
    try:
        cursor = connection.execute(
            """
            UPDATE users
            SET password_hash = ?
            WHERE id = ?
            """,
            (new_password_hash, user_id)
        )
        connection.commit()
        return cursor.rowcount > 0
    except Exception as e:
        connection.rollback()
        print(f"Error al actualizar contraseña: {e}")
        return False
    finally:
        connection.close()


# ============================================================
# PASSWORD RESET — Actualizar contraseña y consumir token
# ============================================================
def reset_user_password_with_token(
    token_id: int,
    user_id: int,
    new_password_hash: str
) -> bool:
    """
    Actualiza la contraseña y consume el token dentro
    de una única transacción SQLite.

    Evita que el mismo token se utilice simultáneamente
    en más de una solicitud.
    """

    connection = get_connection()

    try:
        # Bloquea la escritura para evitar solicitudes concurrentes.
        connection.execute("BEGIN IMMEDIATE")

        token = connection.execute(
            """
            SELECT id, user_id, expires_at, used
            FROM password_reset_tokens
            WHERE id = ?
            AND user_id = ?
            LIMIT 1
            """,
            (token_id, user_id)
        ).fetchone()

        if token is None or token["used"] == 1:
            connection.rollback()
            return False

        # Las fechas se almacenan en UTC con el formato:
        # YYYY-MM-DD HH:MM:SS
        fecha_actual = datetime.now(timezone.utc).strftime(
            "%Y-%m-%d %H:%M:%S"
        )

        if fecha_actual >= token["expires_at"]:
            connection.rollback()
            return False

        # Actualizar contraseña.
        cursor_user = connection.execute(
            """
            UPDATE users
            SET password_hash = ?
            WHERE id = ?
            """,
            (new_password_hash, user_id)
        )

        if cursor_user.rowcount == 0:
            connection.rollback()
            return False

        # Consumir el token solamente si aún no se ha utilizado.
        cursor_token = connection.execute(
            """
            UPDATE password_reset_tokens
            SET used = 1
            WHERE id = ?
            AND user_id = ?
            AND used = 0
            """,
            (token_id, user_id)
        )

        if cursor_token.rowcount == 0:
            connection.rollback()
            return False

        connection.commit()
        return True

    except Exception as e:
        connection.rollback()

        print(f"Error al restablecer contraseña: {e}")

        return False

    finally:
        connection.close()
