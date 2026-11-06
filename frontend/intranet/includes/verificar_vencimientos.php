<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . "/aviso_vencimiento.php";

function revisarYNotificarVencimientos(array $productosList, array $usuarioData): void {
    // Evitar reenvíos masivos si ya se verificó en esta sesión de PHP
    if (isset($_SESSION["correo_vencimiento_enviado"]) && $_SESSION["correo_vencimiento_enviado"] === true) {
        return;
    }

    $emailUsuario = $usuarioData["email"] ?? "";
    $nombreUsuario = $usuarioData["name"] ?? "Usuario";

    if ($emailUsuario === "") return;

    $hoy = new DateTime();
    $hoy->setTime(0, 0, 0);

    $correoEnviadoAlgunaVez = false;

    foreach ($productosList as $prod) {
        $fechaVencStr = $prod["expiration_date"] ?? null;
        if (!$fechaVencStr || $fechaVencStr === "Sin fecha" || $fechaVencStr === "—") {
            continue;
        }

        $fechaVenc = DateTime::createFromFormat('Y-m-d', $fechaVencStr);
        if (!$fechaVenc) {
            $fechaVenc = DateTime::createFromFormat('d-m-Y', $fechaVencStr);
        }
        if (!$fechaVenc) continue;
        
        $fechaVenc->setTime(0, 0, 0);
        $diferenciaDias = (int) $hoy->diff($fechaVenc)->format('%r%a');

        $estadoAlerta = "";
        if ($diferenciaDias < 0) {
            $estadoAlerta = "Vencido";
        } elseif ($diferenciaDias <= 30) {
            $estadoAlerta = "Por vencer";
        }

        if ($estadoAlerta !== "") {
            try {
                $enviado = enviarCorreoAvisoVencimiento(
                    $emailUsuario,
                    $nombreUsuario,
                    (string) ($prod["name"] ?? "Producto"),
                    $fechaVencStr,
                    $estadoAlerta
                );
                if ($enviado) {
                    $correoEnviadoAlgunaVez = true;
                }
            } catch (\Throwable $e) {
                error_log("Error al enviar aviso de vencimiento: " . $e->getMessage());
            }
        }
    }

    // Marcamos en la sesión que ya se envió el reporte de correos para esta sesión
    if ($correoEnviadoAlgunaVez) {
        $_SESSION["correo_vencimiento_enviado"] = true;
    }
}