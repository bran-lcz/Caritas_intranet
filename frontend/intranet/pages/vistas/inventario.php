<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — GESTIÓN DE INVENTARIO Y BODEGA
|--------------------------------------------------------------------------
| Vista incluida desde intranet.php?vista=inventario.
| La sesión y el acceso a la vista deben comprobarse antes de incluirla.
--------------------------------------------------------------------------*/

require_once __DIR__ . "/../../../includes/config.php";

if (!function_exists('array_is_list')) {
    function array_is_list(array $array): bool {
        $i = 0;
        foreach ($array as $k => $v) {
            if ($k !== $i++) {
                return false;
            }
        }
        return true;
    }
}

$accessToken = $_SESSION["access_token"] ?? "";
$usuarioActualId = (int) ($_SESSION["usuario_id"] ?? 0);
$usuarioActualData = $_SESSION["usuario_data"] ?? null;

$rolActual = "";
$houseActual = "";
$esHostMaster = false;

$productosList = [];
$errorInventario = "";

/*-------------------------------------------------------------------------
| COMPROBAR SESIÓN
--------------------------------------------------------------------------*/
if (!is_string($accessToken) || trim($accessToken) === "") {
    $errorInventario = "No se encontró una sesión válida.";
}

/*-------------------------------------------------------------------------
| OBTENER DATOS DEL USUARIO ACTUAL
--------------------------------------------------------------------------*/
if ($errorInventario === "" && !is_array($usuarioActualData)) {
    $ch = curl_init(API_BASE_URL . "/api/users/me");

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken,
        ],
    ]);

    $respuestaMe = curl_exec($ch);
    $codigoMe = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($respuestaMe !== false && $codigoMe === 200) {
        $datosMe = json_decode($respuestaMe, true);

        if (is_array($datosMe) && ($datosMe["success"] ?? false)) {
            $usuarioActualData = $datosMe["user"] ?? null;

            if (is_array($usuarioActualData)) {
                $_SESSION["usuario_data"] = $usuarioActualData;
            }
        }
    }
}

if ($errorInventario === "" && !is_array($usuarioActualData)) {
    $errorInventario = "No se pudieron obtener los datos de tu sesión.";
}

/*-------------------------------------------------------------------------
| ROL Y SEDE DEL USUARIO
--------------------------------------------------------------------------*/
if (is_array($usuarioActualData)) {
    $rolActual = trim((string) ($usuarioActualData["role"] ?? ""));
    $houseActual = trim((string) ($usuarioActualData["house"] ?? ""));
}

$esHostMaster = strtolower($rolActual) === "host master";

/*-------------------------------------------------------------------------
| CONSULTAR PRODUCTOS / INVENTARIO EN FASTAPI
--------------------------------------------------------------------------*/
if ($errorInventario === "") {
    // Si es Host Master o la sede está vacía, consultamos sin forzar un ?house= vacío
    $apiUrl = API_BASE_URL . "/api/inventario/productos";
    
    if (!$esHostMaster && !empty($houseActual)) {
        $apiUrl .= "?house=" . urlencode($houseActual);
    }

    $ch = curl_init($apiUrl);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken,
        ],
    ]);

    $respuesta = curl_exec($ch);
    $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        $errorInventario = "No se pudo conectar con el servidor.";
    } else {
        $datos = json_decode($respuesta, true);

        if ($codigoHttp !== 200) {
            $detalle = is_array($datos) ? ($datos["detail"] ?? null) : null;
            $errorInventario = is_string($detalle) ? $detalle : "No se pudo consultar el inventario.";
        } elseif (!is_array($datos)) {
            $errorInventario = "La API devolvió una respuesta no válida.";
        } else {
            if (array_is_list($datos)) {
                $productosList = $datos;
            } elseif (is_array($datos)) {
                $productosList = $datos["products"] ?? $datos["productos"] ?? $datos["data"] ?? $datos["items"] ?? [];
            } else {
                $productosList = [];
            }

            if (!is_array($productosList)) {
                $errorInventario = "La respuesta de inventario no contiene una lista reconocible.";
                $productosList = [];
            }
        }
    }
}

/*-------------------------------------------------------------------------
| FUNCIÓN DE ESCAPE LOCAL
--------------------------------------------------------------------------*/
function inventarioEscape($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}
?>
<section class="social-page inventory-page">

    <!-- ENCABEZADO DEL MÓDULO -->
    <header class="social-header">
        <div class="social-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current">Inventario</span>
            </nav>

            <h1>Gestión de Almacén</h1>
            <p>
                Control de entradas, salidas, stock, beneficiarios y sistema de semáforo por vencimiento.
            </p>
        </div>

        <button class="btn-create" id="btn-nuevo-producto" type="button" onclick="window.cargarVistaIntranet('ingresar_producto');">
            <span aria-hidden="true">+</span>
            Registrar movimiento / producto
        </button>
    </header>

    <!-- BÚSQUEDA Y BOTÓN DE FILTROS -->
    <div class="inventory-toolbar social-toolbar">
        <div class="inventory-search">
            <label for="inventory-search">Buscar en inventario</label>
            <input
                type="search"
                id="inventory-search"
                placeholder="Nombre del producto, categoría, observaciones o beneficiario..."
                autocomplete="off"
            >
        </div>
        <button type="button" class="filter-button" id="filter-button" aria-expanded="false" aria-controls="filter-panel">
            <span class="filter-icon">☰</span>
            <span>Filtros</span>
            <span class="filter-arrow" id="filter-arrow">▼</span>
        </button>
    </div>

    <!-- =====================================================
        PANEL DE FILTROS (SEDE + MOVIMIENTO + ESTADO + STOCK + CANTIDAD)
    ===================================================== -->
    <div class="filter-panel social-location-card" id="filter-panel" hidden>
        
        <!-- SELECTOR DE SEDES (Solo Host Master) -->
        <?php if ($esHostMaster): ?>
        <div style="margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--border);">
            <div class="social-location-heading" style="margin-bottom: 12px;">
                <div>
                    <h2>Filtro</h2>
                    <p>Selecciona una sede para consultar el estado de su bodega.</p>
                </div>
            </div>
            <div class="social-location-selector" role="radiogroup" aria-label="Filtrar inventario por sede">
                <input type="radio" name="house-filter" id="house-todo" value="Todo" checked>
                <label for="house-todo">📋 Todo</label>
                
                <input type="radio" name="house-filter" id="house-admin" value="Administración central">
                <label for="house-admin">🏢 Administración central</label>

                <input type="radio" name="house-filter" id="house-caritas" value="Casa Cáritas">
                <label for="house-caritas">🏠 Casa Cáritas</label>

                <input type="radio" name="house-filter" id="house-esperanza" value="Casa Esperanza">
                <label for="house-esperanza">🏡 Casa Esperanza</label>

                <input type="radio" name="house-filter" id="house-sanjose" value="Hogar San José">
                <label for="house-sanjose">🏥 Hogar San José</label>
            </div>
        </div>
        <?php endif; ?>

        <!-- FILTROS AVANZADOS (Movimiento, Estado, Stock, Cantidad) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
            <!-- MOVIMIENTO -->
            <div class="filter-group">
                <label for="filter-movement" style="display:block; margin-bottom:6px; font-weight:600; font-size:13px; color:var(--caritas-blue);">Movimiento</label>
                <select id="filter-movement" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--white); font:inherit; font-size:13px;">
                    <option value="todos">Todos</option>
                    <option value="entrada">Entrada</option>
                    <option value="salida">Salida</option>
                </select>
            </div>

            <!-- ESTADO -->
            <div class="filter-group">
                <label for="filter-status" style="display:block; margin-bottom:6px; font-weight:600; font-size:13px; color:var(--caritas-blue);">Estado</label>
                <select id="filter-status" style="width:100%; padding:10px; border:1px solid var(--border); border-radius:8px; background:var(--white); font:inherit; font-size:13px;">
                    <option value="todos">Todos</option>
                    <option value="vigente">Vigente</option>
                    <option value="por-vencer">Por vencer</option>
                    <option value="vencido">Vencido</option>
                </select>
            </div>

            <!-- STOCK -->
            <div class="filter-group filter-range">
                <div class="filter-range-header" style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:13px; font-weight:600; color:var(--caritas-blue);">
                    <label for="filter-stock">Stock</label>
                    <span id="stock-value">Todo</span>
                </div>
                <input type="range" id="filter-stock" min="0" max="0" value="0" style="width:100%;">
            </div>

            <!-- CANTIDAD -->
            <div class="filter-group filter-range">
                <div class="filter-range-header" style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:13px; font-weight:600; color:var(--caritas-blue);">
                    <label for="filter-quantity">Cantidad</label>
                    <span id="quantity-value">Todo</span>
                </div>
                <input type="range" id="filter-quantity" min="0" max="0" value="0" style="width:100%;">
            </div>
        </div>
    </div>

    <!-- TABLA DE INVENTARIO -->
    <section class="beneficiaries-card" aria-label="Listado de inventario">
        <div class="beneficiaries-table-container">
            <table class="beneficiaries-table">
                <thead>
                    <tr>
                        <th scope="col">N°</th>
                        <th scope="col">Producto</th>
                        <th scope="col">Movimiento</th>
                        <th scope="col">Stock</th>
                        <th scope="col">Cantidad</th>
                        <?php if ($esHostMaster): ?>
                            <th scope="col">Sede</th>
                        <?php endif; ?>
                        <th scope="col">Beneficiario</th>
                        <th scope="col">Vencimiento</th>
                        <th scope="col">Estado (Semáforo)</th>
                        <th scope="col">Observaciones</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody id="inventory-table-body">
                    <?php if ($errorInventario !== ""): ?>
                        <tr>
                            <td colspan="<?= $esHostMaster ? 11 : 10 ?>" class="social-empty">
                                <?= inventarioEscape($errorInventario) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($productosList as $index => $prod): ?>
                            <?php
                                $house = trim((string) ($prod["house"] ?? "Administración central"));
                                $estado = trim((string) ($prod["status"] ?? "Vigente"));
                                $movimiento = trim((string) ($prod["movement"] ?? "Entrada"));
                                $cantidad = (int) ($prod["quantity"] ?? 1);
                                $beneficiario = trim((string) ($prod["beneficiary_name"] ?? "—"));
                                if ($beneficiario === "") $beneficiario = "—";
                            ?>
                            <tr data-house="<?= inventarioEscape($house) ?>">
                                <td><?= (int) ($prod["id"] ?? ($index + 1)) ?></td>
                                <td><strong><?= inventarioEscape($prod["name"] ?? "—") ?></strong></td>
                                <td>
                                    <span class="social-house-badge" style="text-transform: capitalize;">
                                        <?= inventarioEscape($movimiento) ?>
                                    </span>
                                </td>
                                <td><span class="inventory-stock"><?= (int) ($prod["stock"] ?? 0) ?></span></td>
                                <td><strong><?= (int) ($prod["quantity"] ?? 0) ?></strong></td>

                                <?php if ($esHostMaster): ?>
                                    <td>
                                        <span class="social-house-badge">
                                            <?= inventarioEscape($house) ?>
                                        </span>
                                    </td>
                                <?php endif; ?>

                                <td><?= inventarioEscape($beneficiario) ?></td>
                                <td><?= inventarioEscape($prod["expiration_date"] ?? "Sin fecha") ?></td>
                                <td>
                                    <span class="inventory-semaforo inventory-semaforo-<?= strtolower(str_replace(' ', '-', $estado)) ?>">
                                        ● <?= inventarioEscape($estado) ?>
                                    </span>
                                </td>
                                <td><?= inventarioEscape($prod["observations"] ?? "—") ?></td>
                                <td>
                                    <div class="social-actions">
                                        <button
                                            type="button"
                                            class="social-action social-action-view"
                                            data-action="ver"
                                            data-product-id="<?= (int) ($prod["id"] ?? 0) ?>"
                                            data-product='<?= json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS) ?>'
                                            aria-label="Ver detalles del producto"
                                        >Ver</button>

                                        <button
                                            type="button"
                                            class="social-action social-action-edit"
                                            data-action="editar"
                                            data-product-id="<?= (int) ($prod["id"] ?? 0) ?>"
                                            aria-label="Editar producto"
                                        >Editar</button>

                                        <button
                                            type="button"
                                            class="social-action social-action-delete"
                                            data-action="eliminar"
                                            data-product-id="<?= (int) ($prod["id"] ?? 0) ?>"
                                            data-product-label="<?= inventarioEscape($prod["name"] ?? "") ?>"
                                            aria-label="Eliminar producto"
                                        >Eliminar</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- PAGINACIÓN -->
    <footer class="pagination-container">
        <p class="pagination-info" id="pagination-info" aria-live="polite">
            Mostrando 0 productos
        </p>

        <nav class="pagination" id="pagination" aria-label="Paginación de inventario">
            <button type="button" class="pagination-button pagination-prev" id="pagination-prev" disabled aria-label="Página anterior">
                ◀
            </button>
            <div class="pagination-numbers" id="pagination-numbers"></div>
            <button type="button" class="pagination-button pagination-next" id="pagination-next" disabled aria-label="Página siguiente">
                ▶
            </button>
        </nav>
    </footer>
</section>

<!-- MODAL DE DETALLES / HISTORIAL DEL PRODUCTO -->
<div class="modal-overlay" id="inventory-modal" aria-hidden="true">
    <section class="modal-beneficiary" role="dialog" aria-modal="true" aria-labelledby="inventory-modal-title">
        <header class="modal-header">
            <div>
                <h2 id="inventory-modal-title">Expediente del producto</h2>
                <p>Historial completo de entradas, salidas y beneficiarios asociados.</p>
            </div>
            <button type="button" class="modal-close" id="close-inventory-modal" aria-label="Cerrar detalles">
                ✕
            </button>
        </header>
        <div class="modal-body" id="inventory-modal-body"></div>
        <footer class="modal-footer">
            <button type="button" class="modal-button modal-button-close" id="btn-close-modal">
                Cerrar
            </button>
        </footer>
    </section>
</div>

<!-- MODAL ELIMINAR -->
<div id="delete-inventory-modal" class="modal-overlay">
    <div class="delete-modal">
        <div class="delete-icon">!</div>
        <h3>¿Eliminar producto?</h3>
        <p>¿Estás seguro de que deseas eliminar <span id="delete-product-name">este producto</span>?</p>
        <span class="delete-warning">Esta acción no se puede deshacer si tiene historial.</span>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" id="btn-cancel-delete">
                Cancelar
            </button>
            <button type="button" class="modal-delete" id="btn-confirm-delete">
                Eliminar
            </button>
        </div>
    </div>
</div>

<script>
    window.esHostMaster = <?= $esHostMaster ? "true" : "false" ?>;
    window.usuarioActualId = <?= $usuarioActualId ?>;
    window.sedeActual = <?= json_encode($houseActual, JSON_UNESCAPED_UNICODE) ?>;
</script>