<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    exit("Tu sesión ha expirado.");
}

$categorias = [
    "computadoras" => "Computadoras",
    "impresoras" => "Impresoras",
    "pantallas" => "Pantallas y monitores",
    "telefonos" => "Teléfonos",
    "videovigilancias" => "Videovigilancia",
    "accesorios" => "Accesorios",
];

$sedes = [
    "Administración central",
    "Casa Cáritas",
    "Casa Esperanza",
    "Hogar San José",
];
?>

<section class="create-equipment-page">

    <!-- ENCABEZADO -->
    <header class="page-header">
        <nav class="breadcrumb" aria-label="Ruta de navegación">
            <a href="?vista=catastro"
               onclick="event.preventDefault(); window.cargarVistaIntranet('catastro')">
                Catastro Técnico
            </a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Ingresar equipo</span>
        </nav>

        <h1>Ingresar equipo</h1>

        <p>
            Registra un nuevo equipo tecnológico y asígnalo a su sede
            correspondiente.
        </p>
    </header>

    <!-- FORMULARIO -->
    <div class="form-card">

        <form id="ingresar-equipo-form" autocomplete="off">

            <!-- TIPO DE EQUIPO -->
            <section class="form-section">

                <div class="form-section-header">
                    <h2>Tipo de equipo</h2>
                    <p>
                        Selecciona la categoría para mostrar los campos
                        correspondientes al equipo que deseas registrar.
                    </p>
                </div>

                <div class="form-grid">

                    <div class="input-group">
                        <label for="equipment-type">
                            Categoría del equipo
                        </label>

                        <select id="equipment-type"
                                name="equipment_type"
                                required>
                            <option value="">
                                Selecciona una categoría
                            </option>

                            <?php foreach ($categorias as $valor => $nombre): ?>
                                <option value="<?= htmlspecialchars(
                                    $valor,
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>">
                                    <?= htmlspecialchars(
                                        $nombre,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <p class="input-help">
                            Los campos se adaptarán según la categoría elegida.
                        </p>
                    </div>

                </div>
            </section>

            <!-- CAMPOS DINÁMICOS -->
            <div id="dynamic-form" aria-live="polite">

                <div class="equipment-empty-state">
                    <div class="equipment-empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="4" width="18" height="13" rx="2"/>
                            <path d="M8 21h8M12 17v4"/>
                        </svg>
                    </div>

                    <h3>Comencemos con el registro</h3>

                    <p>
                        Selecciona una categoría para completar la información
                        técnica del equipo.
                    </p>
                </div>

            </div>

            <!-- ACCIONES -->
            <div class="form-actions">

                <button type="button"
                        class="button-secondary"
                        id="cancelar-ingreso-equipo">
                    Cancelar
                </button>

                <button type="submit"
                        class="button-primary"
                        id="ingresar-equipo-submit"
                        disabled>
                    Registrar equipo
                </button>

            </div>

        </form>
    </div>

</section>