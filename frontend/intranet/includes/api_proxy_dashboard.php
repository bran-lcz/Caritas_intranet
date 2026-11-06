<?php

/* ============================================================
   CÁRITAS 2.0 — API PROXY DASHBOARD
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config.php";

// Ocultar la salida de errores en pantalla para no contaminar el JSON
ini_set('display_errors', '0');
error_reporting(E_ALL);

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function responderError(int $codigo, string $mensaje): never
{
    http_response_code($codigo);
    echo json_encode(
        [
            "success" => false,
            "detail" => $mensaje
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");
    responderError(405, "Método de solicitud no permitido.");
}

$accessToken = $_SESSION["access_token"] ?? "";

if (!is_string($accessToken) || trim($accessToken) === "") {
    responderError(401, "No se encontró una sesión válida.");
}

$house = $_GET["house"] ?? "";

if (!is_string($house)) {
    responderError(400, "El parámetro de sede no es válido.");
}

$house = trim($house);

if (mb_strlen($house, "UTF-8") > 100) {
    responderError(400, "El nombre de la sede es demasiado largo.");
}

$apiUrl = API_BASE_URL . "/api/dashboard/metrics";

if ($house !== "") {
    $apiUrl .= "?house=" . urlencode($house);
}

if (!function_exists("curl_init")) {
    responderError(500, "El servicio de conexión no está disponible.");
}

$ch = curl_init($apiUrl);

if ($ch === false) {
    responderError(500, "No se pudo iniciar la conexión con el servidor.");
}

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPGET => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Authorization: Bearer " . $accessToken
    ],
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_FAILONERROR => false,
]);

$respuesta = curl_exec($ch);
$codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$errorCurl = curl_error($ch);

// Nota: curl_close($ch) omitido por compatibilidad con PHP 8+ donde no tiene efecto.

if ($respuesta === false) {
    responderError(
        502,
        "No fue posible conectar con el servidor de métricas."
    );
}

if ($codigoHttp < 200 || $codigoHttp >= 300) {
    if ($codigoHttp === 401 || $codigoHttp === 403) {
        http_response_code($codigoHttp);
        echo $respuesta;
        exit;
    }

    responderError(
        502,
        "El servidor de métricas no pudo procesar la solicitud."
    );
}

http_response_code(200);
echo $respuesta;
exit;