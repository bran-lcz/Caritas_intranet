<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


// =========================================================
// LEER JSON CRUDO DESDE FETCH
// =========================================================
if (empty($_POST)) {
    $jsonInput = file_get_contents("php://input");
    $dataJson = json_decode($jsonInput, true);
    if (is_array($dataJson)) {
        $_POST = $dataJson;
    }
}

require_once __DIR__ . "/correo/enviar_correo.php";
require_once __DIR__ . "/config.php";

/*-------------------------------------------------------------------------
| RESPUESTA JSON
|------------------------------------------------------------------------*/

function responderCreacion(bool $success, string $message, int $status = 200, array $extra = []): never {
    http_response_code($status);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
        ],$extra
    ), JSON_UNESCAPED_UNICODE);
    exit;
}


/*-------------------------------------------------------------------------
| COMPROBAR SESIÓN
|------------------------------------------------------------------------*/
if (!isset($_SESSION["usuario_id"])) {
    responderCreacion(false, "Tu sesión ha expirado.", 401);
}


/*-------------------------------------------------------------------------
| OBTENER TOKEN
|------------------------------------------------------------------------*/
$accessToken = $_SESSION["access_token"] ?? null;
if (!is_string($accessToken) || trim($accessToken) === "") {
    responderCreacion(false, "No se encontró el token de autenticación.",401);
}


/*-------------------------------------------------------------------------
| DATOS RECIBIDOS
|------------------------------------------------------------------------*/
$tipo = $_POST["tipo"] ?? "";
if (!is_string($tipo) || trim($tipo) === "") {
    responderCreacion(false, "No se especificó el tipo de registro.", 400);
}

/*-------------------------------------------------------------------------
| TIPOS PERMITIDOS
|--------------------------------------------------------------------------
|
| Por ahora solamente tenemos usuarios.
| Más adelante podremos agregar:
|
| "usuario"
| "beneficiario"
| "catastro"
| "inventario"
| etc.
|------------------------------------------------------------------------*/

$tiposPermitidos = [
    "usuario",
    "catastro",
    "beneficiario",
    "inventario",
    "curso",
];
if (!in_array($tipo, $tiposPermitidos, true)) {
    responderCreacion(false, "El tipo de registro que deseas crear no es válido.", 400);
}

/*-------------------------------------------------------------------------
| PREPARAR SOLICITUD
|------------------------------------------------------------------------*/

switch ($tipo) {
    case "usuario":

        /*---------------------------------------------------------------------
        | CAMPOS DEL USUARIO
        |--------------------------------------------------------------------*/
        $rut = trim((string) ($_POST["rut"] ?? "")); // <--- Capturar RUT
        $name = trim((string) ($_POST["name"] ?? ""));
        $lastname = trim((string) ($_POST["lastname"] ?? ""));
        $username = trim((string) ($_POST["username"] ?? ""));
        $email = trim((string) ($_POST["email"] ?? ""));
        $password = (string) ($_POST["password"] ?? "");
        $role = trim((string) ($_POST["role"] ?? ""));
        $status = trim((string) ($_POST["status"] ?? "Activo"));
        $house = trim((string) ($_POST["house"] ?? ""));

        /*---------------------------------------------------------------------
        | VALIDACIONES BÁSICAS
        |--------------------------------------------------------------------*/
        if ($rut === "") {
            responderCreacion(false, "Debes ingresar el RUT o DNI del usuario.", 422);
        }
        if ($name === "") {
            responderCreacion(false, "Debes ingresar el nombre del usuario.", 422);
        }
        if ($lastname === "") {
            responderCreacion(false, "Debes ingresar los apellidos del usuario.", 422);
        }
        if ($username === "") {
            responderCreacion(false, "Debes ingresar el nombre de usuario.", 422);
        }
        if ($email === "") {
            responderCreacion(false, "Debes ingresar el correo electrónico.", 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            responderCreacion(false, "El correo electrónico no es válido.", 422);
        }
        if ($password === "") {
            responderCreacion(false, "Debes ingresar una contraseña.", 422);
        }
        if ($role === "") {
            responderCreacion(false, "Debes seleccionar un rol.", 422);
        }


        /*---------------------------------------------------------------------
        | CONSTRUIR DATOS
        |--------------------------------------------------------------------*/
        $datos = [
            "rut" => $rut, // <--- Incluir RUT en el payload hacia FastAPI
            "name" => $name,
            "lastname" => $lastname,
            "username" => $username,
            "email" => $email,
            "password" => $password,
            "role" => $role,
            "status" => $status,
            "house" => $house !== "" ? $house : null
        ];
        $endpoint = "/api/users";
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
            responderCreacion(
                false,
                "La categoría del equipo no es válida.",
                400
            );
        }

        $datos = $_POST["equipo"] ?? $_POST["equipment"] ?? null;

        if (!is_array($datos) || empty($datos)) {
            responderCreacion(
                false,
                "Los datos del equipo no son válidos o están vacíos.",
                400
            );
        }

        $endpoint = "/api/catastro/" . $categoria;
        break;

    case "beneficiario":
        $camposObligatorios = [
            "rut",    
            "name",
            "lastname",
            "house",
            "social_situation"
        ];

        foreach ($camposObligatorios as $campo) {
            if (!isset($_POST[$campo]) || !is_string($_POST[$campo]) || trim($_POST[$campo]) === "") {
                responderCreacion(false, "El campo {$campo} es obligatorio.", 422);
            }
        }

        $rawHistory = $_POST["attention_history"] ?? [];
        $attentionsList = [];

        if (is_array($rawHistory)) {
            foreach ($rawHistory as $item) {
                if (!is_array($item)) continue;
                
                $esParroquia = !empty($item["is_parish"]);
                $lugar = trim((string) ($item["location"] ?? ""));
                $direccion = trim((string) ($item["address"] ?? "")) ?: null;
                $obs = trim((string) ($item["observations"] ?? ""));

                if ($lugar !== "" && $obs !== "") {
                    $attentionsList[] = [
                        "location_type" => $esParroquia ? "Parroquia" : "Sede",
                        "site_name" => $esParroquia ? null : $lugar,
                        "parish_name" => $esParroquia ? $lugar : null,
                        "address" => $direccion,
                        "request" => "Solicitud de asistencia social",
                        "reason" => $obs
                    ];
                }
            }
        }

        $datos = [
            "rut" => trim($_POST["rut"]),
            "name" => trim($_POST["name"]),
            "lastname" => trim($_POST["lastname"]),
            "phone" => trim((string) ($_POST["phone"] ?? "")) ?: null,
            "address" => trim((string) ($_POST["address"] ?? "")) ?: null,
            "commune" => trim((string) ($_POST["commune"] ?? "")) ?: null,
            "house" => trim($_POST["house"]),
            "social_situation" => trim($_POST["social_situation"]),
            "program" => trim((string) ($_POST["program"] ?? "")) ?: null,
            "status" => $_POST["status"] ?? "Activo",
            "priority" => $_POST["priority"] ?? "Normal",
            "observations" => trim((string) ($_POST["observations"] ?? "")) ?: null,
            "attentions" => $attentionsList
        ];

        $endpoint = "/api/beneficiarios";
        break;

    case "inventario":
        $name = trim((string) ($_POST["name"] ?? ""));
        $category = trim((string) ($_POST["category"] ?? ""));
        $house = trim((string) ($_POST["house"] ?? ""));
        $expirationDate = trim((string) ($_POST["expiration_date"] ?? ""));
        $observations = trim((string) ($_POST["observations"] ?? ""));

        if ($name === "") {
            responderCreacion(false, "Debes ingresar el nombre del producto.", 422);
        }
        if ($category === "") {
            responderCreacion(false, "Debes seleccionar una categoría.", 422);
        }
        if ($house === "") {
            responderCreacion(false, "Debes seleccionar una sede.", 422);
        }

        // Procesar la tabla dinámica de movimientos simultáneos
        $rawMovements = $_POST["movements"] ?? [];
        $movementsList = [];
        
        // Tomamos el stock ingresado en el input principal como base
        $stockBase = (int) ($_POST["stock"] ?? 0);

        // Si el usuario especificó un movimiento en la interfaz con cantidad > 0
        if (is_array($rawMovements)) {
            foreach ($rawMovements as $item) {
                if (!is_array($item)) continue;

                $tipoMov = trim((string) ($item["movement_type"] ?? "entrada"));
                $cant = (int) ($item["quantity"] ?? 0);
                $beneficiarioId = !empty($item["beneficiary_id"]) ? (int) $item["beneficiary_id"] : null;
                $obsMov = trim((string) ($item["observations"] ?? ""));

                // Si la cantidad del movimiento es mayor a 0, la usamos
                if ($cant > 0) {
                    $movementsList[] = [
                        "movement_type" => $tipoMov,
                        "quantity" => $cant,
                        "beneficiary_id" => $beneficiarioId,
                        "observations" => $obsMov !== "" ? $obsMov : null
                    ];
                    // Si no pusieron stock arriba pero sí abajo, el stock base toma la cantidad del movimiento
                    if ($stockBase === 0) {
                        $stockBase = $cant;
                    }
                }
            }
        }

        // Si hay stock base pero la lista de movimientos está vacía (ej. pusiste 40 arriba y 0 abajo)
        if (empty($movementsList) && $stockBase > 0) {
            $movementsList[] = [
                "movement_type" => "entrada",
                "quantity" => $stockBase,
                "beneficiary_id" => null,
                "observations" => "Stock inicial de registro."
            ];
        }

        $datos = [
            "name" => $name,
            "category" => $category,
            "house" => $house,
            "stock" => max(0, $stockBase),
            "expiration_date" => $expirationDate !== "" ? $expirationDate : null,
            "observations" => $observations !== "" ? $observations : null,
            "movements" => $movementsList
        ];

        $endpoint = "/api/inventario/productos"; // O tu endpoint optimizado en FastAPI
        break;

    case "curso":
        $title = trim((string) ($_POST["title"] ?? ""));
        $category = trim((string) ($_POST["category"] ?? ""));
        $modality = trim((string) ($_POST["modality"] ?? ""));
        $duration = (int) ($_POST["duration"] ?? 0);
        $description = trim((string) ($_POST["description"] ?? ""));
        $imageUrl = trim((string) ($_POST["image_url"] ?? "")) ?: null;
        $isActive = isset($_POST["is_active"]) ? (int) $_POST["is_active"] : 1;

        if ($title === "") {
            responderCreacion(false, "Debes ingresar el título del curso.", 422);
        }
        if ($category === "") {
            responderCreacion(false, "Debes ingresar la categoría del curso.", 422);
        }
        if ($modality === "") {
            responderCreacion(false, "Debes seleccionar una modalidad.", 422);
        }
        if ($duration <= 0) {
            responderCreacion(false, "La duración en días debe ser mayor a 0.", 422);
        }
        if ($description === "") {
            responderCreacion(false, "Debes ingresar una descripción general.", 422);
        }

        $datos = [
            "title" => $title,
            "category" => $category,
            "modality" => $modality,
            "duration" => $duration,
            "description" => $description,
            "image_url" => $imageUrl,
            "is_active" => $isActive
        ];

        $endpoint = "/api/formacion/cursos";
        break;

    default:
        responderCreacion(false, "No existe una configuración para este tipo de creación.", 400);
}


/*-------------------------------------------------------------------------
| URL DE FASTAPI
|------------------------------------------------------------------------*/
$url = API_BASE_URL . $endpoint;

/*-------------------------------------------------------------------------
| CONECTAR CON FASTAPI
|------------------------------------------------------------------------*/
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 3,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json",
        "Content-Type: application/json",
        "Authorization: Bearer " . $accessToken
    ],
    CURLOPT_POSTFIELDS => json_encode($datos, JSON_UNESCAPED_UNICODE)
]);

/*-------------------------------------------------------------------------
| EJECUTAR SOLICITUD
|------------------------------------------------------------------------*/
$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

/*-------------------------------------------------------------------------
| ERROR DE CONEXIÓN
|--------------------------------------------------------------------------
|
| PHP 8.5:
| No utilizamos curl_close().
|------------------------------------------------------------------------*/
if ($response === false) {
    error_log("Creación - Error cURL: ". $curlError);
    responderCreacion(false, "No se pudo conectar con el servidor.", 502);
}

/*-------------------------------------------------------------------------
| DECODIFICAR RESPUESTA
|------------------------------------------------------------------------*/
$data = json_decode($response, true);
if (!is_array($data)) {
    error_log("Creación - Respuesta inválida de FastAPI: ". $response);
    responderCreacion(false, "El servidor devolvió una respuesta inválida.", 502);
}

/*-------------------------------------------------------------------------
| ERRORES DE FASTAPI
|------------------------------------------------------------------------*/
if ($httpCode < 200 || $httpCode >= 300) {
    $mensaje = "No se pudo crear el registro.";

    /*---------------------------------------------------------------------
    | DETAIL COMO TEXTO
    |--------------------------------------------------------------------*/
    if (isset($data["detail"]) && is_string($data["detail"])) {
        $mensaje = $data["detail"];
    }

    /*---------------------------------------------------------------------
    | DETAIL COMO LISTA
    |----------------------------------------------------------------------
    |
    | FastAPI/Pydantic puede devolver:
    | "detail": [{"loc": [...], "msg": "..."}]
    |--------------------------------------------------------------------*/
    elseif (isset($data["detail"]) && is_array($data["detail"])) {
        $errores = [];
        foreach ($data["detail"] as $error) {
            if (is_array($error) && isset($error["msg"]) && is_string($error["msg"])) {
                $errores[] = $error["msg"];
            }
        }

        if (!empty($errores)) {
            $mensaje = implode(" ", $errores);
        }
    }

    responderCreacion(false, $mensaje, $httpCode);
}

/*-------------------------------------------------------------------------
| COMPROBAR RESPUESTA EXITOSA
|------------------------------------------------------------------------*/
if (!isset($data["success"]) || $data["success"] !== true) {
    responderCreacion(
        false,
        isset($data["message"]) && is_string($data["message"])
            ? $data["message"]
            : "No se pudo completar la creación.",
        400
    );
}

/*-------------------------------------------------------------------------
| OBTENER REGISTRO CREADO
|------------------------------------------------------------------------*/

$registroCreado = null;
if ($tipo === "usuario") {
    $registroCreado = $data["user"] ?? null;
} elseif ($tipo === "catastro") {
    $registroCreado = $data["equipment"] ?? null;
} elseif ($tipo === "inventario") {
    $registroCreado = $data["product"] ?? null;
} else {
    $registroCreado = $data["beneficiary"] ?? $data["beneficiario"] ?? $data;
}

if (!is_array($registroCreado)) {
    error_log(
        "Creación: FastAPI respondió correctamente, " .
        "pero no devolvió los datos esperados para: " . $tipo
    );

    responderCreacion(
        false,
        "El registro se procesó, pero el servidor no devolvió sus datos correctamente.",
        502
    );
}

/*-------------------------------------------------------------------------
| ENVIAR CORREO DE BIENVENIDA (CORREO SOLO PARA USUARIOS)
|------------------------------------------------------------------------*/
$correoEnviado = false;

if (
    $tipo === "usuario" &&
    isset(
        $registroCreado["email"],
        $registroCreado["name"],
        $registroCreado["username"]
    )
) {
    try {
        $correoEnviado = enviarCorreoBienvenida(
            (string) $registroCreado["email"],
            (string) $registroCreado["name"],
            (string) $registroCreado["username"]
        );
    } catch (\Throwable $e) {
        error_log(
            "Error al enviar correo de bienvenida: " .
            $e->getMessage()
        );

        $correoEnviado = false;
    }
}

/* =========================================================
   RESPUESTA FINAL
========================================================= */

$respuestaFinal = [
    "tipo" => $tipo,
    "id" => isset($registroCreado["id"]) ? (int) $registroCreado["id"] : null
];

if ($tipo === "usuario") {
    $respuestaFinal["user"] = $registroCreado;
    $respuestaFinal["correo_enviado"] = $correoEnviado;
} elseif ($tipo === "beneficiario") {
    $respuestaFinal["beneficiary"] = $registroCreado;
} elseif ($tipo === "inventario") {
    $respuestaFinal["product"] = $registroCreado; // <--- ¡Incluido aquí también!
} elseif ($tipo === "curso") {
    $registroCreado = $data["course"] ?? $data;
    $respuestaFinal["course"] = $registroCreado;
} else {
    $respuestaFinal["equipment"] = $registroCreado;
}

responderCreacion(
    true,
    isset($data["message"]) && is_string($data["message"])
        ? $data["message"]
        : "Registro creado correctamente.",
    200,
    $respuestaFinal
);
