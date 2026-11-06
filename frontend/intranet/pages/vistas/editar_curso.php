<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    exit("Tu sesión ha expirado.");
}

$accessToken = $_SESSION["access_token"] ?? "";

// Captura robusta del ID ya sea por POST, GET o sessionStorage compartido
$cursoId = 0;
if (isset($_POST["id"]) && is_numeric($_POST["id"])) {
    $cursoId = (int)$_POST["id"];
} elseif (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    $cursoId = (int)$_GET["id"];
} elseif (isset($_SESSION["curso_edit_id"]) && is_numeric($_SESSION["curso_edit_id"])) {
    $cursoId = (int)$_SESSION["curso_edit_id"];
}

$modalidades = [
    "Online" => "Online",
    "Presencial" => "Presencial",
    "Híbrido" => "Híbrido",
];
?>

<!-- ============================================================ -->
<!-- EDITAR CURSO -->
<!-- ============================================================ -->
<section class="create-user-page courses-create-page">
    <div class="page-header">
        <nav class="breadcrumb" aria-label="Ruta de navegación">
            <a href="?vista=formacion" data-vista="formacion" onclick="event.preventDefault(); window.cargarVistaIntranet('formacion');">
                Formación
            </a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Editar curso</span>
        </nav>
        <h1>Editar curso</h1>
        <p>Modifica los detalles, la programación o la portada del programa formativo.</p>
    </div>

    <!-- ESTADO DE CARGA -->
    <div id="curso-edit-loading" style="padding: 40px; text-align: center; color: var(--text-muted);">
        <p>Cargando información del curso...</p>
    </div>

    <!-- ESTADO DE ERROR -->
    <div id="curso-edit-error" hidden style="padding: 30px; background: #FFF5F5; border: 1px solid #E5B8B8; border-radius: 8px; text-align: center; color: #A63434; margin-bottom: 20px;">
        <p id="curso-edit-error-text" style="margin: 0 0 15px; font-weight: 600;"></p>
        <button type="button" class="button-secondary" id="btn-retry-curso" style="background: #FFFFFF;">
            Reintentar
        </button>
    </div>

    <!-- FORMULARIO PRINCIPAL -->
    <div class="form-card">
        <form id="editar-curso-form" autocomplete="off" enctype="multipart/form-data" data-curso-id="<?= $cursoId ?>" hidden>

            <!-- INFORMACIÓN GENERAL DEL CURSO -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>Información general</h2>
                    <p>Detalles principales y objetivos del programa.</p>
                </div>
                <div class="form-grid">
                    <div class="input-group">
                        <label for="title">Título del curso</label>
                        <input type="text" id="title" name="title" maxlength="150" placeholder="Ej. Primeros Auxilios Básicos" required>
                    </div>

                    <div class="input-group">
                        <label for="category">Categoría</label>
                        <input type="text" id="category" name="category" maxlength="100" placeholder="Ej. Salud y Emergencias" required>
                    </div>

                    <div class="input-group">
                        <label for="modality">Modalidad</label>
                        <select id="modality" name="modality" required>
                            <option value="">Selecciona una modalidad</option>
                            <?php foreach ($modalidades as $modales): ?>
                                <option value="<?= htmlspecialchars($modales, ENT_QUOTES, "UTF-8") ?>">
                                    <?= htmlspecialchars($modales, ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="duration">Duración (Días)</label>
                        <input type="number" id="duration" name="duration" min="1" max="10000" placeholder="Ej. 5" required>
                    </div>

                    <div class="input-group" style="grid-column: 1 / -1;">
                        <label for="description">Descripción general</label>
                        <textarea id="description" name="description" rows="4" maxlength="2000" placeholder="Detalle el contenido, temario y objetivos de aprendizaje..." required style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; font: inherit;"></textarea>
                    </div>
                </div>
            </div>

            <!-- CONFIGURACIÓN Y PORTADA CON PREVISUALIZACIÓN -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>Imagen de portada</h2>
                    <p>Actualiza la miniatura representativa del curso.</p>
                </div>
                <div class="form-grid" style="align-items: center;">
                    <div class="input-group">
                        <label for="course_image">Nueva imagen de portada (Opcional)</label>
                        <input type="file" id="course_image" name="course_image" accept=".jpg,.jpeg,.png,.webp">
                        <small style="color: var(--text-muted); font-size: 12px; margin-top: 4px; display: block;">Formatos permitidos: JPG, PNG, WEBP (Máx. 5 MB).</small>
                    </div>

                    <div class="input-group">
                        <label>Previsualización de la miniatura</label>
                        <div id="preview-container" style="width: 120px; height: 80px; border: 1px dashed var(--border); border-radius: 8px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #F4F6F9;">
                            <img id="image-preview" src="" alt="Sin portada" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                            <span id="preview-placeholder" style="font-size: 11px; color: var(--text-muted); text-align: center; padding: 4px;">Sin imagen</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BOTONES -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="cancelar-editar-curso" onclick="window.cargarVistaIntranet('formacion');">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="editar-curso-submit">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
</section>