<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/config.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

if (empty($_SESSION["usuario_id"]) || empty($_SESSION["access_token"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Tu sesión expiró."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$url = API_BASE_URL . "/api/beneficiarios";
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

if ($respuesta === false) {
    http_response_code(502);
    echo json_encode([
        "success" => false,
        "message" => "No se pudo conectar con el servidor."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code($codigoHttp);
echo $respuesta;