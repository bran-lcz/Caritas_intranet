<?php

// Evita que la página de cierre se almacene en caché.
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Inicia la sesión actual.
session_start();

// Guarda la configuración necesaria para eliminar la cookie.
$parametrosCookie = session_get_cookie_params();
$nombreCookie = session_name();

// Vacía los datos de la sesión.
$_SESSION = [];

// Elimina la cookie de sesión del navegador.
if (ini_get("session.use_cookies")) {
    setcookie(
        $nombreCookie,
        "",
        [
            "expires" => time() - 42000,
            "path" => $parametrosCookie["path"],
            "domain" => $parametrosCookie["domain"],
            "secure" => $parametrosCookie["secure"],
            "httponly" => $parametrosCookie["httponly"],
            "samesite" => $parametrosCookie["samesite"] ?? "Lax"
        ]
    );
}

// Destruye la sesión en el servidor.
session_destroy();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="refresh" content="4;url=login.php">

    <title>Sesión cerrada - Cáritas Intranet</title>

    <link rel="stylesheet" href="css/logout.css">
</head>
<body>
    <main class="logout-container">
        <section class="logout-card">
            <div class="logout-logo">
                <img src="img/caritas-calama.png" alt="Cáritas Calama">
            </div>

            <div class="logout-content">
                <div class="check-icon">✓</div>

                <h1>Sesión cerrada</h1>

                <p>Has cerrado sesión correctamente.</p>

                <div class="redirect">
                    <span>Volviendo al inicio</span>

                    <div class="loading-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>