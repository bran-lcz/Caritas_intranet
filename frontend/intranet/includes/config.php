<?php
// Evitar acceso directo indebido si es necesario
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Detectar automáticamente si estamos en entorno local o producción
$esLocal = ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1');

// 2. Definir las URLs base dinámicamente según el entorno
if ($esLocal) {
    // URL de tu backend FastAPI en local (puerto 8001 o el que uses)
    define('API_BASE_URL', 'http://127.0.0.1:8001');
    
    // URL base de tu frontend en local
    define('BASE_URL', 'http://localhost:8000/');
} else {
    // URLs definitivas cuando lo subas a producción
    define('API_BASE_URL', 'https://api-caritas-intranet.onrender.com');
    define('BASE_URL', 'https://caritas-intranet.onrender.com/');
}
