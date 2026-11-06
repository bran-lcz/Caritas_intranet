<?php
declare(strict_types=1);

$equipoId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

$equipoId = ($equipoId !== false && $equipoId !== null && $equipoId > 0)
    ? $equipoId
    : 0;

$categorias = [
    "computadoras"     => "Computadoras",
    "impresoras"       => "Impresoras",
    "pantallas"        => "Pantallas y monitores",
    "telefonos"        => "Teléfonos",
    "videovigilancias" => "Videovigilancia",
    "accesorios"       => "Accesorios",
];

$equipoTipo = trim(
    (string) ($_GET["categoria"] ?? $_GET["tipo"] ?? "")
);

if (!array_key_exists($equipoTipo, $categorias)) {
    $equipoTipo = "";
}
?>
<section class="edit-equipment-page" id="editar-equipo-page" data-id="<?= htmlspecialchars((string) $equipoId, ENT_QUOTES, "UTF-8") ?>" data-tipo="<?= htmlspecialchars($equipoTipo, ENT_QUOTES, "UTF-8") ?>">

    <!-- ENCABEZADO -->
    <header class="page-header">
        <nav class="breadcrumb" aria-label="Ruta de navegación">
            <a href="?vista=catastro"
               onclick="event.preventDefault(); window.cargarVistaIntranet('catastro')">
                Catastro Técnico
            </a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Editar equipo</span>
        </nav>

        <h1>Editar equipo</h1>
        <p>
            Actualiza la información técnica, ubicación y estado
            del equipo registrado en Cáritas.
        </p>
    </header>

    <!-- FORMULARIO -->
    <div class="form-card">

        <form id="form-editar-equipo" autocomplete="off" novalidate>

            <!-- ESTADO DE CARGA -->
            <div id="edit-equipment-loading" class="equipment-empty-state" role="status">
                <div class="equipment-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M12 3v3"></path>
                        <path d="M12 18v3"></path>
                        <path d="M3 12h3"></path>
                        <path d="M18 12h3"></path>
                        <circle cx="12" cy="12" r="6"></circle>
                    </svg>
                </div>
                <h3>Cargando información</h3>
                <p>Estamos consultando los datos del equipo.</p>
            </div>

            <!-- CAMPOS DINÁMICOS -->
            <div id="edit-equipment-fields" aria-live="polite" hidden>
                <!-- Generados mediante editar_equipo.js -->
            </div>

            <!-- MENSAJE DE ERROR -->
            <div id="edit-equipment-error"
                 class="edit-equipment-alert"
                 role="alert"
                 hidden></div>

            <div class="form-info">
                <strong>Importante</strong>
                <p>
                    Verifica los cambios antes de guardar. Los campos
                    obligatorios deben completarse y la información
                    debe corresponder al equipo seleccionado.
                </p>
            </div>

            <!-- ACCIONES -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="btn-cancelar-edicion">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="btn-guardar-edicion" disabled>
                    Guardar cambios
                </button>
            </div>

        </form>
    </div>
</section>