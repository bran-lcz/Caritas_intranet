<?php
declare(strict_types=1);

require_once __DIR__ . "/config.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["success" => false, "message" => "Tu sesión ha expirado."], JSON_UNESCAPED_UNICODE);
    exit;
}

$accessToken = $_SESSION["access_token"] ?? "";
$accion = $_GET["action"] ?? $_POST["action"] ?? "upload";

if ($accion === "upload") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Método no permitido."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!isset($_FILES["file"])) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "No se ha enviado ningún archivo."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $tipoArchivo = $_POST["tipo_archivo"] ?? "imagen";
    $endpointFastAPI = ($tipoArchivo === "documento") 
        ? "/api/formacion/upload/documento" 
        : "/api/formacion/upload/imagen";

    $file = $_FILES["file"];
    $cfile = new CURLFile($file["tmp_name"], $file["type"], $file["name"]);

    $ch = curl_init(API_BASE_URL . $endpointFastAPI);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => ["file" => $cfile],
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $accessToken,
            "Accept: application/json"
        ]
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    if ($response === false) {
        http_response_code(502);
        echo json_encode(["success" => false, "message" => "Error de conexión con FastAPI: " . $curlError], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Validamos que FastAPI devuelva un JSON válido antes de pasarlo al cliente
    $dataJson = json_decode($response, true);
    if (!is_array($dataJson)) {
        http_response_code(502);
        echo json_encode(["success" => false, "message" => "Respuesta inválida del servidor al subir el archivo."], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code($httpCode);
    header("Content-Type: application/json; charset=UTF-8");
    echo $response;
    exit;
}

http_response_code(400);
echo json_encode(["success" => false, "message" => "Acción no válida."], JSON_UNESCAPED_UNICODE);
