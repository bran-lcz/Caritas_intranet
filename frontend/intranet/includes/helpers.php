<?php

/**
 * Escapa texto para mostrarlo de forma segura en HTML.
 */
function h(?string $valor): string
{
    return htmlspecialchars(
        $valor ?? "",
        ENT_QUOTES,
        "UTF-8"
    );
}