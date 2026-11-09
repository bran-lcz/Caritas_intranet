<?php
declare(strict_types=1);


/* =========================================================
   SESIÓN
========================================================= */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


/* =========================================================
   DEPENDENCIAS
========================================================= */

require_once __DIR__ . "/correo/enviar_correo.php";
require_once __DIR__ . "/config.php";


/* =========================================================
   RESPUESTA JSON
========================================================= */

function responderEliminacion(
    bool $success,
    string $message,
    int $status = 200,
    array $extra = []
): never {

    http_response_code($status);

    header("Content-Type: application/json; charset=UTF-8");

    echo json_encode(
        array_merge(
            [
                "success" => $success,
                "message" => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


/* =========================================================
   COMPROBAR SESIÓN
========================================================= */

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");

    responderEliminacion(
        false,
        "Método no permitido.",
        405
    );
}


/* =========================================================
   OBTENER TOKEN
========================================================= */

$accessToken = $_SESSION["access_token"] ?? null;

if (
    !is_string($accessToken) ||
    trim($accessToken) === ""
) {

    responderEliminacion(
        false,
        "No se encontró el token de autenticación.",
        401
    );
}


/* =========================================================
   OBTENER DATOS DE LA PETICIÓN
========================================================= */

$tipo = $_POST["tipo"] ?? "";
$id = $_POST["id"] ?? null;


/* =========================================================
   VALIDAR TIPO
========================================================= */

$tiposPermitidos = [
    "usuario",
    "catastro",
    "beneficiario",
    "inventario",
    "inscripcion"
];

if (
    !is_string($tipo) ||
    !in_array($tipo, $tiposPermitidos, true)
) {

    responderEliminacion(
        false,
        "El tipo de dato que deseas eliminar no es válido.",
        400
    );
}


/* =========================================================
   VALIDAR ID
========================================================= */

if (
    $id === null ||
    filter_var($id, FILTER_VALIDATE_INT) === false ||
    (int) $id <= 0
) {

    responderEliminacion(
        false,
        "El identificador del registro no es válido.",
        400
    );
}

$id = (int) $id;


/* =========================================================
   CONFIGURACIÓN SEGÚN TIPO
========================================================= */

switch ($tipo) {
    case "usuario":
        $endpoint = "/api/users/" . $id;
        break;

    case "beneficiario":
        $endpoint = "/api/beneficiarios/" . $id;
        break;

    case "inventario":
        $endpoint = "/api/inventario/productos/" . $id;
        break;

    case "inscripcion": // <--- ¡Añade este caso que faltaba!
        $endpoint = "/api/formacion/inscripciones/" . $id;
        break;

    case "catastro":
        $categoria = $_POST["categoria"] ?? "";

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
            responderEliminacion(
                false,
                "La categoría del equipo no es válida.",
                400
            );
        }

        $endpoint = "/api/catastro/"
            . rawurlencode($categoria)
            . "/"
            . $id;
        break;

    default:
        responderEliminacion(
            false,
            "No existe una configuración para este tipo de eliminación.",
            400
        );
}


/* =========================================================
   LLAMAR A FASTAPI
========================================================= */

$url = API_BASE_URL . $endpoint;
$ch = curl_init($url);
curl_setopt_array(
    $ch, [
        CURLOPT_CUSTOMREQUEST => "DELETE",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]
);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

/* =========================================================
   ERROR DE CONEXIÓN
========================================================= */
if ($response === false) {
    error_log("Eliminación - Error cURL: ". $curlError);
    responderEliminacion(
        false,
        "No se pudo conectar con el servidor.",
        502
    );
}

/* =========================================================
   DECODIFICAR RESPUESTA
========================================================= */
$data = json_decode($response,true);

/* =========================================================
   RESPUESTA INVÁLIDA
========================================================= */
if (!is_array($data)) {
    error_log(
        "Eliminación - Respuesta inválida de FastAPI: "
        . $response
    );

    responderEliminacion(
        false,
        "El servidor devolvió una respuesta inválida.",
        502
    );
}

/* =========================================================
   ERROR DEVUELTO POR FASTAPI
========================================================= */

if ($httpCode < 200 || $httpCode >= 300) {
    $mensaje = "No se pudo eliminar el registro.";
    if (
        isset($data["detail"]) &&
        is_string($data["detail"])
    ) {
        $mensaje = $data["detail"];
    }

    responderEliminacion(
        false,
        $mensaje,
        $httpCode
    );
}

/* =========================================================
   COMPROBAR ELIMINACIÓN
========================================================= */
if (
    !isset($data["success"]) ||
    $data["success"] !== true
) {

    responderEliminacion(
        false,
        $data["message"] ?? "No se pudo completar la eliminación.",
        400
    );
}


/* =========================================================
   CORREO
========================================================= */

$correoEnviado = false;


/* =========================================================
   ELIMINACIÓN DE USUARIO
========================================================= */

if ($tipo === "usuario") {
    $usuarioEliminado = $data["user"] ?? null;

    if (
        is_array($usuarioEliminado) &&
        isset(
            $usuarioEliminado["email"],
            $usuarioEliminado["name"],
            $usuarioEliminado["username"]
        )
    ) {
        try {
            $correoEnviado = enviarCorreoEliminacion(
                (string) $usuarioEliminado["email"],
                (string) $usuarioEliminado["name"],
                (string) $usuarioEliminado["username"]
            );
        } catch (\Throwable $e) {
            error_log(
                "Error al enviar correo de eliminación: "
                . $e->getMessage()
            );

            $correoEnviado = false;
        }
    }
}

/* =========================================================
   RESPUESTA FINAL
========================================================= */

$respuestaFinal = [
    "tipo" => $tipo,
    "id" => $id
];

if ($tipo === "usuario") {
    $respuestaFinal["correo_enviado"] = $correoEnviado;
}

responderEliminacion(
    true,
    $data["message"] ?? "Registro eliminado correctamente.",
    200,
    $respuestaFinal
);
