# ============================================================
# CÁRITAS 2.0 - ROUTER DE CATASTRO TÉCNICO
# ============================================================
import sqlite3
from typing import Literal

from fastapi import APIRouter, Depends, HTTPException
from pydantic import BaseModel, Field
from table_data import cadastre

from security.dependencies import get_current_user
from security.permissions import require_permission

router = APIRouter(
    prefix="/api/catastro",
    tags=["Catastro Técnico"],
)

# ============================================================
# MODELOS PYDANTIC
# ============================================================
class ComputerData(BaseModel):
    technical_id: str = Field(min_length=1, max_length=100)
    category: str = Field(min_length=1, max_length=100)
    brand_model: str = Field(min_length=1, max_length=150)
    serial_number: str = Field(min_length=1, max_length=150)
    house: str = Field(min_length=1, max_length=100)
    processor: str = Field(min_length=1, max_length=150)
    ram: str = Field(min_length=1, max_length=100)
    storage: str = Field(min_length=1, max_length=100)
    operating_system: str = Field(min_length=1, max_length=150)
    location: str = Field(min_length=1, max_length=150)
    operational_status: str = Field(default="Activo", max_length=50)
    observations: str | None = Field(default=None, max_length=2000)

class PrinterData(BaseModel):
    technical_id: str = Field(min_length=1, max_length=100)
    category: str = Field(min_length=1, max_length=100)
    brand_model: str = Field(min_length=1, max_length=150)
    serial_number: str = Field(min_length=1, max_length=150)
    house: str = Field(min_length=1, max_length=100)
    printing_technology: str = Field(min_length=1, max_length=100)
    supported_formats: str = Field(min_length=1, max_length=200)
    connectivity: str = Field(min_length=1, max_length=200)
    consumables: str = Field(min_length=1, max_length=200)
    location: str = Field(min_length=1, max_length=150)
    operational_status: str = Field(default="Activo", max_length=50)
    observations: str | None = Field(default=None, max_length=2000)

class ScreenData(BaseModel):
    technical_id: str = Field(min_length=1, max_length=100)
    category: str = Field(min_length=1, max_length=100)
    brand_model: str = Field(min_length=1, max_length=150)
    serial_number: str = Field(min_length=1, max_length=150)
    house: str = Field(min_length=1, max_length=100)
    inches_resolution: str = Field(min_length=1, max_length=150)
    connectivity: str = Field(min_length=1, max_length=200)
    included_accessories: str | None = Field(default=None, max_length=500)
    installation_type: str = Field(min_length=1, max_length=100)
    location: str = Field(min_length=1, max_length=150)
    operational_status: str = Field(default="Activo", max_length=50)
    observations: str | None = Field(default=None, max_length=2000)

class PhoneData(BaseModel):
    technical_id: str = Field(min_length=1, max_length=100)
    phone_type: Literal["Fijo", "Inteligente"]
    category: str = Field(min_length=1, max_length=100)
    brand_model: str = Field(min_length=1, max_length=150)
    serial_number: str = Field(min_length=1, max_length=150)
    house: str = Field(min_length=1, max_length=100)
    phone_number: str | None = Field(default=None, max_length=30)
    imei: str | None = Field(default=None, max_length=30)
    operating_system: str | None = Field(default=None, max_length=100)
    connectivity: str = Field(min_length=1, max_length=200)
    location: str = Field(min_length=1, max_length=150)
    operational_status: str = Field(default="Activo", max_length=50)
    observations: str | None = Field(default=None, max_length=2000)

class VideoSurveillanceData(BaseModel):
    technical_id: str = Field(min_length=1, max_length=100)
    category: str = Field(min_length=1, max_length=100)
    brand_model: str = Field(min_length=1, max_length=150)
    serial_number: str = Field(min_length=1, max_length=150)
    house: str = Field(min_length=1, max_length=100)
    channels: str = Field(min_length=1, max_length=100)
    location: str = Field(min_length=1, max_length=150)
    operational_status: str = Field(default="Activo", max_length=50)
    observations: str | None = Field(default=None, max_length=2000)

class AccessoryData(BaseModel):
    technical_id: str = Field(min_length=1, max_length=100)
    category: str = Field(min_length=1, max_length=100)
    brand_model: str = Field(min_length=1, max_length=150)
    house: str = Field(min_length=1, max_length=100)
    quantity: int = Field(ge=0)
    location: str = Field(min_length=1, max_length=150)
    operational_status: str = Field(default="Activo", max_length=50)
    observations: str | None = Field(default=None, max_length=2000)

# ============================================================
# CATEGORÍAS PERMITIDAS
# ============================================================
EQUIPMENT_TYPES = {
    "computadoras": {
        "key": "computer",
        "label": "computadora",
        "model": ComputerData,
        "get_all": cadastre.get_all_computers,
        "get_one": cadastre.get_computer_by_id,
        "create": cadastre.create_computer,
        "update": cadastre.update_computer,
        "delete": cadastre.delete_computer,
    },
    "impresoras": {
        "key": "printer",
        "label": "impresora",
        "model": PrinterData,
        "get_all": cadastre.get_all_printers,
        "get_one": cadastre.get_printer_by_id,
        "create": cadastre.create_printer,
        "update": cadastre.update_printer,
        "delete": cadastre.delete_printer,
    },
    "pantallas": {
        "key": "screen",
        "label": "pantalla",
        "model": ScreenData,
        "get_all": cadastre.get_all_screens,
        "get_one": cadastre.get_screen_by_id,
        "create": cadastre.create_screen,
        "update": cadastre.update_screen,
        "delete": cadastre.delete_screen,
    },
    "telefonos": {
        "key": "phone",
        "label": "teléfono",
        "model": PhoneData,
        "get_all": cadastre.get_all_phones,
        "get_one": cadastre.get_phone_by_id,
        "create": cadastre.create_phone,
        "update": cadastre.update_phone,
        "delete": cadastre.delete_phone,
    },
    "videovigilancias": {
        "key": "video_surveillance",
        "label": "equipo de videovigilancia",
        "model": VideoSurveillanceData,
        "get_all": cadastre.get_all_video_surveillances,
        "get_one": cadastre.get_video_surveillance_by_id,
        "create": cadastre.create_video_surveillance,
        "update": cadastre.update_video_surveillance,
        "delete": cadastre.delete_video_surveillance,
    },
    "accesorios": {
        "key": "accessory",
        "label": "accesorio",
        "model": AccessoryData,
        "get_all": cadastre.get_all_accessories,
        "get_one": cadastre.get_accessory_by_id,
        "create": cadastre.create_accessory,
        "update": cadastre.update_accessory,
        "delete": cadastre.delete_accessory,
    },
}


ALLOWED_HOUSES = {
    "Administración central",
    "Casa Cáritas",
    "Casa Esperanza",
    "Hogar San José",
}

ALLOWED_STATUSES = {
    "Activo",
    "Inactivo",
    "En reparación",
    "De baja",
}


# ============================================================
# VALIDACIONES
# ============================================================

def get_equipment_config(equipment_type: str) -> dict:
    config = EQUIPMENT_TYPES.get(equipment_type)

    if config is None:
        raise HTTPException(
            status_code=404,
            detail="La categoría de Catastro Técnico no existe.",
        )

    return config

def validate_equipment_data(data: dict) -> dict:
    # Normalizar campos de texto.
    for field in data:
        if isinstance(data[field], str):
            data[field] = data[field].strip()

    # Validar campos obligatorios.
    required_fields = [
        "technical_id",
        "category",
        "brand_model",
        "house",
        "location",
        "operational_status",
    ]

    # El número de serie solo se exige en equipos que
    # realmente tienen ese campo en su modelo.
    if "serial_number" in data:
        required_fields.append("serial_number")

    for field in required_fields:
        if not data.get(field):
            raise HTTPException(
                status_code=422,
                detail=f"El campo '{field}' es obligatorio.",
            )

    # Validar sede.
    if data["house"] not in ALLOWED_HOUSES:
        raise HTTPException(
            status_code=422,
            detail="La sede seleccionada no es válida.",
        )

    # Validar estado del equipo.
    if data["operational_status"] not in ALLOWED_STATUSES:
        raise HTTPException(
            status_code=422,
            detail="El estado operativo seleccionado no es válido.",
        )

    # Los campos opcionales vacíos se convierten en NULL.
    for field in ("observations", "included_accessories"):
        if field in data and data[field] == "":
            data[field] = None

    for field in ("phone_number", "imei", "operating_system"):
        if field in data and data[field] == "":
            data[field] = None

    # Validar tipo de teléfono.
    if "phone_type" in data:
        if data["phone_type"] not in {"Fijo", "Inteligente"}:
            raise HTTPException(
                status_code=422,
                detail="El tipo de teléfono no es válido.",
            )

    # Un teléfono fijo no necesita IMEI ni sistema operativo.
    if data.get("phone_type") == "Fijo":
        data["imei"] = None
        data["operating_system"] = None

    return data


# ============================================================
# READ — CONSULTAR TODOS LOS EQUIPOS
# ============================================================
@router.get("/{equipment_type}")
def read_equipment(
    equipment_type: str,
    current_user=Depends(
        require_permission("catastro", "ver")
    ),
):
    config = get_equipment_config(equipment_type)

    # Quitamos el try-except genérico temporalmente para ver el error exacto en la terminal de FastAPI
    equipment = config["get_all"]()

    return {
        "success": True,
        "tipo": equipment_type,
        "equipment": equipment,
    }


# ============================================================
# READ — CONSULTAR EQUIPO POR ID
# ============================================================
@router.get("/{equipment_type}/{equipment_id}")
def read_equipment_by_id(
    equipment_type: str,
    equipment_id: int,
    current_user=Depends(
        require_permission("catastro", "ver")
    ),
):
    config = get_equipment_config(equipment_type)

    try:
        equipment = config["get_one"](equipment_id)

    except Exception:
        raise HTTPException(
            status_code=500,
            detail="No se pudo consultar el equipo.",
        )

    if equipment is None:
        raise HTTPException(
            status_code=404,
            detail=f"El {config['label']} no existe.",
        )

    return {
        "success": True,
        "tipo": equipment_type,
        "equipment": equipment,
    }


# ============================================================
# CREATE — REGISTRAR EQUIPO
# ============================================================
@router.post("/{equipment_type}", status_code=201)
def add_equipment(
    equipment_type: str,
    data: dict,
    current_user=Depends(
        require_permission("catastro", "crear")
    ),
):
    config = get_equipment_config(equipment_type)

    try:
        # Validar el cuerpo usando el modelo de la categoría.
        validated = config["model"].model_validate(data)
        equipment_data = validated.model_dump()

        equipment_data = validate_equipment_data(equipment_data)

        equipment_id = config["create"](equipment_data)

        created_equipment = config["get_one"](equipment_id)

        return {
            "success": True,
            "message": f"El {config['label']} se registró correctamente.",
            "tipo": equipment_type,
            "equipment": created_equipment,
        }

    except HTTPException:
        raise

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=409,
            detail=(
                "No se pudo registrar el equipo. "
                "El identificador técnico o el número de serie "
                "ya están registrados."
            ),
        )

    except Exception:
        raise HTTPException(
            status_code=500,
            detail="No se pudo registrar el equipo.",
        )


# ============================================================
# UPDATE — ACTUALIZAR EQUIPO
# ============================================================
@router.put("/{equipment_type}/{equipment_id}")
def edit_equipment(
    equipment_type: str,
    equipment_id: int,
    data: dict,
    current_user=Depends(
        require_permission("catastro", "editar")
    ),
):
    config = get_equipment_config(equipment_type)

    try:
        existing_equipment = config["get_one"](equipment_id)

        if existing_equipment is None:
            raise HTTPException(
                status_code=404,
                detail=f"El {config['label']} no existe.",
            )

        validated = config["model"].model_validate(data)
        equipment_data = validated.model_dump()

        equipment_data = validate_equipment_data(equipment_data)

        updated = config["update"](
            equipment_id,
            equipment_data,
        )

        if not updated:
            raise HTTPException(
                status_code=400,
                detail="No se pudo actualizar el equipo.",
            )

        updated_equipment = config["get_one"](equipment_id)

        return {
            "success": True,
            "message": f"El {config['label']} se actualizó correctamente.",
            "tipo": equipment_type,
            "equipment": updated_equipment,
        }

    except HTTPException:
        raise

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=409,
            detail=(
                "No se pudo actualizar el equipo. "
                "El identificador técnico o el número de serie "
                "ya están registrados."
            ),
        )

    except Exception:
        raise HTTPException(
            status_code=500,
            detail="No se pudo actualizar el equipo.",
        )


# ============================================================
# DELETE — ELIMINAR EQUIPO
# ============================================================

@router.delete("/{equipment_type}/{equipment_id}")
def remove_equipment(
    equipment_type: str,
    equipment_id: int,
    current_user=Depends(
        require_permission("catastro", "eliminar")
    ),
):
    
    
    config = get_equipment_config(equipment_type)

    try:
        equipment = config["get_one"](equipment_id)

        if equipment is None:
            raise HTTPException(
                status_code=404,
                detail=f"El {config['label']} no existe.",
            )

        deleted = config["delete"](equipment_id)

        if not deleted:
            raise HTTPException(
                status_code=400,
                detail="No se pudo completar la eliminación.",
            )

        return {
            "success": True,
            "message": f"El {config['label']} se eliminó correctamente.",
            "tipo": equipment_type,
            "equipment": {
                "id": equipment["id"],
                "technical_id": equipment["technical_id"],
                "category": equipment["category"],
                "brand_model": equipment["brand_model"],
            },
        }

    except HTTPException:
        raise

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=409,
            detail="No se puede eliminar el equipo porque tiene registros relacionados.",
        )

    except Exception:
        raise HTTPException(
            status_code=500,
            detail="No se pudo eliminar el equipo.",
        )
