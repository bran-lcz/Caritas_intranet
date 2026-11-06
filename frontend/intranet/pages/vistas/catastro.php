<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — CATASTRO TÉCNICO
|--------------------------------------------------------------------------
| Vista incluida desde intranet.php?vista=catastro.
| La sesión y el acceso a la vista deben comprobarse antes de incluirla.
--------------------------------------------------------------------------*/

require_once __DIR__ . "/../../../includes/config.php";

// Polyfill de compatibilidad para array_is_list (PHP < 8.1)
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

$equiposPorCategoria = [];
$errorCatastro = "";
$categoriasCatastro = [
    "computadoras"     => "Computadoras",
    "impresoras"       => "Impresoras",
    "pantallas"        => "Pantallas",
    "telefonos"        => "Teléfonos",
    "videovigilancias" => "Videovigilancia",
    "accesorios"       => "Accesorios",
];

/*-------------------------------------------------------------------------
| COMPROBAR SESIÓN
--------------------------------------------------------------------------*/
if (!is_string($accessToken) || trim($accessToken) === "") {
    $errorCatastro = "No se encontró una sesión válida.";
}

/*-------------------------------------------------------------------------
| OBTENER DATOS DEL USUARIO ACTUAL
--------------------------------------------------------------------------*/
if ($errorCatastro === "" && !is_array($usuarioActualData)) {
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

if ($errorCatastro === "" && !is_array($usuarioActualData)) {
    $errorCatastro = "No se pudieron obtener los datos de tu sesión.";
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
| CONSULTAR LAS SEIS CATEGORÍAS EN FASTAPI
--------------------------------------------------------------------------*/
if ($errorCatastro === "") {
    foreach ($categoriasCatastro as $tipo => $nombreCategoria) {
        $apiUrl = API_BASE_URL . "/api/catastro/" . rawurlencode($tipo);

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
            $errorCatastro = "No se pudo conectar con el servidor.";
            break;
        }

        $datos = json_decode($respuesta, true);

        if ($codigoHttp !== 200) {
            $detalle = is_array($datos) ? ($datos["detail"] ?? null) : null;
            $errorCatastro = is_string($detalle) ? $detalle : "No se pudieron consultar los equipos de " . $nombreCategoria . ".";
            break;
        }

        if (!is_array($datos)) {
            $errorCatastro = "La API devolvió una respuesta no válida.";
            break;
        }

        if (array_is_list($datos)) {
            $registros = $datos;
        } else {
            $registros = $datos["equipment"] ?? $datos["equipos"] ?? $datos["items"] ?? $datos["data"] ?? null;
        }

        if (!is_array($registros)) {
            $errorCatastro = "La respuesta de " . $nombreCategoria . " no contiene una lista reconocible de equipos.";
            break;
        }

        $equiposPorCategoria[$tipo] = [];

        foreach ($registros as $equipo) {
            if (!is_array($equipo)) {
                continue;
            }

            $equipo["_categoria"] = $tipo;
            $equipo["_nombre_categoria"] = $nombreCategoria;

            $equiposPorCategoria[$tipo][] = $equipo;
        }
    }
}

/*-------------------------------------------------------------------------
| DATOS PARA LA VISTA
--------------------------------------------------------------------------*/
$totalEquipos = 0;

foreach ($equiposPorCategoria as $registros) {
    if (is_array($registros)) {
        $totalEquipos += count($registros);
    }
}

function catastroEscape($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}
?>
<section class="catastro-page">

    <!-- ENCABEZADO DEL MÓDULO -->
    <header class="catastro-header">
        <div class="catastro-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current">Catastro Técnico</span>
            </nav>

            <h1>Catastro Técnico</h1>
            <p>
                Registro, consulta y gestión de los equipos
                tecnológicos de Cáritas.
            </p>
        </div>

        <button class="btn-create" id="btn-crear-equipo" type="button">
            <span aria-hidden="true">+</span>
            Ingresar equipo
        </button>
    </header>

    <!-- BÚSQUEDA -->
    <section class="catastro-toolbar" aria-label="Buscar equipos">
        <label for="cadastre-search">
            Buscar en el catastro
        </label>
        <input type="search" id="cadastre-search" placeholder="ID técnico, marca, serie, sede..." autocomplete="off">
    </section>

    <?php if ($esHostMaster): ?>
    <section class="catastro-location-card">
        <div class="catastro-location-heading">
            <div>
                <h2>Filtrar por sede</h2>
                <p>Selecciona la sede para consultar sus equipos.</p>
            </div>

            <button type="button" class="filter-button" id="filter-button" aria-expanded="false" aria-controls="filter-panel">
                <span class="filter-icon">☰</span>
                <span>Filtros</span>
                <span class="filter-arrow" id="filter-arrow">▼</span>
            </button>
        </div>

        <div class="filter-panel" id="filter-panel" hidden>
            <div class="catastro-location-selector" role="radiogroup" aria-label="Filtrar equipos por sede">
                <input type="radio" name="catastro-sede" id="catastro-sede-todo" value="Todo" checked>
                <label for="catastro-sede-todo">📋 Todo</label>

                <input type="radio" name="catastro-sede" id="catastro-sede-central" value="Administración central">
                <label for="catastro-sede-central">🏢 Administración central</label>

                <input type="radio" name="catastro-sede" id="catastro-sede-caritas" value="Casa Cáritas">
                <label for="catastro-sede-caritas">🏠 Casa Cáritas</label>

                <input type="radio" name="catastro-sede" id="catastro-sede-esperanza" value="Casa Esperanza">
                <label for="catastro-sede-esperanza">🏡 Casa Esperanza</label>

                <input type="radio" name="catastro-sede" id="catastro-sede-hogar" value="Hogar San José">
                <label for="catastro-sede-hogar">🏥 Hogar San José</label>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- CATEGORÍAS -->
    <fieldset class="catastro-categories">
        <legend>Categoría de equipo</legend>

        <div class="catastro-category-options">
            <input type="radio" name="categoria" id="categoria-computadores" value="computadoras" checked>
            <label for="categoria-computadores">💻 Computadores</label>

            <input type="radio" name="categoria" id="categoria-impresoras" value="impresoras">
            <label for="categoria-impresoras">🖨️ Impresoras</label>

            <input type="radio" name="categoria" id="categoria-pantallas" value="pantallas">
            <label for="categoria-pantallas">🖥️ Pantallas</label>

            <input type="radio" name="categoria" id="categoria-telefonos" value="telefonos">
            <label for="categoria-telefonos">☎️ Teléfonos</label>

            <input type="radio" name="categoria" id="categoria-videovigilancias" value="videovigilancias">
            <label for="categoria-videovigilancias">📹 Videovigilancia</label>

            <input type="radio" name="categoria" id="categoria-accesorios" value="accesorios">
            <label for="categoria-accesorios">⌨️ Accesorios</label>
        </div>
    </fieldset>

    <!-- TABLA -->
    <section class="cadastre-card" aria-label="Listado de equipos">
        <div class="cadastre-table-container">
            <table class="cadastre-table" id="cadastre-table">
                <thead id="cadastre-head">
                    <tr>
                        <th scope="col">ID técnico</th>
                        <th scope="col">Categoría</th>
                        <th scope="col">Marca y modelo</th>
                        <th scope="col">Número de serie</th>

                        <?php if ($esHostMaster): ?>
                            <th scope="col">Sede</th>
                        <?php endif; ?>

                        <th scope="col">Ubicación</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody id="cadastre-table-body">
                    <?php if ($errorCatastro !== ""): ?>
                        <tr>
                            <td colspan="<?= $esHostMaster ? 8 : 7 ?>" class="catastro-empty">
                                <?= catastroEscape($errorCatastro) ?>
                            </td>
                        </tr>

                    <?php elseif ($totalEquipos === 0): ?>
                        <tr>
                            <td colspan="<?= $esHostMaster ? 8 : 7 ?>" class="catastro-empty">
                                No hay equipos registrados en el catastro.
                            </td>
                        </tr>

                    <?php else: ?>
                        <?php foreach ($equiposPorCategoria as $tipo => $registros): ?>
                            <?php foreach ($registros as $equipo): ?>
                                <?php
                                    $house = trim((string) ($equipo["house"] ?? ""));
                                    $sede = $house !== "" ? $house : "Administración central";
                                    $estado = trim((string) ($equipo["operational_status"] ?? ""));
                                ?>
                                <tr
                                    data-category="<?= catastroEscape($tipo) ?>"
                                    <?php if ($esHostMaster): ?>
                                        data-house="<?= catastroEscape($sede) ?>"
                                    <?php endif; ?>
                                >
                                    <td><?= catastroEscape($equipo["technical_id"] ?? "—") ?></td>
                                    <td><?= catastroEscape($equipo["_nombre_categoria"] ?? "—") ?></td>
                                    <td><?= catastroEscape($equipo["brand_model"] ?? "—") ?></td>
                                    <td><?= catastroEscape($equipo["serial_number"] ?? "—") ?></td>

                                    <?php if ($esHostMaster): ?>
                                        <td>
                                            <span class="catastro-house-badge">
                                                <?= catastroEscape($sede) ?>
                                            </span>
                                        </td>
                                    <?php endif; ?>

                                    <td><?= catastroEscape($equipo["location"] ?? "—") ?></td>

                                    <td>
                                        <span class="catastro-status">
                                            <?= catastroEscape($estado !== "" ? $estado : "Sin estado") ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="catastro-actions">
                                            <button
                                                type="button"
                                                class="catastro-action catastro-action-view"
                                                data-action="ver"
                                                data-equipment-id="<?= (int) ($equipo["id"] ?? 0) ?>"
                                                data-equipment-type="<?= catastroEscape($tipo) ?>"
                                                data-equipment='<?= catastroEscape(json_encode(
                                                    $equipo,
                                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                                ) ?: "{}") ?>'
                                                aria-label="Ver detalles del equipo"
                                                title="Ver detalles"
                                            >Ver</button>

                                            <button
                                                type="button"
                                                class="catastro-action catastro-action-edit"
                                                data-action="editar"
                                                data-equipment-id="<?= (int) ($equipo["id"] ?? 0) ?>"
                                                data-equipment-type="<?= catastroEscape($tipo) ?>"
                                                aria-label="Editar equipo"
                                                title="Editar"
                                            >Editar</button>

                                            <button
                                                type="button"
                                                class="catastro-action catastro-action-delete"
                                                data-action="eliminar"
                                                data-equipment-id="<?= (int) ($equipo["id"] ?? 0) ?>"
                                                data-equipment-type="<?= catastroEscape($tipo) ?>"
                                                data-equipment-label="<?= catastroEscape($equipo["technical_id"] ?? "este equipo") ?>"
                                                aria-label="Eliminar equipo"
                                                title="Eliminar"
                                            >Eliminar</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- PAGINACIÓN -->
    <footer class="pagination-container">
        <p
            class="pagination-info"
            id="pagination-info"
            aria-live="polite">
            Mostrando 0 equipos
        </p>

        <nav
            class="pagination"
            id="pagination"
            aria-label="Paginación del catastro">

            <button
                type="button"
                class="pagination-button pagination-prev"
                id="pagination-prev"
                disabled
                aria-label="Página anterior">
                ◀
            </button>

            <div
                class="pagination-numbers"
                id="pagination-numbers">
            </div>

            <button
                type="button"
                class="pagination-button pagination-next"
                id="pagination-next"
                disabled
                aria-label="Página siguiente">
                ▶
            </button>
        </nav>
    </footer>

</section>

<!-- MODAL DE DETALLES -->
<div
    class="modal-overlay"
    id="modal-equipo"
    aria-hidden="true">

    <section
        class="modal-equipo"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-equipo-titulo">

        <header class="modal-header">
            <div>
                <h2 id="modal-equipo-titulo">Detalle del equipo</h2>
                <p>Información del registro tecnológico.</p>
            </div>

            <button
                type="button"
                class="modal-close"
                id="modal-close"
                aria-label="Cerrar detalles">
                ✕
            </button>
        </header>

        <div class="modal-body" id="modal-body"></div>

        <footer class="modal-footer">
            <button
                type="button"
                class="modal-button modal-button-close"
                id="modal-button-close">
                Cerrar
            </button>
        </footer>
    </section>
</div>

<!-- MODAL ELIMINAR -->
<div id="delete-modal" class="modal-overlay">
    <div class="delete-modal">
        <div class="delete-icon">!</div>
        <h3>¿Eliminar equipo?</h3>
        <p>¿Estás seguro de que deseas eliminar este equipo?</p>
        <span class="delete-warning">Esta acción no se puede deshacer.</span>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" onclick="cerrarModalEliminarCatastro()">
                Cancelar
            </button>
            <button type="button" class="modal-delete" onclick="confirmarEliminarCatastro()">
                Eliminar
            </button>
        </div>
    </div>
</div>

<script>
    window.esHostMaster = <?= $esHostMaster ? "true" : "false" ?>;
    window.usuarioActualId = <?= (int) $usuarioActualId ?>;
    window.sedeActual = <?= json_encode($houseActual, JSON_UNESCAPED_UNICODE) ?>;
</script>