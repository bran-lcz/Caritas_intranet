<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    exit("Tu sesión ha expirado.");
}

$modalidades = [
    "Online" => "Online",
    "Presencial" => "Presencial",
    "Híbrido" => "Híbrido",
];
?>

<!-- ============================================================ -->
<!-- CREAR CURSO -->
<!-- ============================================================ -->
<section class="create-user-page courses-create-page">
    <div class="page-header">
        <nav class="breadcrumb" aria-label="Ruta de navegación">
            <a href="?vista=formacion" data-vista="formacion" onclick="event.preventDefault(); window.cargarVistaIntranet('formacion');">
                Formación
            </a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Registrar nuevo curso</span>
        </nav>
        <h1>Registrar nuevo curso</h1>
        <p>Añade una nueva capacitación o programa formativo al catálogo de Cáritas.</p>
    </div>

    <div class="form-card">
        <form id="crear-curso-form" autocomplete="off" enctype="multipart/form-data">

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

            <!-- CONFIGURACIÓN Y MULTIMEDIA -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>Configuración y portada</h2>
                    <p>Estado inicial del curso y opcionalmente una imagen representativa.</p>
                </div>
                <div class="form-grid">
                    <div class="input-group">
                        <label for="is_active">Disponibilidad inicial</label>
                        <select id="is_active" name="is_active" required>
                            <option value="1" selected>Disponible / Activo</option>
                            <option value="0">No disponible / Inactivo</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="course_image">Imagen de portada (Opcional)</label>
                        <input type="file" id="course_image" name="course_image" accept=".jpg,.jpeg,.png,.webp">
                        <small style="color: var(--text-muted); font-size: 12px; margin-top: 4px; display: block;">Formatos permitidos: JPG, PNG, WEBP (Máx. 5 MB).</small>
                    </div>
                </div>
            </div>

            <!-- BOTONES -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="cancelar-crear-curso" onclick="window.cargarVistaIntranet('formacion');">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="crear-curso-submit">
                    Registrar curso
                </button>
            </div>
        </form>
    </div>
</section>