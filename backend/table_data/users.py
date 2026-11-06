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
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s)
            RETURNING id
            """,
            (rut, name, lastname, username, email, password_hash, role, house, status)
        )
        row = cursor.fetchone()
        connection.commit()
        
        # Obtenemos el ID de forma segura desde el diccionario o tupla devuelta por RETURNING
        if row:
            return row["id"] if isinstance(row, dict) else row[0]
        return None
    finally:
        connection.close()

# ============================================================
# READ — Consultar usuario por nombre de usuario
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
# UPDATE — Actualizar usuario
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
# DELETE — Eliminar usuario
# ============================================================
def delete_user(user_id: int):
    connection = get_connection()
    try:
        cursor = connection.execute(
            """
            DELETE FROM users
            WHERE id = %s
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
        connection.execute(
            """
            UPDATE password_reset_tokens
            SET used = 1
            WHERE user_id = %s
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
            VALUES (%s, %s, %s, %s)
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
            WHERE token_hash = %s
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
            WHERE id = %s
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
            WHERE LOWER(email) = LOWER(%s)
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
            SET password_hash = %s
            WHERE id = %s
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

    connection = get_connection()

    try:
        token = connection.execute(
            """
            SELECT id, user_id, expires_at, used
            FROM password_reset_tokens
            WHERE id = %s
            AND user_id = %s
            LIMIT 1
            """,
            (token_id, user_id)
        ).fetchone()

        if token is None or token["used"] == 1:
            connection.rollback()
            return False

        fecha_actual = datetime.now(timezone.utc).strftime(
            "%Y-%m-%d %H:%M:%S"
        )

        if fecha_actual >= token["expires_at"]:
            connection.rollback()
            return False

        cursor_user = connection.execute(
            """
            UPDATE users
            SET password_hash = %s
            WHERE id = %s
            """,
            (new_password_hash, user_id)
        )

        if cursor_user.rowcount == 0:
            connection.rollback()
            return False

        cursor_token = connection.execute(
            """
            UPDATE password_reset_tokens
            SET used = 1
            WHERE id = %s
            AND user_id = %s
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
