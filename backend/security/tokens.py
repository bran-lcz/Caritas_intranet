# ============================================================
# CÁRITAS 2.0 - TOKENS DE AUTENTICACIÓN
# ============================================================

from datetime import datetime, timedelta, timezone
import hashlib
import secrets

import jwt

from security.config import settings


# ============================================================
# CONFIGURACIÓN
# ============================================================

ALGORITHM = "HS256"

# Los tokens de recuperación duran 120 minutos (antes 30).
PASSWORD_RESET_EXPIRE_MINUTES = 120


# ============================================================
# CREAR TOKEN DE ACCESO
# ============================================================

def create_access_token(user_id: int, username: str) -> str:

    now = datetime.now(timezone.utc)

    expiration = now + timedelta(
        minutes=settings.access_token_expire_minutes
    )

    payload = {
        "sub": str(user_id),
        "username": username,
        "iat": now,
        "exp": expiration
    }

    token = jwt.encode(
        payload,
        settings.secret_key,
        algorithm=ALGORITHM
    )

    return token


# ============================================================
# VALIDAR TOKEN DE ACCESO
# ============================================================

def decode_access_token(token: str) -> dict:

    payload = jwt.decode(
        token,
        settings.secret_key,
        algorithms=[ALGORITHM]
    )

    return payload


# ============================================================
# CREAR TOKEN DE RECUPERACIÓN
# ============================================================

def create_password_reset_token() -> tuple[str, str, datetime]:
    """
    Crea un token aleatorio para recuperación de contraseña.

    Devuelve:

        token_original
        hash_del_token
        fecha_de_expiración

    El token original se envía al usuario.

    El hash es el que se guarda en la base de datos.
    """

    token = secrets.token_urlsafe(48)

    token_hash = hashlib.sha256(
        token.encode("utf-8")
    ).hexdigest()

    now = datetime.now(timezone.utc)

    expiration = now + timedelta(
        minutes=PASSWORD_RESET_EXPIRE_MINUTES
    )

    return (
        token,
        token_hash,
        expiration
    )


# ============================================================
# GENERAR HASH DE TOKEN
# ============================================================

def hash_password_reset_token(token: str) -> str:
    """
    Convierte un token de recuperación en su hash SHA-256.
    """

    return hashlib.sha256(
        token.encode("utf-8")
    ).hexdigest()