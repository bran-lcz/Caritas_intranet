# ============================================================
# CÁRITAS 2.0 - INVENTARIO (OPERACIONES SQLITE)
# ============================================================

import sqlite3

from database.database import get_connection


# ============================================================
# CONSTANTES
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


# ============================================================
# HELPERS
# ============================================================

def _product_from_row(row) -> dict | None:
    return dict(row) if row else None


def _movement_from_row(row) -> dict | None:
    return dict(row) if row else None


# ============================================================
# READ — LISTAR PRODUCTOS CON STOCK Y MOVIMIENTO CORRECTO
# ============================================================

def get_all_products(house: str | None = None) -> list[dict]:
    connection = get_connection()

    try:
        query = """
            SELECT 
                p.id,
                p.name,
                p.category,
                p.house,
                p.stock AS stock,
                p.expiration_date,
                p.observations,
                p.created_at,
                p.updated_at,
                COALESCE(m.movement_type, 'entrada') AS movement,
                COALESCE(m.quantity, p.stock) AS quantity,
                b.name AS beneficiary_name,
                b.lastname AS beneficiary_lastname
            FROM products AS p
            LEFT JOIN (
                SELECT product_id, movement_type, quantity, beneficiary_id,
                       ROW_NUMBER() OVER(PARTITION BY product_id ORDER BY id DESC) as rn
                FROM inventory_movements
            ) AS m ON p.id = m.product_id AND m.rn = 1
            LEFT JOIN beneficiaries AS b ON m.beneficiary_id = b.id
        """
        
        params = []
        if house:
            query += " WHERE p.house = ?"
            params.append(house)
            
        query += " ORDER BY p.name COLLATE NOCASE ASC, p.id ASC"

        rows = connection.execute(query, params).fetchall()

        result = []
        for row in rows:
            prod = dict(row)
            
            # Formatear el nombre completo del beneficiario
            b_name = prod.get("beneficiary_name")
            b_lastname = prod.get("beneficiary_lastname")
            if b_name:
                prod["beneficiary_name"] = f"{b_name} {b_lastname or ''}".strip()
            else:
                prod["beneficiary_name"] = "—"
                
            result.append(prod)

        return result

    finally:
        connection.close()


# ============================================================
# READ — OBTENER PRODUCTO POR ID Y SEDE
# ============================================================

def get_product_by_id(
    product_id: int,
    house: str,
) -> dict | None:
    connection = get_connection()

    try:
        row = connection.execute("""
            SELECT 
                p.*,
                COALESCE(m.movement_type, 'entrada') AS movement,
                COALESCE(m.quantity, p.stock) AS quantity,
                m.beneficiary_id
            FROM products AS p
            LEFT JOIN (
                SELECT product_id, movement_type, quantity, beneficiary_id,
                       ROW_NUMBER() OVER(PARTITION BY product_id ORDER BY id DESC) as rn
                FROM inventory_movements
            ) AS m ON p.id = m.product_id AND m.rn = 1
            WHERE p.id = ?
              AND p.house = ?
        """, (product_id, house)).fetchone()

        return _product_from_row(row)

    finally:
        connection.close()


# ============================================================
# CREATE — REGISTRAR PRODUCTO Y MOVIMIENTOS SIMULTÁNEOS
# ============================================================

def create_product(data: dict) -> dict:
    connection = get_connection()

    try:
        movements = data.get("movements", [])
        base_stock = int(data.get("stock", 0))
        final_stock = base_stock
        mov_quantity = 0

        # Lógica inteligente para Entradas y Salidas
        if movements and isinstance(movements, list):
            for mov in movements:
                cant = int(mov.get("quantity", 0))
                tipo = mov.get("movement_type", "entrada")
                mov_quantity = cant

                if tipo == "entrada":
                    if base_stock > 0 and cant == 0:
                        # Caso 1: Stock con número (ej: 70) y cantidad 0 -> Stock se mantiene en 70
                        final_stock = base_stock
                        mov_quantity = base_stock
                    elif base_stock == 0 and cant > 0:
                        # Caso 2: Cantidad con número (ej: 9) y stock 0 -> Se suman/igualan a 9
                        final_stock = cant
                        mov_quantity = cant
                    else:
                        # Caso 3: Ambos con números (ej: stock 6 y cantidad 10) -> Se suman (16)
                        final_stock = base_stock + cant
                        mov_quantity = cant
                elif tipo == "salida":
                    stock_ref = base_stock if base_stock > 0 else cant
                    final_stock = max(0, stock_ref - cant)
                    mov_quantity = cant
        else:
            final_stock = base_stock
            mov_quantity = base_stock

        cursor = connection.execute("""
            INSERT INTO products (
                name,
                category,
                house,
                stock,
                expiration_date,
                observations
            )
            VALUES (?, ?, ?, ?, ?, ?)
        """, (
            data["name"],
            data["category"],
            data["house"],
            max(0, final_stock),
            data.get("expiration_date"),
            data.get("observations"),
        ))

        product_id = cursor.lastrowid

        # Insertar los movimientos con la cantidad calculada correcta
        if movements and isinstance(movements, list):
            for mov in movements:
                connection.execute("""
                    INSERT INTO inventory_movements (
                        product_id,
                        movement_type,
                        quantity,
                        beneficiary_id,
                        responsible_user_id,
                        movement_date,
                        observations
                    )
                    VALUES (?, ?, ?, ?, ?, COALESCE(?, CURRENT_TIMESTAMP), ?)
                """, (
                    product_id,
                    mov.get("movement_type", "entrada"),
                    mov_quantity,
                    mov.get("beneficiary_id"),
                    mov.get("responsible_user_id") or data.get("responsible_user_id"),
                    mov.get("movement_date"),
                    mov.get("observations"),
                ))
        elif base_stock > 0:
            connection.execute("""
                INSERT INTO inventory_movements (
                    product_id,
                    movement_type,
                    quantity,
                    responsible_user_id,
                    movement_date,
                    observations
                )
                VALUES (?, 'entrada', ?, ?, CURRENT_TIMESTAMP, ?)
            """, (
                product_id,
                base_stock,
                data.get("responsible_user_id"),
                "Stock inicial del producto.",
            ))

        connection.commit()

        row = connection.execute("""
            SELECT *
            FROM products
            WHERE id = ?
        """, (product_id,)).fetchone()

        return dict(row)

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()

# ============================================================
# UPDATE — ACTUALIZAR PRODUCTO (CON LA MISMA LÓGICA INTELIGENTE DE CREACIÓN)
# ============================================================

def update_product(
    product_id: int,
    house: str,
    data: dict,
) -> dict | None:
    connection = get_connection()

    try:
        # 1. Verificar que el producto exista en la sede
        actual = connection.execute("""
            SELECT * FROM products WHERE id = ? AND house = ?
        """, (product_id, house)).fetchone()

        if not actual:
            connection.rollback()
            return None

        # 2. Obtener valores enviados desde el formulario de edición
        nuevo_nombre = data["name"]
        nueva_categoria = data["category"]
        nueva_sede = data.get("house", house)
        nueva_fecha = data.get("expiration_date")
        nuevas_obs = data.get("observations")
        movements = data.get("movements", [])
        
        base_stock = int(data.get("stock", actual["stock"]))
        final_stock = base_stock
        mov_quantity = 0
        registrar_movimiento = False

        # 3. Aplicar la misma lógica inteligente de cálculo de stock que create_product
        if movements and isinstance(movements, list) and len(movements) > 0:
            mov = movements[0]
            cant = int(mov.get("quantity", 0))
            tipo = mov.get("movement_type", "entrada")
            mov_quantity = cant

            if cant > 0:
                registrar_movimiento = True

            if tipo == "entrada":
                if base_stock > 0 and cant == 0:
                    final_stock = base_stock
                    mov_quantity = base_stock
                elif base_stock == 0 and cant > 0:
                    final_stock = cant
                    mov_quantity = cant
                else:
                    final_stock = base_stock + cant
                    mov_quantity = cant
            elif tipo == "salida":
                stock_ref = base_stock if base_stock > 0 else cant
                final_stock = max(0, stock_ref - cant)
                mov_quantity = cant
        else:
            final_stock = base_stock

        # 4. Actualizar la tabla products con el stock calculado
        cursor = connection.execute("""
            UPDATE products
            SET
                name = ?,
                category = ?,
                house = ?,
                stock = ?,
                expiration_date = ?,
                observations = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
              AND house = ?
        """, (
            nuevo_nombre,
            nueva_categoria,
            nueva_sede,
            max(0, final_stock),
            nueva_fecha,
            nuevas_obs,
            product_id,
            house,
        ))

        # 5. Registrar el movimiento en el historial si hubo cambios o cantidades válidas
        if registrar_movimiento and movements:
            mov = movements[0]
            connection.execute("""
                INSERT INTO inventory_movements (
                    product_id,
                    movement_type,
                    quantity,
                    beneficiary_id,
                    movement_date,
                    observations
                )
                VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP, ?)
            """, (
                product_id,
                mov.get("movement_type", "entrada"),
                mov_quantity,
                mov.get("beneficiary_id"),
                mov.get("observations") or "Actualización de producto y movimiento.",
            ))

        connection.commit()

        row = connection.execute("""
            SELECT *
            FROM products
            WHERE id = ?
        """, (product_id,)).fetchone()

        return _product_from_row(row)

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


# ============================================================
# DELETE — ELIMINAR PRODUCTO Y SU HISTORIAL EN CASCADA
# ============================================================

def delete_product(product_id: int, house: str) -> bool:
    connection = get_connection()

    try:
        # 1. Borrar primero los movimientos asociados para evitar restricciones de llave foránea
        connection.execute("""
            DELETE FROM inventory_movements
            WHERE product_id = ?
        """, (product_id,))

        # 2. Borrar el producto de la sede correspondiente
        cursor = connection.execute("""
            DELETE FROM products
            WHERE id = ?
              AND house = ?
        """, (product_id, house))

        connection.commit()
        return cursor.rowcount > 0

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


# ============================================================
# READ — HISTORIAL DE MOVIMIENTOS POR SEDE
# ============================================================

def get_all_movements(
    house: str,
    limit: int = 100,
    offset: int = 0,
) -> list[dict]:
    connection = get_connection()

    try:
        rows = connection.execute("""
            SELECT
                m.*,
                p.name AS product_name,
                p.category AS product_category,
                p.house AS house,
                b.name AS beneficiary_name,
                b.lastname AS beneficiary_lastname,
                u.name AS responsible_name,
                u.lastname AS responsible_lastname
            FROM inventory_movements AS m
            INNER JOIN products AS p
                ON p.id = m.product_id
            LEFT JOIN beneficiaries AS b
                ON b.id = m.beneficiary_id
            LEFT JOIN users AS u
                ON u.id = m.responsible_user_id
            WHERE p.house = ?
            ORDER BY m.movement_date DESC, m.id DESC
            LIMIT ? OFFSET ?
        """, (house, limit, offset)).fetchall()

        return [dict(row) for row in rows]

    finally:
        connection.close()


# ============================================================
# READ — OBTENER MOVIMIENTO POR ID Y SEDE
# ============================================================

def get_movement_by_id(
    movement_id: int,
    house: str,
) -> dict | None:
    connection = get_connection()

    try:
        row = connection.execute("""
            SELECT
                m.*,
                p.name AS product_name,
                p.category AS product_category,
                p.house AS house,
                b.name AS beneficiary_name,
                b.lastname AS beneficiary_lastname,
                u.name AS responsible_name,
                u.lastname AS responsible_lastname
            FROM inventory_movements AS m
            INNER JOIN products AS p
                ON p.id = m.product_id
            LEFT JOIN beneficiaries AS b
                ON b.id = m.beneficiary_id
            LEFT JOIN users AS u
                ON u.id = m.responsible_user_id
            WHERE m.id = ?
              AND p.house = ?
        """, (movement_id, house)).fetchone()

        return _movement_from_row(row)

    finally:
        connection.close()


# ============================================================
# CREATE — REGISTRAR ENTRADA O SALIDA INDependiente
# ============================================================

def create_inventory_movement(data: dict) -> dict | None:
    connection = get_connection()

    try:
        product = connection.execute("""
            SELECT id, stock, house
            FROM products
            WHERE id = ?
              AND house = ?
        """, (
            data["product_id"],
            data["house"],
        )).fetchone()

        if product is None:
            return None

        quantity = data["quantity"]
        movement_type = data["movement_type"]

        if movement_type == "salida" and product["stock"] < quantity:
            raise ValueError("STOCK_INSUFICIENTE")

        if movement_type == "entrada":
            connection.execute("""
                UPDATE products
                SET
                    stock = stock + ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND house = ?
            """, (
                quantity,
                data["product_id"],
                data["house"],
            ))

        elif movement_type == "salida":
            cursor = connection.execute("""
                UPDATE products
                SET
                    stock = stock - ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND house = ?
                  AND stock >= ?
            """, (
                quantity,
                data["product_id"],
                data["house"],
                quantity,
            ))

            if cursor.rowcount == 0:
                raise ValueError("STOCK_INSUFICIENTE")

        else:
            raise ValueError("TIPO_MOVIMIENTO_INVALIDO")

        cursor = connection.execute("""
            INSERT INTO inventory_movements (
                product_id,
                movement_type,
                quantity,
                beneficiary_id,
                responsible_user_id,
                movement_date,
                observations
            )
            VALUES (
                ?, ?, ?, ?, ?,
                COALESCE(?, CURRENT_TIMESTAMP),
                ?
            )
        """, (
            data["product_id"],
            movement_type,
            quantity,
            data.get("beneficiary_id"),
            data.get("responsible_user_id"),
            data.get("movement_date"),
            data.get("observations"),
        ))

        movement_id = cursor.lastrowid

        connection.commit()

        row = connection.execute("""
            SELECT
                m.*,
                p.name AS product_name,
                p.category AS product_category,
                p.house AS house
            FROM inventory_movements AS m
            INNER JOIN products AS p
                ON p.id = m.product_id
            WHERE m.id = ?
        """, (movement_id,)).fetchone()

        return dict(row) if row else None

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


# ============================================================
# READ — MOVIMIENTOS DE UN PRODUCTO
# ============================================================

def get_movements_by_product(
    product_id: int,
    house: str,
) -> list[dict]:
    connection = get_connection()

    try:
        rows = connection.execute("""
            SELECT
                m.*,
                p.name AS product_name,
                p.house AS house,
                b.name AS beneficiary_name,
                b.lastname AS beneficiary_lastname,
                u.name AS responsible_name,
                u.lastname AS responsible_lastname
            FROM inventory_movements AS m
            INNER JOIN products AS p
                ON p.id = m.product_id
            LEFT JOIN beneficiaries AS b
                ON b.id = m.beneficiary_id
            LEFT JOIN users AS u
                ON u.id = m.responsible_user_id
            WHERE m.product_id = ?
              AND p.house = ?
            ORDER BY m.movement_date DESC, m.id DESC
        """, (product_id, house)).fetchall()

        return [dict(row) for row in rows]

    finally:
        connection.close()