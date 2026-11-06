# ============================================================
# CÁRITAS 2.0 — DATOS DEL DASHBOARD GENERAL
# ============================================================

from database.database import get_connection


def get_dashboard_metrics(house: str | None = None) -> dict:
    """
    Consulta las métricas generales de Cáritas 2.0.

    Si house tiene valor, filtra las tablas que contienen
    una columna house. Los cursos se mantienen globales.
    """

    connection = get_connection()

    try:
        # ----------------------------------------------------
        # FILTROS
        # ----------------------------------------------------

        user_filter = "WHERE house = %s" if house else ""
        user_params = (house,) if house else ()

        # ----------------------------------------------------
        # 1. USUARIOS
        # ----------------------------------------------------

        users = connection.execute(
            f"""
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Activo' THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN status != 'Activo' THEN 1 ELSE 0 END) AS inactive
            FROM users
            {user_filter}
            """,
            user_params,
        ).fetchone()

        # ----------------------------------------------------
        # 2. FORMACIÓN
        # ----------------------------------------------------

        training = connection.execute("""
            SELECT
                COUNT(*) AS total_courses,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_courses
            FROM courses
        """).fetchone()

        enrollments = connection.execute("""
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN enrollment_status = 'Pendiente' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN enrollment_status = 'Aprobado' THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN enrollment_status = 'Completado' THEN 1 ELSE 0 END) AS completed
            FROM course_enrollments
        """).fetchone()

        # ----------------------------------------------------
        # 3. FINANZAS Y RRHH
        # ----------------------------------------------------

        documents = connection.execute("""
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN module = 'finanzas' THEN 1 ELSE 0 END) AS finance,
                SUM(CASE WHEN module = 'rrhh' THEN 1 ELSE 0 END) AS hr
            FROM generated_documents
        """).fetchone()

        # ----------------------------------------------------
        # 4. INVENTARIO
        # ----------------------------------------------------

        products = connection.execute(
            f"""
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(stock), 0) AS total_stock
            FROM products
            {user_filter}
            """,
            user_params,
        ).fetchone()

        movements = connection.execute(
            """
            SELECT
                COUNT(*) AS total,
                SUM(
                    CASE
                        WHEN movement_type = 'entrada' THEN 1
                        ELSE 0
                    END
                ) AS entries,
                SUM(
                    CASE
                        WHEN movement_type = 'salida' THEN 1
                        ELSE 0
                    END
                ) AS exits
            FROM inventory_movements im
            JOIN products p ON p.id = im.product_id
            """
            + ("WHERE p.house = %s" if house else ""),
            user_params,
        ).fetchone()

        # ----------------------------------------------------
        # 5. CATASTRO TÉCNICO
        # ----------------------------------------------------

        equipment_tables = {
            "computers": "computers",
            "printers": "printers",
            "screens": "screens",
            "phones": "phones",
            "surveillance": "video_surveillances",
            "accessories": "accessories",
        }

        equipment = {}

        total_equipment = 0
        active_equipment = 0
        inactive_equipment = 0
        accessory_units = 0

        for key, table_name in equipment_tables.items():

            # Los nombres de tabla proceden de una lista fija,
            # no de parámetros enviados por el usuario.
            row = connection.execute(
                f"""
                SELECT
                    COUNT(*) AS total,
                    SUM(
                        CASE
                            WHEN operational_status = 'Activo'
                            THEN 1 ELSE 0
                        END
                    ) AS active
                FROM {table_name}
                {user_filter}
                """,
                user_params,
            ).fetchone()

            total = row["total"] or 0
            active = row["active"] or 0
            inactive = total - active

            equipment[key] = {
                "total": total,
                "active": active,
                "inactive": inactive,
            }

            total_equipment += total
            active_equipment += active
            inactive_equipment += inactive

        # Los accesorios también tienen cantidad física.
        accessory_row = connection.execute(
            f"""
            SELECT COALESCE(SUM(quantity), 0) AS total
            FROM accessories
            {user_filter}
            """,
            user_params,
        ).fetchone()

        accessory_units = accessory_row["total"] or 0

        equipment["total"] = total_equipment
        equipment["active"] = active_equipment
        equipment["inactive"] = inactive_equipment
        equipment["accessory_units"] = accessory_units

        # ----------------------------------------------------
        # 6. ATENCIÓN SOCIAL
        # ----------------------------------------------------

        beneficiaries = connection.execute(
            f"""
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN priority = 'Baja' THEN 1 ELSE 0 END) AS low,
                SUM(CASE WHEN priority = 'Normal' THEN 1 ELSE 0 END) AS normal,
                SUM(CASE WHEN priority = 'Alta' THEN 1 ELSE 0 END) AS high,
                SUM(CASE WHEN priority = 'Urgente' THEN 1 ELSE 0 END) AS urgent
            FROM beneficiaries
            WHERE status = 'Activo'
            {"AND house = %s" if house else ""}
            """,
            user_params,
        ).fetchone()

        # ----------------------------------------------------
        # RESPUESTA
        # ----------------------------------------------------

        return {
            "success": True,
            "house": house,
            "metrics": {
                "users": {
                    "total": users["total"] or 0,
                    "active": users["active"] or 0,
                    "inactive": users["inactive"] or 0,
                },

                "training": {
                    "total_courses": training["total_courses"] or 0,
                    "active_courses": training["active_courses"] or 0,
                    "enrollments": {
                        "total": enrollments["total"] or 0,
                        "pending": enrollments["pending"] or 0,
                        "approved": enrollments["approved"] or 0,
                        "completed": enrollments["completed"] or 0,
                    },
                },

                "documents": {
                    "total": documents["total"] or 0,
                    "finance": documents["finance"] or 0,
                    "hr": documents["hr"] or 0,
                },

                "inventory": {
                    "total_products": products["total"] or 0,
                    "total_stock": products["total_stock"] or 0,
                    "movements": {
                        "total": movements["total"] or 0,
                        "entries": movements["entries"] or 0,
                        "exits": movements["exits"] or 0,
                    },
                },

                "equipment": equipment,

                "beneficiaries": {
                    "total": beneficiaries["total"] or 0,
                    "priorities": {
                        "low": beneficiaries["low"] or 0,
                        "normal": beneficiaries["normal"] or 0,
                        "high": beneficiaries["high"] or 0,
                        "urgent": beneficiaries["urgent"] or 0,
                    },
                },
            },
        }

    finally:
        connection.close()
