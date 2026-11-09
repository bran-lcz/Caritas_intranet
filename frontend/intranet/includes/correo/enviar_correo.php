<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . "/../../vendor/autoload.php";
require_once __DIR__ . "/../config.php";


/* =========================================================
   CONFIGURACIÓN SMTP
========================================================= */

const SMTP_HOST = "smtp.gmail.com";
const SMTP_PORT = 587;

const SMTP_USERNAME = "coriab42@gmail.com";
const SMTP_PASSWORD = "ddlpewkzuqottqfy";

const SMTP_FROM_EMAIL = "coriab42@gmail.com";
const SMTP_FROM_NAME = "Cáritas Intranet";


/* =========================================================
   ENVIAR CORREO
========================================================= */
function enviarCorreo(string $destinatario, string $nombre, string $asunto, string $contenidoHtml): bool {
    $mail = new PHPMailer(true);
    try {

        /* -------------------------------------------------
           SERVIDOR SMTP
        ------------------------------------------------- */
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure =
            PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->Timeout = 5;


        /* -------------------------------------------------
           CONFIGURACIÓN DEL CORREO
        ------------------------------------------------- */
        $mail->CharSet = "UTF-8";
        $mail->setLanguage("es");


        /* -------------------------------------------------
           REMITENTE
        ------------------------------------------------- */
        $mail->setFrom(
            SMTP_FROM_EMAIL,
            SMTP_FROM_NAME
        );


        /* -------------------------------------------------
           DESTINATARIO
        ------------------------------------------------- */
        $mail->addAddress(
            $destinatario,
            $nombre
        );


        /* -------------------------------------------------
           LOGO EMBEBIDO
        ------------------------------------------------- */
        $logoPath = __DIR__
            . "/../../img/caritas-calama.png";

        if (file_exists($logoPath)) {

            $mail->addEmbeddedImage(
                $logoPath,
                "caritas_logo"
            );
        }


        /* -------------------------------------------------
           CONTENIDO
        ------------------------------------------------- */
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $contenidoHtml;
        $mail->AltBody =
            "Cáritas Intranet\n\n"
            . strip_tags($contenidoHtml);


        /* -------------------------------------------------
           ENVIAR
        ------------------------------------------------- */
        $mail->send();
        error_log(
            "PHPMailer: correo enviado correctamente."
        );

        return true;
    } catch (Exception $e) {
        error_log("PHPMailer ErrorInfo: ". $mail->ErrorInfo);
        error_log("PHPMailer Exception: ". $e->getMessage());
        return false;
    }
}


/* =========================================================
   CORREO DE RECUPERACIÓN DE CONTRASEÑA
========================================================= */
function enviarCorreoRecuperacion(string $email, string $nombre, string $resetUrl): bool {

    /* -----------------------------------------------------
       PROTECCIÓN DE DATOS PARA HTML
    ----------------------------------------------------- */
    $nombreHtml = htmlspecialchars($nombre, ENT_QUOTES, "UTF-8");
    $resetUrlHtml = htmlspecialchars($resetUrl, ENT_QUOTES, "UTF-8");

    /* -----------------------------------------------------
       CONTENIDO DEL CORREO
    ----------------------------------------------------- */
    $contenido = "
<!DOCTYPE html>
<html lang=\"es\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>Restablecer contraseña</title>
</head>
<body style=\"
    margin: 0;
    padding: 0;
    background-color: #F4F6F9;
    font-family: Arial, Helvetica, sans-serif;
    color: #212529;
\">

    <!-- CONTENEDOR PRINCIPAL -->
    <table
        width=\"100%\"
        cellpadding=\"0\"
        cellspacing=\"0\"
        border=\"0\"
        style=\"
            background-color: #F4F6F9;
            padding: 40px 15px;
        \"
    >
        <tr>
            <td align=\"center\">
                <!-- TARJETA -->

                <table
                    width=\"100%\"
                    cellpadding=\"0\"
                    cellspacing=\"0\"
                    border=\"0\"
                    style=\"
                        max-width: 560px;
                        background-color: #FFFFFF;
                        border-radius: 16px;
                        overflow: hidden;
                        box-shadow:
                            0 12px 36px
                            rgba(29, 36, 66, 0.10);
                    \"
                >


                    <!-- ENCABEZADO -->

                    <tr>

                        <td
                            align=\"center\"
                            style=\"
                                padding: 36px 30px 24px;
                            \"
                        >

                            <img
                                src=\"cid:caritas_logo\"
                                alt=\"Cáritas Calama\"
                                width=\"88\"
                                height=\"88\"
                                style=\"
                                    display: block;
                                    width: 88px;
                                    height: 88px;
                                    object-fit: contain;
                                    margin-bottom: 18px;
                                \"
                            >

                            <h1 style=\"
                                margin: 0;
                                color: #1D2442;
                                font-size: 24px;
                                line-height: 1.3;
                                font-weight: 700;
                            \">

                                Restablecer contraseña

                            </h1>

                            <p style=\"
                                margin: 10px 0 0;
                                color: #6C757D;
                                font-size: 14px;
                                line-height: 1.6;
                            \">

                                Cáritas Intranet

                            </p>

                        </td>

                    </tr>


                    <!-- CONTENIDO -->

                    <tr>

                        <td
                            style=\"
                                padding:
                                    8px 38px 32px;
                            \"
                        >

                            <p style=\"
                                margin: 0 0 18px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            \">

                                Hola
                                <strong>
                                    {$nombreHtml}
                                </strong>.

                            </p>


                            <p style=\"
                                margin: 0 0 18px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            \">

                                Recibimos una solicitud para
                                restablecer la contraseña de
                                tu cuenta de Cáritas Intranet.

                            </p>


                            <p style=\"
                                margin: 0 0 24px;
                                color: #6C757D;
                                font-size: 14px;
                                line-height: 1.6;
                            \">

                                Para continuar, utiliza el
                                siguiente botón:

                            </p>


                            <!-- BOTÓN -->

                            <table
                                width=\"100%\"
                                cellpadding=\"0\"
                                cellspacing=\"0\"
                                border=\"0\"
                            >

                                <tr>

                                    <td align=\"center\">

                                        <a
                                            href=\"{$resetUrlHtml}\"
                                            style=\"
                                                display: inline-block;
                                                padding: 13px 24px;
                                                background-color: #262E53;
                                                color: #FFFFFF;
                                                font-size: 14px;
                                                font-weight: 600;
                                                text-decoration: none;
                                                border-radius: 8px;
                                            \"
                                        >

                                            Restablecer contraseña

                                        </a>

                                    </td>

                                </tr>

                            </table>


                            <!-- INFORMACIÓN -->

                            <table
                                width=\"100%\"
                                cellpadding=\"0\"
                                cellspacing=\"0\"
                                border=\"0\"
                                style=\"
                                    margin-top: 28px;
                                    background-color: #F8F9FB;
                                    border-radius: 10px;
                                \"
                            >

                                <tr>

                                    <td
                                        style=\"
                                            padding: 16px;
                                        \"
                                    >

                                        <p style=\"
                                            margin: 0;
                                            color: #343D68;
                                            font-size: 13px;
                                            line-height: 1.6;
                                        \">

                                            <strong>
                                                Importante
                                            </strong>

                                            <br>

                                            Este enlace es temporal
                                            y solamente puede
                                            utilizarse una vez.

                                        </p>

                                    </td>

                                </tr>

                            </table>


                            <p style=\"
                                margin: 24px 0 0;
                                color: #6C757D;
                                font-size: 13px;
                                line-height: 1.6;
                            \">

                                Si tú no solicitaste este cambio,
                                puedes ignorar este mensaje.

                            </p>

                        </td>

                    </tr>


                    <!-- PIE -->

                    <tr>

                        <td
                            style=\"
                                padding: 20px 30px;
                                background-color: #F8F9FB;
                                border-top:
                                    1px solid #E9ECEF;
                            \"
                        >

                            <p style=\"
                                margin: 0;
                                color: #6C757D;
                                font-size: 12px;
                                line-height: 1.5;
                                text-align: center;
                            \">

                                Cáritas Intranet

                                <br>

                                Este correo fue enviado
                                automáticamente.

                            </p>

                        </td>

                    </tr>


                </table>

            </td>

        </tr>

    </table>


</body>

</html>

    ";


    /* -----------------------------------------------------
       ENVIAR
    ----------------------------------------------------- */

    return enviarCorreo(
        $email,
        $nombre,
        "Restablecer contraseña - Cáritas Intranet",
        $contenido
    );
}

function enviarCorreoBienvenida(
    string $email,
    string $nombre,
    string $username
): bool {

    $nombreHtml = htmlspecialchars(
        $nombre,
        ENT_QUOTES,
        "UTF-8"
    );

    $usernameHtml = htmlspecialchars(
        $username,
        ENT_QUOTES,
        "UTF-8"
    );

    /*
    |--------------------------------------------------------------------------
    | URL DEL LOGIN
    |--------------------------------------------------------------------------
    */

    $loginUrl = BASE_URL . "login.php";

    $loginUrlHtml = htmlspecialchars(
        $loginUrl,
        ENT_QUOTES,
        "UTF-8"
    );

    /*
    |--------------------------------------------------------------------------
    | CONTENIDO DEL CORREO
    |--------------------------------------------------------------------------
    */

    $contenido = "
<!DOCTYPE html>
<html lang=\"es\">

<head>
    <meta charset=\"UTF-8\">

    <meta
        name=\"viewport\"
        content=\"width=device-width, initial-scale=1.0\"
    >

    <title>
        Cuenta creada
    </title>
</head>

<body style=\"
    margin: 0;
    padding: 0;
    background-color: #F4F6F9;
    font-family: Arial, Helvetica, sans-serif;
    color: #212529;
\">

    <table
        width=\"100%\"
        cellpadding=\"0\"
        cellspacing=\"0\"
        border=\"0\"
        style=\"
            background-color: #F4F6F9;
            padding: 40px 15px;
        \"
    >

        <tr>

            <td align=\"center\">

                <table
                    width=\"100%\"
                    cellpadding=\"0\"
                    cellspacing=\"0\"
                    border=\"0\"
                    style=\"
                        max-width: 560px;
                        background-color: #FFFFFF;
                        border-radius: 16px;
                        overflow: hidden;
                        box-shadow:
                            0 12px 36px
                            rgba(29, 36, 66, 0.10);
                    \"
                >

                    <!-- ================================================= -->
                    <!-- ENCABEZADO -->
                    <!-- ================================================= -->

                    <tr>

                        <td
                            align=\"center\"
                            style=\"
                                padding: 36px 30px 24px;
                            \"
                        >

                            <img
                                src=\"cid:caritas_logo\"
                                alt=\"Cáritas Calama\"
                                width=\"88\"
                                height=\"88\"
                                style=\"
                                    display: block;
                                    width: 88px;
                                    height: 88px;
                                    object-fit: contain;
                                    margin-bottom: 18px;
                                \"
                            >

                            <h1 style=\"
                                margin: 0;
                                color: #1D2442;
                                font-size: 24px;
                                line-height: 1.3;
                                font-weight: 700;
                            \">

                                ¡Cuenta creada! ✓

                            </h1>

                            <p style=\"
                                margin: 10px 0 0;
                                color: #6C757D;
                                font-size: 14px;
                                line-height: 1.6;
                            \">

                                Cáritas Intranet

                            </p>

                        </td>

                    </tr>


                    <!-- ================================================= -->
                    <!-- CONTENIDO -->
                    <!-- ================================================= -->

                    <tr>

                        <td
                            style=\"
                                padding:
                                    8px 38px 32px;
                            \"
                        >

                            <!-- SALUDO -->

                            <p style=\"
                                margin: 0 0 18px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            \">

                                Hola
                                <strong>
                                    {$nombreHtml}
                                </strong>,

                            </p>


                            <!-- MENSAJE -->

                            <p style=\"
                                margin: 0 0 24px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            \">

                                Tu cuenta de
                                <strong>
                                    Cáritas Intranet
                                </strong>
                                fue creada correctamente.

                            </p>


                            <!-- ================================================= -->
                            <!-- USUARIO -->
                            <!-- ================================================= -->

                            <p style=\"
                                margin: 0 0 8px;
                                color: #6C757D;
                                font-size: 13px;
                                line-height: 1.5;
                                font-weight: 600;
                            \">

                                Nombre de usuario

                            </p>


                            <table
                                width=\"100%\"
                                cellpadding=\"0\"
                                cellspacing=\"0\"
                                border=\"0\"
                                style=\"
                                    background-color: #F8F9FB;
                                    border: 1px solid #E9ECEF;
                                    border-radius: 10px;
                                \"
                            >

                                <tr>

                                    <td
                                        style=\"
                                            padding: 14px 16px;
                                        \"
                                    >

                                        <p style=\"
                                            margin: 0;
                                            color: #262E53;
                                            font-size: 15px;
                                            line-height: 1.5;
                                            font-weight: 600;
                                            word-break: break-word;
                                        \">

                                            {$usernameHtml}

                                        </p>

                                    </td>

                                </tr>

                            </table>


                            <!-- ================================================= -->
                            <!-- MENSAJE LOGIN -->
                            <!-- ================================================= -->

                            <p style=\"
                                margin: 24px 0;
                                color: #6C757D;
                                font-size: 14px;
                                line-height: 1.6;
                            \">

                                Ya puedes utilizar tus credenciales
                                para iniciar sesión en la intranet
                                de Cáritas.

                            </p>


                            <!-- ================================================= -->
                            <!-- BOTÓN LOGIN -->
                            <!-- ================================================= -->

                            <table
                                width=\"100%\"
                                cellpadding=\"0\"
                                cellspacing=\"0\"
                                border=\"0\"
                            >

                                <tr>

                                    <td align=\"center\">

                                        <a
                                            href=\"{$loginUrlHtml}\"
                                            style=\"
                                                display: inline-block;
                                                padding: 13px 24px;
                                                background-color: #262E53;
                                                color: #FFFFFF;
                                                font-size: 14px;
                                                font-weight: 600;
                                                text-decoration: none;
                                                border-radius: 8px;
                                            \"
                                        >

                                            Iniciar sesión

                                        </a>

                                    </td>

                                </tr>

                            </table>


                            <!-- ================================================= -->
                            <!-- AVISO -->
                            <!-- ================================================= -->

                            <table
                                width=\"100%\"
                                cellpadding=\"0\"
                                cellspacing=\"0\"
                                border=\"0\"
                                style=\"
                                    margin-top: 28px;
                                    background-color: #F8F9FB;
                                    border-radius: 10px;
                                \"
                            >

                                <tr>

                                    <td
                                        style=\"
                                            padding: 16px;
                                        \"
                                    >

                                        <p style=\"
                                            margin: 0;
                                            color: #343D68;
                                            font-size: 13px;
                                            line-height: 1.6;
                                        \">

                                            <strong>
                                                Importante
                                            </strong>

                                            <br>

                                            Si no reconoces esta cuenta,
                                            contacta con la administración
                                            de Cáritas Intranet.

                                        </p>

                                    </td>

                                </tr>

                            </table>

                        </td>

                    </tr>


                    <!-- ================================================= -->
                    <!-- PIE -->
                    <!-- ================================================= -->

                    <tr>

                        <td
                            style=\"
                                padding: 20px 30px;
                                background-color: #F8F9FB;
                                border-top:
                                    1px solid #E9ECEF;
                            \"
                        >

                            <p style=\"
                                margin: 0;
                                color: #6C757D;
                                font-size: 12px;
                                line-height: 1.5;
                                text-align: center;
                            \">

                                Cáritas Intranet

                                <br>

                                Este correo fue enviado
                                automáticamente.

                            </p>

                        </td>

                    </tr>

                </table>

            </td>

        </tr>

    </table>

</body>

</html>
    ";

    /*
    |--------------------------------------------------------------------------
    | ENVIAR CORREO
    |--------------------------------------------------------------------------
    */

    return enviarCorreo(
        $email,
        $nombre,
        "¡Cuenta creada! - Cáritas Intranet",
        $contenido
    );
}

/* =========================================================
   CORREO DE ELIMINACIÓN DE CUENTA
========================================================= */

function enviarCorreoEliminacion(
    string $email,
    string $nombre,
    string $username
): bool {

    $nombreHtml = htmlspecialchars(
        $nombre,
        ENT_QUOTES,
        "UTF-8"
    );

    $usernameHtml = htmlspecialchars(
        $username,
        ENT_QUOTES,
        "UTF-8"
    );


    /* -----------------------------------------------------
       CONTENIDO
    ----------------------------------------------------- */

    $contenido = "
<!DOCTYPE html>
<html lang=\"es\">

<head>

    <meta charset=\"UTF-8\">

    <meta
        name=\"viewport\"
        content=\"width=device-width, initial-scale=1.0\"
    >

    <title>
        Cuenta eliminada
    </title>

</head>


<body style=\"
    margin: 0;
    padding: 0;
    background-color: #F4F6F9;
    font-family: Arial, Helvetica, sans-serif;
    color: #212529;
\">


<table
    width=\"100%\"
    cellpadding=\"0\"
    cellspacing=\"0\"
    border=\"0\"
    style=\"
        background-color: #F4F6F9;
        padding: 40px 15px;
    \"
>

<tr>

<td align=\"center\">


<table
    width=\"100%\"
    cellpadding=\"0\"
    cellspacing=\"0\"
    border=\"0\"
    style=\"
        max-width: 560px;
        background-color: #FFFFFF;
        border-radius: 16px;
        overflow: hidden;
        box-shadow:
            0 12px 36px
            rgba(29, 36, 66, 0.10);
    \"
>


<!-- =====================================================
     ENCABEZADO
====================================================== -->

<tr>

<td
    align=\"center\"
    style=\"
        padding: 36px 30px 24px;
    \"
>


<img
    src=\"cid:caritas_logo\"
    alt=\"Cáritas Calama\"
    width=\"88\"
    height=\"88\"
    style=\"
        display: block;
        width: 88px;
        height: 88px;
        object-fit: contain;
        margin-bottom: 18px;
    \"
/>


<h1 style=\"
    margin: 0;
    color: #1D2442;
    font-size: 24px;
    line-height: 1.3;
    font-weight: 700;
\">

    Cuenta eliminada

</h1>


<p style=\"
    margin: 10px 0 0;
    color: #6C757D;
    font-size: 14px;
    line-height: 1.6;
\">

    Cáritas Intranet

</p>


</td>

</tr>


<!-- =====================================================
     CONTENIDO
====================================================== -->

<tr>

<td
    style=\"
        padding: 8px 38px 32px;
    \"
>


<p style=\"
    margin: 0 0 18px;
    color: #212529;
    font-size: 15px;
    line-height: 1.6;
\">

    Hola
    <strong>
        {$nombreHtml}
    </strong>,

</p>


<p style=\"
    margin: 0 0 24px;
    color: #212529;
    font-size: 15px;
    line-height: 1.6;
\">

    Te informamos que tu cuenta de
    <strong>
        Cáritas Intranet
    </strong>
    ha sido eliminada.

</p>


<!-- =====================================================
     USUARIO
====================================================== -->

<p style=\"
    margin: 0 0 8px;
    color: #6C757D;
    font-size: 13px;
    line-height: 1.5;
    font-weight: 600;
\">

    Nombre de usuario

</p>


<table
    width=\"100%\"
    cellpadding=\"0\"
    cellspacing=\"0\"
    border=\"0\"
    style=\"
        background-color: #F8F9FB;
        border: 1px solid #E9ECEF;
        border-radius: 10px;
    \"
>

<tr>

<td
    style=\"
        padding: 14px 16px;
    \"
>

<p style=\"
    margin: 0;
    color: #262E53;
    font-size: 15px;
    line-height: 1.5;
    font-weight: 600;
    word-break: break-word;
\">

    {$usernameHtml}

</p>

</td>

</tr>

</table>


<!-- =====================================================
     AVISO
====================================================== -->

<table
    width=\"100%\"
    cellpadding=\"0\"
    cellspacing=\"0\"
    border=\"0\"
    style=\"
        margin-top: 28px;
        background-color: #F8F9FB;
        border-radius: 10px;
    \"
>

<tr>

<td
    style=\"
        padding: 16px;
    \"
>

<p style=\"
    margin: 0;
    color: #343D68;
    font-size: 13px;
    line-height: 1.6;
\">

    <strong>
        ¿Crees que esto es un error?
    </strong>

    <br>

    Si consideras que tu cuenta fue eliminada
    por error, comunícate con la administración
    de Cáritas Intranet.

</p>

</td>

</tr>

</table>


<p style=\"
    margin: 24px 0 0;
    color: #6C757D;
    font-size: 13px;
    line-height: 1.6;
\">

    Este mensaje fue enviado automáticamente.
    No respondas directamente a este correo.

</p>


</td>

</tr>


<!-- =====================================================
     PIE
====================================================== -->

<tr>

<td
    style=\"
        padding: 20px 30px;
        background-color: #F8F9FB;
        border-top: 1px solid #E9ECEF;
    \"
>

<p style=\"
    margin: 0;
    color: #6C757D;
    font-size: 12px;
    line-height: 1.5;
    text-align: center;
\">

    Cáritas Intranet

    <br>

    Este correo fue enviado automáticamente.

</p>

</td>

</tr>


</table>

</td>

</tr>

</table>


</body>

</html>
    ";


    /* -----------------------------------------------------
       ENVIAR
    ----------------------------------------------------- */
    return enviarCorreo(
        $email,
        $nombre,
        "Cuenta eliminada - Cáritas Intranet",
        $contenido
    );
}

/* =========================================================
   CORREO DE ACTUALIZACIÓN DE INSCRIPCIÓN A CURSO
========================================================= */
function enviarCorreoInscripcion(string $email, string $nombre, string $nombreCurso, string $estado): bool {

    /* -----------------------------------------------------
        PROTECCIÓN DE DATOS PARA HTML
    ----------------------------------------------------- */
    $nombreHtml = htmlspecialchars($nombre, ENT_QUOTES, "UTF-8");
    $nombreCursoHtml = htmlspecialchars($nombreCurso, ENT_QUOTES, "UTF-8");
    $estadoHtml = htmlspecialchars($estado, ENT_QUOTES, "UTF-8");

    $esAprobado = ($estado === "Aprobado");
    $badgeColor = $esAprobado ? "#28a745" : "#dc3545";
    $mensajeEstado = $esAprobado 
        ? "¡Nos complace informarte que tu postulación ha sido <strong>aprobada</strong>! Pronto nos pondremos en contacto contigo con los detalles de inicio."
        : "Lamentamos informarte que en esta ocasión tu postulación ha sido <strong>rechazada</strong>. Te invitamos a estar atento a futuros cursos.";

    /* -----------------------------------------------------
        CONTENIDO DEL CORREO
    ----------------------------------------------------- */
    $contenido = "
<!DOCTYPE html>
<html lang=\"es\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>Actualización de postulación</title>
</head>
<body style=\"
    margin: 0;
    padding: 0;
    background-color: #F4F6F9;
    font-family: Arial, Helvetica, sans-serif;
    color: #212529;
\">

    <!-- CONTENEDOR PRINCIPAL -->
    <table
        width=\"100%\"
        cellpadding=\"0\"
        cellspacing=\"0\"
        border=\"0\"
        style=\"
            background-color: #F4F6F9;
            padding: 40px 15px;
        \"
    >
        <tr>
            <td align=\"center\">
                <!-- TARJETA -->
                <table
                    width=\"100%\"
                    cellpadding=\"0\"
                    cellspacing=\"0\"
                    border=\"0\"
                    style=\"
                        max-width: 560px;
                        background-color: #FFFFFF;
                        border-radius: 16px;
                        overflow: hidden;
                        box-shadow: 0 12px 36px rgba(29, 36, 66, 0.10);
                    \"
                >

                    <!-- ENCABEZADO -->
                    <tr>
                        <td
                            align=\"center\"
                            style=\"
                                padding: 36px 30px 24px;
                            \"
                        >
                            <img
                                src=\"cid:caritas_logo\"
                                alt=\"Cáritas Calama\"
                                width=\"88\"
                                height=\"88\"
                                style=\"
                                    display: block;
                                    width: 88px;
                                    height: 88px;
                                    object-fit: contain;
                                    margin-bottom: 18px;
                                \"
                            >

                            <h1 style=\"
                                margin: 0;
                                color: #1D2442;
                                font-size: 24px;
                                line-height: 1.3;
                                font-weight: 700;
                            \">
                                Estado de Postulación
                            </h1>

                            <p style=\"
                                margin: 10px 0 0;
                                color: #6C757D;
                                font-size: 14px;
                                line-height: 1.6;
                            \">
                                Cáritas Intranet — Formación
                            </p>
                        </td>
                    </tr>

                    <!-- CONTENIDO -->
                    <tr>
                        <td
                            style=\"
                                padding: 8px 38px 32px;
                            \"
                        >
                            <p style=\"
                                margin: 0 0 18px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            \">
                                Hola <strong>{$nombreHtml}</strong>.
                            </p>

                            <p style=\"
                                margin: 0 0 18px;
                                color: #212529;
                                font-size: 15px;
                                line-height: 1.6;
                            \">
                                Tu postulación para el curso <strong>&quot;{$nombreCursoHtml}&quot;</strong> ha sido actualizada.
                            </p>

                            <!-- BADGE DE ESTADO -->
                            <table
                                width=\"100%\"
                                cellpadding=\"0\"
                                cellspacing=\"0\"
                                border=\"0\"
                            >
                                <tr>
                                    <td align=\"center\" style=\"padding: 15px 0 25px;\">
                                        <span style=\"
                                            display: inline-block;
                                            padding: 10px 24px;
                                            background-color: {$badgeColor};
                                            color: #FFFFFF;
                                            font-size: 15px;
                                            font-weight: 700;
                                            border-radius: 20px;
                                            text-decoration: none;
                                        \">
                                            Estado: {$estadoHtml}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <p style=\"
                                margin: 0 0 24px;
                                color: #495057;
                                font-size: 14px;
                                line-height: 1.6;
                                text-align: center;
                            \">
                                {$mensajeEstado}
                            </p>

                            <!-- INFORMACIÓN -->
                            <table
                                width=\"100%\"
                                cellpadding=\"0\"
                                cellspacing=\"0\"
                                border=\"0\"
                                style=\"
                                    margin-top: 10px;
                                    background-color: #F8F9FB;
                                    border-radius: 10px;
                                \"
                            >
                                <tr>
                                    <td
                                        style=\"
                                            padding: 16px;
                                        \"
                                    >
                                        <p style=\"
                                            margin: 0;
                                            color: #343D68;
                                            font-size: 13px;
                                            line-height: 1.6;
                                            text-align: center;
                                        \">
                                            <strong>¿Tienes dudas?</strong>
                                            <br>
                                            Puedes comunicarte con el equipo de administración de Cáritas Calama.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    <!-- PIE -->
                    <tr>
                        <td
                            style=\"
                                padding: 20px 30px;
                                background-color: #F8F9FB;
                                border-top: 1px solid #E9ECEF;
                            \"
                        >
                            <p style=\"
                                margin: 0;
                                color: #6C757D;
                                font-size: 12px;
                                line-height: 1.5;
                                text-align: center;
                            \">
                                Cáritas Intranet
                                <br>
                                Este correo fue enviado automáticamente. No respondas a este mensaje.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>

</body>
</html>
    ";

    return enviarCorreo(
        $email,
        $nombre,
        "Actualización de postulación — Cáritas Intranet",
        $contenido
    );
}
