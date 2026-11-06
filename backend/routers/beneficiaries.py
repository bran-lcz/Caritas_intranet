# ============================================================
# CÁRITAS 2.0 - ROUTER DE ATENCIÓN SOCIAL (BENEFICIARIOS E HISTORIAL)
# ============================================================
import sqlite3
from typing import Literal
from fastapi import APIRouter, Depends, HTTPException, status
from pydantic import BaseModel, Field

from table_data import beneficiaries as beneficiaries_db
from security.permissions import (
    require_permission,
    can_access_house,
    can_access_record,
)

router = APIRouter(
    prefix="/api/beneficiarios",
    tags=["Atención Social - Beneficiarios"],
)

# ============================================================
# CONSTANTES DE VALIDACIÓN
# ============================================================
ALLOWED_HOUSES = {
    "Administración central",
    "Casa Cáritas",
    "Casa Esperanza",
    "Hogar San José",
    "Parroquia"
}

ALLOWED_STATUSES = {
    "Activo",
    "Inactivo",
}

ALLOWED_PRIORITIES = {
    "Baja",
    "Normal",
    "Alta",
    "Urgente",
}


# ============================================================
# MODELOS PYDANTIC
# ============================================================
class AttentionItemCreate(BaseModel):
    location_type: Literal["Sede", "Parroquia"]
    site_name: str | None = Field(default=None, max_length=150)
    parish_name: str | None = Field(default=None, max_length=150)
    address: str | None = Field(default=None, max_length=250)
    request: str = Field(default="Solicitud de asistencia social", max_length=1000)
    reason: str = Field(min_length=1, max_length=1000)
    attention_date: str | None = Field(default=None, max_length=19)


class BeneficiaryCreate(BaseModel):
    rut: str = Field(min_length=1, max_length=20)
    name: str = Field(min_length=1, max_length=100)
    lastname: str = Field(min_length=1, max_length=100)
    phone: str | None = Field(default=None, max_length=30)
    address: str | None = Field(default=None, max_length=250)
    commune: str | None = Field(default=None, max_length=100)
    house: Literal[
        "Administración central",
        "Casa Cáritas",
        "Casa Esperanza",
        "Hogar San José",
        "Parroquia"
    ]
    social_situation: str = Field(min_length=1, max_length=500)
    program: str | None = Field(default=None, max_length=150)
    status: Literal["Activo", "Inactivo"] = "Activo"
    priority: Literal["Baja", "Normal", "Alta", "Urgente"] = "Normal"
    observations: str | None = Field(default=None, max_length=2000)
    attentions: list[AttentionItemCreate] = Field(default_factory=list)


class BeneficiaryUpdate(BeneficiaryCreate):
    pass


# ============================================================
# VALIDACIONES Y HELPERS
# ============================================================
def exigir_acceso_beneficiario(user: dict, beneficiary: dict) -> None:
    """Comprueba que el usuario pueda acceder a la sede del registro."""
    if not can_access_record(user, beneficiary):
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="No tienes acceso a este beneficiario.",
        )


def normalizar_datos(data: dict) -> dict:
    data["rut"] = data["rut"].strip()
    data["name"] = data["name"].strip()
    data["lastname"] = data["lastname"].strip()
    data["social_situation"] = data["social_situation"].strip()

    if not data["rut"]:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="El RUT o DNI es obligatorio.",
        )

    if not data["name"] or not data["lastname"]:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="El nombre y el apellido son obligatorios.",
        )

    if not data["social_situation"]:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="La situación social es obligatoria.",
        )

    if data["house"] not in ALLOWED_HOUSES:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="La sede seleccionada no es válida.",
        )

    return data


# ============================================================
# READ — LISTAR BENEFICIARIOS
# ============================================================
@router.get("")
def list_beneficiaries(
    user: dict = Depends(
        require_permission("atencion_social", "ver")
    ),
):
    try:
        beneficiaries = beneficiaries_db.get_all_beneficiaries()
        # Filtrar registros según las restricciones de sede del usuario
        return [
            beneficiary
            for beneficiary in beneficiaries
            if can_access_record(user, beneficiary)
        ]
    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="No se pudo consultar la lista de beneficiarios.",
        )


# ============================================================
# READ — OBTENER BENEFICIARIO POR ID
# ============================================================
@router.get("/{beneficiary_id}")
def get_beneficiary(
    beneficiary_id: int,
    user: dict = Depends(
        require_permission("atencion_social", "ver")
    ),
):
    beneficiary = beneficiaries_db.get_beneficiary_by_id(beneficiary_id)

    if beneficiary is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    exigir_acceso_beneficiario(user, beneficiary)
    return beneficiary


# ============================================================
# CREATE — REGISTRAR BENEFICIARIO E HISTORIAL INICIAL
# ============================================================
@router.post("", status_code=status.HTTP_201_CREATED)
def create_beneficiary(
    data: BeneficiaryCreate,
    user: dict = Depends(
        require_permission("atencion_social", "crear")
    ),
):
    values = normalizar_datos(data.model_dump())

    if not can_access_house(user, values["house"]):
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="No puedes registrar beneficiarios en esa sede.",
        )

    try:
        created = beneficiaries_db.create_beneficiary(
            values, responsible_user_id=user["id"]
        )
        return {
            "success": True,
            "message": "El beneficiario se registró correctamente.",
            "beneficiary": created,
        }

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail="No se pudo registrar el beneficiario.",
        )
    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al registrar el beneficiario.",
        )


# ============================================================
# UPDATE — ACTUALIZAR BENEFICIARIO
# ============================================================
@router.put("/{beneficiary_id}")
def update_beneficiary(
    beneficiary_id: int,
    data: BeneficiaryUpdate,
    user: dict = Depends(
        require_permission("atencion_social", "editar")
    ),
):
    existing = beneficiaries_db.get_beneficiary_by_id(beneficiary_id)

    if existing is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    exigir_acceso_beneficiario(user, existing)

    values = normalizar_datos(data.model_dump())

    if not can_access_house(user, values["house"]):
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="No puedes asignar el beneficiario a esa sede.",
        )

    try:
        updated = beneficiaries_db.update_beneficiary(
            beneficiary_id,
            values,
        )

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail="No se pudo actualizar el beneficiario.",
        )
    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al actualizar el beneficiario.",
        )

    if updated is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    return updated


# ============================================================
# DELETE — ELIMINAR BENEFICIARIO
# ============================================================
@router.delete("/{beneficiary_id}")
def delete_beneficiary(
    beneficiary_id: int,
    user: dict = Depends(
        require_permission("atencion_social", "eliminar")
    ),
):
    beneficiary = beneficiaries_db.get_beneficiary_by_id(beneficiary_id)

    if beneficiary is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    exigir_acceso_beneficiario(user, beneficiary)

    try:
        deleted = beneficiaries_db.delete_beneficiary(beneficiary_id)

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail=(
                "El beneficiario tiene atenciones registradas. "
                "Desactiva su perfil en lugar de eliminarlo."
            ),
        )
    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al eliminar el beneficiario.",
        )

    if not deleted:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    return {
        "success": True,
        "message": "Beneficiario eliminado.",
    }


# ============================================================
# HISTORIAL DE ATENCIONES (SUB-RECURSO)
# ============================================================
@router.get("/{beneficiary_id}/attentions")
def list_beneficiary_attentions(
    beneficiary_id: int,
    user: dict = Depends(
        require_permission("atencion_social", "ver")
    ),
):
    beneficiary = beneficiaries_db.get_beneficiary_by_id(beneficiary_id)

    if beneficiary is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    exigir_acceso_beneficiario(user, beneficiary)
    return beneficiaries_db.get_attentions_by_beneficiary(beneficiary_id)


@router.post("/{beneficiary_id}/attentions", status_code=status.HTTP_201_CREATED)
def create_beneficiary_attention(
    beneficiary_id: int,
    data: AttentionItemCreate,
    user: dict = Depends(
        require_permission("atencion_social", "crear")
    ),
):
    beneficiary = beneficiaries_db.get_beneficiary_by_id(beneficiary_id)

    if beneficiary is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    exigir_acceso_beneficiario(user, beneficiary)

    values = data.model_dump()
    values["beneficiary_id"] = beneficiary_id
    values["responsible_user_id"] = user["id"]

    values["request"] = values["request"].strip()
    if not values["request"]:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="La solicitud es obligatoria.",
        )

    if values["location_type"] == "Sede":
        if not values.get("site_name"):
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail="Debes indicar el nombre de la sede.",
            )
        values["parish_name"] = None

    elif values["location_type"] == "Parroquia":
        if not values.get("parish_name"):
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail="Debes indicar el nombre de la parroquia.",
            )
        values["site_name"] = None

    try:
        attention = beneficiaries_db.create_beneficiary_attention(values)

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail="No se pudo registrar la atención.",
        )
    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al registrar la atención.",
        )

    if attention is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    return attention


@router.delete("/{beneficiary_id}/attentions/{attention_id}")
def delete_beneficiary_attention(
    beneficiary_id: int,
    attention_id: int,
    user: dict = Depends(
        require_permission("atencion_social", "eliminar")
    ),
):
    beneficiary = beneficiaries_db.get_beneficiary_by_id(beneficiary_id)

    if beneficiary is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Beneficiario no encontrado.",
        )

    exigir_acceso_beneficiario(user, beneficiary)

    deleted = beneficiaries_db.delete_beneficiary_attention(
        beneficiary_id,
        attention_id,
    )

    if not deleted:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Atención no encontrada.",
        )

    return {
        "success": True,
        "message": "Atención eliminada.",
    }