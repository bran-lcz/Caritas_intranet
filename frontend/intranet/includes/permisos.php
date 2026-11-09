<?php

$permisosPorRol = [
    "Host Master" => [
        "dashboard",
        "usuarios",
        "catastro",
        "inventario",
        "atencion_social",
        "finanzas",
        "formacion",
        "explorador"
    ],
    "Presidente" => [
        "dashboard", // 🛡️ Exclusivo para directiva central
        "usuarios",
        "catastro",
        "inventario",
        "atencion_social",
        "finanzas",
        "formacion",
    ],
    "Secretaría Ejecutiva" => [
        "dashboard", // 🛡️ Exclusivo para directiva central
        "usuarios",
        "catastro",
        "inventario",
        "atencion_social",
        "finanzas",
        "formacion",
    ],
    "Encargado de Voluntariado" => [
        "dashboard", // 🛡️ Exclusivo para directiva central
        "usuarios",
        "catastro",
        "inventario",
        "atencion_social",
        "finanzas",
        "formacion",
    ],
    "Administración" => [
        "dashboard", // 🛡️ Exclusivo para directiva central
        "usuarios",
        "catastro",
        "inventario",
        "atencion_social",
        "finanzas",
        "formacion",
    ],
    "Coordinadora de Casa" => [
        "atencion_social",
        "formacion",
        "finanzas" // Corregido el duplicado de formacion
    ],
    "Ayuda Fraterna" => [
        "catastro",
        "inventario",
        "atencion_social",
        "formacion",
    ],
    "Director Administrativo" => [
        "atencion_social",
        "inventario",
        "finanzas",
    ],
    "Director Técnico" => [
        "inventario",
        "catastro",
        "atencion_social",
        "formacion"
    ],
    "Encargado Parroquial" => [
        "atencion_social",
        "catastro",
        "inventario"
    ]
];

$modulos = [
    "dashboard" => [
        "nombre" => "Dashboard",
        "icono" => "📊",
        "url" => "inicio"
    ],
    "usuarios" => [
        "nombre" => "Usuarios",
        "icono" => "👥",
        "url" => "usuarios"
    ],
    "catastro" => [
        "nombre" => "Catastro Técnico",
        "icono" => "💻",
        "url" => "catastro"
    ],
    "inventario" => [
        "nombre" => "Inventario",
        "icono" => "📋",
        "url" => "inventario"
    ],
    "atencion_social" => [
        "nombre" => "Atención Social",
        "icono" => "🤝",
        "url" => "atencion_social"
    ],
    "finanzas" => [
        "nombre" => "Finanzas",
        "icono" => "💰",
        "url" => "finanzas"
    ],
    "formacion" => [
        "nombre" => "Formación",
        "icono" => "📚",
        "url" => "formacion"
    ],
    "explorador" => [
        "nombre" => "Explorador del Sistema",
        "icono" => "📁",
        "url" => "explorador"
    ]
];
