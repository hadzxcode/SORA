<?php
require_once __DIR__ . '/includes/sesi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $_SESSION = [];
    session_destroy();
}
header('Location: masuk.php');
exit;
