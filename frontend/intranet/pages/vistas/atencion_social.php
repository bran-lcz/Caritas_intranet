<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — ATENCIÓN SOCIAL
|--------------------------------------------------------------------------
| Vista incluida desde intranet.php?vista=atencion_social.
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

$beneficiariosList = [];
$errorSocial = "";

/*-------------------------------------------------------------------------
| COMPROBAR SESIÓN
--------------------------------------------------------------------------*/
if (!is_string($accessToken) || trim($accessToken) === "") {
    $errorSocial = "No se encontró una sesión válida.";
}

/*-------------------------------------------------------------------------
| OBTENER DATOS DEL USUARIO ACTUAL
--------------------------------------------------------------------------*/
if ($errorSocial === "" && !is_array($usuarioActualData)) {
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

if ($errorSocial === "" && !is_array($usuarioActualData)) {
    $errorSocial = "No se pudieron obtener los datos de tu sesión.";
}

/*-------------------------------------------------------------------------
| ROL Y SEDE DEL USUARIO
--------------------------------------------------------------------------*/
if (is_array($usuarioActualData)) {
    $rolActual = trim((string) ($usuarioActualData["role"] ?? ""));
    $houseActual = trim((string) ($usuarioActualData["house"] ?? ""));
}

$esHostMaster = strtolower($rolActual) === "host master";

// Roles centrales que también pueden ver/filtrar todas las sedes
$rolesCentrales = [
    "Presidente",
    "Secretaría Ejecutiva",
    "Encargado de Voluntariado",
    "Administración"
];

$esAdministracionCentral = in_array($rolActual, $rolesCentrales, true);
$puedeFiltrarSedes = $esHostMaster || $esAdministracionCentral;
$colCount = $puedeFiltrarSedes ? 9 : 8;

/*-------------------------------------------------------------------------
| CONSULTAR BENEFICIARIOS EN FASTAPI
--------------------------------------------------------------------------*/
if ($errorSocial === "") {
    $apiUrl = API_BASE_URL . "/api/beneficiarios";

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
        $errorSocial = "No se pudo conectar con el servidor.";
    } else {
        $datos = json_decode($respuesta, true);

        if ($codigoHttp !== 200) {
            $detalle = is_array($datos) ? ($datos["detail"] ?? null) : null;
            $errorSocial = is_string($detalle) ? $detalle : "No se pudieron consultar los beneficiarios.";
        } elseif (!is_array($datos)) {
            $errorSocial = "La API devolvió una respuesta no válida.";
        } else {
            if (array_is_list($datos)) {
                $beneficiariosList = $datos;
            } else {
                $beneficiariosList = $datos["beneficiaries"] ?? $datos["beneficiarios"] ?? $datos["data"] ?? null;
            }

            if (!is_array($beneficiariosList)) {
                $errorSocial = "La respuesta de beneficiarios no contiene una lista reconocible.";
                $beneficiariosList = [];
            } 
        }
    }
}

/*-------------------------------------------------------------------------
| FUNCIÓN DE ESCAPE LOCAL
--------------------------------------------------------------------------*/
function socialEscape($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}
?>
<section class="social-page">

    <!-- ENCABEZADO DEL MÓDULO -->
    <header class="social-header">
        <div class="social-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current">Atención Social</span>
            </nav>

            <h1>Registro Social</h1>
            <p>
                Administra los beneficiarios y consulta sus antecedentes
                sociales según los permisos de tu cuenta.
            </p>
        </div>

        <button class="btn-create" id="btn-nuevo-beneficiario" type="button">
            <span aria-hidden="true">+</span>
            Nuevo beneficiario
        </button>
    </header>

    <!-- BÚSQUEDA -->
    <section class="social-toolbar" aria-label="Buscar beneficiarios">
        <label for="beneficiaries-search">
            Buscar beneficiario
        </label>
        <input
            type="search"
            id="beneficiaries-search"
            placeholder="RUT, nombre, apellido, dirección, comuna o situación social..."
            autocomplete="off"
        >
    </section>

    <!-- FILTRO DE SEDES -->
    <?php if ($puedeFiltrarSedes): ?>
    <section class="social-location-card">
        <div class="social-location-heading">
            <div>
                <h2>Filtrar por sede</h2>
                <p>Selecciona una sede para consultar sus beneficiarios o muestra todas las sedes.</p>
            </div>

            <button type="button" class="filter-button" id="filter-button" aria-expanded="false" aria-controls="filter-panel">
                <span class="filter-icon">☰</span>
                <span>Filtros</span>
                <span class="filter-arrow" id="filter-arrow">▼</span>
            </button>
        </div>

        <div class="filter-panel" id="filter-panel" hidden>
            <div class="social-location-selector" role="radiogroup" aria-label="Filtrar beneficiarios por sede">
                <input type="radio" name="house-filter" id="house-all" value="Todos" checked>
                <label for="house-all">📋 Todas las sedes</label>

                <input type="radio" name="house-filter" id="house-admin" value="Administración central">
                <label for="house-admin">🏢 Administración central</label>

                <input type="radio" name="house-filter" id="house-caritas" value="Casa Cáritas">
                <label for="house-caritas">🏠 Casa Cáritas</label>

                <input type="radio" name="house-filter" id="house-esperanza" value="Casa Esperanza">
                <label for="house-esperanza">🏡 Casa Esperanza</label>

                <input type="radio" name="house-filter" id="house-sanjose" value="Hogar San José">
                <label for="house-sanjose">🏥 Hogar San José</label>

                <input type="radio" name="house-filter" id="sede-parroquia" value="Parroquia">
                <label for="sede-parroquia">⛪ Parroquia</label>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- TABLA -->
    <section class="beneficiaries-card" aria-label="Listado de beneficiarios">
        <div class="beneficiaries-table-container">
            <table class="beneficiaries-table">
                <thead>
                    <tr>
                        <th scope="col">N°</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Apellido</th>
                        <th scope="col">RUT / DNI</th>
                        <?php if ($puedeFiltrarSedes): ?>
                            <th scope="col">Sede</th>
                        <?php endif; ?>
                        <th scope="col">Comuna</th>
                        <th scope="col">Prioridad</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody id="beneficiaries-table-body">
                    <?php if ($errorSocial !== ""): ?>
                        <tr>
                            <td colspan="<?= $colCount ?>" class="social-empty">
                                <?= socialEscape($errorSocial) ?>
                            </td>
                        </tr>
                    <?php elseif (empty($beneficiariosList)): ?>
                        <tr>
                            <td colspan="<?= $colCount ?>" class="social-empty">
                                No hay beneficiarios registrados en el sistema.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($beneficiariosList as $index => $ben): ?>
                            <?php
                                $house = trim((string) ($ben["house"] ?? ""));
                                $sede = $house !== "" ? $house : "Administración central";
                                $estado = trim((string) ($ben["status"] ?? "Activo"));
                                $prioridad = trim((string) ($ben["priority"] ?? "Normal"));
                            ?>
                            <tr
                                <?php if ($puedeFiltrarSedes): ?>
                                    data-house="<?= socialEscape($sede) ?>"
                                <?php endif; ?>
                            >
                                <td class="user-number"><?= (int) ($ben["id"] ?? ($index + 1)) ?></td>
                                <td><?= socialEscape($ben["name"] ?? "—") ?></td>
                                <td><?= socialEscape($ben["lastname"] ?? "—") ?></td>
                                <td class="user-rut"><?= socialEscape($ben["rut"] ?? "—") ?></td>

                                <?php if ($puedeFiltrarSedes): ?>
                                    <td>
                                        <span class="social-house-badge">
                                            <?= socialEscape($sede) ?>
                                        </span>
                                    </td>
                                <?php endif; ?>

                                <td><?= socialEscape($ben["commune"] ?? "—") ?></td>
                                <td>
                                    <span class="social-priority social-priority-<?= strtolower($prioridad) ?>">
                                        <?= socialEscape($prioridad) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="social-status social-status-<?= strtolower($estado) ?>">
                                        <?= socialEscape($estado) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="social-actions">
                                        <button
                                            type="button"
                                            class="social-action social-action-view"
                                            data-action="ver"
                                            data-beneficiary-id="<?= (int) ($ben["id"] ?? 0) ?>"
                                            data-beneficiary='<?= json_encode($ben, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS) ?>'
                                            aria-label="Ver detalles del beneficiario"
                                        >Ver</button>

                                        <button
                                            type="button"
                                            class="social-action social-action-edit"
                                            data-action="editar"
                                            data-beneficiary-id="<?= (int) ($ben["id"] ?? 0) ?>"
                                            aria-label="Editar beneficiario"
                                            title="Editar"
                                        >Editar</button>

                                        <button
                                            type="button"
                                            class="social-action social-action-delete"
                                            data-action="eliminar"
                                            data-beneficiary-id="<?= (int) ($ben["id"] ?? 0) ?>"
                                            data-beneficiary-label="<?= socialEscape(($ben["name"] ?? "") . " " . ($ben["lastname"] ?? "")) ?>"
                                            aria-label="Eliminar beneficiario"
                                            title="Eliminar"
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
            Mostrando 0 beneficiarios
        </p>

        <nav class="pagination" id="pagination" aria-label="Paginación de beneficiarios">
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

<!-- MODAL DE DETALLES / HISTORIAL -->
<div class="modal-overlay" id="beneficiary-modal" aria-hidden="true">
    <section class="modal-beneficiary" role="dialog" aria-modal="true" aria-labelledby="beneficiary-modal-title">
        <header class="modal-header">
            <div>
                <h2 id="beneficiary-modal-title">Información del beneficiario</h2>
                <p>Datos registrados en el sistema y expediente social.</p>
            </div>
            <button type="button" class="modal-close" id="close-beneficiary-modal" aria-label="Cerrar detalles">
                ✕
            </button>
        </header>
        <div class="modal-body" id="beneficiary-modal-body"></div>
        <footer class="modal-footer">
            <button type="button" class="modal-button modal-button-close" id="btn-close-modal">
                Cerrar
            </button>
        </footer>
    </section>
</div>

<!-- MODAL ELIMINAR BENEFICIARIO -->
<div id="delete-modal" class="modal-overlay">
    <div class="delete-modal">
        <div class="delete-icon">!</div>
        <h3>¿Eliminar beneficiario?</h3>
        <p id="delete-beneficiary-text">¿Estás seguro de que deseas eliminar este beneficiario?</p>
        <span class="delete-warning">Esta acción no se puede deshacer.</span>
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
    window.esAdministracionCentral = <?= $esAdministracionCentral ? "true" : "false" ?>;
    window.usuarioActualId = <?= $usuarioActualId ?>;
    window.sedeActual = <?= json_encode($houseActual, JSON_UNESCAPED_UNICODE) ?>;
</script>