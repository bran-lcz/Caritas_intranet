<?php

function obtenerPerfilActual(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    require_once __DIR__ . "/config.php";

    $token = trim((string) ($_SESSION["access_token"] ?? ""));

    if ($token === "") {
        error_log("Perfil GET: no hay token en la sesión PHP.");
        return null;
    }

    $ch = curl_init(API_BASE_URL . "/api/users/me");

    curl_setopt_array($ch, [
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $token
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    if ($response === false) {
        error_log("Perfil GET: error cURL: " . $curlError);
        return null;
    }

    if ($httpCode !== 200) {
        // No registrar el token ni la respuesta completa.
        error_log("Perfil GET: FastAPI respondió HTTP " . $httpCode);
        return null;
    }

    $data = json_decode($response, true);

    if (
        !is_array($data) ||
        ($data["success"] ?? false) !== true ||
        !isset($data["user"]) ||
        !is_array($data["user"])
    ) {
        error_log("Perfil GET: respuesta JSON inesperada de FastAPI.");
        return null;
    }

    return $data["user"];
}