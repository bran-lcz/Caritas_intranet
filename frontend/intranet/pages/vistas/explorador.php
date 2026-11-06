<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — EXPLORADOR DE ARCHIVOS (HOST MASTER)
|--------------------------------------------------------------------------
| Vista exclusiva para la auditoría de almacenamiento y sistema.
--------------------------------------------------------------------------*/

$usuarioActualId = (int)($_SESSION["usuario_id"] ?? 0);
$accessToken     = $_SESSION["access_token"] ?? "";
$usuarioActualData = $_SESSION["usuario_data"] ?? null;

require_once __DIR__ . "/../../../includes/config.php";

if (!is_array($usuarioActualData) && !empty($accessToken)) {
    $ch = curl_init(API_BASE_URL . "/api/users/me");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]);
    $responseMe = curl_exec($ch);
    $httpCodeMe = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($responseMe !== false && $httpCodeMe === 200) {
        $datosMe = json_decode($responseMe, true);
        if (is_array($datosMe) && ($datosMe["success"] ?? false)) {
            $usuarioActualData = $datosMe["user"] ?? null;
            if (is_array($usuarioActualData)) {
                $_SESSION["usuario_data"] = $usuarioActualData;
            }
        }
    }
}

$rolActual = "";
if (is_array($usuarioActualData)) {
    $rolActual = trim((string)($usuarioActualData["role"] ?? ""));
}

$esHostMaster = strtolower($rolActual) === "host master";

if (!$esHostMaster) {
    echo '
    <section class="social-page">
        <div class="beneficiaries-card" style="padding: 40px; text-align: center;">
            <div class="social-message social-message-error" style="max-width: 500px; margin: 0 auto;">
                <strong>Acceso denegado</strong>
                <span>Esta sección de mantenimiento e infraestructura es exclusiva para el Host Master.</span>
            </div>
        </div>
    </section>';
    return;
}
?>
<section class="explorer-page">
    
    <!-- ENCABEZADO CON BOTÓN DE FASTAPI ARRIBA -->
    <header class="social-header">
        <div class="social-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current" id="explorer-breadcrumb-text">Mantenimiento / Explorador de Almacenamiento</span>
            </nav>
            <h1 id="explorer-title">Explorador de Archivos y Entorno</h1>
            <p id="explorer-subtitle">Audita la estructura de directorios del proyecto y vigila el consumo de almacenamiento en tiempo real.</p>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <!-- BOTÓN DE PAPELERA -->
            <button type="button" id="btn-toggle-trash" class="button-primary" style="background-color: #d97706; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; border: none; cursor: pointer;">
                <span>🗑️</span>
                Papelera
            </button>
            <a href="<?php echo API_BASE_URL; ?>/docs" target="_blank" rel="noopener noreferrer" class="button-primary" style="background-color: #28a745; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                <span>⚡</span>
                Abrir FastAPI (Swagger)
            </a>
        </div>
    </header>

    <!-- TARJETAS DE ALMACENAMIENTO HÍBRIDO -->
    <div class="dashboard-grid" style="margin-bottom: 20px;" id="explorer-metrics-wrapper">
        <div class="beneficiaries-card metric-card">
            <div class="metric-icon metric-users">💾</div>
            <div>
                <span class="metric-label">Almacenamiento Total</span>
                <h3 id="storage-total" class="metric-value">—</h3>
            </div>
        </div>
        <div class="beneficiaries-card metric-card">
            <div class="metric-icon metric-courses">📊</div>
            <div>
                <span class="metric-label">Espacio Usado</span>
                <h3 id="storage-used" class="metric-value">—</h3>
            </div>
        </div>
        <div class="beneficiaries-card metric-card">
            <div class="metric-icon metric-docs">🟢</div>
            <div>
                <span class="metric-label">Espacio Libre</span>
                <h3 id="storage-free" class="metric-value">—</h3>
            </div>
        </div>
    </div>

    <!-- BARRA DE RUTA Y CONTROLES AMPLIADOS -->
    <section class="beneficiaries-card explorer-toolbar-card" id="explorer-toolbar-section">
        <div class="explorer-path-wrapper">
            <strong>Ruta actual:</strong>
            <span id="explorer-current-path">.</span>
        </div>
        <div class="explorer-actions-wrapper" style="border-top: none; padding-top: 0; justify-content: space-between; display: flex; align-items: center; width: 100%; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="button" class="button-primary" id="btn-explorer-up" style="display: none;">
                    ⬆ Carpeta Superior
                </button>
                <button type="button" id="btn-nueva-carpeta" style="background: #0284c7; color: #fff; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600;">
                    📁 Nueva Carpeta
                </button>
                <button type="button" id="btn-nuevo-archivo" style="background: #4f46e5; color: #fff; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600;">
                    📄 Nuevo Archivo
                </button>
                <label for="input-file-upload" style="background: #28a745; color: #fff; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; margin: 0;">
                    📤 Subir
                </label>
                <input type="file" id="input-file-upload" style="display: none;" multiple>
            </div>
            <button type="button" id="btn-toggle-view" class="button-primary" style="background-color: #4f46e5;">
                🔲 Cambiar a Cuadrícula
            </button>
        </div>
    </section>

    <!-- CONTENEDOR CON SOPORTE DRAG & DROP -->
    <section class="beneficiaries-card" id="drop-zone-container" aria-label="Estructura de archivos" style="position: relative;">
        <!-- CONTENEDOR HÍBRIDO (SOPORTA TABLA Y CUADRÍCULA) -->
        
        <!-- Vista de Tabla Tradicional -->
        <div class="beneficiaries-table-container" id="view-table-container">
            <table class="beneficiaries-table">
                <thead>
                    <tr>
                        <th scope="col" style="width: 45px; text-align: center;">🗹</th>
                        <th scope="col" style="width: 60px;">Tipo</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Tamaño</th>
                        <th scope="col">Última Modificación</th>
                        <th scope="col" style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="explorer-table-body">
                    <tr>
                        <td colspan="6" class="social-empty">Cargando directorio del sistema...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Vista de Cuadrícula tipo Tablet (Oculta por defecto) -->
        <div id="view-grid-container" style="display: none; padding: 20px;">
            <div id="explorer-grid-body" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 20px;">
                <!-- Los elementos se cargan dinámicamente aquí -->
            </div>
        </div>
    </section>
</section>

<script>
    window.explorerAccessToken = <?= json_encode($accessToken, JSON_UNESCAPED_UNICODE) ?>;
</script>