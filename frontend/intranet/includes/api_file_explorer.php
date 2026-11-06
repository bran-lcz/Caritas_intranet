<?php
/* ============================================================
   CÁRITAS 2.0 — API PROXY UNIFICADO (EXPLORADOR Y EDITOR)
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config.php";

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

$accessToken = $_SESSION["access_token"] ?? "";
if (!is_string($accessToken) || trim($accessToken) === "") {
    responderError(401, "No se encontró una sesión válida.");
}

$method = $_SERVER["REQUEST_METHOD"];
$action = $_GET["action"] ?? "explore"; // Define si exploramos carpetas o gestionamos contenido de archivos


/* ============================================================
   SECCIÓN 1: CARPETAS (EXPLORADOR DE DIRECTORIOS)
   ============================================================ */
if ($action === "explore" || $method === "GET" && !isset($_GET["action"]) && !isset($_GET["path_content"])) {
    // Si se usa para listar archivos o por defecto
    // Nota: El explorador original usa ?path=... para navegar
    $path = $_GET["path"] ?? "";
    if (!is_string($path)) {
        responderError(400, "El parámetro de ruta no es válido.");
    }

    $apiUrl = API_BASE_URL . "/api/explorer/files";
    if (trim($path) !== "") {
        $apiUrl .= "?path=" . urlencode(trim($path));
    }

    $ch = curl_init($apiUrl);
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

    if ($respuesta === false) {
        responderError(502, "No fue posible conectar con el servidor de archivos.");
    }

    if ($codigoHttp < 200 || $codigoHttp >= 300) {
        if ($codigoHttp === 401 || $codigoHttp === 403 || $codigoHttp === 400 || $codigoHttp === 404) {
            http_response_code($codigoHttp);
            echo $respuesta;
            exit;
        }
        responderError(502, "El servidor de archivos no pudo procesar la solicitud.");
    }

    http_response_code(200);
    echo $respuesta;
    exit;
}


/* ============================================================
   SECCIÓN 2: MODEL EDITOR CODE (LECTURA Y ESCRITURA DE ARCHIVOS)
   ============================================================ */
if ($action === "content" || $method === "PUT") {
    $apiUrl = API_BASE_URL . "/api/explorer/file-content";
    $ch = curl_init();

    if ($method === "GET") {
        $path = $_GET["path"] ?? "";
        if (trim($path) !== "") {
            $apiUrl .= "?path=" . urlencode(trim($path));
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => [
                "Accept: application/json",
                "Authorization: Bearer " . $accessToken
            ]
        ]);
    } else if ($method === "PUT") {
        $inputJSON = file_get_contents('php://input');
        curl_setopt_array($ch, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "PUT",
            CURLOPT_POSTFIELDS => $inputJSON,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "Accept: application/json",
                "Authorization: Bearer " . $accessToken
            ]
        ]);
    } else {
        responderError(405, "Método no permitido para contenido de archivos.");
    }

    $respuesta = curl_exec($ch);
    $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        responderError(502, "No fue posible conectar con el servidor de contenido.");
    }

    if ($codigoHttp < 200 || $codigoHttp >= 300) {
        http_response_code($codigoHttp);
        echo $respuesta;
        exit;
    }

    http_response_code(200);
    echo $respuesta;
    exit;
}

/* ============================================================
   SECCIÓN 3: AUDITORÍA DE CÓDIGO (LINTER INTELIGENTE)
   ============================================================ */
if ($action === "audit" && $method === "POST") {
    $apiUrl = API_BASE_URL . "/api/explorer/audit-code";
    $inputJSON = file_get_contents('php://input');

    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => $inputJSON,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]);

    $respuesta = curl_exec($ch);
    $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        responderError(502, "No fue posible conectar con el servidor de auditoría.");
    }

    http_response_code($codigoHttp);
    echo $respuesta;
    exit;
}

/* ============================================================
   SECCIÓN NUEVA: VISUALIZACIÓN DE ARCHIVOS BINARIOS (RAW)
   ============================================================ */
if ($action === "raw" && $method === "GET") {
    $path = $_GET["path"] ?? "";
    if (trim($path) === "") {
        responderError(400, "Ruta no especificada.");
    }

    $apiUrl = API_BASE_URL . "/api/explorer/file-raw?path=" . urlencode($path);
    $ch = curl_init($apiUrl);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . $accessToken
        ]
    ]);

    $respuesta = curl_exec($ch);
    $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $tipoContenido = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($respuesta === false || $codigoHttp >= 400) {
        responderError(404, "No se pudo cargar el recurso multimedia.");
    }

    // Devolvemos el binario exacto con su Content-Type original (imagen, video, audio, pdf)
    if ($tipoContenido) {
        header("Content-Type: " . $tipoContenido);
    }
    http_response_code($codigoHttp);
    echo $respuesta;
    exit;
}

/* ============================================================
   SECCIÓN 4: CREACIÓN DE CARPETAS Y ARCHIVOS / SUBIDAS
   ============================================================ */
if (($action === "folder" || $action === "file-create" || $action === "upload") && $method === "POST") {
    
    // CASO A: SUBIDA DE ARCHIVOS
    if ($action === "upload") {
        // Forzar directivas en caliente para evitar bloqueos por tamaño y tiempo
        @ini_set('post_max_size', '500M');
        @ini_set('upload_max_filesize', '500M');
        @ini_set('memory_limit', '1024M');
        set_time_limit(600); // 10 minutos para subidas pesadas
        
        $rutaDestino = $_POST["path"] ?? "";
        if (!is_string($rutaDestino)) {
            responderError(400, "La ruta de destino no es válida.");
        }

        // Validamos que PHP haya recibido la clave 'files'
        if (!isset($_FILES['files']) || !isset($_FILES['files']['name'])) {
            responderError(400, "No se recibieron archivos para subir.");
        }

        $apiUrl = API_BASE_URL . "/api/explorer/upload";
        $ch = curl_init($apiUrl);

        if ($ch === false) {
            responderError(500, "No fue posible iniciar la subida.");
        }

        $postData = [];
        // Si el path no está vacío, lo agregamos limpiamente
        $destinoLimpio = ($rutaDestino === "." || $rutaDestino === "") ? "" : $rutaDestino;
        if ($destinoLimpio !== "") {
            $postData['path'] = $destinoLimpio;
        }

        $archivosAgregados = 0;
        $fileNames = $_FILES['files']['name'];
        $fileTmpNames = $_FILES['files']['tmp_name'];
        $fileTypes = $_FILES['files']['type'];
        $fileErrors = $_FILES['files']['error'];

        // Si es un array de archivos enviado por el cliente
        if (is_array($fileNames)) {
            for ($i = 0; $i < count($fileNames); $i++) {
                if ($fileErrors[$i] === UPLOAD_ERR_OK && !empty($fileTmpNames[$i])) {
                    if (is_uploaded_file($fileTmpNames[$i])) {
                        // Usamos la notación de corchetes 'files[]' para que FastAPI los reciba como lista (UploadFile)
                        $postData['files[]'] = new CURLFile(
                            $fileTmpNames[$i],
                            !empty($fileTypes[$i]) ? $fileTypes[$i] : "application/octet-stream",
                            basename($fileNames[$i])
                        );
                        $archivosAgregados++;
                    }
                }
            }
        } else {
            // Caso por si viene un archivo individual plano
            if ($fileErrors === UPLOAD_ERR_OK && !empty($fileTmpNames)) {
                if (is_uploaded_file($fileTmpNames)) {
                    $postData['files[]'] = new CURLFile(
                        $fileTmpNames,
                        !empty($fileTypes) ? $fileTypes : "application/octet-stream",
                        basename($fileNames)
                    );
                    $archivosAgregados++;
                }
            }
        }

        if ($archivosAgregados === 0) {
            responderError(400, "No se encontró ningún archivo válido para procesar en la subida.");
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer " . $accessToken
            ]
        ]);

        $respuesta = curl_exec($ch);
        $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errorCurl = curl_error($ch);


        if ($respuesta === false) {
            responderError(502, "No fue posible conectar con FastAPI: " . $errorCurl);
        }

        http_response_code($codigoHttp);
        echo $respuesta;
        exit;
    }

    // CASO B: CREACIÓN DE CARPETAS O ARCHIVOS NUEVOS (JSON)
    $apiUrl = API_BASE_URL . "/api/explorer/";
    if ($action === "folder") {
        $apiUrl .= "folder";
    } elseif ($action === "file-create") {
        $apiUrl .= "file-create";
    }

    $inputJSON = file_get_contents('php://input');
    $ch = curl_init($apiUrl);
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => $inputJSON,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]);

    $respuesta = curl_exec($ch);
    $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        responderError(502, "No fue posible conectar con el servidor para la acción.");
    }

    http_response_code($codigoHttp);
    echo $respuesta;
    exit;
}

/* ============================================================
   SECCIÓN 5: GESTIÓN AVANZADA (ELIMINAR, COPIAR, MOVER)
   ============================================================ */
if (($action === "delete" || $action === "copy" || $action === "move") && ($method === "POST" || $method === "DELETE")) {
    $apiUrl = API_BASE_URL . "/api/explorer/";
    if ($action === "delete") {
        $apiUrl .= "delete";
    } elseif ($action === "copy") {
        $apiUrl .= "copy";
    } elseif ($action === "move") {
        $apiUrl .= "move";
    }

    $inputJSON = file_get_contents('php://input');
    $ch = curl_init($apiUrl);
    
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => ($action === "delete") ? "DELETE" : "POST",
        CURLOPT_POSTFIELDS => $inputJSON,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]);

    $respuesta = curl_exec($ch);
    $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        responderError(502, "No fue posible conectar con el servidor para la gestión de archivos.");
    }

    http_response_code($codigoHttp);
    echo $respuesta;
    exit;
}

/* ============================================================
   SECCIÓN: PAPELERA DE RECICLAJE (LISTAR, RESTAURAR, BORRAR)
   ============================================================ */
if (($action === "trash" || $action === "trash-restore" || $action === "trash-delete")) {
    $apiUrl = API_BASE_URL . "/api/explorer/trash";
    if ($action === "trash-restore") {
        $apiUrl .= "/restore";
    } elseif ($action === "trash-delete") {
        $apiUrl .= "/delete";
    }

    $inputJSON = file_get_contents('php://input');
    $ch = curl_init($apiUrl);
    
    $metodoHttp = ($action === "trash-delete") ? "DELETE" : (($method === "POST") ? "POST" : "GET");

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $metodoHttp,
        CURLOPT_POSTFIELDS => ($metodoHttp !== "GET") ? $inputJSON : null,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]);

    $respuesta = curl_exec($ch);
    $codigoHttp = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        responderError(502, "No fue posible conectar con el servidor para la papelera.");
    }

    http_response_code($codigoHttp);
    echo $respuesta;
    exit;
}

responderError(400, "Solicitud no reconocida.");