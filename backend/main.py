# ============================================================
# CÁRITAS 2.0 - API PRINCIPAL
# ============================================================
import sqlite3
from fastapi import FastAPI, HTTPException
from fastapi.staticfiles import StaticFiles
from pydantic import BaseModel, Field
from database.models import *
from database.auth import verify_password
from table_data.users import get_user_by_username, create_user

from security.tokens import create_access_token
from security.config import settings

# Importamos nuestro router de usuarios recién creado
from routers import auth, users, cadastre, beneficiaries, inventory, finance, training, dashboard, explorer

app = FastAPI(
    title="Cáritas 2.0 API",
    version="1.0.0"
)

# ============================================================
# ARCHIVOS ESTÁTICOS (EXPOSICIÓN DE UPLOADS)
# ============================================================
app.mount("/uploads", StaticFiles(directory="uploads"), name="uploads")

# ============================================================
# INICIO DE LA APLICACIÓN
# ============================================================

@app.on_event("startup")
def startup():
    create_tables_users()
    create_tables_cadastre()
    create_tables_beneficiaries()
    create_tables_inventory()
    create_tables_finance()
    create_tables_training()
    # Ejecutamos la función automática aquí mismito
    create_default_host_master()


# ============================================================
# ESTADO DE LA API
# ============================================================

@app.get("/")
def home():
    return {
        "success": True,
        "message": "Cáritas 2.0 API funcionando"
    }


# ============================================================
# MODELO - LOGIN
# ============================================================

class LoginData(BaseModel):
    username: str
    password: str


# ============================================================
# MODELO - REGISTRO PÚBLICO
# ============================================================

class RegisterPublicData(BaseModel):
    name: str = Field(min_length=1, max_length=100)
    lastname: str = Field(min_length=1, max_length=100)
    username: str = Field(min_length=3, max_length=50)
    email: str = Field(min_length=5, max_length=254)
    password: str = Field(min_length=6, max_length=128)
    role: str = Field(min_length=1, max_length=100)
    house: str | None = Field(default=None, max_length=100)


# ============================================================
# LOGIN
# ============================================================

@app.post("/api/login")
def login(data: LoginData):
    user = get_user_by_username(data.username.strip())

    if user is None:
        return {
            "success": False,
            "message": "Usuario o contraseña incorrectos."
        }

    if user["status"] != "Activo":
        return {
            "success": False,
            "message": "La cuenta no está activa."
        }

    if not verify_password(data.password, user["password_hash"]):
        return {
            "success": False,
            "message": "Usuario o contraseña incorrectos."
        }

    access_token = create_access_token(
        user_id=user["id"],
        username=user["username"]
    )

    return {
        "success": True,
        "access_token": access_token,
        "token_type": "bearer",
        "expires_in_minutes": settings.access_token_expire_minutes,
        "user": {
            "id": user["id"],
            "name": user["name"],
            "lastname": user["lastname"],
            "username": user["username"],
            "email": user["email"],
            "role": user["role"],
            "house": user["house"]
        }
    }


# ============================================================
# REGISTRO PÚBLICO
# ============================================================

@app.post("/api/register", status_code=201)
def register(data: RegisterPublicData):
    name = data.name.strip()
    lastname = data.lastname.strip()
    username = data.username.strip()
    email = data.email.strip().lower()
    role = data.role.strip()
    house = data.house.strip() if data.house else None

    if not name or not lastname or not username or not email:
        raise HTTPException(status_code=422, detail="Todos los campos obligatorios deben completarse.")

    if "@" not in email:
        raise HTTPException(status_code=422, detail="El correo electrónico no es válido.")

    if role.lower() == "host master":
        raise HTTPException(status_code=403, detail="El rol solicitado no está disponible para el registro público.")

    if role not in users.ALLOWED_ROLES:
        raise HTTPException(status_code=422, detail="El rol seleccionado no es válido.")

    if house is not None and house not in users.ALLOWED_HOUSES:
        raise HTTPException(status_code=422, detail="La sede seleccionada no es válida.")

    if house is not None:
        allowed_roles = users.ROLE_HOUSE_RULES.get(house, set())
        if role not in allowed_roles:
            raise HTTPException(status_code=422, detail="El rol seleccionado no corresponde a la sede indicada.")

    existing_username = get_user_by_username(username)
    if existing_username is not None:
        raise HTTPException(status_code=409, detail="El nombre de usuario ya está registrado.")

    try:
        user_id = create_user(
            name=name,
            lastname=lastname,
            username=username,
            email=email,
            password=data.password,
            role=role,
            house=house
        )
    except sqlite3.IntegrityError:
        raise HTTPException(status_code=409, detail="No se pudo registrar el usuario porque algunos datos ya existen.")
    except Exception:
        raise HTTPException(status_code=500, detail="No se pudo completar el registro.")

    return {
        "success": True,
        "message": "Usuario registrado correctamente.",
        "user_id": user_id,
        "status": "Activo"
    }

# ============================================================
# CREACIÓN AUTOMÁTICA DEL HOST MASTER EN EL ARRANQUE
# ============================================================

def create_default_host_master():
    """Verifica y crea el usuario Host Master por defecto si no existe."""
    try:
        existing = get_user_by_username("admin")
        if not existing:
            create_user(
                rut="12345678-9",
                name="Administrador",
                lastname="Host",
                username="admin",
                email="coriab42@gmail.com",
                password="123456",
                role="Host Master",
                house="Administración central"
            )
            print("¡Usuario Host Master creado automáticamente en el arranque!")
    except Exception as e:
        print(f"Aviso en la creación del Host Master: {e}")

# ============================================================
# REGISTRO DE ROUTERS
# ============================================================

app.include_router(auth.router)
app.include_router(users.router)
app.include_router(cadastre.router)
app.include_router(beneficiaries.router)
app.include_router(inventory.router)
app.include_router(finance.router)
app.include_router(training.router)
app.include_router(dashboard.router)
app.include_router(explorer.router)
