<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — DASHBOARD / INICIO
|--------------------------------------------------------------------------
| Vista incluida desde intranet.php?vista=inicio.
--------------------------------------------------------------------------*/

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    exit("Sesión no válida.");
}

$nombreUsuario = h($_SESSION["nombre"] ?? $_SESSION["usuario"] ?? "Colaborador");
$rolUsuario = h($_SESSION["rol"] ?? "Usuario");
$sedeUsuario = h($_SESSION["casa"] ?? "Administración Central");
?>

<section class="dashboard-page">

    <!-- ENCABEZADO DE BIENVENIDA -->
    <header class="social-header">
        <div class="social-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current">Panel Principal</span>
            </nav>
            <h1>Hola, <?= $nombreUsuario ?> 👋</h1>
            <p>Resumen general y métricas en tiempo real de los módulos de la Intranet Cáritas.</p>
        </div>

        <!-- FILTROS GLOBALES DEL DASHBOARD -->
        <div class="dashboard-filters">
            <select id="dashboard-filter-house" class="form-select">
                <option value="">Todas las Sedes</option>
                <option value="Administración central">Administración Central</option>
                <option value="Casa Cáritas">Casa Cáritas</option>
                <option value="Casa Esperanza">Casa Esperanza</option>
                <option value="Hogar San José">Hogar San José</option>
                <option value="Parroquia">Parroquia</option>
            </select>
            <button type="button" class="btn-dashboard-action btn-refresh" id="btn-refresh-metrics">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.65-5.65"/></svg>
                Actualizar
            </button>
        </div>
    </header>

    <!-- =========================================================
         MÉTRICAS PRINCIPALES
    ========================================================= -->
    <div class="dashboard-grid">
        
        <!-- Usuarios -->
        <div class="beneficiaries-card metric-card">
            <div class="metric-icon metric-users">👥</div>
            <div>
                <span class="metric-label">Usuarios Registrados</span>
                <h3 id="metric-total-users" class="metric-value">—</h3>
            </div>
        </div>

        <!-- Cursos -->
        <div class="beneficiaries-card metric-card">
            <div class="metric-icon metric-courses">📚</div>
            <div>
                <span class="metric-label">Cursos Activos</span>
                <h3 id="metric-active-courses" class="metric-value">—</h3>
            </div>
        </div>

        <!-- Finanzas -->
        <div class="beneficiaries-card metric-card">
            <div class="metric-icon metric-docs">📄</div>
            <div>
                <span class="metric-label">Documentos Emitidos</span>
                <h3 id="metric-total-documents" class="metric-value">—</h3>
            </div>
        </div>

        <!-- Inventario -->
        <div class="beneficiaries-card metric-card">
            <div class="metric-icon metric-products">📦</div>
            <div>
                <span class="metric-label">Productos en Inventario</span>
                <h3 id="metric-total-products" class="metric-value">—</h3>
            </div>
        </div>

    </div>

    <!-- =========================================================
         SECCIÓN DE GRÁFICOS ESTADÍSTICOS
    ========================================================= -->
    <div class="dashboard-charts-grid">
        
        <!-- 1. Gráfico de Catastro Técnico -->
        <div class="beneficiaries-card chart-card">
            <h3>💻 Catastro Técnico (Equipos)</h3>
            <div class="chart-container">
                <canvas id="chartCatastro"></canvas>
            </div>
        </div>

        <!-- 2. Gráfico de Atención Social -->
        <div class="beneficiaries-card chart-card">
            <h3>🤝 Atención Social (Beneficiarios)</h3>
            <div class="chart-container">
                <canvas id="chartBeneficiarios"></canvas>
            </div>
        </div>

    </div>

    <!-- 3. Gráfico de Inventario (Ubicado Abajo) -->
    <div class="dashboard-full-chart">
        <div class="beneficiaries-card chart-card chart-card-wide">
            <h3>📦 Movimientos de Inventario (Entradas vs Salidas)</h3>
            <div class="chart-container-wide">
                <canvas id="chartInventario"></canvas>
            </div>
        </div>
    </div>

    <!-- =========================================================
         ACCESOS RÁPIDOS Y SESIÓN
    ========================================================= -->
    <div class="dashboard-bottom-grid">
        <div class="beneficiaries-card info-card">
            <h3>🚀 Accesos Directos por Módulo</h3>
            <div class="quick-access-buttons">
                <button type="button" class="btn-dashboard-action btn-module-primary" onclick="window.cargarVistaIntranet('formacion');">Gestionar Formación</button>
                <button type="button" class="btn-dashboard-action btn-module-success" onclick="window.cargarVistaIntranet('finanzas');">Módulo Finanzas</button>
                <button type="button" class="btn-dashboard-action btn-module-secondary" onclick="window.cargarVistaIntranet('perfil');">Mi Cuenta</button>
            </div>
        </div>
    </div>
</section>