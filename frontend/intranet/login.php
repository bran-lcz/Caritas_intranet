<?php
session_start();

require_once __DIR__ . "/includes/config.php";

if (isset($_SESSION["usuario_id"])) {
    header("Location: " . BASE_URL . "intranet/pages/intranet.php?vista=inicio");
    exit;
}

$error = "";
$success = "";

if (
    isset($_SESSION["login_notification"]) &&
    is_array($_SESSION["login_notification"])
) {
    if (
        ($_SESSION["login_notification"]["type"] ?? "") === "success"
    ) {
        $success = (string) (
            $_SESSION["login_notification"]["message"] ?? ""
        );
    }

    unset($_SESSION["login_notification"]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Ingresa tu usuario y contraseña.";
    } else {
        $datos = [
            "username" => $username,
            "password" => $password
        ];

        $ch = curl_init(API_BASE_URL . "/api/login");

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($datos),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json"
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false || $httpCode !== 200) {
            $error = "No se pudo conectar con el servidor. Inténtalo nuevamente.";
        } else {
            $resultado = json_decode($response, true);

            if (
                is_array($resultado) &&
                ($resultado["success"] ?? false) === true &&
                isset($resultado["user"]["id"]) &&
                isset($resultado["access_token"])
            ) {
                session_regenerate_id(true);

                $_SESSION["usuario_id"] = $resultado["user"]["id"];
                $_SESSION["usuario"] = $resultado["user"]["username"];
                $_SESSION["nombre"] = $resultado["user"]["name"];
                $_SESSION["apellido"] = $resultado["user"]["lastname"];
                $_SESSION["rol"] = $resultado["user"]["role"];
                $_SESSION["casa"] = $resultado["user"]["house"];
                $_SESSION["access_token"] = $resultado["access_token"];

                header("Location: " . BASE_URL . "intranet/pages/intranet.php?vista=inicio");
                exit;
            }

            $error = $resultado["message"] ?? "Usuario o contraseña incorrectos.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cáritas Intranet - Iniciar sesión</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="auth-page">
        <section class="auth-card">
            <div class="auth-logo">
                <img src="img/caritas-calama.png" alt="Cáritas Calama">
            </div>

            <h1>Cáritas Intranet</h1>
            <p class="auth-subtitle">Inicia sesión para continuar</p>

            <?php if ($error !== ""): ?>
                <div class="alert alert-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <?php if ($success !== ""): ?>
                <div class="alert alert-success" role="status">
                    <?= htmlspecialchars($success, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="input-group">
                    <label for="username">Usuario</label>
                    <input type="text" id="username" name="username" placeholder="Ingresa tu usuario" autocomplete="username" required>
                </div>
                <div class="input-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="Ingresa tu contraseña" autocomplete="current-password" required>
                </div>
                <button class="auth-button" type="submit">Iniciar sesión</button>
            </form>
            <p class="auth-footer">
                ¿Olvidaste tu contraseña?
                <a href="recuperar.php">Recupérala aquí</a>
            </p>
        </section>
    </main>
</body>
</html>