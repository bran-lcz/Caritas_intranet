<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/config.php";

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["success" => false, "message" => "No autorizado"]);
    exit;
}

$accessToken = $_SESSION["access_token"] ?? "";
$usuarioActualData = $_SESSION["usuario_data"] ?? [];
$metodo = $_SERVER["REQUEST_METHOD"];
$accion = $_GET["action"] ?? "generar";

// Función auxiliar para obtener correos de hostmaster y administración consumiendo el endpoint de FastAPI
function obtenerCorreosAdministracionYHostmaster(string $token): array {
    $correos = [];
    
    $ch = curl_init(API_BASE_URL . "/api/users");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $token
        ]
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpCode === 200 && !empty($response)) {
        $data = json_decode($response, true);
        if (isset($data["success"]) && $data["success"] === true && isset($data["users"])) {
            foreach ($data["users"] as $user) {
                $role = strtolower(trim($user["role"] ?? ""));
                $status = trim($user["status"] ?? "Activo");
                
                if (($role === "host master" || $role === "administración" || $role === "administracion") && $status === "Activo") {
                    $email = trim($user["email"] ?? "");
                    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $correos[] = $email;
                    }
                }
            }
        }
    }

    if (empty($correos)) {
        $correos[] = "coriab42@gmail.com";
    }

    return array_unique($correos);
}

if ($metodo === "POST" && $accion === "generar") {
    /*-------------------------------------------------------------------------
        1. Crear Documento (POST)
    --------------------------------------------------------------------------*/
    $jsonInput = file_get_contents("php://input");
    $dataArray = json_decode($jsonInput, true);

    $ch = curl_init(API_BASE_URL . "/api/finanzas/documentos/solicitud-pago/generar");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json",
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ],
        CURLOPT_POSTFIELDS => $jsonInput
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    // Si el documento se generó correctamente en FastAPI
    if ($httpCode >= 200 && $httpCode < 300) {
        $responseData = json_decode($response, true);
        
        if (isset($responseData["success"]) && $responseData["success"] === true) {
            try {
                require_once __DIR__ . "/enviar_correo_documento.php";

                $docId = $responseData["document"]["id"] ?? "X";
                $tipoDoc = $dataArray["document_type"] ?? "solicitud_pago";
                
                $nombreColab = trim(($usuarioActualData["name"] ?? "") . " " . ($usuarioActualData["lastname"] ?? "")) ?: ($dataArray["applicant_name"] ?? "Colaborador Cáritas");
                $rutColab = $usuarioActualData["rut"] ?? ($dataArray["applicant_rut"] ?? "S/N");
                
                $tipoFormateado = ucwords(str_replace("_", " ", $tipoDoc));
                $nombreLimpioColab = str_replace(" ", "_", $nombreColab);
                $nombreAmigable = "{$tipoDoc}_({$nombreLimpioColab})_FIN-{$docId}";
                $motivoRazon = $dataArray["reason"] ?? "Sin observaciones detalladas.";

                // 1. Obtener correos dinámicos de Hostmaster y Administración
                $destinatarios = obtenerCorreosAdministracionYHostmaster($accessToken);

                // 2. Descargar el PDF generado en memoria para poder adjuntarlo
                $chPdf = curl_init(API_BASE_URL . "/api/finanzas/documentos/{$docId}/descargar");
                curl_setopt_array($chPdf, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPGET => true,
                    CURLOPT_HTTPHEADER => [
                        "Accept: application/pdf",
                        "Authorization: Bearer " . $accessToken
                    ]
                ]);
                $pdfBinario = curl_exec($chPdf);
                $pdfHttpCode = (int) curl_getinfo($chPdf, CURLINFO_HTTP_CODE);

                if ($pdfHttpCode === 200 && !empty($pdfBinario) && !str_starts_with($pdfBinario, "{")) {
                    // 3. Enviar correo con el PDF adjunto a los directivos
                    enviarCorreoAvisoNuevoDocumentoConAdjunto(
                        $destinatarios,
                        $nombreColab,
                        $rutColab,
                        $tipoFormateado,
                        $nombreAmigable,
                        $motivoRazon,
                        $pdfBinario
                    );
                }
            } catch (\Throwable $e) {
                error_log("Error al procesar correo con PDF adjunto: " . $e->getMessage());
            }
        }
    }

    http_response_code($httpCode);
    header("Content-Type: application/json; charset=UTF-8");
    echo $response;

} elseif ($accion === "descargar") {
    /*-------------------------------------------------------------------------
        2. Descargar Documento (GET)
    --------------------------------------------------------------------------*/
    $docId = isset($_GET["id"]) ? intval($_GET["id"]) : 0;

    if ($docId <= 0) {
        http_response_code(400);
        header("Content-Type: application/json; charset=UTF-8");
        echo json_encode(["success" => false, "message" => "ID de documento no válido."]);
        exit;
    }

    $ch = curl_init(API_BASE_URL . "/api/finanzas/documentos/{$docId}/descargar");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            "Accept: application/pdf",
            "Authorization: Bearer " . $accessToken
        ]
    ]);

    $pdfContent = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpCode !== 200 || str_starts_with($pdfContent, "{")) {
        http_response_code($httpCode >= 400 ? $httpCode : 500);
        header("Content-Type: application/json; charset=UTF-8");
        echo $pdfContent ?: json_encode(["success" => false, "message" => "Error al obtener el PDF de la API."]);
        exit;
    }

    if (ob_get_level()) {
        ob_end_clean();
    }

    http_response_code(200);
    header("Content-Type: application/pdf");
    header("Content-Disposition: inline; filename=\"documento_{$docId}.pdf\"");
    header("Content-Length: " . strlen($pdfContent));
    header("Cache-Control: private, no-store, no-cache, must-revalidate");
    header("Pragma: no-cache");

    echo $pdfContent;
    exit;
} else {
    http_response_code(405);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(["success" => false, "message" => "Método no permitido"]);
}