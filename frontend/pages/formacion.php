<?php
// ============================================================
// CÁRITAS 2.0 - PÁGINA PRINCIPAL / FORMACIÓN
// ============================================================
require_once __DIR__ . '/../includes/config.php';

$pagina_titulo = "Formación | Cáritas Calama";
$nombre_organizacion = "Cáritas Calama";

// Consumir los cursos activos desde tu API de FastAPI para el catálogo público
$cursosList = [];
$ch = curl_init(API_BASE_URL . "/api/formacion/cursos-publicos"); 
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPGET => true,
    CURLOPT_HTTPHEADER => ["Accept: application/json"],
]);
$respCursos = curl_exec($ch);
    $codeCursos = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($codeCursos === 200 && $respCursos) {
        $dataCursos = json_decode($respCursos, true);
        if ($dataCursos && ($dataCursos["success"] ?? false)) {
            $cursosList = $dataCursos["courses"] ?? [];
        }
    }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta
        name="description"
        content="Conoce los programas de formación y la labor de Cáritas Calama."
    >
    <title><?= htmlspecialchars($pagina_titulo, ENT_QUOTES, "UTF-8") ?></title>
    <link rel="stylesheet" href="../css/formacion.css">
    <script src="../javascripts/formacion.js" defer></script>
</head>

<body>

    <!-- =====================================================
         CABECERA
    ====================================================== -->
    <header class="site-header">
        <div class="container header-content">

            <a class="brand" href="<?= BASE_URL ?>" aria-label="Cáritas Calama, página de inicio">
                <img
                    src="../img/caritas_calama.png"
                    alt="Logo de Cáritas Calama"
                    width="58"
                    height="58"
                >
                <span class="brand-text">
                    <strong>Cáritas Calama</strong>
                    <span>Compromiso y solidaridad</span>
                </span>
            </a>

            <button
                class="menu-toggle"
                id="menu-toggle"
                type="button"
                aria-label="Abrir menú de navegación"
                aria-controls="main-nav"
                aria-expanded="false"
            >
                ☰
            </button>

            <nav class="main-nav" id="main-nav" aria-label="Navegación principal">
                <a href="<?= BASE_URL ?>">Inicio</a>
                <a href="#nosotros">Nosotros</a>
                <a href="#formacion">Formación</a>
                <!-- Botón de acceso a la Intranet -->
                <a class="button button-primary" href="<?= BASE_URL ?>intranet/login.php">
                    Acceder a Intranet
                </a>
            </nav>

        </div>
    </header>

    <main>

        <!-- =================================================
            PRESENTACIÓN PRINCIPAL
        ================================================== -->
        <section class="hero">
            <div class="container hero-content">

                <div class="hero-copy">
                    <span class="eyebrow">Formación · Comunidad · Crecimiento</span>
                    <h1>
                        Capacitación y valores para
                        <span>un futuro más solidario.</span>
                    </h1>
                    <p>
                        En Cáritas Calama impulsamos espacios de aprendizaje y formación
                        orientados al desarrollo humano, social y comunitario.
                    </p>
                    <div class="hero-actions">
                        <a class="button button-primary" href="#formacion">
                            Ver catálogo de cursos
                        </a>
                        <a class="button button-secondary" href="#nosotros">
                            Conocer nuestra labor
                        </a>
                    </div>
                </div>

                <div class="hero-visual">
                    <div class="hero-card">
                        <img
                            class="hero-logo"
                            src="../img/caritas_calama.png"
                            alt=""
                            width="160"
                            height="160"
                        >
                        <h2>Formación con propósito</h2>
                        <p>
                            Construimos herramientas educativas para fortalecer el tejido social
                            y el compromiso ciudadano en Calama.
                        </p>
                    </div>
                </div>

            </div>
        </section>

        <!-- =================================================
            FORMACIÓN (CATÁLOGO DINÁMICO)
        ================================================== -->
        <section class="section opportunities" id="formacion">
            <div class="container">

                <div class="section-heading">
                    <span class="eyebrow">Aprender y crecer</span>
                    <h2>Programas de Formación</h2>
                    <p>
                        Descubre los espacios de capacitación y desarrollo que tenemos preparados. Inscríbete y participa.
                    </p>
                </div>

                <div class="opportunity-grid">
                    <?php if (empty($cursosList)): ?>
                        <p style="text-align: center; grid-column: 1 / -1; color: #666;">No hay cursos disponibles en este momento. ¡Pronto más novedades!</p>
                    <?php else: ?>
                        <?php foreach ($cursosList as $curso): ?>
                            <article class="opportunity-card" style="display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <?php 
                                        $imgUrl = $curso["image_url"] ?? "";
                                        if (!empty($imgUrl)) {
                                            // Si no es una URL completa, le anteponemos la ruta correcta de los uploads de FastAPI
                                            if (!preg_match("~^(?:f|ht)tps?://~i", $imgUrl)) {
                                                // Asegurémonos de limpiar barras dobles si $imgUrl ya empieza con /
                                                $imgUrl = API_BASE_URL . "/uploads/" . ltrim($imgUrl, "/");
                                            }
                                        }
                                    ?>
                                    <?php if (!empty($imgUrl)): ?>
                                        <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, "UTF-8") ?>" 
                                            alt="Imagen del curso" 
                                            style="width: 100%; height: 160px; object-fit: cover; border-radius: 6px; margin-bottom: 1rem;"
                                            onerror="this.onerror=null; this.style.display='none';">
                                    <?php endif; ?>
                                    <span class="social-house-badge"><?= htmlspecialchars($curso["category"] ?? "General", ENT_QUOTES, "UTF-8") ?></span>
                                    <h3 style="margin-top: 0.5rem;"><?= htmlspecialchars($curso["title"] ?? "", ENT_QUOTES, "UTF-8") ?></h3>
                                    <p>
                                        <?= nl2br(htmlspecialchars(substr($curso["description"] ?? "", 0, 120), ENT_QUOTES, "UTF-8")) ?>...
                                    </p>
                                </div>
                                <div style="margin-top: 1.5rem;">
                                    <!-- Botón para ir al detalle / formulario de inscripción de este curso -->
                                    <a href="inscripcion_curso.php?id=<?= $curso["id"] ?>" class="button button-primary" style="width: 100%; text-align: center; box-sizing: border-box;">
                                        Ver detalles e Inscribirme
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
        </section>

    </main>

    <!-- =====================================================
         PIE DE PÁGINA
    ====================================================== -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-content">

                <div class="footer-brand">
                    <img
                        src="../img/caritas_calama.png"
                        alt=""
                        width="48"
                        height="48"
                    >
                    <div>
                        <strong>Cáritas Calama</strong>
                        <span>Solidaridad y compromiso social</span>
                    </div>
                </div>

                <nav class="footer-links" aria-label="Enlaces del pie de página">
                    <a href="<?= BASE_URL ?>">Inicio</a>
                    <a href="#nosotros">Nosotros</a>
                    <a href="#formacion">Formación</a>
                    <a href="<?= BASE_URL ?>intranet/login.php">Intranet</a>
                </nav>

            </div>

            <div class="footer-bottom">
                <p>
                    &copy; <?= date("Y") ?>
                    <?= htmlspecialchars($nombre_organizacion, ENT_QUOTES, "UTF-8") ?>.
                    Proyecto web Cáritas 2.0.
                </p>
            </div>
        </div>
    </footer>
</body>
</html>
