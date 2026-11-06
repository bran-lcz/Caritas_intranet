<?php
// ============================================================
// CÁRITAS 2.0 - CREAR / ELIMINAR ATENCIÓN DE BENEFICIARIO
// ============================================================

session_start();

require_once __DIR__ . "/config.php";

header("Content-Type: application/json; charset=UTF-8");

function responderJSON(bool $success, string $message, int $status = 200, array $extra = []): never
{
    http_response_code($status);

    echo json_encode(
        array_merge(
            [
                "success" => $success,
                "message" => $message,
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

$metodo = $_SERVER["REQUEST_METHOD"] ?? "";
$metodosPermitidos = ["POST", "DELETE"];

if (!in_array($metodo, $metodosPermitidos, true)) {
    header("Allow: POST, DELETE");
    responderJSON(false, "Método no permitido.", 405);
}

$token = $_SESSION["access_token"] ?? null;
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$token) {
    responderJSON(false, "La sesión no tiene un token de acceso.", 401);
}

if (!$id || $id < 1) {
    responderJSON(false, "El identificador del beneficiario no es válido.", 400);
}

$url = API_BASE_URL . "/api/beneficiarios/" . $id . "/attentions";

$opcionesCurl = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Authorization: Bearer " . $token,
    ],
];

if ($metodo === "POST") {
    $contenido = file_get_contents("php://input");
    $datos = json_decode($contenido, true);

    if (!is_array($datos) || json_last_error() !== JSON_ERROR_NONE) {
        responderJSON(false, "Los datos de la atención no son válidos.", 400);
    }

    $opcionesCurl[CURLOPT_POST] = true;
    $opcionesCurl[CURLOPT_POSTFIELDS] = json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );

    $opcionesCurl[CURLOPT_HTTPHEADER][] = "Content-Type: application/json";
} else {
    $atencionId = filter_input(
        INPUT_GET,
        "atencion_id",
        FILTER_VALIDATE_INT
    );

    if (!$atencionId || $atencionId < 1) {
        responderJSON(false, "El identificador de la atención no es válido.", 400);
    }

    $url .= "/" . $atencionId;
    $opcionesCurl[CURLOPT_CUSTOMREQUEST] = "DELETE";
}

$curl = curl_init($url);

if ($curl === false) {
    responderJSON(500, "No se pudo preparar la solicitud.", 500);
}

curl_setopt_array($curl, $opcionesCurl);

$respuesta = curl_exec($curl);
$codigoHttp = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
$errorCurl = curl_errno($curl);

// En PHP 8.0+ / 8.5 curl_close no tiene efecto, pero lo omitimos o dejamos limpio
if ($respuesta === false || $errorCurl !== 0) {
    responderJSON(false, "No se pudo conectar con la API.", 502);
}

$data = json_decode($respuesta, true);

// Si FastAPI devolvió un error HTTP (ej. 400, 422, 500)
if ($codigoHttp < 200 || $codigoHttp >= 300) {
    $mensaje = "No se pudo procesar la atención.";
    if (is_array($data)) {
        if (isset($data["detail"]) && is_string($data["detail"])) {
            $mensaje = $data["detail"];
        } elseif (isset($data["message"]) && is_string($data["message"])) {
            $mensaje = $data["message"];
        }
    }
    responderJSON(false, $mensaje, $codigoHttp);
}

// Éxito: devolvemos la estructura estándar que el JS de edición espera
$mensajeExito = ($metodo === "POST") 
    ? "Nueva información colocada en el historial." 
    : "La atención se eliminó del historial.";

if (is_array($data) && isset($data["message"]) && is_string($data["message"])) {
    $mensajeExito = $data["message"];
}

responderJSON(
    true,
    $mensajeExito,
    200,
    is_array($data) ? $data : []
);