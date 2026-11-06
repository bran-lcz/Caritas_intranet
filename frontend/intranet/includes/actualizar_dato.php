<?php
declare(strict_types=1);

/* =========================================================
   SESIÓN Y RESPUESTA
========================================================= */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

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

/* =========================================================
   VALIDAR MÉTODO HTTP
========================================================= */

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "PUT") {
    header("Allow: PUT");

    responder(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

/* =========================================================
   VALIDAR SESIÓN Y TOKEN
========================================================= */

if (
    empty($_SESSION["usuario_id"]) ||
    empty($_SESSION["access_token"])
) {
    responder(401, [
        "success" => false,
        "message" => "Tu sesión expiró. Inicia sesión nuevamente."
    ]);
}

$token = $_SESSION["access_token"];

if (!is_string($token) || trim($token) === "") {
    responder(401, [
        "success" => false,
        "message" => "No se encontró el token de autenticación."
    ]);
}

/* =========================================================
   VALIDAR TIPO E IDENTIFICADOR
========================================================= */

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

/* =========================================================
   CONSTRUIR ENDPOINT PERMITIDO
========================================================= */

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

    case "curso":
        $url = API_BASE_URL . "/api/formacion/cursos/" . $id;
        break;

    case "activar_curso": // <--- Añadido para procesar la reactivación por PATCH
        $url = API_BASE_URL . "/api/formacion/cursos/" . $id . "/activar";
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

/* =========================================================
   LEER Y VALIDAR JSON
========================================================= */

$contenido = file_get_contents("php://input");
$datos = json_decode($contenido, true);

if (!is_array($datos) || empty($datos)) {
    responder(400, [
        "success" => false,
        "message" => "La solicitud no contiene datos JSON válidos."
    ]);
}

$metodoRequerido = ($tipo === "activar_curso") ? "PATCH" : "PUT";

if (($_SERVER["REQUEST_METHOD"] ?? "") !== $metodoRequerido) {
    header("Allow: " . $metodoRequerido);
    responder(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

/* =========================================================
   ENVIAR ACTUALIZACIÓN A FASTAPI
========================================================= */

$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST => "PUT",

    CURLOPT_POSTFIELDS => json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    ),

    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "Accept: application/json",
        "Authorization: Bearer " . trim($token)
    ],

    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 10
]);

$respuesta = curl_exec($ch);
$codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errorCurl = curl_error($ch);

if ($respuesta === false) {
    error_log("Actualizar dato: error cURL: " . $errorCurl);

    responder(502, [
        "success" => false,
        "message" => "No se pudo conectar con el servidor."
    ]);
}

/* =========================================================
   PROCESAR RESPUESTA DE FASTAPI
========================================================= */

$resultado = json_decode($respuesta, true);

if (!is_array($resultado)) {
    error_log(
        "Actualizar dato: respuesta JSON inválida. HTTP "
        . $codigoHttp
    );

    responder(502, [
        "success" => false,
        "message" => "El servidor respondió con un formato inesperado."
    ]);
}

/* =========================================================
   ERRORES HTTP
========================================================= */

if ($codigoHttp < 200 || $codigoHttp >= 300) {
    $mensaje = "No se pudo actualizar el registro.";

    if (
        isset($resultado["detail"]) &&
        is_string($resultado["detail"])
    ) {
        $mensaje = $resultado["detail"];
    } elseif (
        isset($resultado["message"]) &&
        is_string($resultado["message"])
    ) {
        $mensaje = $resultado["message"];
    } elseif (
        isset($resultado["detail"]) &&
        is_array($resultado["detail"])
    ) {
        $errores = [];

        foreach ($resultado["detail"] as $error) {
            if (
                is_array($error) &&
                isset($error["msg"]) &&
                is_string($error["msg"])
            ) {
                $errores[] = $error["msg"];
            }
        }

        if ($errores !== []) {
            $mensaje = implode(" ", $errores);
        } else {
            $mensaje = "Revisa los datos ingresados y vuelve a intentarlo.";
        }
    }

    responder($codigoHttp, [
        "success" => false,
        "message" => $mensaje
    ]);
}

/* =========================================================
   VALIDAR RESULTADO
========================================================= */
if ($tipo === "beneficiario") {
    responder($codigoHttp, [
        "success" => true,
        "message" => "Beneficiario actualizado correctamente.",
        "beneficiario" => $resultado
    ]);
}
if ($tipo === "inventario") { // <--- ¡Nuevo bloque para inventario!
    responder($codigoHttp, [
        "success" => true,
        "message" => "Producto actualizado correctamente.",
        "producto" => $resultado
    ]);
}

if (
    !isset($resultado["success"]) ||
    $resultado["success"] !== true
) {
    responder(502, [
        "success" => false,
        "message" => isset($resultado["message"])
            && is_string($resultado["message"])
                ? $resultado["message"]
                : "No se pudo confirmar la actualización."
    ]);
}

/* =========================================================
   RESPUESTA FINAL
========================================================= */

responder($codigoHttp, $resultado);
