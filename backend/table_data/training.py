# ============================================================
# CÁRITAS 2.0 — DATOS DE FORMACIÓN (HÍBRIDO: SQLITE / POSTGRESQL)
# ============================================================

from datetime import datetime
from zoneinfo import ZoneInfo
from database.database import get_connection, IS_POSTGRES


# ============================================================
# UTILIDADES
# ============================================================

def obtener_fecha_actual() -> str:
    """Obtiene la fecha y hora de Chile continental."""
    return datetime.now(
        ZoneInfo("America/Santiago")
    ).strftime("%Y-%m-%d %H:%M:%S")


def _ph() -> str:
    """Devuelve el marcador de posición correcto según la base de datos."""
    return "%s" if IS_POSTGRES else "?"


# ============================================================
# CURSOS
# ============================================================

def create_course(data: dict) -> int:
    """Registra un curso nuevo de forma híbrida."""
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
        p = _ph()
        # Usamos RETURNING id si es Postgres, de lo contrario SQLite maneja lastrowid
        if IS_POSTGRES:
            query = f"""
                INSERT INTO courses (
                    title, category, modality, duration, 
                    description, image_url, is_active, created_at
                )
                VALUES ({p}, {p}, {p}, {p}, {p}, {p}, {p}, {p})
                RETURNING id
            """
            cursor = connection.execute(query, valores)
            row = cursor.fetchone()
            connection.commit()
            return row["id"] if isinstance(row, dict) else row[0]
        else:
            query = f"""
                INSERT INTO courses (
                    title, category, modality, duration, 
                    description, image_url, is_active, created_at
                )
                VALUES ({p}, {p}, {p}, {p}, {p}, {p}, {p}, {p})
            """
            cursor = connection.execute(query, valores)
            connection.commit()
            return cursor.lastrowid

    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


def get_all_courses(active_only: bool = False) -> list[dict]:
    """Consulta los cursos; opcionalmente, solo los activos."""
    connection = get_connection()
    try:
        if active_only:
            rows = connection.execute("""
                SELECT * FROM courses WHERE is_active = 1 ORDER BY id DESC
            """).fetchall()
        else:
            rows = connection.execute("""
                SELECT * FROM courses ORDER BY id DESC
            """).fetchall()
        return [dict(row) for row in rows]
    finally:
        connection.close()


def get_course_by_id(course_id: int) -> dict | None:
    """Busca un curso por su ID."""
    connection = get_connection()
    try:
        p = _ph()
        row = connection.execute(f"""
            SELECT * FROM courses WHERE id = {p} LIMIT 1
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
        p = _ph()
        query = f"""
            UPDATE courses
            SET 
                title = {p},
                category = {p},
                modality = {p},
                duration = {p},
                description = {p},
                image_url = {p},
                is_active = {p}
            WHERE id = {p}
        """
        cursor = connection.execute(query, valores)
        connection.commit()
        return cursor.rowcount > 0
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


def delete_course(course_id: int) -> bool:
    """Desactiva un curso sin eliminar su historial."""
    connection = get_connection()
    try:
        p = _ph()
        cursor = connection.execute(f"""
            UPDATE courses
            SET is_active = 0
            WHERE id = {p} AND is_active = 1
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
        p = _ph()
        cursor = connection.execute(f"""
            UPDATE courses
            SET is_active = 1
            WHERE id = {p} AND is_active = 0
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
    """Registra una postulación a un curso activo."""
    connection = get_connection()
    try:
        p = _ph()
        course = connection.execute(f"""
            SELECT id FROM courses WHERE id = {p} AND is_active = 1 LIMIT 1
        """, (data["course_id"],)).fetchone()

        if not course:
            raise ValueError("El curso no existe o no está activo.")

        if IS_POSTGRES:
            query = f"""
                INSERT INTO course_enrollments (
                    course_id, first_name, last_name, rut, 
                    rsh_percentage, email, phone, enrollment_status, enrolled_at
                )
                VALUES ({p}, {p}, {p}, {p}, {p}, {p}, {p}, 'Pendiente', {p})
                RETURNING id
            """
            cursor = connection.execute(query, (
                data["course_id"],
                data["first_name"],
                data["last_name"],
                data["rut"],
                data.get("rsh_percentage"),
                data.get("email"),
                data.get("phone"),
                obtener_fecha_actual(),
            ))
            row = cursor.fetchone()
            connection.commit()
            return row["id"] if isinstance(row, dict) else row[0]
        else:
            query = f"""
                INSERT INTO course_enrollments (
                    course_id, first_name, last_name, rut, 
                    rsh_percentage, email, phone, enrollment_status, enrolled_at
                )
                VALUES ({p}, {p}, {p}, {p}, {p}, {p}, {p}, 'Pendiente', {p})
            """
            cursor = connection.execute(query, (
                data["course_id"],
                data["first_name"],
                data["last_name"],
                data["rut"],
                data.get("rsh_percentage"),
                data.get("email"),
                data.get("phone"),
                obtener_fecha_actual(),
            ))
            connection.commit()
            return cursor.lastrowid

    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


def get_participants_by_course(course_id: int) -> list[dict]:
    """Consulta los participantes de un curso."""
    connection = get_connection()
    try:
        p = _ph()
        rows = connection.execute(f"""
            SELECT 
                id, course_id, first_name, last_name, rut, 
                rsh_percentage, id_card_path, email, phone, 
                enrollment_status, enrolled_at
            FROM course_enrollments
            WHERE course_id = {p}
            ORDER BY id DESC
        """, (course_id,)).fetchall()
        return [dict(row) for row in rows]
    finally:
        connection.close()

def update_enrollment_status(enrollment_id: int, status: str) -> dict | None:
    connection = get_connection()
    try:
        p = _ph()
        cursor = connection.execute(f"""
            UPDATE course_enrollments
            SET enrollment_status = {p}
            WHERE id = {p}
        """, (status, enrollment_id))
        connection.commit()
        
        if cursor.rowcount == 0:
            return None

        # Consultamos todos los datos del participante y del curso
        participant = connection.execute(f"""
            SELECT ce.*, c.title as course_title
            FROM course_enrollments ce
            JOIN courses c ON ce.course_id = c.id
            WHERE ce.id = {p}
            LIMIT 1
        """, (enrollment_id,)).fetchone()

        return dict(participant) if participant else None
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


def delete_enrollment(enrollment_id: int) -> bool:
    """Elimina la inscripción de un participante de forma individual."""
    connection = get_connection()
    try:
        p = _ph()
        cursor = connection.execute(f"""
            DELETE FROM course_enrollments WHERE id = {p}
        """, (enrollment_id,))
        connection.commit()
        return cursor.rowcount > 0
    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()
