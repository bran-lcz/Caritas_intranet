<?php
declare(strict_types=1);

require_once __DIR__ . "/correo/enviar_correo.php";

function enviarCorreoAvisoVencimiento(string $email, string $nombreUsuario, string $nombreProducto, string $fechaVencimiento, string $estadoAlerta): bool {
    
    $nombreUsuarioHtml = htmlspecialchars($nombreUsuario, ENT_QUOTES, "UTF-8");
    $nombreProductoHtml = htmlspecialchars($nombreProducto, ENT_QUOTES, "UTF-8");
    $fechaVencimientoHtml = htmlspecialchars($fechaVencimiento, ENT_QUOTES, "UTF-8");
    
    $esVencido = ($estadoAlerta === "Vencido");
    $asunto = $esVencido 
        ? "⚠️ ALERTA: El producto '{$nombreProducto}' ha VENCIDO en Cáritas" 
        : "⏰ AVISO: El producto '{$nombreProducto}' está por vencer";

    $colorAlerta = $esVencido ? "#d9534f" : "#f0ad4e";
    $mensajeAlerta = $esVencido 
        ? "Este producto ha superado su fecha límite y se encuentra <strong>vencido</strong> en el almacén." 
        : "Este producto está próximo a vencer en los próximos 30 días. Por favor, tome las precauciones necesarias.";

    $contenidoHtml = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; }
            .container { max-width: 600px; background: #ffffff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
            .header { text-align: center; border-bottom: 2px solid #f0f2f5; padding-bottom: 15px; margin-bottom: 20px; }
            .logo { max-width: 120px; }
            .alert-box { background-color: #fdfefe; border-left: 5px solid ' . $colorAlerta . '; padding: 15px; margin: 20px 0; border-radius: 4px; }
            .footer { text-align: center; font-size: 12px; color: #7f8c8d; margin-top: 30px; border-top: 1px solid #f0f2f5; padding-top: 15px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <img src="cid:caritas_logo" alt="Cáritas Logo" class="logo">
                <h2>Cáritas Intranet - Gestión de Almacén</h2>
            </div>
            <p>Hola, <strong>' . $nombreUsuarioHtml . '</strong>:</p>
            <p>Le informamos sobre el estado actual de un artículo en el inventario:</p>
            
            <div class="alert-box">
                <p><strong>Producto:</strong> ' . $nombreProductoHtml . '</p>
                <p><strong>Fecha de Vencimiento:</strong> ' . $fechaVencimientoHtml . '</p>
                <p><strong>Estado:</strong> <span style="color: ' . $colorAlerta . '; font-weight: bold;">' . $estadoAlerta . '</span></p>
                <p>' . $mensajeAlerta . '</p>
            </div>

            <p>Por favor, ingrese a la Intranet de Cáritas para gestionar el producto y revisar los detalles del inventario.</p>
            
            <div class="footer">
                <p>Este es un mensaje automático generado por Cáritas 2.0. No responda a este correo.</p>
            </div>
        </div>
    </body>
    </html>';

    return enviarCorreo($email, $nombreUsuario, $asunto, $contenidoHtml);
}