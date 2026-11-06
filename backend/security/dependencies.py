# ============================================================
# CÁRITAS 2.0 - DEPENDENCIAS DE SEGURIDAD
# ============================================================

from fastapi import Depends, HTTPException, status
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials

from security.tokens import decode_access_token
from table_data.users import get_user_by_id


# ============================================================
# AUTENTICACIÓN HTTP
# ============================================================

security = HTTPBearer()


# ============================================================
# OBTENER USUARIO AUTENTICADO
# ============================================================

def get_current_user(credentials: HTTPAuthorizationCredentials = Depends(security)):
    """
    Obtiene el usuario actualmente autenticado.

    FastAPI espera una cabecera:

        Authorization: Bearer TOKEN
    """

    token = credentials.credentials

    # --------------------------------------------------------
    # VALIDAR TOKEN
    # --------------------------------------------------------

    try:
        payload = decode_access_token(token)

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="El token no es válido o ha expirado.",
            headers={
                "WWW-Authenticate": "Bearer"
            }
        )

    # --------------------------------------------------------
    # OBTENER ID DEL USUARIO
    # --------------------------------------------------------

    user_id = payload.get("sub")

    if user_id is None:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="El token no contiene un usuario válido.",
            headers={
                "WWW-Authenticate": "Bearer"
            }
        )

    try:
        user_id = int(user_id)

    except (TypeError, ValueError):
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="El usuario del token no es válido.",
            headers={
                "WWW-Authenticate": "Bearer"
            }
        )

    # --------------------------------------------------------
    # BUSCAR USUARIO EN LA BASE DE DATOS
    # --------------------------------------------------------

    user = get_user_by_id(user_id)

    if user is None:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="El usuario ya no existe.",
            headers={
                "WWW-Authenticate": "Bearer"
            }
        )

    # --------------------------------------------------------
    # COMPROBAR ESTADO
    # --------------------------------------------------------

    if user["status"] != "Activo":
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="La cuenta del usuario no está activa."
        )

    # --------------------------------------------------------
    # USUARIO AUTENTICADO
    # --------------------------------------------------------

    return user