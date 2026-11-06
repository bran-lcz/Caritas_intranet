# ============================================================
# CÁRITAS 2.0 — DATOS DE FORMACIÓN (POSTGRESQL)
# ============================================================

from datetime import datetime
from zoneinfo import ZoneInfo

from database.database import get_connection


# ============================================================
# UTILIDADES
# ============================================================

def obtener_fecha_actual() -> str:
    """Obtiene la fecha y hora de Chile continental."""
    return datetime.now(
        ZoneInfo("America/Santiago")
    ).strftime("%Y-%m-%d %H:%M:%S")


# ============================================================
# CURSOS
# ============================================================

def create_course(data: dict) -> int:
    """Registra un curso nuevo."""

    campos = (
        "title",
        "category",
        "modality",
        "duration",
        "description",
        "image_url",
        "is_active",
    )

    valores = [data.get(campo) for campo in campos]
    valores.append(obtener_fecha_actual())

    connection = get_connection()

    try:
        cursor = connection.execute("""
            INSERT INTO courses (
                title,
                category,
                modality,
                duration,
                description,
                image_url,
                is_active,
                created_at
            )
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s)
            RETURNING id
        """, valores)

        row_inserted = cursor.fetchone()
        connection.commit()
        return row_inserted["id"] if isinstance(row_inserted, dict) else row_inserted[0]

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


def get_all_courses(
    active_only: bool = False,
) -> list[dict]:
    """Consulta los cursos; opcionalmente, solo los activos."""

    connection = get_connection()

    try:
        if active_only:
            rows = connection.execute("""
                SELECT *
                FROM courses
                WHERE is_active = 1
                ORDER BY id DESC
            """).fetchall()
        else:
            rows = connection.execute("""
                SELECT *
                FROM courses
                ORDER BY id DESC
            """).fetchall()

        return [dict(row) for row in rows]

    finally:
        connection.close()


def get_course_by_id(course_id: int) -> dict | None:
    """Busca un curso por su ID."""

    connection = get_connection()

    try:
        row = connection.execute("""
            SELECT *
            FROM courses
            WHERE id = %s
            LIMIT 1
        """, (course_id,)).fetchone()

        return dict(row) if row else None

    finally:
        connection.close()


def update_course(course_id: int, data: dict) -> bool:
    """Actualiza únicamente los campos permitidos de un curso."""

    campos = (
        "title",
        "category",
        "modality",
        "duration",
        "description",
        "image_url",
        "is_active",
    )

    valores = [data.get(campo) for campo in campos]
    valores.append(course_id)

    connection = get_connection()

    try:
        cursor = connection.execute("""
            UPDATE courses
            SET
                title = %s,
                category = %s,
                modality = %s,
                duration = %s,
                description = %s,
                image_url = %s,
                is_active = %s
            WHERE id = %s
        """, valores)

        connection.commit()
        return cursor.rowcount > 0

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


def delete_course(course_id: int) -> bool:
    """
    Desactiva un curso sin eliminar su historial.
    El nombre se conserva para no romper llamadas existentes.
    """

    connection = get_connection()

    try:
        cursor = connection.execute("""
            UPDATE courses
            SET is_active = 0
            WHERE id = %s
              AND is_active = 1
        """, (course_id,))

        connection.commit()
        return cursor.rowcount > 0

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()

def activate_course(course_id: int) -> bool:
    """Activa un curso previamente desactivado."""
    connection = get_connection()

    try:
        cursor = connection.execute("""
            UPDATE courses
            SET is_active = 1
            WHERE id = %s
              AND is_active = 0
        """, (course_id,))

        connection.commit()
        return cursor.rowcount > 0

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()

# ============================================================
# POSTULACIONES / PARTICIPANTES
# ============================================================

def enroll_participant(data: dict) -> int:
    """
    Registra una postulación a un curso activo.

    El estado inicial y la fecha los define el servidor.
    La ruta del documento de identidad no se recibe
    desde el formulario público.
    """

    connection = get_connection()

    try:
        course = connection.execute("""
            SELECT id
            FROM courses
            WHERE id = %s
              AND is_active = 1
            LIMIT 1
        """, (data["course_id"],)).fetchone()

        if not course:
            raise ValueError("El curso no existe o no está activo.")

        cursor = connection.execute("""
            INSERT INTO course_enrollments (
                course_id,
                first_name,
                last_name,
                rut,
                rsh_percentage,
                email,
                phone,
                enrollment_status,
                enrolled_at
            )
            VALUES (%s, %s, %s, %s, %s, %s, %s, 'Pendiente', %s)
            RETURNING id
        """, (
            data["course_id"],
            data["first_name"],
            data["last_name"],
            data["rut"],
            data.get("rsh_percentage"),
            data.get("email"),
            data.get("phone"),
            obtener_fecha_actual(),
        ))

        row_inserted = cursor.fetchone()
        connection.commit()
        return row_inserted["id"] if isinstance(row_inserted, dict) else row_inserted[0]

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


def get_participants_by_course(
    course_id: int,
) -> list[dict]:
    """Consulta los participantes de un curso."""

    connection = get_connection()

    try:
        rows = connection.execute("""
            SELECT
                id,
                course_id,
                first_name,
                last_name,
                rut,
                rsh_percentage,
                id_card_path,
                email,
                phone,
                enrollment_status,
                enrolled_at
            FROM course_enrollments
            WHERE course_id = %s
            ORDER BY id DESC
        """, (course_id,)).fetchall()

        return [dict(row) for row in rows]

    finally:
        connection.close()
