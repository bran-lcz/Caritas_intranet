<?php
session_start();

require_once __DIR__ . "/includes/config.php";

$token = trim($_GET["token"] ?? $_POST["token"] ?? "");
$error = "";
$success = "";

if ($token === "") {
    $error = "El enlace de restablecimiento es inválido o ha expirado.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $error === "") {
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($password === "" || $confirmPassword === "") {
        $error = "Por favor, completa todos los campos.";
    } elseif ($password !== $confirmPassword) {
        $error = "Las contraseñas no coinciden.";
    } elseif (strlen($password) < 6) { // 🛠️ Actualizado a 6 para coincidir con el min_length de FastAPI
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        $datos = [
            "token" => $token,
            "new_password" => $password
        ];

        $ch = curl_init(API_BASE_URL . "/api/password/reset");

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($datos),
            CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = "No se pudo conectar con el servidor. Inténtalo nuevamente.";
        } else {
            $resultado = json_decode($response, true);

            if ($httpCode === 200 && ($resultado["success"] ?? false) === true) {
                $_SESSION["login_notification"] = [
                    "type" => "success",
                    "message" => "Tu contraseña ha sido actualizada correctamente. Inicia sesión."
                ];
                header("Location: " . BASE_URL . "login.php");
                exit;
            }

            // 🛠️ Manejo seguro por si FastAPI devuelve detalle en texto o array
            $detalles = $resultado["detail"] ?? $resultado["message"] ?? "El token es inválido o ha expirado.";
            if (is_array($detalles)) {
                $error = "Error de validación en los datos enviados.";
            } else {
                $error = $detalles;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña - Cáritas Intranet</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <div class="auth-logo">
                <img src="img/caritas-calama.png" alt="Cáritas Calama">
            </div>

            <h1>Nueva contraseña</h1>
            <p class="auth-subtitle">Ingresa tu nueva contraseña para acceder a la plataforma.</p>

            <?php if ($error !== ""): ?>
                <div class="alert alert-error" role="alert">
                    <?= htmlspecialchars(is_array($error) ? json_encode($error) : $error, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <?php if ($token !== "" && ($error === "" || $_SERVER["REQUEST_METHOD"] === "POST")): ?>
                <form method="POST" action="restablecer.php">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, "UTF-8") ?>">

                    <div class="input-group">
                        <label for="password">Nueva contraseña</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Mínimo 6 caracteres"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="confirm_password">Confirmar contraseña</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Repite tu nueva contraseña"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <button class="auth-button" type="submit">
                        Actualizar contraseña
                    </button>
                </form>
            <?php endif; ?>

            <p class="auth-footer">
                <a href="login.php">Volver al inicio de sesión</a>
            </p>
        </section>
    </main>
</body>
</html>