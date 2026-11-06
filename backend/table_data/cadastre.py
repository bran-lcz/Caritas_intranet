from datetime import datetime
from zoneinfo import ZoneInfo

from database.database import get_connection


# ============================================================
# CONFIGURACIÓN DE TABLAS Y CAMPOS PERMITIDOS
# ============================================================
# Los nombres de tablas y columnas se definen internamente.
# Nunca deben recibirse directamente desde una petición HTTP.

CADASTRE_TABLES = {
    "computer": {
        "table": "computers",
        "fields": (
            "technical_id",
            "category",
            "brand_model",
            "serial_number",
            "house",
            "processor",
            "ram",
            "storage",
            "operating_system",
            "location",
            "operational_status",
            "observations",
        ),
    },
    "printer": {
        "table": "printers",
        "fields": (
            "technical_id",
            "category",
            "brand_model",
            "serial_number",
            "house",
            "printing_technology",
            "supported_formats",
            "connectivity",
            "consumables",
            "location",
            "operational_status",
            "observations",
        ),
    },
    "screen": {
        "table": "screens",
        "fields": (
            "technical_id",
            "category",
            "brand_model",
            "serial_number",
            "house",
            "inches_resolution",
            "connectivity",
            "included_accessories",
            "installation_type",
            "location",
            "operational_status",
            "observations",
        ),
    },
    "phone": {
        "table": "phones",
        "fields": (
            "technical_id",
            "phone_type",
            "category",
            "brand_model",
            "serial_number",
            "house",
            "phone_number",
            "imei",
            "operating_system",
            "connectivity",
            "location",
            "operational_status",
            "observations",
        ),
    },
    "video_surveillance": {
        "table": "video_surveillances",
        "fields": (
            "technical_id",
            "category",
            "brand_model",
            "serial_number",
            "house",
            "channels",
            "location",
            "operational_status",
            "observations",
        ),
    },
    "accessory": {
        "table": "accessories",
        "fields": (
            "technical_id",
            "category",
            "brand_model",
            "house",
            "quantity",
            "location",
            "operational_status",
            "observations",
        ),
    },
}


# ============================================================
# FUNCIONES INTERNAS REUTILIZABLES
# ============================================================
def _get_config(equipment_type: str) -> dict:
    """Obtiene la configuración de una categoría permitida."""

    config = CADASTRE_TABLES.get(equipment_type)

    if config is None:
        raise ValueError(
            f"Categoría de equipo no válida: {equipment_type}"
        )

    return config


def _filter_fields(equipment_type: str, data: dict) -> dict:
    """Conserva únicamente los campos permitidos."""

    config = _get_config(equipment_type)

    return {
        field: data[field]
        for field in config["fields"]
        if field in data
    }


def _get_row_as_dict(row):
    """Convierte una fila de base de datos en diccionario."""

    if row is None:
        return None
    return dict(row)

# ============================================================
# CREATE — CREAR EQUIPO
# ============================================================
def _create_equipment(equipment_type: str, data: dict) -> int:
    config = _get_config(equipment_type)
    fields = _filter_fields(equipment_type, data)

    if not fields:
        raise ValueError("No se recibieron campos para registrar.")

    # Generar la fecha actual de Chile para ESTE registro.
    created_at = datetime.now(
        ZoneInfo("America/Santiago")
    ).strftime("%Y-%m-%d %H:%M:%S")

    fields["created_at"] = created_at

    columns = ", ".join(fields.keys())
    placeholders = ", ".join("%s" for _ in fields)

    sql = f"""
        INSERT INTO {config['table']} ({columns})
        VALUES ({placeholders})
        RETURNING id
    """

    connection = get_connection()

    try:
        cursor = connection.execute(sql, tuple(fields.values()))
        row_inserted = cursor.fetchone()
        connection.commit()

        return row_inserted["id"] if isinstance(row_inserted, dict) else row_inserted[0]

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()

# ============================================================
# READ — CONSULTAR TODOS LOS EQUIPOS
# ============================================================
def _get_all_equipment(equipment_type: str) -> list[dict]:
    config = _get_config(equipment_type)
    connection = get_connection()

    try:
        rows = connection.execute(
            f"""
            SELECT *
            FROM {config['table']}
            ORDER BY technical_id ASC
            """
        ).fetchall()

        return [dict(row) for row in rows]

    finally:
        connection.close()


# ============================================================
# READ — CONSULTAR EQUIPO POR ID
# ============================================================
def _get_equipment_by_id(equipment_type: str, equipment_id: int) -> dict | None:
    config = _get_config(equipment_type)
    connection = get_connection()

    try:
        row = connection.execute(
            f"""
            SELECT *
            FROM {config['table']}
            WHERE id = %s
            LIMIT 1
            """,
            (equipment_id,),
        ).fetchone()
        return _get_row_as_dict(row)

    finally:
        connection.close()

# ============================================================
# UPDATE — ACTUALIZAR EQUIPO
# ============================================================
def _update_equipment(equipment_type: str, equipment_id: int, data: dict) -> bool:
    config = _get_config(equipment_type)
    fields = _filter_fields(equipment_type, data)

    if not fields:
        raise ValueError("No se recibieron campos para actualizar.")

    assignments = ", ".join(
        f"{field} = %s" for field in fields
    )

    values = list(fields.values())
    values.append(equipment_id)

    connection = get_connection()

    try:
        cursor = connection.execute(
            f"""
            UPDATE {config['table']}
            SET {assignments}
            WHERE id = %s
            """,
            tuple(values),
        )
        connection.commit()
        return cursor.rowcount > 0

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()

# ============================================================
# DELETE — ELIMINAR EQUIPO
# ============================================================
def _delete_equipment(equipment_type: str, equipment_id: int) -> bool:
    config = _get_config(equipment_type)
    connection = get_connection()
    try:
        cursor = connection.execute(
            f"""
            DELETE FROM {config['table']}
            WHERE id = %s
            """,
            (equipment_id,),
        )
        connection.commit()
        return cursor.rowcount > 0
     
    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()

# ============================================================
# COMPUTADORAS
# ============================================================
def create_computer(data: dict) -> int:
    return _create_equipment("computer", data)


def get_all_computers() -> list[dict]:
    return _get_all_equipment("computer")


def get_computer_by_id(computer_id: int) -> dict | None:
    return _get_equipment_by_id("computer", computer_id)


def update_computer(computer_id: int, data: dict) -> bool:
    return _update_equipment("computer", computer_id, data)


def delete_computer(computer_id: int) -> bool:
    return _delete_equipment("computer", computer_id)


# ============================================================
# IMPRESORAS
# ============================================================
def create_printer(data: dict) -> int:
    return _create_equipment("printer", data)


def get_all_printers() -> list[dict]:
    return _get_all_equipment("printer")


def get_printer_by_id(printer_id: int) -> dict | None:
    return _get_equipment_by_id("printer", printer_id)


def update_printer(printer_id: int, data: dict) -> bool:
    return _update_equipment("printer", printer_id, data)


def delete_printer(printer_id: int) -> bool:
    return _delete_equipment("printer", printer_id)


# ============================================================
# PANTALLAS
# ============================================================
def create_screen(data: dict) -> int:
    return _create_equipment("screen", data)


def get_all_screens() -> list[dict]:
    return _get_all_equipment("screen")


def get_screen_by_id(screen_id: int) -> dict | None:
    return _get_equipment_by_id("screen", screen_id)


def update_screen(screen_id: int, data: dict) -> bool:
    return _update_equipment("screen", screen_id, data)


def delete_screen(screen_id: int) -> bool:
    return _delete_equipment("screen", screen_id)


# ============================================================
# TELÉFONOS
# ============================================================
def create_phone(data: dict) -> int:
    return _create_equipment("phone", data)


def get_all_phones() -> list[dict]:
    return _get_all_equipment("phone")


def get_phone_by_id(phone_id: int) -> dict | None:
    return _get_equipment_by_id("phone", phone_id)


def update_phone(phone_id: int, data: dict) -> bool:
    return _update_equipment("phone", phone_id, data)


def delete_phone(phone_id: int) -> bool:
    return _delete_equipment("phone", phone_id)


# ============================================================
# VIDEOVIGILANCIA
# ============================================================
def create_video_surveillance(data: dict) -> int:
    return _create_equipment("video_surveillance", data)


def get_all_video_surveillances() -> list[dict]:
    return _get_all_equipment("video_surveillance")


def get_video_surveillance_by_id(
    equipment_id: int,
) -> dict | None:
    return _get_equipment_by_id(
        "video_surveillance",
        equipment_id,
    )

def update_video_surveillance(
    equipment_id: int,
    data: dict,
) -> bool:
    return _update_equipment(
        "video_surveillance",
        equipment_id,
        data,
    )


def delete_video_surveillance(equipment_id: int) -> bool:
    return _delete_equipment(
        "video_surveillance",
        equipment_id,
    )


# ============================================================
# ACCESORIOS
# ============================================================
def create_accessory(data: dict) -> int:
    return _create_equipment("accessory", data)


def get_all_accessories() -> list[dict]:
    return _get_all_equipment("accessory")


def get_accessory_by_id(accessory_id: int) -> dict | None:
    return _get_equipment_by_id("accessory", accessory_id)


def update_accessory(accessory_id: int, data: dict) -> bool:
    return _update_equipment("accessory", accessory_id, data)


def delete_accessory(accessory_id: int) -> bool:
    return _delete_equipment("accessory", accessory_id)
