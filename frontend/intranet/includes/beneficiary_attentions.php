<?php
// ============================================================
// CÁRITAS 2.0 - CONSULTAR HISTORIAL DE ATENCIONES
// ============================================================

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/config.php";

function responderError(int $codigo, string $mensaje): never
{
    http_response_code($codigo);

    echo json_encode(
        [
            "success" => false,
            "message" => $mensaje,
        ],
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");
    responderError(405, "Método no permitido.");
}

$token = $_SESSION["access_token"] ?? null;
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$token) {
    responderError(401, "La sesión no tiene un token de acceso.");
}

if (!$id || $id < 1) {
    responderError(400, "El identificador del beneficiario no es válido.");
}

$url = API_BASE_URL . "/api/beneficiarios/" . $id . "/attentions";

$curl = curl_init($url);

curl_setopt_array($curl, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Authorization: Bearer " . $token,
    ],
]);

$respuesta = curl_exec($curl);
$codigoHttp = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
$errorCurl = curl_errno($curl);

if ($respuesta === false || $errorCurl !== 0) {
    responderError(502, "No se pudo conectar con la API.");
}

http_response_code($codigoHttp);
echo $respuesta;
