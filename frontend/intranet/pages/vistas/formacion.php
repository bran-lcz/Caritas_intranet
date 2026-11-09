<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — GESTIÓN DE FORMACIÓN (CURSOS)
|--------------------------------------------------------------------------
| Vista incluida desde intranet.php?vista=formacion.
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

$coursesList = [];
$errorFormacion = "";

/*-------------------------------------------------------------------------
| COMPROBAR SESIÓN
--------------------------------------------------------------------------*/
if (!is_string($accessToken) || trim($accessToken) === "") {
    $errorFormacion = "No se encontró una sesión válida.";
}

/*-------------------------------------------------------------------------
| OBTENER DATOS DEL USUARIO ACTUAL
--------------------------------------------------------------------------*/
if ($errorFormacion === "" && !is_array($usuarioActualData)) {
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

if ($errorFormacion === "" && !is_array($usuarioActualData)) {
    $errorFormacion = "No se pudieron obtener los datos de tu sesión.";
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
| CONSULTAR CATÁLOGO DE CURSOS EN FASTAPI
--------------------------------------------------------------------------*/
if ($errorFormacion === "") {
    $apiUrl = API_BASE_URL . "/api/formacion/cursos";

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
        $errorFormacion = "No se pudo conectar con el servidor de formación.";
    } else {
        $datos = json_decode($respuesta, true);

        if ($codigoHttp !== 200) {
            $detalle = is_array($datos) ? ($datos["detail"] ?? null) : null;
            $errorFormacion = is_string($detalle) ? $detalle : "No se pudo consultar el catálogo de cursos.";
        } elseif (!is_array($datos)) {
            $errorFormacion = "La API devolvió una respuesta no válida.";
        } else {
            if (array_is_list($datos)) {
                $coursesList = $datos;
            } elseif (is_array($datos)) {
                $coursesList = $datos["courses"] ?? $datos["cursos"] ?? $datos["data"] ?? $datos["items"] ?? [];
            } else {
                $coursesList = [];
            }

            if (!is_array($coursesList)) {
                $errorFormacion = "La respuesta de formación no contiene una lista reconocible.";
                $coursesList = [];
            }
        }
    }
}

/*-------------------------------------------------------------------------
| FUNCIÓN DE ESCAPE LOCAL
--------------------------------------------------------------------------*/
function formacionEscape($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ""),
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}
?>
<section class="social-page courses-page">

    <!-- ENCABEZADO DEL MÓDULO -->
    <header class="social-header">
        <div class="social-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current">Formación</span>
            </nav>

            <h1>Catálogo de Cursos</h1>
            <p>
                Gestión de capacitación para colaboradores y voluntarios, inscripción con adjuntos y control de postulantes.
            </p>
        </div>

        <button class="btn-create" id="btn-nuevo-curso" type="button" onclick="window.cargarVistaIntranet('ingresar_curso');">
            <span aria-hidden="true">+</span>
            Registrar nuevo curso
        </button>
    </header>

    <!-- BARRA DE BÚSQUEDA -->
    <div class="courses-toolbar social-toolbar">
        <div class="courses-search" style="width: 100%;">
            <label for="course-search">Buscar curso</label>
            <input
                type="search"
                id="course-search"
                placeholder="Título del curso, categoría, modalidad o descripción..."
                autocomplete="off"
            >
        </div>
    </div>

    <!-- TABLA DE CURSOS -->
    <section class="beneficiaries-card" aria-label="Listado de cursos">
        <div class="beneficiaries-table-container">
            <table class="beneficiaries-table">
                <thead>
                    <tr>
                        <th scope="col">N°</th>
                        <th scope="col">Miniatura</th>
                        <th scope="col">Título</th>
                        <th scope="col">Categoría</th>
                        <th scope="col">Modalidad</th>
                        <th scope="col">Duración (Dias)</th>
                        <th scope="col">Disponibilidad</th>
                        <th scope="col">Descripción</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody id="course-table-body">
                    <?php if ($errorFormacion !== ""): ?>
                        <tr>
                            <td colspan="9" class="social-empty">
                                <?= formacionEscape($errorFormacion) ?>
                            </td>
                        </tr>
                    <?php elseif (empty($coursesList)): ?>
                        <tr>
                            <td colspan="9" class="social-empty">
                                No hay cursos registrados en el sistema.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($coursesList as $index => $course): ?>
                            <?php
                                $courseId = (int) ($course["id"] ?? 0);
                                $courseTitle = trim((string) ($course["title"] ?? "—"));
                                $courseCategory = trim((string) ($course["category"] ?? "General"));
                                $courseModality = trim((string) ($course["modality"] ?? "Online"));
                                $courseDuration = (int) ($course["duration"] ?? 0);
                                $courseDescription = trim((string) ($course["description"] ?? ""));
                                $courseImageUrl = trim((string) ($course["image_url"] ?? ""));
                                
                                $isActive = (int) ($course["is_active"] ?? 1) === 1;
                                $statusText = $isActive ? "Disponible" : "No disponible";
                                $statusClass = $isActive ? "courses-semaforo-vigente" : "courses-semaforo-vencido";

                                $descriptionPreview = function_exists("mb_substr")
                                    ? mb_substr($courseDescription, 0, 50, "UTF-8")
                                    : substr($courseDescription, 0, 50);

                                $descriptionPreview .= (
                                    function_exists("mb_strlen")
                                        ? mb_strlen($courseDescription, "UTF-8") > 50
                                        : strlen($courseDescription) > 50
                                ) ? "..." : "";

                                $searchText = implode(" ", [
                                    $courseTitle,
                                    $courseCategory,
                                    $courseModality,
                                    (string) $courseDuration,
                                    $courseDescription,
                                    $statusText,
                                ]);

                                $imagenUrlFinal = $courseImageUrl;
                                if (!empty($imagenUrlFinal) && !str_starts_with($imagenUrlFinal, "http") && !str_starts_with($imagenUrlFinal, "/")) {
                                    // Ajusta esta ruta según dónde esté expuesta la carpeta uploads en tu entorno
                                    $imagenUrlFinal = API_BASE_URL . "/uploads/" . $imagenUrlFinal;
                                }
                            ?>
                            <tr
                                data-course-id="<?= $courseId ?>"
                                data-search="<?= formacionEscape($searchText) ?>"
                                data-image-url="<?= formacionEscape($imagenUrlFinal) ?>"
                                data-title="<?= formacionEscape($courseTitle) ?>"
                                data-category="<?= formacionEscape($courseCategory) ?>"
                                data-modality="<?= formacionEscape($courseModality) ?>"
                                data-duration="<?= $courseDuration ?>"
                                data-description="<?= formacionEscape($courseDescription) ?>"
                            >
                                <td><?= $index + 1 ?></td>
                                <td>
                                    <?php if (!empty($courseImageUrl)): ?>
                                        <img src="<?= formacionEscape($imagenUrlFinal) ?>" alt="Miniatura" style="width: 45px; height: 32px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                                    <?php else: ?>
                                        <span style="font-size: 11px; color: #888; font-style: italic;">Sin imagen</span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?= formacionEscape($courseTitle) ?></strong></td>
                                <td>
                                    <span class="social-house-badge">
                                        <?= formacionEscape($courseCategory) ?>
                                    </span>
                                </td>
                                <td><?= formacionEscape($courseModality) ?></td>
                                <td><strong><?= $courseDuration ?> d</strong></td>
                                <td>
                                    <span class="courses-semaforo <?= formacionEscape($statusClass) ?>">
                                        <span aria-hidden="true">●</span>
                                        <?= formacionEscape($statusText) ?>
                                    </span>
                                </td>
                                <td><?= formacionEscape($descriptionPreview !== "" ? $descriptionPreview : "Sin descripción") ?></td>
                                <td>
                                    <div class="social-actions">
                                        <button
                                            type="button"
                                            class="social-action social-action-view"
                                            data-action="participantes"
                                            data-course-id="<?= $courseId ?>"
                                        >Participantes</button>

                                        <?php if ($isActive): ?>
                                            <button
                                                type="button"
                                                class="social-action social-action-edit"
                                                data-action="editar"
                                                data-course-id="<?= $courseId ?>"
                                            >Editar</button>

                                            <button
                                                type="button"
                                                class="social-action social-action-delete"
                                                data-action="desactivar"
                                                data-course-id="<?= $courseId ?>"
                                                data-course-label="<?= formacionEscape($courseTitle) ?>"
                                            >Desactivar</button>
                                        <?php else: ?>
                                            <button
                                                type="button"
                                                class="social-action social-action-activate"
                                                data-action="activar"
                                                data-course-id="<?= $courseId ?>"
                                                data-course-label="<?= formacionEscape($courseTitle) ?>"
                                            >Activar</button>
                                        <?php endif; ?>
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
            Mostrando <?= count($coursesList) ?> cursos
        </p>

        <nav class="pagination" id="pagination" aria-label="Paginación de cursos">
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

<!-- MODAL DE CONFIRMACIÓN DE ACCIÓN (ACTIVAR / DESACTIVAR) -->
<div id="delete-course-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-hidden="true" hidden>
    <div class="delete-modal">
        <div class="delete-icon" id="modal-icon" aria-hidden="true">!</div>
        <h3 id="titulo-modal-curso">¿Desactivar curso?</h3>
        <p>¿Estás seguro de que deseas <span id="modal-accion-texto">desactivar</span> <span id="delete-course-name">este curso</span>?</p>
        <span class="delete-warning" id="modal-aviso">El curso dejará de estar disponible. El historial de participantes debe conservarse.</span>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" id="btn-cancel-delete">
                Cancelar
            </button>
            <button type="button" class="modal-delete" id="btn-confirm-delete">
                Desactivar
            </button>
        </div>
    </div>
</div>

<script>
    window.esHostMaster = <?= $esHostMaster ? "true" : "false" ?>;
    window.usuarioActualId = <?= $usuarioActualId ?>;
    window.sedeActual = <?= json_encode($houseActual, JSON_UNESCAPED_UNICODE) ?>;
</script>
