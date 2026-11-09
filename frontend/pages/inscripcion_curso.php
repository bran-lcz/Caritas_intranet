<?php
// ============================================================
// CÁRITAS 2.0 - INSCRIPCIÓN A CURSO / FORMACIÓN
// ============================================================
require_once __DIR__ . '/../includes/config.php';

$courseId = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$cursoData = null;
$errorMensaje = "";
$exitoMensaje = "";

if ($courseId <= 0) {
    $errorMensaje = "ID de curso no válido.";
} else {
    // Consumir el curso desde el endpoint público de FastAPI
    $ch = curl_init(API_BASE_URL . "/api/formacion/cursos-publicos");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => ["Accept: application/json"],
    ]);
    $resp = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($code === 200 && $resp) {
        $data = json_decode($resp, true);
        if ($data && ($data["success"] ?? false)) {
            $cursos = $data["courses"] ?? [];
            foreach ($cursos as $c) {
                if ((int)$c["id"] === $courseId) {
                    $cursoData = $c;
                    break;
                }
            }
        }
    }

    if (!$cursoData) {
        $errorMensaje = "El curso no existe o ya no se encuentra activo.";
    }
}

// Procesar el formulario cuando el usuario se inscribe
if ($_SERVER["REQUEST_METHOD"] === "POST" && $cursoData) {
    $payload = [
        "course_id"      => $courseId,
        "first_name"     => trim($_POST["first_name"] ?? ""),
        "last_name"      => trim($_POST["last_name"] ?? ""),
        "rut"            => trim($_POST["rut"] ?? ""),
        "rsh_percentage" => !empty($_POST["rsh_percentage"]) ? (int)$_POST["rsh_percentage"] : null,
        "email"          => trim($_POST["email"] ?? ""),
        "phone"          => trim($_POST["phone"] ?? "")
    ];

    $chPost = curl_init(API_BASE_URL . "/api/formacion/inscribirse");
    curl_setopt_array($chPost, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json"
        ],
    ]);
    $respPost = curl_exec($chPost);
    $codePost = (int) curl_getinfo($chPost, CURLINFO_HTTP_CODE);

    if ($codePost === 201) {
        $exitoMensaje = "¡Postulación enviada con éxito! Nos pondremos en contacto contigo y te enviaremos un correo con el estado de tu inscripción.";
    } else {
        $errData = json_decode($respPost, true);
        $errorMensaje = $errData["detail"] ?? "No se pudo procesar la postulación. Verifica tus datos.";
    }
}

$pagina_titulo = $cursoData ? "Inscripción: " . $cursoData["title"] . " | Cáritas Calama" : "Inscripción | Cáritas Calama";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Formulario de inscripción para cursos y programas de Cáritas Calama.">
    <title><?= htmlspecialchars($pagina_titulo, ENT_QUOTES, "UTF-8") ?></title>
    <link rel="stylesheet" href="../css/formacion.css">
    <link rel="stylesheet" href="../css/inscripcion_curso.css">
    <script src="../javascripts/inscripcion_curso.js" defer></script>
</head>

<body>

    <!-- CABECERA -->
    <header class="site-header">
        <div class="container header-content">
            <a class="brand" href="<?= BASE_URL ?>" aria-label="Cáritas Calama, página de inicio">
                <img src="../img/caritas_calama.png" alt="Logo de Cáritas Calama" width="58" height="58">
                <span class="brand-text">
                    <strong>Cáritas Calama</strong>
                    <span>Compromiso y solidaridad</span>
                </span>
            </a>

            <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Abrir menú de navegación" aria-controls="main-nav" aria-expanded="false">
                ☰
            </button>

            <nav class="main-nav" id="main-nav" aria-label="Navegación principal">
                <a href="<?= BASE_URL ?>">Inicio</a>
                <a href="formacion.php">Catálogo de Cursos</a>
                <a class="button button-primary" href="<?= BASE_URL ?>intranet/login.php">
                    Acceder a Intranet
                </a>
            </nav>
        </div>
    </header>

    <main class="section">
        <div class="container">

            <div style="margin-bottom: 2rem;">
                <a href="formacion.php" class="button button-secondary" style="display: inline-flex; width: auto;">
                    ← Volver al catálogo
                </a>
            </div>

            <?php if ($errorMensaje !== "" && !$cursoData): ?>
                <div class="alert alert-error" style="padding: 2rem; background: #fff; border: 1px solid #f5c6cb; color: #721c24; border-radius: var(--radius); text-align: center;">
                    <h2>¡Atención!</h2>
                    <p style="margin-top: 0.5rem;"><?= htmlspecialchars($errorMensaje, ENT_QUOTES, "UTF-8") ?></p>
                </div>
            <?php else: ?>

                <!-- DETALLES DEL CURSO -->
                <div class="course-detail-card" style="display: flex; gap: 2rem; align-items: flex-start; flex-wrap: wrap; background: var(--white); padding: 2.5rem; border-radius: var(--radius); border: 1px solid var(--border); box-shadow: var(--shadow); margin-bottom: 2.5rem;">
                    <?php 
                        $imgUrlDetalle = $cursoData["image_url"] ?? "";
                        if (!empty($imgUrlDetalle)) {
                            if (!preg_match("~^(?:f|ht)tps?://~i", $imgUrlDetalle)) {
                                $imgUrlDetalle = API_BASE_URL . "/uploads/" . ltrim($imgUrlDetalle, "/");
                            }
                        }
                    ?>
                    <div style="flex: 0 0 280px; max-width: 100%;">
                        <?php if (!empty($imgUrlDetalle)): ?>
                            <img src="<?= htmlspecialchars($imgUrlDetalle, ENT_QUOTES, "UTF-8") ?>" 
                                alt="Imagen del curso" 
                                style="width: 100%; height: 180px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border);"
                                onerror="this.onerror=null; this.style.display='none';">
                        <?php else: ?>
                            <div style="width: 100%; height: 180px; background: var(--background); display: flex; align-items: center; justify-content: center; border-radius: 8px; color: var(--text-muted);">
                                Sin imagen disponible
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="flex: 1; min-width: 250px;">
                        <span class="eyebrow"><?= htmlspecialchars($cursoData["category"], ENT_QUOTES, "UTF-8") ?></span>
                        <h1 style="color: var(--primary); font-size: clamp(1.6rem, 3vw, 2.2rem); margin-bottom: 0.75rem; line-height: 1.2;">
                            <?= htmlspecialchars($cursoData["title"], ENT_QUOTES, "UTF-8") ?>
                        </h1>
                        <div style="display: flex; gap: 1.5rem; flex-wrap: wrap; margin-bottom: 1rem; font-size: 0.9rem; color: var(--text-muted);">
                            <span>Modalidad: <strong style="color: var(--text);"><?= htmlspecialchars($cursoData["modality"], ENT_QUOTES, "UTF-8") ?></strong></span>
                            <span>Duración: <strong style="color: var(--text);"><?= htmlspecialchars($cursoData["duration"], ENT_QUOTES, "UTF-8") ?> días</strong></span>
                        </div>
                        <p style="color: var(--text-muted); line-height: 1.6;">
                            <?= nl2br(htmlspecialchars($cursoData["description"], ENT_QUOTES, "UTF-8")) ?>
                        </p>
                    </div>
                </div>

                <!-- FORMULARIO DE INSCRIPCIÓN -->
                <div class="enrollment-form-card" style="background: var(--white); padding: 2.5rem; border-radius: var(--radius); border: 1px solid var(--border); box-shadow: var(--shadow);">
                    <div class="section-heading" style="text-align: left; margin-bottom: 2rem;">
                        <span class="eyebrow">Formulario de Postulación</span>
                        <h2>Completa tus datos personales</h2>
                        <p>Regístrate para postular a este programa de formación de Cáritas Calama.</p>
                    </div>

                    <?php if ($exitoMensaje !== ""): ?>
                        <div style="padding: 1.5rem; background: #d4edda; border: 1px solid #c3e6cb; color: #155724; border-radius: 8px; margin-bottom: 2rem; text-align: center;">
                            <strong><?= htmlspecialchars($exitoMensaje, ENT_QUOTES, "UTF-8") ?></strong>
                            <div style="margin-top: 1rem;">
                                <a href="formacion.php" class="button button-primary" style="display: inline-flex;">Volver al catálogo principal</a>
                            </div>
                        </div>
                    <?php else: ?>

                        <?php if ($errorMensaje !== ""): ?>
                            <div style="padding: 1rem; background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; border-radius: 8px; margin-bottom: 1.5rem;">
                                <?= htmlspecialchars($errorMensaje, ENT_QUOTES, "UTF-8") ?>
                            </div>
                        <?php endif; ?>

                        <form action="inscripcion_curso.php?id=<?= $courseId ?>" method="POST" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                            
                            <div style="grid-column: span 1;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.9rem;">Nombre *</label>
                                <input type="text" name="first_name" required placeholder="Ej. Juan" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
                            </div>

                            <div style="grid-column: span 1;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.9rem;">Apellido *</label>
                                <input type="text" name="last_name" required placeholder="Ej. Pérez" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
                            </div>

                            <div style="grid-column: span 1;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.9rem;">RUT *</label>
                                <input type="text" name="rut" required placeholder="Ej. 12.345.678-9" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
                            </div>

                            <div style="grid-column: span 1;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.9rem;">Porcentaje RSH (Registro Social de Hogares)</label>
                                <input type="number" name="rsh_percentage" min="0" max="100" placeholder="Ej. 60" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
                            </div>

                            <div style="grid-column: span 1;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.9rem;">Correo electrónico *</label>
                                <input type="email" name="email" required placeholder="correo@ejemplo.com" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
                            </div>

                            <div style="grid-column: span 1;">
                                <label style="display: block; margin-bottom: 6px; font-weight: 600; font-size: 0.9rem;">Teléfono de contacto</label>
                                <input type="text" name="phone" placeholder="+56 9 1234 5678" style="width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem;">
                            </div>

                            <div style="grid-column: span 2; margin-top: 1rem; text-align: right;">
                                <button type="submit" class="button button-primary" style="width: 100%; justify-content: center; font-size: 1rem;">
                                    Enviar Postulación
                                </button>
                            </div>

                        </form>
                    <?php endif; ?>
                </div>

            <?php endif; ?>

        </div>
    </main>

    <!-- PIE DE PÁGINA -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <img src="../img/caritas_calama.png" alt="" width="48" height="48">
                    <div>
                        <strong>Cáritas Calama</strong>
                        <span>Solidaridad y compromiso social</span>
                    </div>
                </div>

                <nav class="footer-links" aria-label="Enlaces del pie de página">
                    <a href="<?= BASE_URL ?>">Inicio</a>
                    <a href="formacion.php">Formación</a>
                    <a href="<?= BASE_URL ?>intranet/login.php">Intranet</a>
                </nav>
            </div>

            <div class="footer-bottom">
                <p>&copy; <?= date("Y") ?> Cáritas Calama. Proyecto web Cáritas 2.0.</p>
            </div>
        </div>
    </footer>
</body>
</html>
