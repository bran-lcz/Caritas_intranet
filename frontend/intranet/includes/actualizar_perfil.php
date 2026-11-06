<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| ACTUALIZAR PERFIL
|--------------------------------------------------------------------------
| Recibe el JSON de editar_perfil.js y lo reenvía a FastAPI.
| El JWT permanece en la sesión PHP y no se expone al navegador.
|--------------------------------------------------------------------------
*/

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

// Solo aceptamos PUT.
if ($_SERVER["REQUEST_METHOD"] !== "PUT") {
    header("Allow: PUT");
    responder(405, [
        "success" => false,
        "message" => "Método no permitido."
    ]);
}

// Comprobar que exista una sesión iniciada.
if (
    empty($_SESSION["usuario_id"]) ||
    empty($_SESSION["access_token"])
) {
    responder(401, [
        "success" => false,
        "message" => "Tu sesión expiró. Inicia sesión nuevamente."
    ]);
}

// Leer y decodificar el JSON enviado por JavaScript.
$contenido = file_get_contents("php://input");
$datos = json_decode($contenido, true);

if (!is_array($datos)) {
    responder(400, [
        "success" => false,
        "message" => "La solicitud no contiene datos JSON válidos."
    ]);
}

// Preparar la petición para FastAPI.
$token = trim((string) $_SESSION["access_token"]);

// Apunta a tu servidor FastAPI en el puerto 8001
$ch = curl_init(API_BASE_URL . "/api/users/me");

curl_setopt_array($ch, [
    CURLOPT_CUSTOMREQUEST => "PUT",
    CURLOPT_POSTFIELDS => json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    ),
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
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

// Error de conexión entre PHP y FastAPI.
if ($respuesta === false) {
    error_log("Error cURL al actualizar perfil: " . $errorCurl);

    responder(502, [
        "success" => false,
        "message" => "No se pudo conectar con el servidor. Inténtalo más tarde."
    ]);
}

// Decodificar la respuesta de FastAPI.
$resultado = json_decode($respuesta, true);

// FastAPI rechazó la actualización (ej. 422, 403, 409, 500).
if ($codigoHttp < 200 || $codigoHttp >= 300) {
    $mensaje = "No se pudo actualizar el perfil.";

    if (is_array($resultado)) {
        if (isset($resultado["detail"]) && is_string($resultado["detail"])) {
            $mensaje = $resultado["detail"];
        } elseif (isset($resultado["message"]) && is_string($resultado["message"])) {
            $mensaje = $resultado["message"];
        } elseif (isset($resultado["detail"]) && is_array($resultado["detail"])) {
            $mensaje = "Revisa los datos ingresados y vuelve a intentarlo.";
        }
    }

    responder($codigoHttp, [
        "success" => false,
        "message" => $mensaje
    ]);
}

// Verificar que FastAPI haya devuelto el usuario actualizado.
if (
    !is_array($resultado) ||
    ($resultado["success"] ?? false) !== true ||
    !isset($resultado["user"]) ||
    !is_array($resultado["user"])
) {
    error_log("Respuesta inesperada de FastAPI al actualizar perfil.");

    responder(502, [
        "success" => false,
        "message" => "El servidor respondió con un formato inesperado."
    ]);
}

$usuarioActualizado = $resultado["user"];

// Sincronizar la sesión PHP con los datos devueltos por FastAPI.
$_SESSION["usuario_id"] = $usuarioActualizado["id"] ?? $_SESSION["usuario_id"];
$_SESSION["usuario"] = $usuarioActualizado["username"] ?? $_SESSION["usuario"];
$_SESSION["nombre"] = $usuarioActualizado["name"] ?? $_SESSION["nombre"] ?? "";
$_SESSION["apellido"] = $usuarioActualizado["lastname"] ?? $_SESSION["apellido"] ?? "";
$_SESSION["rut"] = $usuarioActualizado["rut"] ?? $_SESSION["rut"] ?? "";
$_SESSION["rol"] = $usuarioActualizado["role"] ?? $_SESSION["rol"] ?? "";
$_SESSION["casa"] = $usuarioActualizado["house"] ?? $_SESSION["casa"] ?? null;

// Respuesta final limpia que leerá editar_perfil.js.
responder(200, [
    "success" => true,
    "message" => $resultado["message"] ?? "Tu perfil se actualizó correctamente.",
    "user" => $usuarioActualizado
]);