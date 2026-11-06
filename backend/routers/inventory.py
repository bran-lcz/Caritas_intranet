# ============================================================
# CÁRITAS 2.0 - ROUTER DE INVENTARIO
# ============================================================

import sqlite3
from typing import Literal

from fastapi import APIRouter, Depends, HTTPException, Query, status
from pydantic import BaseModel, Field

from table_data import inventory as inventory_db
from table_data import beneficiaries as beneficiaries_db

from security.permissions import (
    require_permission,
    can_access_house,
)


router = APIRouter(
    prefix="/api/inventario",
    tags=["Inventario"],
)


# ============================================================
# CONSTANTES DE VALIDACIÓN
# ============================================================

ALLOWED_HOUSES = {
    "Administración central",
    "Casa Cáritas",
    "Casa Esperanza",
    "Hogar San José",
}

ALLOWED_MOVEMENT_TYPES = {
    "entrada",
    "salida",
}

ALLOWED_CATEGORIES = {
    "Alimentario",
    "Medicinal",
    "Artículos de primera necesidad",
    "Limpieza",
    "Otros",
}


# ============================================================
# MODELOS PYDANTIC
# ============================================================

class InventoryMovementItemCreate(BaseModel):
    movement_type: Literal["entrada", "salida"]
    quantity: int = Field(gt=0)
    beneficiary_id: int | None = Field(default=None, gt=0)
    movement_date: str | None = Field(default=None, max_length=19)
    observations: str | None = Field(default=None, max_length=2000)


class ProductCreate(BaseModel):
    name: str = Field(min_length=1, max_length=150)
    category: str = Field(min_length=1, max_length=100)

    house: Literal[
        "Administración central",
        "Casa Cáritas",
        "Casa Esperanza",
        "Hogar San José",
    ]

    stock: int = Field(default=0, ge=0)
    expiration_date: str | None = Field(default=None, max_length=10)
    observations: str | None = Field(default=None, max_length=2000)
    movements: list[InventoryMovementItemCreate] = Field(default_factory=list)


class ProductUpdate(BaseModel):
    name: str = Field(min_length=1, max_length=150)
    category: str = Field(min_length=1, max_length=100)
    house: Literal[
        "Administración central",
        "Casa Cáritas",
        "Casa Esperanza",
        "Hogar San José",
    ]
    stock: int = Field(default=0, ge=0)
    expiration_date: str | None = Field(default=None, max_length=10)
    observations: str | None = Field(default=None, max_length=2000)
    movements: list[InventoryMovementItemCreate] = Field(default_factory=list)


class InventoryMovementCreate(BaseModel):
    product_id: int = Field(gt=0)
    movement_type: Literal["entrada", "salida"]
    quantity: int = Field(gt=0)
    beneficiary_id: int | None = Field(default=None, gt=0)
    movement_date: str | None = Field(default=None, max_length=19)
    observations: str | None = Field(default=None, max_length=2000)


# ============================================================
# VALIDACIONES Y HELPERS
# ============================================================

def exigir_acceso_sede(user: dict, house: str) -> None:
    """Comprueba que el usuario pueda acceder a la sede indicada."""

    if house not in ALLOWED_HOUSES:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="La sede seleccionada no es válida.",
        )

    if not can_access_house(user, house):
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="No tienes acceso al inventario de esa sede.",
        )


def normalizar_producto(data: dict) -> dict:
    data["name"] = data["name"].strip()
    data["category"] = data["category"].strip()

    if not data["name"]:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="El nombre del producto es obligatorio.",
        )

    if data["category"] not in ALLOWED_CATEGORIES:
        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="La categoría seleccionada no es válida.",
        )

    if data.get("observations") is not None:
        data["observations"] = data["observations"].strip() or None

    if data.get("expiration_date") is not None:
        data["expiration_date"] = data["expiration_date"].strip() or None

    return data


# ============================================================
# READ — LISTAR PRODUCTOS DE UNA SEDE
# ============================================================

@router.get("/productos")
def list_products(
    house: str | None = Query(default=None),
    user: dict = Depends(
        require_permission("inventario", "ver")
    ),
):
    es_host_master = user.get("role") == "Host Master"

    if house:
        exigir_acceso_sede(user, house)
        target_house = house
    elif es_host_master:
        target_house = None  # Si es Host Master y no manda sede, traemos todo
    else:
        target_house = user.get("house")
        if not target_house or target_house not in ALLOWED_HOUSES:
            target_house = "Administración central"
        exigir_acceso_sede(user, target_house)

    try:
        return inventory_db.get_all_products(target_house)

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="No se pudo consultar el inventario.",
        )


# ============================================================
# READ — OBTENER PRODUCTO POR ID
# ============================================================

@router.get("/productos/{product_id}")
def get_product(
    product_id: int,
    user: dict = Depends(
        require_permission("inventario", "ver")
    ),
):
    accessible_products = []

    for house in ALLOWED_HOUSES:
        if can_access_house(user, house):
            product = inventory_db.get_product_by_id(product_id, house)

            if product is not None:
                accessible_products.append(product)

    if not accessible_products:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado.",
        )

    return accessible_products[0]


# ============================================================
# CREATE — REGISTRAR PRODUCTO Y MOVIMIENTOS SIMULTÁNEOS
# ============================================================

@router.post(
    "/productos",
    status_code=status.HTTP_201_CREATED,
)
def create_product(
    data: ProductCreate,
    user: dict = Depends(
        require_permission("inventario", "crear")
    ),
):
    values = normalizar_producto(data.model_dump())

    exigir_acceso_sede(user, values["house"])

    # Validar beneficiarios de los movimientos simultáneos si existen
    movements = values.get("movements", [])
    for mov in movements:
        ben_id = mov.get("beneficiary_id")
        if ben_id is not None:
            beneficiary = beneficiaries_db.get_beneficiary_by_id(ben_id)
            if beneficiary is None:
                raise HTTPException(
                    status_code=status.HTTP_404_NOT_FOUND,
                    detail=f"Beneficiario con ID {ben_id} no encontrado.",
                )

    # Inyectar usuario responsable general
    values["responsible_user_id"] = user["id"]

    try:
        product = inventory_db.create_product(values)

        return {
            "success": True,
            "message": "El producto y sus movimientos se registraron correctamente.",
            "product": product,
        }

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail="No se pudo registrar el producto.",
        )

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al registrar el producto.",
        )


# ============================================================
# UPDATE — ACTUALIZAR PRODUCTO
# ============================================================

@router.put("/productos/{product_id}")
def update_product(
    product_id: int,
    data: ProductUpdate,
    user: dict = Depends(
        require_permission("inventario", "editar")
    ),
):
    existing = None

    for house in ALLOWED_HOUSES:
        if can_access_house(user, house):
            existing = inventory_db.get_product_by_id(product_id, house)

            if existing is not None:
                break

    if existing is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado.",
        )

    values = normalizar_producto(data.model_dump())

    try:
        updated = inventory_db.update_product(
            product_id,
            existing["house"],
            values,
        )

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail="No se pudo actualizar el producto.",
        )

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al actualizar el producto.",
        )

    if updated is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado.",
        )

    return {
        "success": True,
        "message": "El producto se actualizó correctamente.",
        "product": updated,
    }


# ============================================================
# DELETE — ELIMINAR PRODUCTO
# ============================================================

@router.delete("/productos/{product_id}")
def delete_product(
    product_id: int,
    user: dict = Depends(
        require_permission("inventario", "eliminar")
    ),
):
    existing = None

    for house in ALLOWED_HOUSES:
        if can_access_house(user, house):
            existing = inventory_db.get_product_by_id(product_id, house)

            if existing is not None:
                break

    if existing is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado.",
        )

    try:
        deleted = inventory_db.delete_product(
            product_id,
            existing["house"],
        )

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al eliminar el producto y su historial.",
        )

    if not deleted:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado.",
        )

    return {
        "success": True,
        "message": "El producto y su historial fueron eliminados definitivamente.",
    }


# ============================================================
# READ — LISTAR MOVIMIENTOS DE UNA SEDE
# ============================================================

@router.get("/movimientos")
def list_inventory_movements(
    house: str = Query(...),
    limit: int = Query(default=100, ge=1, le=500),
    offset: int = Query(default=0, ge=0),
    user: dict = Depends(
        require_permission("inventario", "ver")
    ),
):
    exigir_acceso_sede(user, house)

    try:
        return inventory_db.get_all_movements(
            house=house,
            limit=limit,
            offset=offset,
        )

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="No se pudo consultar el historial de inventario.",
        )


# ============================================================
# READ — HISTORIAL DE UN PRODUCTO
# ============================================================

@router.get("/productos/{product_id}/movimientos")
def list_product_movements(
    product_id: int,
    user: dict = Depends(
        require_permission("inventario", "ver")
    ),
):
    product = None

    for house in ALLOWED_HOUSES:
        if can_access_house(user, house):
            product = inventory_db.get_product_by_id(product_id, house)

            if product is not None:
                break

    if product is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado.",
        )

    try:
        return inventory_db.get_movements_by_product(
            product_id,
            product["house"],
        )

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="No se pudo consultar el historial del producto.",
        )


# ============================================================
# CREATE — REGISTRAR ENTRADA O SALIDA INDEPENDIENTE
# ============================================================

@router.post(
    "/movimientos",
    status_code=status.HTTP_201_CREATED,
)
def create_inventory_movement(
    data: InventoryMovementCreate,
    user: dict = Depends(
        require_permission("inventario", "crear")
    ),
):
    product = None

    for house in ALLOWED_HOUSES:
        if can_access_house(user, house):
            product = inventory_db.get_product_by_id(
                data.product_id,
                house,
            )

            if product is not None:
                break

    if product is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado en tus sedes autorizadas.",
        )

    if data.beneficiary_id is not None:
        beneficiary = beneficiaries_db.get_beneficiary_by_id(
            data.beneficiary_id
        )

        if beneficiary is None:
            raise HTTPException(
                status_code=status.HTTP_404_NOT_FOUND,
                detail="Beneficiario no encontrado.",
            )

        if beneficiary["house"] != product["house"]:
            raise HTTPException(
                status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
                detail=(
                    "El beneficiario pertenece a otra sede. "
                    "No puedes registrar esta salida."
                ),
            )

    values = data.model_dump()

    values["house"] = product["house"]
    values["responsible_user_id"] = user["id"]

    try:
        movement = inventory_db.create_inventory_movement(values)

    except ValueError as error:
        if str(error) == "STOCK_INSUFICIENTE":
            raise HTTPException(
                status_code=status.HTTP_409_CONFLICT,
                detail="No hay stock suficiente para registrar esta salida.",
            )

        raise HTTPException(
            status_code=status.HTTP_422_UNPROCESSABLE_ENTITY,
            detail="El tipo de movimiento no es válido.",
        )

    except sqlite3.IntegrityError:
        raise HTTPException(
            status_code=status.HTTP_409_CONFLICT,
            detail="No se pudo registrar el movimiento.",
        )

    except Exception:
        raise HTTPException(
            status_code=status.HTTP_500_INTERNAL_SERVER_ERROR,
            detail="Error interno al registrar el movimiento.",
        )

    if movement is None:
        raise HTTPException(
            status_code=status.HTTP_404_NOT_FOUND,
            detail="Producto no encontrado en la sede autorizada.",
        )

    return {
        "success": True,
        "message": "El movimiento se registró correctamente.",
        "movement": movement,
    }