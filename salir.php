<?php
require __DIR__ . '/src/vista.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $_SESSION = [];
    session_destroy();
}
header('Location: login.php');
