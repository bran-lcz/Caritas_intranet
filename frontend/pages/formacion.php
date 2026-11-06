<?php
// ============================================================
// CÁRITAS 2.0 - PÁGINA PRINCIPAL / FORMACIÓN
// ============================================================
require_once __DIR__ . '/../includes/config.php';

$pagina_titulo = "Formación | Cáritas Calama";
$nombre_organizacion = "Cáritas Calama";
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
             SOBRE CÁRITAS
        ================================================== -->
        <section class="section about" id="nosotros">
            <div class="container about-content">

                <div class="about-copy">
                    <span class="eyebrow">Quiénes somos</span>
                    <h2>Una labor centrada en las personas</h2>
                    <p>
                        Cáritas Calama trabaja desde el compromiso social,
                        la solidaridad y el acompañamiento constante a las comunidades.
                    </p>
                    <p>
                        A través de nuestros ejes formativos, buscamos potenciar habilidades
                        y ofrecer oportunidades de crecimiento colectivo.
                    </p>
                </div>

                <div class="about-points">
                    <article class="about-point">
                        <div class="point-icon" aria-hidden="true">♡</div>
                        <div>
                            <h3>Compromiso social</h3>
                            <p>Promovemos la educación y el apoyo mutuo en la comunidad.</p>
                        </div>
                    </article>

                    <article class="about-point">
                        <div class="point-icon" aria-hidden="true">✧</div>
                        <div>
                            <h3>Participación activa</h3>
                            <p>Facilitamos espacios abiertos de aprendizaje y diálogo constructivo.</p>
                        </div>
                    </article>

                    <article class="about-point">
                        <div class="point-icon" aria-hidden="true">▤</div>
                        <div>
                            <h3>Formación continua</h3>
                            <p>Cursos y talleres diseñados para responder a las necesidades locales.</p>
                        </div>
                    </article>
                </div>

            </div>
        </section>

        <!-- =================================================
             FORMACIÓN (CATÁLOGO / SECCIÓN PRINCIPAL)
        ================================================== -->
        <section class="section opportunities" id="formacion">
            <div class="container">

                <div class="section-heading">
                    <span class="eyebrow">Aprender y crecer</span>
                    <h2>Programas de Formación</h2>
                    <p>
                        Descubre los espacios de capacitación y desarrollo que tenemos preparados.
                    </p>
                </div>

                <div class="opportunity-grid">

                    <article class="opportunity-card">
                        <div class="opportunity-icon" aria-hidden="true">▤</div>
                        <h3>Talleres Comunitarios</h3>
                        <p>
                            Capacitaciones presenciales enfocadas en el liderazgo social,
                            gestión de proyectos comunitarios y apoyo solidario.
                        </p>
                        <span class="eyebrow">Próximamente inscripciones</span>
                    </article>

                    <article class="opportunity-card">
                        <div class="opportunity-icon" aria-hidden="true">💡</div>
                        <h3>Cursos de Desarrollo Humano</h3>
                        <p>
                            Módulos orientados al fortalecimiento de competencias personales,
                            convivencia y resiliencia comunitaria.
                        </p>
                        <span class="eyebrow">En preparación</span>
                    </article>

                </div>

            </div>
        </section>

        <!-- =================================================
             LLAMADO A LA ACCIÓN (INTRANET)
        ================================================== -->
        <section class="call-to-action">
            <div class="container">
                <h2>¿Eres parte del equipo o administrador?</h2>
                <p>
                    Accede al panel de control interno y al explorador de archivos de la intranet.
                </p>
                <a class="button" href="<?= BASE_URL ?>intranet/login.php">
                    Entrar a la Intranet
                </a>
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