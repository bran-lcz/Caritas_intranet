<?php

session_start();

require_once __DIR__ . "/../includes/helpers.php";

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    exit("Sesión no válida.");
}

require_once __DIR__ . "/../includes/permisos.php";

$rol = $_SESSION["rol"] ?? "";
$permisosUsuario = $permisosPorRol[$rol] ?? [];

$vista = $_GET["vista"] ?? "inicio";

/*
|--------------------------------------------------------------------------
| ACCIONES ESPECIALES
|--------------------------------------------------------------------------
|
| Vistas que pertenecen a un módulo pero representan una acción concreta.
|
*/

$accionesEspeciales = [
    "crear_usuario"  => "usuarios",
    "editar_usuario" => "usuarios",
    "ingresar_equipo" => "catastro",
    "editar_equipo" => "catastro",
    "ingresar_beneficiario" => "atencion_social",
    "editar_beneficiario" => "atencion_social",
    "ingresar_producto" => "inventario",
    "editar_producto" => "inventario",
    "ingresar_curso" => "formacion",
    "editar_curso" => "formacion",
    "participantes_curso" => "formacion",
    "crear_documento" => "finanzas"
];

/*
|--------------------------------------------------------------------------
| VISTAS PERMITIDAS Y SUS ARCHIVOS
|--------------------------------------------------------------------------
*/

$vistas = [
    "inicio" => [
        "archivo"   => "inicio.php",
        "titulo"    => "Inicio",
        "subtitulo" => "Panel principal"
    ],
    "perfil" => [
        "archivo"   => "editar_perfil.php",
        "titulo"    => "Editar perfil",
        "subtitulo" => "Administra tu información personal"
    ],
    "usuarios" => [
        "archivo"   => "usuarios.php",
        "titulo"    => "Usuarios",
        "subtitulo" => "Gestión de usuarios",
        "modulo"    => "usuarios",
        "accion"    => "ver"
    ],
    "crear_usuario" => [
        "archivo"   => "crear_usuario.php",
        "titulo"    => "Crear Usuario",
        "subtitulo" => "Registrar un nuevo usuario",
        "modulo"    => "usuarios",
        "accion"    => "crear"
    ],
    "editar_usuario" => [
        "archivo"   => "editar_usuario.php",
        "titulo"    => "Editar Usuario",
        "subtitulo" => "Administrar la información del usuario",
        "modulo"    => "usuarios",
        "accion"    => "editar"
    ],
    "catastro" => [
        "archivo"   => "catastro.php",
        "titulo"    => "Catastro Técnico",
        "subtitulo" => "Gestión del catastro técnico",
        "modulo"    => "catastro",
        "accion"    => "ver"
    ],
    "ingresar_equipo" => [
        "archivo"   => "ingresar_equipo.php",
        "titulo"    => "Ingresar Equipo",
        "subtitulo" => "Registrar un nuevo equipo tecnico",
        "modulo"    => "catastro",
        "accion"    => "crear"
    ],
    "editar_equipo" => [
        "archivo"   => "editar_equipo.php",
        "titulo"    => "Editar Equipo",
        "subtitulo" => "Administrar la información del equipo",
        "modulo"    => "catastro",
        "accion"    => "editar"
    ],
    "inventario" => [
        "archivo"   => "inventario.php",
        "titulo"    => "Inventario",
        "subtitulo" => "Gestión de inventario",
        "modulo"    => "inventario",
        "accion"    => "ver"
    ],
    "ingresar_producto" => [
        "archivo"   => "ingresar_producto.php",
        "titulo"    => "Ingresar Producto",
        "subtitulo" => "Registrar un nuevo producto en bodega",
        "modulo"    => "inventario",
        "accion"    => "crear"
    ],
    "editar_producto" => [
        "archivo"   => "editar_producto.php",
        "titulo"    => "Editar Producto",
        "subtitulo" => "Modificar la información del producto",
        "modulo"    => "inventario",
        "accion"    => "editar"
    ],
    "atencion_social" => [
        "archivo"   => "atencion_social.php",
        "titulo"    => "Atención Social",
        "subtitulo" => "Gestión de atención social",
        "modulo"    => "atencion_social",
        "accion"    => "ver"
    ],
    "ingresar_beneficiario" => [
        "archivo" => "ingresar_beneficiario.php",
        "titulo" => "Ingresar beneficiario",
        "subtitulo" => "Registro de un nuevo beneficiario",
        "modulo" => "atencion_social",
        "accion" => "crear"
    ],
    "editar_beneficiario" => [
        "archivo"   => "editar_beneficiario.php",
        "titulo"    => "Editar Beneficiario",
        "subtitulo" => "Administrar la información del beneficiario",
        "modulo"    => "atencion_social",
        "accion"    => "editar"
    ],
    "finanzas" => [
        "archivo"   => "finanzas.php",
        "titulo"    => "Finanzas",
        "subtitulo" => "Gestión financiera",
        "modulo"    => "finanzas",
        "accion"    => "ver"
    ],
    "crear_documento" => [
        "archivo"   => "crear_documento.php",
        "titulo"    => "Crear Documento",
        "subtitulo" => "Emisión de solicitudes y documentos financieros/RRHH",
        "modulo"    => "finanzas",
        "accion"    => "crear"
    ],
    "formacion" => [
        "archivo"   => "formacion.php",
        "titulo"    => "Formación",
        "subtitulo" => "Cursos y actividades formativas",
        "modulo"    => "formacion",
        "accion"    => "ver"
    ],
    "ingresar_curso" => [
        "archivo" => "ingresar_curso.php",
        "titulo" => "Ingresar Curso",
        "subtitulo" => "Registro de un nuevo curso",
        "modulo" => "formacion",
        "accion" => "crear"
    ],
    "editar_curso" => [
        "archivo"   => "editar_curso.php",
        "titulo"    => "Editar Curso",
        "subtitulo" => "Administrar la información del curso",
        "modulo"    => "formacion",
        "accion"    => "editar"
    ],
    "participantes_curso" => [
        "archivo"   => "participantes_curso.php",
        "titulo"    => "Participantes del Curso",
        "subtitulo" => "Listado de participantes inscritos en el curso",
        "modulo"    => "formacion",
        "accion"    => "ver"
    ],
    "explorador" => [
        "archivo"   => "explorador.php",
        "titulo"    => "Explorador de Archivos",
        "subtitulo" => "Auditoría de almacenamiento y sistema",
        "modulo"    => "explorador",
        "accion"    => "ver"
    ]
];

if (!isset($vistas[$vista])) {
    http_response_code(404);
    exit("La sección solicitada no existe.");
}

/*
|--------------------------------------------------------------------------
| COMPROBAR PERMISO DE LA VISTA
|--------------------------------------------------------------------------
*/

// Si la vista es "inicio", exigimos el módulo "dashboard"
if ($vista === "inicio") {
    if (!in_array("dashboard", $permisosUsuario, true)) {
        http_response_code(403);
        exit("No tienes permiso para acceder al Dashboard general.");
    }
} elseif ($vista !== "perfil") {
    // Determinamos el módulo a evaluar: si es acción especial usa el mapa, si no, busca si la vista define un módulo
    $moduloRequerido = null;

    if (isset($accionesEspeciales[$vista])) {
        $moduloRequerido = $accionesEspeciales[$vista];
    } elseif (isset($vistas[$vista]["modulo"])) {
        $moduloRequerido = $vistas[$vista]["modulo"];
    } else {
        $moduloRequerido = $vista;
    }

    if (!in_array($moduloRequerido, $permisosUsuario, true)) {
        http_response_code(403);
        exit("No tienes permiso para acceder a esta sección.");
    }
}

$archivo = __DIR__ . "/vistas/" . $vistas[$vista]["archivo"];

if (!is_file($archivo)) {
    http_response_code(404);
    exit("La vista todavía no está disponible.");
}

header("Content-Type: text/html; charset=UTF-8");
require $archivo;
