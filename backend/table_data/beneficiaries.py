from database.database import get_connection

# ============================================================
# READ — BENEFICIARIOS
# ============================================================
def get_all_beneficiaries() -> list[dict]:
    connection = get_connection()
    try:
        rows = connection.execute("""
            SELECT *
            FROM beneficiaries
            ORDER BY LOWER(lastname) ASC, LOWER(name) ASC
        """).fetchall()
        return [dict(row) for row in rows]
    finally:
        connection.close()


def get_beneficiary_by_id(beneficiary_id: int) -> dict | None:
    connection = get_connection()
    try:
        row = connection.execute("""
            SELECT *
            FROM beneficiaries
            WHERE id = %s
        """, (beneficiary_id,)).fetchone()
        return dict(row) if row else None
    finally:
        connection.close()


# ============================================================
# CREATE — CREAR BENEFICIARIO E HISTORIAL DE ATENCIONES
# ============================================================
def create_beneficiary(data: dict, responsible_user_id: int | None = None) -> dict:
    connection = get_connection()
    try:
        cursor = connection.execute("""
            INSERT INTO beneficiaries (
                rut, name, lastname, phone, address, commune,
                house, social_situation, program, status, priority, observations
            )
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
            RETURNING id
        """, (
            data["rut"],
            data["name"],
            data["lastname"],
            data.get("phone"),
            data.get("address"),
            data.get("commune"),
            data["house"],
            data["social_situation"],
            data.get("program"),
            data.get("status", "Activo"),
            data.get("priority", "Normal"),
            data.get("observations"),
        ))

        row_inserted = cursor.fetchone()
        beneficiary_id = row_inserted["id"] if isinstance(row_inserted, dict) else row_inserted[0]

        # Insertar atenciones iniciales si vienen en el payload
        attentions = data.get("attentions", [])
        for att in attentions:
            connection.execute("""
                INSERT INTO beneficiary_attentions (
                    beneficiary_id, location_type, site_name, parish_name,
                    address, request, reason, attention_date, responsible_user_id
                )
                VALUES (%s, %s, %s, %s, %s, %s, %s, COALESCE(%s, CURRENT_TIMESTAMP), %s)
            """, (
                beneficiary_id,
                att.get("location_type"),
                att.get("site_name"),
                att.get("parish_name"),
                att.get("address"),
                att.get("request", "Solicitud de asistencia social"),
                att.get("reason"),
                att.get("attention_date"),
                att.get("responsible_user_id") or responsible_user_id
            ))

        connection.commit()

        row = connection.execute("""
            SELECT * FROM beneficiaries WHERE id = %s
        """, (beneficiary_id,)).fetchone()

        return dict(row)

    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


# ============================================================
# UPDATE — ACTUALIZAR BENEFICIARIO
# ============================================================
def update_beneficiary(beneficiary_id: int, data: dict) -> dict | None:
    connection = get_connection()
    try:
        cursor = connection.execute("""
            UPDATE beneficiaries
            SET
                rut = %s,
                name = %s,
                lastname = %s,
                phone = %s,
                address = %s,
                commune = %s,
                house = %s,
                social_situation = %s,
                program = %s,
                status = %s,
                priority = %s,
                observations = %s,
                update_date = CURRENT_TIMESTAMP
            WHERE id = %s
        """, (
            data["rut"],
            data["name"],
            data["lastname"],
            data.get("phone"),
            data.get("address"),
            data.get("commune"),
            data["house"],
            data["social_situation"],
            data.get("program"),
            data.get("status", "Activo"),
            data.get("priority", "Normal"),
            data.get("observations"),
            beneficiary_id,
        ))

        connection.commit()

        if cursor.rowcount == 0:
            return None

        row = connection.execute("""
            SELECT * FROM beneficiaries WHERE id = %s
        """, (beneficiary_id,)).fetchone()

        return dict(row) if row else None

    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


# ============================================================
# DELETE — ELIMINAR BENEFICIARIO
# ============================================================
def delete_beneficiary(beneficiary_id: int) -> bool:
    connection = get_connection()
    try:
        cursor = connection.execute("""
            DELETE FROM beneficiaries
            WHERE id = %s
        """, (beneficiary_id,))

        connection.commit()
        return cursor.rowcount > 0

    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


# ============================================================
# HISTORIAL DE ATENCIONES — MÉTODOS DE APOYO
# ============================================================
def get_attentions_by_beneficiary(beneficiary_id: int) -> list[dict]:
    connection = get_connection()
    try:
        rows = connection.execute("""
            SELECT
                a.*,
                b.name AS beneficiary_name,
                b.lastname AS beneficiary_lastname
            FROM beneficiary_attentions AS a
            INNER JOIN beneficiaries AS b
                ON b.id = a.beneficiary_id
            WHERE a.beneficiary_id = %s
            ORDER BY a.attention_date DESC, a.id DESC
        """, (beneficiary_id,)).fetchall()

        return [dict(row) for row in rows]
    finally:
        connection.close()


def create_beneficiary_attention(data: dict) -> dict | None:
    connection = get_connection()
    try:
        beneficiary = connection.execute("""
            SELECT id FROM beneficiaries WHERE id = %s
        """, (data["beneficiary_id"],)).fetchone()

        if beneficiary is None:
            return None

        cursor = connection.execute("""
            INSERT INTO beneficiary_attentions (
                beneficiary_id, location_type, site_name, parish_name,
                address, request, reason, attention_date, responsible_user_id
            )
            VALUES (%s, %s, %s, %s, %s, %s, %s, COALESCE(%s, CURRENT_TIMESTAMP), %s)
            RETURNING id
        """, (
            data["beneficiary_id"],
            data["location_type"],
            data.get("site_name"),
            data.get("parish_name"),
            data.get("address"),
            data["request"],
            data.get("reason"),
            data.get("attention_date"),
            data.get("responsible_user_id"),
        ))

        row_inserted = cursor.fetchone()
        attention_id = row_inserted["id"] if isinstance(row_inserted, dict) else row_inserted[0]

        connection.commit()

        row = connection.execute("""
            SELECT * FROM beneficiary_attentions WHERE id = %s
        """, (attention_id,)).fetchone()

        return dict(row) if row else None

    except Exception:
        connection.rollback()
        raise
    finally:
        connection.close()


def delete_beneficiary_attention(beneficiary_id: int, attention_id: int) -> bool:
    connection = get_connection()
    try:
        cursor = connection.execute("""
            DELETE FROM beneficiary_attentions
            WHERE id = %s AND beneficiary_id = %s
        """, (attention_id, beneficiary_id))

        connection.commit()
        return cursor.rowcount > 0
    finally:
        connection.close()
