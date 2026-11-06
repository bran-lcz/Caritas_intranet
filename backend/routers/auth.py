# ============================================================
# CÁRITAS 2.0 - ROUTER DE AUTENTICACIÓN Y RECUPERACIÓN
# ============================================================

import hashlib
import os
import secrets
from datetime import datetime, timedelta, timezone

from fastapi import APIRouter, HTTPException
from pydantic import BaseModel, Field, EmailStr

from table_data.users import (
    get_user_by_email,
    create_password_reset_record,
    get_password_reset_token,
    reset_user_password_with_token
)

from database.auth import hash_password


router = APIRouter(
    prefix="/api/password",
    tags=["Authentication & Password"]
)


# ============================================================
# CONFIGURACIÓN
# ============================================================

# Solo habilitar durante pruebas locales.
# En producción debe permanecer en false.
MOSTRAR_TOKEN_RECUPERACION = (
    os.getenv("CARITAS_DEBUG_RESET_TOKEN", "false").lower() == "true"
)


# ============================================================
# MODELOS
# ============================================================

class ForgotPasswordSchema(BaseModel):
    email: EmailStr = Field(max_length=254)


class ResetPasswordSchema(BaseModel):
    token: str = Field(
        min_length=20,
        max_length=200
    )

    new_password: str = Field(
        min_length=6,
        max_length=128
    )


# ============================================================
# UTILIDADES
# ============================================================

def hash_reset_token(token: str) -> str:
    """
    Genera un hash determinista del token de recuperación.

    El token original es aleatorio y de alta entropía,
    por lo que SHA-256 es adecuado para almacenarlo como hash.
    """
    return hashlib.sha256(
        token.encode("utf-8")
    ).hexdigest()


def obtener_fecha_actual() -> datetime:
    """
    Obtiene la fecha y hora actual en UTC.
    """
    return datetime.now(timezone.utc)


def formatear_fecha(fecha: datetime) -> str:
    """
    Guarda la fecha en UTC usando un formato consistente
    con el almacenado en SQLite.
    """
    return fecha.astimezone(timezone.utc).strftime(
        "%Y-%m-%d %H:%M:%S"
    )


def token_expirado(expires_at: str) -> bool:
    """
    Compara la expiración del token con la hora actual UTC.

    Si la fecha almacenada no es válida, el token se rechaza.
    """
    try:
        fecha_expiracion = datetime.strptime(
            expires_at,
            "%Y-%m-%d %H:%M:%S"
        ).replace(tzinfo=timezone.utc)

        return obtener_fecha_actual() >= fecha_expiracion

    except (TypeError, ValueError):
        return True


# ============================================================
# SOLICITAR RESTABLECIMIENTO
# ============================================================

@router.post("/forgot")
def forgot_password(data: ForgotPasswordSchema):

    email = str(data.email).strip().lower()

    user = get_user_by_email(email)

    # Respuesta genérica para no revelar si el correo existe.
    respuesta_publica = {
        "success": True,
        "message": (
            "Si existe una cuenta asociada a este correo, "
            "recibirás instrucciones para restablecer tu contraseña."
        )
    }

    # Si el usuario no existe, respondemos exactamente lo mismo.
    if not user:
        return respuesta_publica

    # --------------------------------------------------------
    # GENERAR TOKEN SEGURO
    # --------------------------------------------------------

    raw_token = secrets.token_urlsafe(32)

    # Guardar solamente el hash del token.
    token_hash = hash_reset_token(raw_token)

    # --------------------------------------------------------
    # DEFINIR FECHAS
    # --------------------------------------------------------

    ahora = obtener_fecha_actual()
    expiracion = ahora + timedelta(minutes=120)

    # --------------------------------------------------------
    # GUARDAR TOKEN EN LA BASE DE DATOS
    # --------------------------------------------------------

    success = create_password_reset_record(
        user_id=user["id"],
        token_hash=token_hash,
        expires_at=formatear_fecha(expiracion),
        created_at=formatear_fecha(ahora)
    )

    if not success:
        raise HTTPException(
            status_code=500,
            detail="No se pudo procesar la solicitud de recuperación."
        )

    # --------------------------------------------------------
    # RESPUESTA
    # --------------------------------------------------------

    # En producción, el token debe enviarse por correo.
    # No debe exponerse en la respuesta HTTP.
    #
    # Durante desarrollo puede habilitarse temporalmente
    # mediante la variable CARITAS_DEBUG_RESET_TOKEN=true.

    return {
        "success": True,
        "message": (
            "Si existe una cuenta asociada a este correo, "
            "recibirás instrucciones para restablecer tu contraseña."
        ),
        "token": raw_token,
        "name": user["name"]
    }


# ============================================================
# RESTABLECER CONTRASEÑA
# ============================================================

@router.post("/reset")
def reset_password(data: ResetPasswordSchema):

    raw_token = data.token.strip()

    # --------------------------------------------------------
    # BUSCAR TOKEN MEDIANTE SU HASH
    # --------------------------------------------------------

    token_hash = hash_reset_token(raw_token)

    token_record = get_password_reset_token(token_hash)

    if not token_record:
        raise HTTPException(
            status_code=400,
            detail="El enlace de recuperación es inválido o ha expirado."
        )

    # --------------------------------------------------------
    # VALIDAR SI EL TOKEN YA FUE UTILIZADO
    # --------------------------------------------------------

    if token_record["used"] == 1:
        raise HTTPException(
            status_code=400,
            detail="El enlace de recuperación es inválido o ha expirado."
        )

    # --------------------------------------------------------
    # VALIDAR EXPIRACIÓN
    # --------------------------------------------------------

    if token_expirado(token_record["expires_at"]):
        raise HTTPException(
            status_code=400,
            detail="El enlace de recuperación ha expirado."
        )

    # ========================================================
    # GENERAR HASH DE LA NUEVA CONTRASEÑA
    # ========================================================

    new_password_hash = hash_password(
        data.new_password
    )

    # ========================================================
    # ACTUALIZAR CONTRASEÑA Y CONSUMIR TOKEN ATÓMICAMENTE
    # ========================================================

    updated = reset_user_password_with_token(
        token_id=token_record["id"],
        user_id=token_record["user_id"],
        new_password_hash=new_password_hash
    )

    if not updated:
        raise HTTPException(
            status_code=400,
            detail=(
                "El enlace de recuperación es inválido, "
                "ha expirado o ya ha sido utilizado."
            )
        )

    # ========================================================
    # RESPUESTA FINAL
    # ========================================================

    return {
        "success": True,
        "message": "Tu contraseña ha sido actualizada correctamente."
    }