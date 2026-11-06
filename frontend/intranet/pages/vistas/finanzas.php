<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — GESTIÓN DE FINANZAS Y DOCUMENTOS PDF
|--------------------------------------------------------------------------
| Vista incluida desde intranet.php?vista=finanzas.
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

$documentsList = [];
$errorFinanzas = "";

/*-------------------------------------------------------------------------
| COMPROBAR SESIÓN
--------------------------------------------------------------------------*/
if (!is_string($accessToken) || trim($accessToken) === "") {
    $errorFinanzas = "No se encontró una sesión válida.";
}

/*-------------------------------------------------------------------------
| OBTENER DATOS DEL USUARIO ACTUAL
--------------------------------------------------------------------------*/
if ($errorFinanzas === "" && !is_array($usuarioActualData)) {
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

if ($errorFinanzas === "" && !is_array($usuarioActualData)) {
    $errorFinanzas = "No se pudieron obtener los datos de tu sesión.";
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
| CONSULTAR LISTADO DE DOCUMENTOS FINANCIEROS EN FASTAPI
--------------------------------------------------------------------------*/
if ($errorFinanzas === "") {
    $apiUrl = API_BASE_URL . "/api/finanzas/documentos";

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
        $errorFinanzas = "No se pudo conectar con el servidor de finanzas.";
    } else {
        $datos = json_decode($respuesta, true);

        if ($codigoHttp !== 200) {
            $detalle = is_array($datos) ? ($datos["detail"] ?? null) : null;
            $errorFinanzas = is_string($detalle) ? $detalle : "No se pudo consultar el registro de documentos.";
        } elseif (!is_array($datos)) {
            $errorFinanzas = "La API devolvió una respuesta no válida.";
        } else {
            if (array_is_list($datos)) {
                $documentsList = $datos;
            } elseif (is_array($datos)) {
                $documentsList = $datos["documents"] ?? $datos["documentos"] ?? $datos["data"] ?? $datos["items"] ?? [];
            } else {
                $documentsList = [];
            }

            if (!is_array($documentsList)) {
                $errorFinanzas = "La respuesta de finanzas no contiene una lista reconocible.";
                $documentsList = [];
            }
        }
    }
}

/*-------------------------------------------------------------------------
| FUNCIÓN DE ESCAPE LOCAL
--------------------------------------------------------------------------*/
function finanzasEscape($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}
?>
<section class="finance-page">

    <!-- ENCABEZADO DEL MÓDULO -->
    <header class="social-header">
        <div class="social-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current">Finanzas y RRHH</span>
            </nav>

            <h1>Gestión Documental y Solicitudes</h1>
            <p>
                Emisión de solicitudes de pago, reembolsos, fondos por rendir y control de comprobantes con verificación.
            </p>
        </div>

        <button class="btn-create" id="btn-nuevo-documento" type="button" onclick="window.cargarVistaIntranet('crear_documento');">
            <span aria-hidden="true">+</span>
            Emitir Solicitud de Pago
        </button>
    </header>

    <!-- BARRA DE BÚSQUEDA -->
    <div class="finance-toolbar social-toolbar">
        <div class="finance-search" style="width: 100%;">
            <label for="finance-search">Buscar documento</label>
            <input
                type="search"
                id="finance-search"
                placeholder="Nombre de archivo, tipo de documento, estado o ID..."
                autocomplete="off"
            >
        </div>
    </div>

    <!-- TABLA DE DOCUMENTOS -->
    <section class="beneficiaries-card" aria-label="Listado de documentos financieros">
        <div class="beneficiaries-table-container">
            <table class="beneficiaries-table">
                <thead>
                    <tr>
                        <th scope="col">N°</th>
                        <th scope="col">Folio / Archivo</th>
                        <th scope="col">Módulo</th>
                        <th scope="col">Tipo de Documento</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Fecha de Creación</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody id="finance-table-body">
                    <?php if ($errorFinanzas !== ""): ?>
                        <tr>
                            <td colspan="7" class="social-empty">
                                <?= finanzasEscape($errorFinanzas) ?>
                            </td>
                        </tr>
                    <?php elseif (empty($documentsList)): ?>
                        <tr>
                            <td colspan="7" class="social-empty">
                                No hay documentos generados en el sistema.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($documentsList as $index => $docItem): ?>
                            <?php
                                $docId = (int) ($docItem["id"] ?? 0);
                                $docModule = trim((string) ($docItem["module"] ?? "finanzas"));
                                $docType = trim((string) ($docItem["document_type"] ?? "solicitud_pago"));
                                $docFilename = trim((string) ($docItem["filename"] ?? "documento.pdf"));
                                $docStatus = trim((string) ($docItem["status"] ?? "Generado"));
                                $docCreatedAt = trim((string) ($docItem["created_at"] ?? ""));

                                $statusClass = match(strtolower($docStatus)) {
                                    'aprobado', 'generado' => 'finance-semaforo-generado',
                                    'pendiente' => 'finance-semaforo-pendiente',
                                    'rechazado', 'anulado' => 'finance-semaforo-anulado',
                                    default => 'finance-semaforo-generado'
                                };

                                $searchText = implode(" ", [
                                    (string) $docId,
                                    $docModule,
                                    $docType,
                                    $docFilename,
                                    $docStatus,
                                    $docCreatedAt
                                ]);
                            ?>
                            <tr
                                data-document-id="<?= $docId ?>"
                                data-search="<?= finanzasEscape($searchText) ?>"
                            >
                                <td><?= $index + 1 ?></td>
                                <td><strong>FIN-<?= $docId ?></strong><br><small style="color: var(--text-muted);"><?= finanzasEscape($docFilename) ?></small></td>
                                <td>
                                    <span class="finance-type-badge">
                                        <?php 
                                            $moduloNormalizado = strtolower(trim($docModule));
                                            if ($moduloNormalizado === 'rrhh') {
                                                echo 'Recursos Humanos';
                                            } else {
                                                echo finanzasEscape(ucfirst($docModule));
                                            }
                                        ?>
                                    </span>
                                </td>
                                <td><?= finanzasEscape(ucfirst(str_replace('_', ' ', $docType))) ?></td>
                                <td>
                                    <span class="finance-semaforo <?= finanzasEscape($statusClass) ?>">
                                        <span aria-hidden="true">●</span>
                                        <?= finanzasEscape($docStatus) ?>
                                    </span>
                                </td>
                                <td><?= finanzasEscape(substr($docCreatedAt, 0, 10)) ?></td>
                                <td>
                                    <div class="social-actions">
                                        <button
                                            type="button"
                                            class="social-action social-action-download"
                                            data-action="descargar"
                                            data-document-id="<?= $docId ?>"
                                        >Descargar PDF</button>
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
            Mostrando <?= count($documentsList) ?> documentos
        </p>

        <nav class="pagination" id="pagination" aria-label="Paginación de documentos">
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

<script>
    window.esHostMaster = <?= $esHostMaster ? "true" : "false" ?>;
    window.usuarioActualId = <?= $usuarioActualId ?>;
    window.sedeActual = <?= json_encode($houseActual, JSON_UNESCAPED_UNICODE) ?>;
</script>