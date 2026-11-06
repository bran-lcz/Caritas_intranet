# ============================================================
# CÁRITAS 2.0 - INVENTARIO (OPERACIONES POSTGRESQL)
# ============================================================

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
            query += " WHERE p.house = %s"
            params.append(house)
            
        query += " ORDER BY LOWER(p.name) ASC, p.id ASC"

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
            WHERE p.id = %s
              AND p.house = %s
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
            VALUES (%s, %s, %s, %s, %s, %s)
            RETURNING id
        """, (
            data["name"],
            data["category"],
            data["house"],
            max(0, final_stock),
            data.get("expiration_date"),
            data.get("observations"),
        ))

        row_inserted = cursor.fetchone()
        product_id = row_inserted["id"] if isinstance(row_inserted, dict) else row_inserted[0]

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
                    VALUES (%s, %s, %s, %s, %s, COALESCE(%s, CURRENT_TIMESTAMP), %s)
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
                VALUES (%s, 'entrada', %s, %s, CURRENT_TIMESTAMP, %s)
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
            WHERE id = %s
        """, (product_id,)).fetchone()

        return dict(row)

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


# ============================================================
# UPDATE — ACTUALIZAR PRODUCTO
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
            SELECT * FROM products WHERE id = %s AND house = %s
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
        connection.execute("""
            UPDATE products
            SET
                name = %s,
                category = %s,
                house = %s,
                stock = %s,
                expiration_date = %s,
                observations = %s,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = %s
              AND house = %s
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
                VALUES (%s, %s, %s, %s, CURRENT_TIMESTAMP, %s)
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
            WHERE id = %s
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
        # 1. Borrar primero los movimientos asociados
        connection.execute("""
            DELETE FROM inventory_movements
            WHERE product_id = %s
        """, (product_id,))

        # 2. Borrar el producto de la sede correspondiente
        cursor = connection.execute("""
            DELETE FROM products
            WHERE id = %s
              AND house = %s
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
            WHERE p.house = %s
            ORDER BY m.movement_date DESC, m.id DESC
            LIMIT %s OFFSET %s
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
            WHERE m.id = %s
              AND p.house = %s
        """, (movement_id, house)).fetchone()

        return _movement_from_row(row)

    finally:
        connection.close()


# ============================================================
# CREATE — REGISTRAR ENTRADA O SALIDA INDEPENDIENTE
# ============================================================

def create_inventory_movement(data: dict) -> dict | None:
    connection = get_connection()

    try:
        product = connection.execute("""
            SELECT id, stock, house
            FROM products
            WHERE id = %s
              AND house = %s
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
                    stock = stock + %s,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = %s
                  AND house = %s
            """, (
                quantity,
                data["product_id"],
                data["house"],
            ))

        elif movement_type == "salida":
            cursor = connection.execute("""
                UPDATE products
                SET
                    stock = stock - %s,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = %s
                  AND house = %s
                  AND stock >= %s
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
                %s, %s, %s, %s, %s,
                COALESCE(%s, CURRENT_TIMESTAMP),
                %s
            )
            RETURNING id
        """, (
            data["product_id"],
            movement_type,
            quantity,
            data.get("beneficiary_id"),
            data.get("responsible_user_id"),
            data.get("movement_date"),
            data.get("observations"),
        ))

        row_inserted = cursor.fetchone()
        movement_id = row_inserted["id"] if isinstance(row_inserted, dict) else row_inserted[0]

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
            WHERE m.id = %s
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
            WHERE m.product_id = %s
              AND p.house = %s
            ORDER BY m.movement_date DESC, m.id DESC
        """, (product_id, house)).fetchall()

        return [dict(row) for row in rows]

    finally:
        connection.close()
