<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . "/correo/enviar_correo.php";
require_once __DIR__ . "/config.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Método no permitido."
    ]);
    exit;
}

$inputJson = file_get_contents("php://input");
$data = json_decode($inputJson, true) ?? [];

$email = trim($data["email"] ?? $_POST["email"] ?? "");

if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode([
        "success" => false,
        "message" => "Ingresa un correo electrónico válido."
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| SOLICITAR RECUPERACIÓN A FASTAPI
|--------------------------------------------------------------------------
*/

$datos = ["email" => $email];

$ch = curl_init(API_BASE_URL . "/api/password/forgot");

curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($datos),
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 15
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

if ($response === false) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "No se pudo conectar con el servidor backend ($curlError)."
    ]);
    exit;
}

$resultado = json_decode($response, true);

if (!is_array($resultado) || ($resultado["success"] ?? false) !== true) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "No se pudo procesar la solicitud en el servidor."
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| CORREO REAL CON PHPMailer
|--------------------------------------------------------------------------
*/

$token = $resultado["token"] ?? "";
$nombre = $resultado["name"] ?? "Usuario";
$mensajeBase = $resultado["message"] ?? "Si existe una cuenta asociada a este correo, recibirás un enlace para restablecer tu contraseña.";

// Si FastAPI devolvió un token, armamos la URL usando el puerto 8000 que usas localmente
if ($token !== "") {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST']; // Esto tomará automáticamente "localhost:8000"
    
    // Apunta directamente a restablecer.php en la raíz de tu servidor local en el puerto 8000
    $resetUrl = "{$protocol}://{$host}/restablecer.php?token={$token}";

    $correoEnviado = enviarCorreoRecuperacion(
        $email,
        $nombre,
        $resetUrl
    );

    if (!$correoEnviado) {
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "PHPMailer no pudo enviar el correo electrónico."
        ]);
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| RESPUESTA FINAL EXITOSA
|--------------------------------------------------------------------------
*/

echo json_encode([
    "success" => true,
    "message" => $mensajeBase
]);