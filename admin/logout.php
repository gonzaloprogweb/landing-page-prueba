<?php
require_once __DIR__ . '/../includes/helpers.php';
iniciar_sesion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');
