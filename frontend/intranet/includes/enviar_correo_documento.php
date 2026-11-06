<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . "/correo/enviar_correo.php";

function enviarCorreoAvisoNuevoDocumentoConAdjunto(
    array $destinatarios, 
    string $nombreColaborador, 
    string $rutColaborador, 
    string $tipoDocumento, 
    string $nombreAmigableArchivo, 
    string $detalleMotivo,
    ?string $pdfBinario = null
): bool {
    
    if (empty($destinatarios)) {
        return false;
    }

    $nombreColaboradorHtml = htmlspecialchars($nombreColaborador, ENT_QUOTES, "UTF-8");
    $rutColaboradorHtml = htmlspecialchars($rutColaborador, ENT_QUOTES, "UTF-8");
    $tipoDocumentoHtml = htmlspecialchars($tipoDocumento, ENT_QUOTES, "UTF-8");
    $nombreAmigableArchivoHtml = htmlspecialchars($nombreAmigableArchivo, ENT_QUOTES, "UTF-8");
    $detalleMotivoHtml = htmlspecialchars($detalleMotivo, ENT_QUOTES, "UTF-8");

    $asunto = "📄 NUEVO DOCUMENTO EMITIDO: {$nombreAmigableArchivo}";

    $contenidoHtml = '
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Documento Emitido</title>
</head>
<body style="
    margin: 0;
    padding: 0;
    background-color: #F4F6F9;
    font-family: Arial, Helvetica, sans-serif;
    color: #212529;
">

    <!-- CONTENEDOR PRINCIPAL -->
    <table
        width="100%"
        cellpadding="0"
        cellspacing="0"
        border="0"
        style="
            background-color: #F4F6F9;
            padding: 40px 15px;
        "
    >
        <tr>
            <td align="center">
                <!-- TARJETA -->
                <table
                    width="100%"
                    cellpadding="0"
                    cellspacing="0"
                    border="0"
                    style="
                        max-width: 560px;
                        background-color: #FFFFFF;
                        border-radius: 16px;
                        overflow: hidden;
                        box-shadow: 0 12px 36px rgba(29, 36, 66, 0.10);
                    "
                >

                    <!-- ENCABEZADO -->
                    <tr>
                        <td
                            align="center"
                            style="
                                padding: 36px 30px 24px;
                            "
                        >
                            <img
                                src="cid:caritas_logo"
                                alt="Cáritas Calama"
                                width="88"
                                height="88"
                                style="
                                    display: block;
                                    width: 88px;
                                    height: 88px;
                                    object-fit: contain;
                                    margin-bottom: 18px;
                                "
                            >

                            <h1 style="
                                margin: 0;
                                color: #1D2442;
                                font-size: 22px;
                                line-height: 1.3;
                                font-weight: 700;
                            ">
                                Nuevo Comprobante Adjunto
                            </h1>

                            <p style="
                                margin: 10px 0 0;
                                color: #6C757D;
                                font-size: 14px;
                                line-height: 1.6;
                            ">
                                Cáritas Intranet - Gestión Administrativa
                            </p>
                        </td>
                    </tr>

                    <!-- CONTENIDO -->
                    <tr>
                        <td
                            style="
                                padding: 8px 38px 32px;
                            "
                        >
                            <p style="
                                margin: 0 0 18px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            ">
                                Estimado equipo de <strong>Administración y Hostmaster</strong>:
                            </p>

                            <p style="
                                margin: 0 0 22px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            ">
                                Se ha registrado exitosamente un nuevo trámite institucional. Se adjunta el documento oficial en este mensaje:
                            </p>

                            <!-- CAJA DE DETALLES -->
                            <table
                                width="100%"
                                cellpadding="0"
                                cellspacing="0"
                                border="0"
                                style="
                                    background-color: #F8F9FB;
                                    border-radius: 10px;
                                    border: 1px solid #E9ECEF;
                                    margin-bottom: 24px;
                                "
                            >
                                <tr>
                                    <td style="padding: 18px;">
                                        <p style="margin: 0 0 10px; font-size: 13px; color: #495057;">
                                            <strong>Colaborador:</strong> ' . $nombreColaboradorHtml . '
                                        </p>
                                        <p style="margin: 0 0 10px; font-size: 13px; color: #495057;">
                                            <strong>RUN / RUT:</strong> ' . $rutColaboradorHtml . '
                                        </p>
                                        <p style="margin: 0 0 10px; font-size: 13px; color: #495057;">
                                            <strong>Tipo de Trámite:</strong> ' . $tipoDocumentoHtml . '
                                        </p>
                                        <p style="margin: 0 0 10px; font-size: 13px; color: #495057;">
                                            <strong>Archivo Adjunto:</strong> <span style="font-family: monospace; color: #1D2442; font-weight: bold;">' . $nombreAmigableArchivoHtml . '.pdf</span>
                                        </p>
                                        <p style="margin: 0; font-size: 13px; color: #495057;">
                                            <strong>Motivo / Detalle:</strong> ' . $detalleMotivoHtml . '
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <p style="
                                margin: 0;
                                color: #6C757D;
                                font-size: 13px;
                                line-height: 1.6;
                            ">
                                Puede descargar o revisar el archivo directamente desde los adjuntos de este correo o ingresando a la Intranet.
                            </p>
                        </td>
                    </tr>

                    <!-- PIE -->
                    <tr>
                        <td
                            style="
                                padding: 20px 30px;
                                background-color: #F8F9FB;
                                border-top: 1px solid #E9ECEF;
                            "
                        >
                            <p style="
                                margin: 0;
                                color: #6C757D;
                                font-size: 12px;
                                line-height: 1.5;
                                text-align: center;
                            ">
                                Cáritas Intranet<br>
                                Este correo fue enviado automáticamente. No responda a este mensaje.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>

</body>
</html>';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->Timeout = 5;

        $mail->CharSet = "UTF-8";
        $mail->setLanguage("es");
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);

        // Agregar a todos los destinatarios dinámicos
        foreach ($destinatarios as $correoDest) {
            if (filter_var($correoDest, FILTER_VALIDATE_EMAIL)) {
                $mail->addAddress($correoDest);
            }
        }

        // Logo incrustado
        $logoPath = __DIR__ . "/../img/caritas-calama.png";
        if (file_exists($logoPath)) {
            $mail->addEmbeddedImage($logoPath, "caritas_logo");
        }

        // Adjuntar el PDF binario directamente
        if (!empty($pdfBinario)) {
            $mail->addStringAttachment($pdfBinario, "{$nombreAmigableArchivo}.pdf", 'base64', 'application/pdf');
        }

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $contenidoHtml;
        $mail->AltBody = "Cáritas Intranet\n\nNuevo comprobante emitido por {$nombreColaborador} ({$tipoDocumento}).";

        $mail->send();
        return true;
    } catch (\Throwable $e) {
        error_log("PHPMailer Error al enviar correo con adjunto: " . $e->getMessage());
        return false;
    }
}