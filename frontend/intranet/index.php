<?php

require_once __DIR__ . '/includes/config.php';

if (isset($_SESSION["usuario"])) {
    header("Location: " . BASE_URL . "intranet/pages/intranet.php?vista=inicio");
    exit;
}

header("Location: " . BASE_URL . "intranet/login.php");
exit;
?>

