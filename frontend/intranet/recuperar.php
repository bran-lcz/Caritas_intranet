<?php
session_start();

$error = "";
$success = "";

require_once __DIR__ . "/includes/config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    if ($email === "") {
        $error = "Ingresa tu correo electrónico.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Ingresa un correo electrónico válido.";
    } else {
        $datos = ["email" => $email];

        // ✅ Construcción dinámica y exacta de la ruta hacia solicitar_recuperacion.php
        
        $url = BASE_URL . "/includes/solicitar_recuperacion.php";

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($datos),
            CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 15 // ⏱️ Aumentado a 15s para darle tiempo a PHPMailer de enviar el correo
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response !== false && $httpCode === 200) {

            $resultado = json_decode($response, true);

            if (
                is_array($resultado) &&
                ($resultado["success"] ?? false) === true
            ) {
                $success = $resultado["message"]
                    ?? "Si existe una cuenta asociada a este correo, recibirás un enlace para restablecer tu contraseña.";

                if (
                    ($resultado["test_mode"] ?? false) === true &&
                    !empty($resultado["reset_url"])
                ) {
                    $success .= "<br><br>";
                    $success .= "🔧 Enlace de prueba:<br>";
                    $success .= '<a href="'
                        . htmlspecialchars(
                            $resultado["reset_url"],
                            ENT_QUOTES,
                            "UTF-8"
                        )
                        . '">'
                        . htmlspecialchars(
                            $resultado["reset_url"],
                            ENT_QUOTES,
                            "UTF-8"
                        )
                        . "</a>";
                }

            } else {
                $error = "No se pudo procesar la solicitud. Inténtalo nuevamente.";
            }

        } else {
            $error = "No se pudo conectar con el servidor. Inténtalo nuevamente.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña - Cáritas Intranet</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <div class="auth-logo">
                <img src="img/caritas-calama.png" alt="Cáritas Calama">
            </div>
            <h1>Recuperar contraseña</h1>
            <p class="auth-subtitle">
                Ingresa tu correo electrónico para recuperar el acceso a tu cuenta.
            </p>

            <?php if ($error !== ""): ?>
                <div class="alert alert-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <?php if ($success !== ""): ?>
                <div class="alert alert-success" role="status">
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="recuperar.php">
                <div class="input-group">
                    <label for="email">Correo electrónico</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Ingresa tu correo electrónico"
                        autocomplete="email"
                        value="<?= htmlspecialchars($_POST["email"] ?? "", ENT_QUOTES, "UTF-8") ?>"
                        required
                    >
                </div>

                <button class="auth-button" type="submit">
                    Enviar enlace de recuperación
                </button>
            </form>

            <p class="auth-footer">
                ¿Recordaste tu contraseña?
                <a href="login.php">Volver al inicio de sesión</a>
            </p>
        </section>
    </main>
</body>
</html>