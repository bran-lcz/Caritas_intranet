# ============================================================
# CÁRITAS 2.0 - SISTEMA DE PERMISOS AVANZADO (SEDE + ROL)
# ============================================================

from fastapi import HTTPException, status
from fastapi import Depends
from security.dependencies import get_current_user


# ============================================================
# MÓDULOS DEL SISTEMA
# ============================================================

MODULES = {
    "dashboard",
    "usuarios",
    "catastro",
    "inventario",
    "atencion_social",
    "finanzas",
    "formacion"
}


# ============================================================
# ACCIONES DISPONIBLES
# ============================================================

ACTIONS = {
    "ver",
    "crear",
    "editar",
    "eliminar",
}


# ============================================================
# PERMISOS POR SEDE Y ROL
# ============================================================
# 
# Estructura: "Nombre de Sede" -> { "Rol": { "modulo": {"acciones"} } }
# Para administración central (sin sede / house = None), 
# utilizamos la clave especial "Administración central".
# ============================================================

SEDED_ROLE_PERMISSIONS = {

    # --------------------------------------------------------
    # HOST MASTER (Acceso Global Absoluto)
    # --------------------------------------------------------
    "Host Master": {
        "*": {"*": {"ver", "crear", "editar", "eliminar"}}
    },

    # --------------------------------------------------------
    # ADMINISTRACIÓN CENTRAL (house IS NULL)
    # --------------------------------------------------------
    "Administración central": {
        "Presidente": {
            "dashboard": {"ver"},
            "usuarios": {"ver", "crear", "editar", "eliminar"},
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"},
            "formacion": {"ver", "crear", "editar"},
        },
        "Secretaría Ejecutiva": {
            "dashboard": {"ver"},
            "usuarios": {"ver", "crear", "editar", "eliminar"}, 
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"},
            "formacion": {"ver", "crear", "editar"},
        },
        "Encargado de Voluntariado": {
            "dashboard": {"ver"},
            "usuarios": {"ver", "crear", "editar", "eliminar"},
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"},
            "formacion": {"ver", "crear", "editar"},
        },
        "Administración": {
            "dashboard": {"ver"},
            "usuarios": {"ver", "crear", "editar", "eliminar"},
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"},
            "formacion": {"ver", "crear", "editar"},
        }
    },

    # --------------------------------------------------------
    # CASA CÁRITAS
    # --------------------------------------------------------
    "Casa Cáritas": {
        "Coordinadora de Casa": {
            "atencion_social": {"ver", "crear", "editar"},
            "formacion": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"}
        },
        "Ayuda Fraterna": {
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"}
        }
    },

    # --------------------------------------------------------
    # CASA ESPERANZA
    # --------------------------------------------------------
    "Casa Esperanza": {
        "Coordinadora de Casa": {
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"}
        }
    },

    # --------------------------------------------------------
    # HOGAR SAN JOSÉ
    # --------------------------------------------------------
    "Hogar San José": {
        "Director Administrativo": {
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"}
        },
        "Director Técnico": {
            "catastro": {"ver", "crear", "editar", "eliminar"},
            "inventario": {"ver", "crear", "editar", "eliminar"},
            "atencion_social": {"ver", "crear", "editar"},
            "finanzas": {"ver", "crear"}
        }
    },

    # --------------------------------------------------------
    # PARROQUIA (Nueva sede añadida con sus roles)
    # --------------------------------------------------------
    "Parroquia": {
        "Encargado Parroquial": {
            "atencion_social": {"ver", "crear", "editar"},
        },
        "Ayuda Fraterna": {
            "atencion_social": {"ver", "crear", "editar"},
        }
    }
}


# ============================================================
# COMPROBAR PERMISO BASADO EN SEDE Y ROL
# ============================================================

def has_permission(user: dict, module: str, action: str) -> bool:
    """
    Comprueba si un usuario tiene permiso para realizar
    una acción determinada sobre un módulo, evaluando
    estrictamente su rol y su sede asignada.
    """

    if module not in MODULES or action not in ACTIONS:
        return False

    role = user.get("role")
    if not role:
        return False

    # --------------------------------------------------------
    # HOST MASTER
    # --------------------------------------------------------
    if role.strip().lower() == "host master":
        return True

    # --------------------------------------------------------
    # OBTENER SEDE (Si es None o vacío, pertenece a administración central)
    # --------------------------------------------------------
    house = user.get("house")
    house_key = "Administración central" if not house or str(house).strip() == "" else str(house).strip()

    # --------------------------------------------------------
    # BUSCAR PERMISOS POR SEDE Y ROL
    # --------------------------------------------------------
    sede_permissions = SEDED_ROLE_PERMISSIONS.get(house_key, {})
    role_permissions = sede_permissions.get(role.strip())

    if role_permissions is None:
        return False

    # Permisos del módulo específico
    module_permissions = role_permissions.get(module)
    if module_permissions is None:
        return False

    return action in module_permissions


# ============================================================
# EXIGIR PERMISO
# ============================================================
def require_permission(module: str, action: str):
    """
    Crea una dependencia de FastAPI que exige un permiso
    determinado cruzando sede y rol.
    """

    def permission_checker(
        user: dict = Depends(get_current_user)
    ):
        if not has_permission(
            user=user,
            module=module,
            action=action
        ):
            raise HTTPException(
                status_code=status.HTTP_403_FORBIDDEN,
                detail=(
                    "No tienes permisos para realizar "
                    f"la acción '{action}' en el módulo "
                    f"'{module}' según tu sede y rol asignado."
                )
            )

        return user
    return permission_checker


# ============================================================
# ALCANCE DEL MÓDULO USUARIOS
# ============================================================

def is_host_master(user: dict) -> bool:
    return (
        user.get("role", "").strip().lower()
        == "host master"
    )


def get_users_scope(user: dict) -> str | None:
    if is_host_master(user):
        return "all"

    role = user.get("role", "").strip()
    house = user.get("house")

    # NUEVO: Si el usuario pertenece a la Administración central (house es None o vacío),
    # le damos permiso de ver todos los usuarios ("all") al igual que el Host Master.
    if house is None or str(house).strip() == "" or str(house).strip() == "Administración central":
        return "all"

    central_roles = {
        "Presidente",
        "Secretaría Ejecutiva",
        "Encargado de Voluntariado",
        "Administración"
    }

    if role in central_roles and house is None:
        return "central"

    return None


def is_central_user(user: dict) -> bool:
    return user.get("house") is None


def is_house_user(user: dict) -> bool:
    house = user.get("house")
    return (
        house is not None
        and str(house).strip() != ""
    )


# ============================================================
# ALCANCE GENERAL DE LOS DATOS POR MÓDULO
# ============================================================
CENTRAL_ROLES = {
    "Presidente",
    "Secretaría Ejecutiva",
    "Encargado de Voluntariado",
    "Administración",
}

def get_data_scope(user: dict) -> str | None:
    if not isinstance(user, dict):
        return None

    if is_host_master(user):
        return "all"

    role = user.get("role")
    house = user.get("house")

    if not isinstance(role, str):
        return None

    role = role.strip()

    if role in CENTRAL_ROLES and (
        house is None or str(house).strip() == ""
    ):
        return "all"

    if isinstance(house, str) and house.strip():
        return "house"

    return None

def can_access_house(current_user: dict, target_house: str | None) -> bool:
    if not isinstance(current_user, dict):
        return False

    # Si es Host Master, acceso total
    if is_host_master(current_user):
        return True

    role = current_user.get("role", "").strip()
    user_house = current_user.get("house")
    user_house_clean = str(user_house).strip() if user_house else ""
    target_house_clean = str(target_house).strip() if target_house else ""

    # Roles de administración central que pueden ver todo
    central_roles = {
        "Presidente",
        "Secretaría Ejecutiva",
        "Encargado de Voluntariado",
        "Administración"
    }

    # Si pertenece a administración central o tiene rol central, permitir acceso global a cualquier sede
    if user_house_clean == "" or user_house_clean == "Administración central" or role in central_roles:
        return True

    scope = get_data_scope(current_user)
    if scope == "all":
        return True

    if scope == "house":
        return target_house_clean == user_house_clean

    return False


def can_access_record(current_user: dict, record: dict, house_field: str = "house") -> bool:
    if not isinstance(record, dict):
        return False

    return can_access_house(
        current_user=current_user,
        target_house=record.get(house_field),
    )


# ============================================================
# COMPROBAR ACCESO A UN USUARIO
# ============================================================
def can_access_user(current_user: dict, target_user: dict) -> bool:
    if is_host_master(current_user):
        return True

    scope = get_users_scope(current_user)

    if scope == "central":
        return target_user.get("house") is None

    return False