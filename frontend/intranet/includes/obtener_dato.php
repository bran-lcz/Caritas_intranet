<?php
declare(strict_types=1);

/*-------------------------------------------------------------------------
| OBTENER DATO
|--------------------------------------------------------------------------
| Consulta datos de FastAPI utilizando el token de la sesión PHP.
| El navegador nunca recibe ni necesita conocer el token Bearer.
|------------------------------------------------------------------------*/

session_start();

require_once __DIR__ . "/config.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

function responder(int $codigo, array $datos): never
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

// Solo aceptamos solicitudes GET.
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");

    responder(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

// Comprobar sesión y token.
if (
    empty($_SESSION["usuario_id"]) ||
    empty($_SESSION["access_token"])
) {
    responder(401, [
        "success" => false,
        "message" => "Tu sesión expiró. Inicia sesión nuevamente."
    ]);
}

// Validar el tipo de dato solicitado.
$tipo = $_GET["tipo"] ?? "";
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!is_string($tipo) || $tipo === "") {
    responder(400, [
        "success" => false,
        "message" => "El tipo de dato no es válido."
    ]);
}

if ($id === false || $id === null || $id < 1) {
    responder(400, [
        "success" => false,
        "message" => "El identificador no es válido."
    ]);
}

switch ($tipo) {
    case "usuario":
        $url = API_BASE_URL . "/api/users/" . $id;
        break;

    case "beneficiario":
        $url = API_BASE_URL . "/api/beneficiarios/" . $id;
        break;

    case "inventario":
        $url = API_BASE_URL . "/api/inventario/productos/" . $id;
        break;

    case "curso": // <--- ¡Añadido para obtener los datos del curso!
        $url = API_BASE_URL . "/api/formacion/cursos/" . $id;
        break;

    case "participantes_curso": // <--- ¡Añadido para evitar el error 400!
        $url = API_BASE_URL . "/api/formacion/cursos/" . $id . "/participantes";
        break;

    case "catastro":
        $categoria = $_GET["categoria"] ?? $_GET["equipment_type"] ?? "";

        $categoriasPermitidas = [
            "computadoras",
            "impresoras",
            "pantallas",
            "telefonos",
            "videovigilancias",
            "accesorios"
        ];

        if (
            !is_string($categoria) ||
            !in_array($categoria, $categoriasPermitidas, true)
        ) {
            responder(400, [
                "success" => false,
                "message" => "La categoría del equipo no es válida."
            ]);
        }

        $url = API_BASE_URL
            . "/api/catastro/"
            . rawurlencode($categoria)
            . "/"
            . $id;
        break;

    default:
        responder(400, [
            "success" => false,
            "message" => "El tipo de dato solicitado no es válido."
        ]);
}

$token = trim((string) $_SESSION["access_token"]);

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_HTTPGET => true,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Authorization: Bearer " . $token
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 10
]);

$respuesta = curl_exec($ch);
$codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errorCurl = curl_error($ch);

if ($respuesta === false) {
    error_log("Obtener dato: error cURL: " . $errorCurl);

    responder(502, [
        "success" => false,
        "message" => "No se pudo conectar con el servidor."
    ]);
}

$resultado = json_decode($respuesta, true);

if (!is_array($resultado)) {
    error_log("Obtener dato: respuesta JSON inválida. HTTP " . $codigoHttp);

    responder(502, [
        "success" => false,
        "message" => "El servidor respondió con un formato inesperado."
    ]);
}

// Convertir el formato de error de FastAPI al formato del frontend.
if ($codigoHttp < 200 || $codigoHttp >= 300) {
    $mensaje = "No se pudieron obtener los datos.";

    if (isset($resultado["detail"]) && is_string($resultado["detail"])) {
        $mensaje = $resultado["detail"];
    } elseif (isset($resultado["message"]) && is_string($resultado["message"])) {
        $mensaje = $resultado["message"];
    }

    responder($codigoHttp, [
        "success" => false,
        "message" => $mensaje
    ]);
}

// Envuelve la respuesta si es de tipo curso para estandarizarla con el frontend
if ($tipo === "curso") {
    responder($codigoHttp, [
        "success" => true,
        "curso" => $resultado
    ]);
}

// Envuelve la respuesta si es de participantes del curso
if ($tipo === "participantes_curso") {
    responder($codigoHttp, [
        "success" => true,
        "participants" => $resultado
    ]);
}

// Devolver la respuesta de FastAPI directamente para otros tipos.
responder(200, $resultado);
responder($codigoHttp, $resultado);
