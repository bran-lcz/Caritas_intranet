# ============================================================
# CÁRITAS 2.0 - CONFIGURACIÓN DE SEGURIDAD
# ============================================================

import os
import secrets
from dataclasses import dataclass


# ------------------------------------------------------------
# ENTORNO DE EJECUCIÓN
# ------------------------------------------------------------
# development = desarrollo local
# production  = servidor publicado

APP_ENV = os.getenv("CARITAS_ENV", "development").strip().lower()


# ------------------------------------------------------------
# CONFIGURACIÓN
# ------------------------------------------------------------

@dataclass(frozen=True)
class SecuritySettings:
    environment: str
    secret_key: str
    access_token_expire_minutes: int


def load_security_settings() -> SecuritySettings:
    """
    Carga la configuración de seguridad desde variables
    de entorno.

    En desarrollo, si no se define una clave, se genera una
    temporal para poder seguir trabajando localmente.

    En producción, la clave debe estar configurada fuera
    del código.
    """

    secret_key = os.getenv("CARITAS_SECRET_KEY", "").strip()

    if APP_ENV == "production":
        if not secret_key:
            raise RuntimeError(
                "Falta configurar la variable CARITAS_SECRET_KEY "
                "en el entorno de producción."
            )

        if len(secret_key) < 32:
            raise RuntimeError(
                "CARITAS_SECRET_KEY debe tener al menos "
                "32 caracteres."
            )

    elif not secret_key:
        # Clave temporal para desarrollo local.
        # Cambiará cada vez que se reinicie la API.
        secret_key = secrets.token_urlsafe(48)

    try:
        expire_minutes = int(
            os.getenv("CARITAS_TOKEN_EXPIRE_MINUTES", "120")
        )
    except ValueError:
        raise RuntimeError(
            "CARITAS_TOKEN_EXPIRE_MINUTES debe ser un número entero."
        )

    if expire_minutes < 1:
        raise RuntimeError(
            "La duración del token debe ser de al menos 1 minuto."
        )

    return SecuritySettings(
        environment=APP_ENV,
        secret_key=secret_key,
        access_token_expire_minutes=expire_minutes
    )


# Configuración cargada al importar este módulo.
settings = load_security_settings()