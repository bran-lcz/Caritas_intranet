# ============================================================
# CÁRITAS 2.0 - ROUTER DE USUARIOS
# ============================================================
import sqlite3
from fastapi import APIRouter, HTTPException, Depends, Query
from pydantic import BaseModel, Field

from table_data.users import *
from security.dependencies import get_current_user
from security.permissions import *
from database.auth import *

router = APIRouter(prefix="/api/users", tags=["Users"])

# ============================================================
# MODELOS PYDANTIC
# ============================================================

class RegisterData(BaseModel):
    rut: str = Field(min_length=3, max_length=20)
    name: str = Field(min_length=1, max_length=100)
    lastname: str = Field(min_length=1, max_length=100)
    username: str = Field(min_length=3, max_length=50)
    email: str = Field(min_length=5, max_length=254)
    password: str = Field(min_length=6, max_length=128)
    role: str = Field(min_length=1, max_length=100)
    house: str | None = Field(default=None, max_length=100)
    status: str = Field(default="Activo", max_length=30)


class UpdateUserData(BaseModel):
    rut: str = Field(min_length=3, max_length=20)
    name: str = Field(min_length=1, max_length=100)
    lastname: str = Field(min_length=1, max_length=100)
    username: str = Field(min_length=3, max_length=50)
    email: str = Field(min_length=5, max_length=254)
    role: str = Field(min_length=1, max_length=100)
    house: str | None = Field(default=None, max_length=100)
    status: str = Field(default="Activo", max_length=30)
    password: str | None = Field(default=None, min_length=6, max_length=128)


class UpdateOwnProfileData(BaseModel):
    rut: str = Field(min_length=3, max_length=20)
    name: str = Field(min_length=1, max_length=100)
    lastname: str = Field(min_length=1, max_length=100)
    username: str = Field(min_length=3, max_length=50)
    email: str = Field(min_length=5, max_length=254)
    current_password: str | None = Field(default=None, min_length=1, max_length=128)
    new_password: str | None = Field(default=None, min_length=6, max_length=128)


# ============================================================
# CONSTANTES Y REGLAS DE NEGOCIO
# ============================================================

# ============================================================
# CONSTANTES Y REGLAS DE NEGOCIO
# ============================================================

ALLOWED_ROLES = {
    "Presidente", "Secretaría Ejecutiva", "Encargado de Voluntariado",
    "Administración", "Coordinadora de Casa", "Ayuda Fraterna",
    "Director Administrativo", "Director Técnico", "Encargado Parroquial"
}

ALLOWED_HOUSES = {
    "Administración central", "Casa Cáritas", "Casa Esperanza", "Hogar San José", "Parroquia"
}

ROLE_HOUSE_RULES = {
    "Administración central": {"Presidente", "Secretaría Ejecutiva", "Encargado de Voluntariado", "Administración"},
    "Casa Cáritas": {"Coordinadora de Casa", "Ayuda Fraterna"},
    "Casa Esperanza": {"Coordinadora de Casa"},
    "Hogar San José": {"Director Administrativo", "Director Técnico"},
    "Parroquia": {"Encargado Parroquial", "Ayuda Fraterna"}
}

def validate_role_and_house(role: str, house: str | None):
    if role.lower() == "host master":
        return

    if role not in ALLOWED_ROLES:
        raise HTTPException(status_code=422, detail="El rol seleccionado no es válido.")

    if house is None or house not in ALLOWED_HOUSES:
        raise HTTPException(status_code=422, detail="Debes seleccionar una sede válida.")

    allowed_roles = ROLE_HOUSE_RULES.get(house, set())
    if role not in allowed_roles:
        raise HTTPException(status_code=422, detail="El rol seleccionado no corresponde a la sede indicada.")

def validate_email_domain(email: str, role: str):
    """Exige dominio @caritascalama.cl a todos excepto al Host Master."""
    if role.lower() != "host master":
        if not email.endswith("@caritascalama.cl"):
            raise HTTPException(
                status_code=422, 
                detail="Los usuarios institucionales deben tener un correo con el dominio @caritascalama.cl"
            )


# ============================================================
# RUTAS DE USUARIOS
# ============================================================

@router.get("")
def read_users(
    house: str | None = Query(default=None, max_length=100),
    current_user=Depends(require_permission("usuarios", "ver"))
):
    scope = get_users_scope(current_user)

    if scope == "all":
        if house is not None:
            house = house.strip()
            if house not in ALLOWED_HOUSES:
                raise HTTPException(status_code=422, detail="La sede seleccionada no es válida.")
            users = get_users_by_house(house)
        else:
            users = get_all_users()
    elif scope == "central":
        if house is not None:
            raise HTTPException(status_code=403, detail="No tienes permiso para consultar usuarios de una sede.")
        users = get_central_users()
    else:
        raise HTTPException(status_code=403, detail="No tienes permiso para consultar los usuarios.")

    return {"success": True, "users": users}


@router.get("/me")
def read_my_profile(current_user: dict = Depends(get_current_user)):
    return {"success": True, "user": current_user}


@router.put("/me")
def update_own_profile(
    data: UpdateOwnProfileData,
    current_user: dict = Depends(get_current_user)
):
    rut = data.rut.strip()
    name = data.name.strip()
    lastname = data.lastname.strip()
    username = data.username.strip()
    email = data.email.strip().lower()

    if not rut or not name or not lastname or not username or not email:
        raise HTTPException(status_code=422, detail="Todos los campos obligatorios deben completarse.")

    if "@" not in email:
        raise HTTPException(status_code=422, detail="El correo electrónico no es válido.")

    validate_email_domain(email, current_user["role"])

    existing_user = get_user_by_username(username)
    if existing_user is not None and existing_user["id"] != current_user["id"]:
        raise HTTPException(status_code=409, detail="Ese nombre de usuario ya está siendo utilizado.")

    password = None
    if data.new_password is not None:
        if data.current_password is None:
            raise HTTPException(status_code=422, detail="Debes ingresar tu contraseña actual.")

        password_hash = get_user_password_hash(current_user["id"])
        if password_hash is None:
            raise HTTPException(status_code=404, detail="No se encontró la contraseña del usuario.")

        if not verify_password(data.current_password, password_hash):
            raise HTTPException(status_code=403, detail="La contraseña actual no es correcta.")

        password = data.new_password

    try:
        updated = update_user(
            user_id=current_user["id"],
            rut=rut,
            name=name,
            lastname=lastname,
            username=username,
            email=email,
            role=current_user["role"],
            house=current_user["house"],
            status=current_user["status"],
            password=password
        )
    except sqlite3.IntegrityError:
        raise HTTPException(status_code=409, detail="No se pudo actualizar el perfil porque algunos datos (RUT, usuario o correo) ya existen.")
    except Exception:
        raise HTTPException(status_code=500, detail="No se pudo actualizar el perfil.")

    if not updated:
        raise HTTPException(status_code=400, detail="No se realizaron cambios en el perfil.")

    updated_user = get_user_by_id(current_user["id"])
    return {
        "success": True,
        "message": "Perfil actualizado correctamente.",
        "user": updated_user
    }


@router.get("/{user_id}")
def read_user(user_id: int, current_user=Depends(require_permission("usuarios", "ver"))):
    user = get_user_by_id(user_id)
    if user is None:
        raise HTTPException(status_code=404, detail="El usuario no existe.")

    if not can_access_user(current_user=current_user, target_user=user):
        raise HTTPException(status_code=403, detail="No tienes permiso para consultar este usuario.")

    return {"success": True, "user": user}


@router.post("", status_code=201)
def add_user(
    data: RegisterData,
    current_user=Depends(require_permission("usuarios", "crear"))
):
    rut = data.rut.strip()
    name = data.name.strip()
    lastname = data.lastname.strip()
    username = data.username.strip()
    email = data.email.strip().lower()
    role = data.role.strip()
    house = data.house.strip() if data.house else None
    status = data.status.strip()

    if not rut or not name or not lastname or not username or not email or not role:
        raise HTTPException(status_code=422, detail="Todos los campos obligatorios deben completarse.")

    if "@" not in email:
        raise HTTPException(status_code=422, detail="El correo electrónico no es válido.")

    validate_email_domain(email, role)

    if status not in {"Activo", "Inactivo"}:
        raise HTTPException(status_code=422, detail="El estado seleccionado no es válido.")

    if role.lower() == "host master":
        raise HTTPException(status_code=403, detail="No se puede crear un Host Master desde esta ruta.")

    validate_role_and_house(role=role, house=house)

    existing_user = get_user_by_username(username)
    if existing_user is not None:
        raise HTTPException(status_code=409, detail="El nombre de usuario ya está registrado.")

    try:
        user_id = create_user(
            rut=rut, name=name, lastname=lastname, username=username,
            email=email, password=data.password, role=role, house=house, status=status
        )
    except sqlite3.IntegrityError:
        raise HTTPException(status_code=409, detail="No se pudo crear el usuario porque algunos datos (RUT, usuario o correo) ya existen.")
    except Exception:
        raise HTTPException(status_code=500, detail="No se pudo crear el usuario.")

    created_user = get_user_by_id(user_id)
    return {
        "success": True,
        "message": "Usuario creado correctamente.",
        "tipo": "usuario",
        "user": created_user
    }


@router.put("/{user_id}")
def edit_user(user_id: int, data: UpdateUserData, current_user=Depends(require_permission("usuarios", "editar"))):
    rut = data.rut.strip()
    name = data.name.strip()
    lastname = data.lastname.strip()
    username = data.username.strip()
    email = data.email.strip().lower()
    role = data.role.strip()
    house = data.house.strip() if data.house else None

    if not rut or not name or not lastname or not username or not email or not role:
        raise HTTPException(status_code=422, detail="Todos los campos obligatorios deben completarse.")

    if "@" not in email:
        raise HTTPException(status_code=422, detail="El correo electrónico no es válido.")

    validate_email_domain(email, role)

    current_target = get_user_by_id(user_id)
    if current_target is None:
        raise HTTPException(status_code=404, detail="El usuario que deseas actualizar no existe.")

    if not can_access_user(current_user=current_user, target_user=current_target):
        raise HTTPException(status_code=403, detail="No tienes permiso para modificar este usuario.")

    if is_host_master(current_target):
        if not is_host_master(current_user):
            raise HTTPException(status_code=403, detail="No tienes permiso para modificar la cuenta Host Master.")
        if current_target["id"] != current_user["id"]:
            raise HTTPException(status_code=403, detail="El Host Master solamente puede modificar su propia cuenta.")
        if role.lower() != "host master":
            raise HTTPException(status_code=403, detail="La cuenta Host Master no puede cambiar su rol.")

    if role.lower() == "host master" and not is_host_master(current_target):
        raise HTTPException(status_code=403, detail="No se puede asignar el rol Host Master a otro usuario.")

    validate_role_and_house(role=role, house=house)

    existing_user = get_user_by_username(username)
    if existing_user is not None and existing_user["id"] != user_id:
        raise HTTPException(status_code=409, detail="Ese nombre de usuario ya está siendo utilizado.")

    try:
        updated = update_user(
            user_id=user_id, rut=rut, name=name, lastname=lastname, username=username,
            email=email, role=role, house=house, status=data.status, password=data.password
        )
    except sqlite3.IntegrityError:
        raise HTTPException(status_code=409, detail="No se pudo actualizar el usuario porque algunos datos (RUT, usuario o correo) ya existen.")
    except Exception:
        raise HTTPException(status_code=500, detail="No se pudo actualizar el usuario.")

    if not updated:
        raise HTTPException(status_code=400, detail="No se realizaron cambios en el usuario.")

    return {"success": True, "message": "Usuario actualizado correctamente."}


@router.delete("/{user_id}")
def remove_user(user_id: int, current_user=Depends(require_permission("usuarios", "eliminar"))):
    user = get_user_by_id(user_id)
    if user is None:
        raise HTTPException(status_code=404, detail="El usuario que deseas eliminar no existe.")

    if not can_access_user(current_user=current_user, target_user=user):
        raise HTTPException(status_code=403, detail="No tienes permiso para eliminar este usuario.")

    if is_host_master(user):
        raise HTTPException(status_code=403, detail="No se permite eliminar la cuenta Host Master.")

    if user["id"] == current_user["id"]:
        raise HTTPException(status_code=403, detail="No puedes eliminar tu propia cuenta desde esta ruta.")

    try:
        deleted = delete_user(user_id)
    except sqlite3.IntegrityError:
        raise HTTPException(status_code=409, detail="No se puede eliminar el usuario porque tiene registros relacionados.")
    except Exception:
        raise HTTPException(status_code=500, detail="No se pudo eliminar el usuario.")

    if not deleted:
        raise HTTPException(status_code=400, detail="No se pudo completar la eliminación.")

    return {
        "success": True,
        "message": "Usuario eliminado correctamente.",
        "user": {
            "id": user["id"], "rut": user["rut"], "name": user["name"], "lastname": user["lastname"],
            "username": user["username"], "email": user["email"]
        }
    }