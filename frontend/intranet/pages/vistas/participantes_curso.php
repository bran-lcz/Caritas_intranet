<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — DETALLE DE CURSO Y PARTICIPANTES
|--------------------------------------------------------------------------
| Vista para ver la información del curso y su listado de inscritos.
--------------------------------------------------------------------------*/

require_once __DIR__ . "/../../../includes/config.php";

$accessToken = $_SESSION["access_token"] ?? "";
$courseId = 0;
if (isset($_GET["id"]) && filter_var($_GET["id"], FILTER_VALIDATE_INT)) {
    $courseId = (int) $_GET["id"];
} elseif (isset($_POST["id"]) && filter_var($_POST["id"], FILTER_VALIDATE_INT)) {
    $courseId = (int) $_POST["id"];
} elseif (isset($_SESSION["current_course_id"]) && (int)$_SESSION["current_course_id"] > 0) {
    $courseId = (int) $_SESSION["current_course_id"];
}

// Si viene por la función de la intranet, guardamos en sesión por si acaso
if ($courseId > 0) {
    $_SESSION["current_course_id"] = $courseId;
}

$cursoData = null;
$participantesList = [];
$errorParticipantes = "";

if ($courseId <= 0) {
    $errorParticipantes = "ID de curso no válido.";
}

/*-------------------------------------------------------------------------
| 1. OBTENER INFORMACIÓN DEL CURSO
--------------------------------------------------------------------------*/
if ($errorParticipantes === "" && !empty($accessToken)) {
    $ch = curl_init(API_BASE_URL . "/api/formacion/cursos/" . $courseId);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken,
        ],
    ]);

    $respCurso = curl_exec($ch);
    $codeCurso = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($codeCurso === 200 && $respCurso) {
        $dataC = json_decode($respCurso, true);
        if ($dataC && ($dataC["success"] ?? false)) {
            $cursoData = $dataC["course"] ?? null;
        }
    }
    if (!$cursoData) {
        $errorParticipantes = "No se pudo cargar la información del curso.";
    }
}

/*-------------------------------------------------------------------------
| 2. OBTENER LISTA DE PARTICIPANTES INSCRITOS
--------------------------------------------------------------------------*/
if ($errorParticipantes === "" && !empty($accessToken)) {
    $ch = curl_init(API_BASE_URL . "/api/formacion/cursos/" . $courseId . "/participantes");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken,
        ],
    ]);

    $respPart = curl_exec($ch);
    $codePart = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($codePart === 200 && $respPart) {
        $dataP = json_decode($respPart, true);
        if ($dataP && ($dataP["success"] ?? false)) {
            $participantesList = $dataP["participants"] ?? [];
        }
    }
}

function escPart($val): string {
    return htmlspecialchars((string)($val ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
?>

<section class="social-page course-participants-page" data-course-id="<?= $courseId ?>">

    <!-- ENCABEZADO Y NAVEGACIÓN -->
    <header class="social-header">
        <div class="social-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <a href="#" onclick="window.cargarVistaIntranet('formacion'); return false;">Formación</a>
                <span class="breadcrumb-separator">/</span>
                <span class="breadcrumb-current">Participantes del Curso</span>
            </nav>
            <h1>Gestión de Participantes</h1>
            <p>Monitoreo de inscritos y detalles del curso seleccionado.</p>
        </div>

        <button class="btn-create" type="button" onclick="window.cargarVistaIntranet('formacion');">
            ← Volver al catálogo
        </button>
    </header>

    <?php if ($errorParticipantes !== ""): ?>
        <div class="social-empty" style="padding: 2rem; background: #fff; border-radius: 8px; text-align: center; color: #dc3545;">
            <?= escPart($errorParticipantes) ?>
        </div>
    <?php else: ?>

        <!-- SECCIÓN 1: INFORMACIÓN Y MINIATURA DEL CURSO -->
        <div class="beneficiaries-card" style="display: flex; align-items: flex-start; gap: 24px; padding: 24px; margin-bottom: 24px; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
            <?php if (!empty($cursoData["image_url"])): ?>
                <img src="<?= API_BASE_URL . "/uploads/" . escPart($cursoData["image_url"]) ?>" alt="Miniatura del curso" style="width: 240px; height: 140px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border); flex-shrink: 0;">
            <?php else: ?>
                <div style="width: 240px; height: 140px; background: #f0f0f0; display: flex; align-items: center; justify-content: center; border-radius: 8px; color: #888; font-size: 0.9rem; flex-shrink: 0; border: 1px solid var(--border);">
                    Sin imagen
                </div>
            <?php endif; ?>

            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 8px;">
                    <span class="social-house-badge"><?= escPart($cursoData["category"] ?? "") ?></span>
                    <span style="font-size: 13px; color: var(--text-muted);">Modalidad: <strong><?= escPart($cursoData["modality"] ?? "") ?></strong></span>
                    <span style="font-size: 13px; color: var(--text-muted);">Duración: <strong><?= escPart($cursoData["duration"] ?? 0) ?> días</strong></span>
                </div>
                
                <h2 style="margin-bottom: 6px; color: var(--caritas-blue); font-size: 1.25rem; font-weight: 700;"><?= escPart($cursoData["title"] ?? "") ?></h2>
                
                <p style="color: var(--text-muted); font-size: 13.5px; line-height: 1.5; margin: 0;">
                    <?= nl2br(escPart($cursoData["description"] ?? "Sin descripción")) ?>
                </p>
            </div>
        </div>

        <!-- SECCIÓN 2: TABLA DE PARTICIPANTES INSCRITOS -->
        <section class="beneficiaries-card course-table-card" aria-label="Listado de participantes">
            <div class="course-table-header" style="padding: 20px 24px; border-bottom: 1px solid var(--border); background: var(--surface);">
                <h3 style="font-size: 16px; color: var(--caritas-blue); font-weight: 700; margin: 0;">
                    Colaboradores / Postulantes Inscritos (<?= count($participantesList) ?>)
                </h3>
            </div>

            <div class="beneficiaries-table-container">
                <table class="beneficiaries-table">
                    <thead>
                        <tr>
                            <th scope="col">N°</th>
                            <th scope="col">Nombre completo</th>
                            <th scope="col">RUT</th>
                            <th scope="col">% RSH</th>
                            <th scope="col">Correo</th>
                            <th scope="col">Teléfono</th>
                            <th scope="col">Estado</th>
                            <th scope="col" style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($participantesList)): ?>
                            <tr>
                                <td colspan="8" class="social-empty">
                                    No hay participantes inscritos en este curso todavía.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($participantesList as $index => $p): ?>
                                <?php 
                                    $fullName = escPart($p["first_name"] ?? "") . " " . escPart($p["last_name"] ?? ""); 
                                    $estado = escPart($p["enrollment_status"] ?? "Pendiente");
                                    $estadoLower = strtolower($estado);
                                    
                                    $badgeClass = "courses-semaforo-vigente";
                                    if ($estadoLower === "rechazado") $badgeClass = "courses-semaforo-vencido";
                                    if ($estadoLower === "pendiente") $badgeClass = "courses-semaforo-por-verificar";

                                    $esAprobado = ($estadoLower === "aprobado");
                                    $esRechazado = ($estadoLower === "rechazado");
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= $fullName ?></strong></td>
                                    <td><?= escPart($p["rut"] ?? "—") ?></td>
                                    <td><?= isset($p["rsh_percentage"]) ? escPart($p["rsh_percentage"]) . "%" : "N/A" ?></td>
                                    <td><?= escPart($p["email"] ?? "—") ?></td>
                                    <td><?= escPart($p["phone"] ?? "—") ?></td>
                                    <td>
                                        <span class="courses-semaforo <?= $badgeClass ?>">
                                            <span aria-hidden="true">●</span> <?= $estado ?>
                                        </span>
                                    </td>
                                    <td style="text-align: center;">
                                        <div class="actions" style="justify-content: center;" data-row-actions="<?= $p["id"] ?>">
                                            <!-- Botón Aceptar -->
                                            <button type="button" class="btn-action btn-accept" 
                                                <?= $esAprobado ? 'disabled style="opacity: 0.4; cursor: not-allowed;"' : '' ?> 
                                                onclick="window.cambiarEstadoInscripcion(<?= $p["id"] ?>, 'Aprobado', this)">
                                                ✓ Aceptar
                                            </button>

                                            <!-- Botón Rechazar -->
                                            <button type="button" class="btn-action btn-reject" 
                                                <?= $esRechazado ? 'disabled style="opacity: 0.4; cursor: not-allowed;"' : '' ?> 
                                                onclick="window.cambiarEstadoInscripcion(<?= $p["id"] ?>, 'Rechazado', this)">
                                                ✕ Rechazar
                                            </button>

                                            <!-- Botón Eliminar -->
                                            <button type="button" class="btn-action btn-delete" onclick="window.abrirModalEliminarInscripcion(<?= $p["id"] ?>, '<?= addslashes($fullName) ?>')">
                                                🗑️ Eliminar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php endif; ?>

    <!-- MODAL ELIMINAR INSCRIPCIÓN -->
    <div id="delete-inscripcion-modal" class="modal-overlay">
        <div class="delete-modal">
            <div class="delete-icon">!</div>
            <h3>¿Eliminar postulante?</h3>
            <p id="delete-inscripcion-text">¿Estás seguro de que deseas eliminar este participante del curso?</p>
            <span class="delete-warning">Esta acción no se puede deshacer.</span>
            <div class="modal-actions">
                <button type="button" class="modal-cancel" id="btn-cancel-delete-inscripcion">
                    Cancelar
                </button>
                <button type="button" class="modal-delete" id="btn-confirm-delete-inscripcion">
                    Eliminar
                </button>
            </div>
        </div>
    </div>

</section>