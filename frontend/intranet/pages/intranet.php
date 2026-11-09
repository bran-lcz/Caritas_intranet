<?php

session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . "/../includes/helpers.php";
require_once __DIR__ . '/../includes/config.php';

$usuario = $_SESSION["usuario"];
$usuarioId = $_SESSION["usuario_id"];
$rol = $_SESSION["rol"] ?? "";
$casa = $_SESSION["casa"] ?? null;

// Diccionario oficial de títulos para la carga inicial limpia
$titulosPhp = [
    "inicio" => ["Inicio", "Panel principal"],
    "perfil" => ["Editar perfil", "Administra tu información personal"],
    "usuarios" => ["Usuarios", "Gestión de usuarios"],
    "crear_usuario" => ["Crear Usuarios", "Administrar usuarios"],
    "editar_usuario" => ["Editar Usuarios", "Administrar la información de los usuarios"],
    "catastro" => ["Catastro Técnico", "Gestión del catastro técnico"],
    "ingresar_equipo" => ["Ingresar Equipo", "Registrar un nuevo equipo tecnico"],
    "editar_equipo" => ["Editar Equipo", "Administrar la información del equipo"],
    "inventario" => ["Inventario", "Gestión de inventario"],
    "ingresar_producto" => ["Ingresar Producto", "Registrar un nuevo producto en bodega"],
    "editar_producto" => ["Editar Producto", "Modificar la información del producto"],
    "atencion_social" => ["Atención Social", "Gestión de atención social"],
    "ingresar_beneficiario" => ["Ingresar Beneficiario", "Registro de un nuevo beneficiario"],
    "editar_beneficiario" => ["Editar Beneficiario", "Administrar la información del beneficiario"],
    "finanzas" => ["Finanzas", "Gestión financiera"],
    "crear_documento" => ["Crear Documento", "Emisión de solicitudes y documentos financieros/RRHH"],
    "formacion" => ["Formación", "Cursos y actividades formativas"],
    "ingresar_curso" => ["Ingresar Curso", "Registro de un nuevo curso"],
    "editar_curso" => ["Editar Curso", "Administrar la información del curso"],
    "participantes_curso" => ["Participantes del Curso", "Listado de participantes inscritos en el curso"],
];

// Detectar la vista actual desde la URL (o "inicio" por defecto)
$vistaActualPhp = $_GET["vista"] ?? "inicio";
if (!isset($titulosPhp[$vistaActualPhp])) {
    $vistaActualPhp = "inicio";
}

$tituloInicial = $titulosPhp[$vistaActualPhp][0];
$subtituloInicial = $titulosPhp[$vistaActualPhp][1];

/*-------------------------------------------------------------------------
| PERMISOS Y MÓDULOS
|------------------------------------------------------------------------*/
require_once __DIR__ . "/../includes/permisos.php";
$permisosUsuario = $permisosPorRol[$rol] ?? [];



/*-------------------------------------------------------------------------
| VISTA INICIAL
|------------------------------------------------------------------------*/
$vistaInicial = $_GET["vista"] ?? "inicio";
$vistasPermitidas = [
    "inicio",
    "perfil",
    ...$permisosUsuario
];

if (!in_array($vistaInicial, $vistasPermitidas, true)) {
    $vistaInicial = "inicio";
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cáritas Intranet</title>
    <link rel="stylesheet" href="../css/intranet.css">
</head>
<body>
    <div class="intranet-container">

        <!-- =====================================================
            BARRA LATERAL
        ====================================================== -->
        <aside class="sidebar">

            <!-- LOGO -->
            <div class="sidebar-logo">
                <div class="logo-small">
                    <img src="../img/caritas-calama.png" alt="Cáritas Calama">
                </div>
                <h2>Cáritas</h2>
                <span>Intranet</span>
            </div>

            <!-- =================================================
                MENÚ
            ================================================== -->
            <nav class="menu">

                <!-- INICIO / DASHBOARD (Solo si tiene permiso de dashboard) -->
                <?php if (in_array("dashboard", $permisosUsuario, true)): ?>
                    <a href="intranet.php?vista=inicio" data-vista="inicio" class="<?= $vistaInicial === "inicio" ? "active" : "" ?>">
                        📊 <span>Inicio/Dashboard</span>
                    </a>
                <?php endif; ?>

                <!-- =================================================
                    MÓDULOS SEGÚN EL ROL
                ================================================== -->
                <?php foreach ($permisosUsuario as $permiso): ?>
                    <?php 
                    // Omitimos "dashboard" de este bucle general para que no se pinte dos veces si está incluido
                    if ($permiso === "dashboard" || !isset($modulos[$permiso])): 
                        continue; 
                    endif; 
                    ?>
                    <?php $modulo = $modulos[$permiso]; ?>
                    <a href="intranet.php?vista=<?= h($modulo["url"]) ?>" data-vista="<?= h($modulo["url"]) ?>" class="<?= $vistaInicial === $modulo["url"] ? "active" : "" ?>">
                        <?= $modulo["icono"] ?>
                        <span><?= h($modulo["nombre"]) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- =================================================
                PARTE INFERIOR
            ================================================== -->
            <div class="sidebar-bottom">
                <a href="../logout.php" class="logout-button"><span>Cerrar sesión</span></a>
            </div>
        </aside>

        <!-- =====================================================
            CONTENIDO PRINCIPAL
        ====================================================== -->
        <main class="main-content">

            <!-- =================================================
                BARRA SUPERIOR
            ================================================== -->
            <header class="topbar">
                <div>
                    <h1 id="titulo-vista"><?= htmlspecialchars($tituloInicial, ENT_QUOTES, 'UTF-8') ?></h1>
                    <p id="subtitulo-vista"><?= htmlspecialchars($subtituloInicial, ENT_QUOTES, 'UTF-8') ?></p>
                </div>

                <!-- =================================================
                    USUARIO / BOTÓN EDITAR PERFIL
                ================================================== -->
                <button type="button" class="user-info" id="boton-perfil" data-vista="perfil" title="Editar perfil" aria-label="Editar perfil de <?= h($usuario) ?>">
                    <span class="user-icon">👤</span>
                    <span><?= h($usuario) ?></span>
                </button>
            </header>

            <!-- =================================================
                CONTENIDO DINÁMICO
            ================================================== -->
            <section class="content" id="contenido-vista">
                <?php
                if ($vistaInicial === "inicio") {
                    require __DIR__ . "/vistas/inicio.php";
                } elseif ($vistaInicial === "perfil") {
                    require __DIR__ . "/vistas/editar_perfil.php";
                } else {
                    $archivoVista = __DIR__ ."/vistas/" . $modulos[$vistaInicial]["url"] . ".php";
                    if (is_file($archivoVista)) {
                        require $archivoVista;
                    } else {
                        require __DIR__ . "/vistas/inicio.php";
                    }
                }
                ?>
            </section>
        </main>
    </div>

    <!-- =========================================================
        SISTEMA DE NOTIFICACIONES
    ========================================================= -->

    <div id="notification" class="notification">
        <div class="notification-icon" id="notification-icon">✓</div>
        <div class="notification-content">
            <strong id="notification-title">Notificación</strong>
            <p id="notification-message">Mensaje</p>
        </div>
        <button type="button" class="notification-close" onclick="cerrarNotificacion()">
            ×
        </button>
    </div>


    <!-- =========================================================
        DATOS DEL USUARIO
    ========================================================= -->
    <script>
        window.usuarioActual = <?= json_encode($usuario, JSON_UNESCAPED_UNICODE) ?>;
        window.usuarioId = <?= json_encode($usuarioId) ?>;
        window.usuarioRol = <?= json_encode($rol, JSON_UNESCAPED_UNICODE) ?>;
        window.usuarioCasa = <?= json_encode($casa, JSON_UNESCAPED_UNICODE) ?>;
    </script>

    <!-- =========================================================
        JAVASCRIPT
    ========================================================= -->
    <script src="../config/notificaciones.js"></script>
    <script src="../javascripts/intranet.js"></script>
        <!-- Cargar Chart.js desde CDN oficial -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        window.apiBaseUrl = "<?= API_BASE_URL ?>";
        window.appBaseUrl = "<?= BASE_URL ?>";
    </script>
</body>
</html>
