<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

function checkRole($role)
{
    if (($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// require_role() memanggil file ini dari dalam sebuah function.
// Karena itu $conn harus diambil dari global scope.
global $conn;
require_once __DIR__ . '/../config/database.php';

// Catat aktivitas terakhir pengguna.
if (!empty($_SESSION['user_id']) && isset($conn) && $conn instanceof mysqli) {
    $stmt_activity = $conn->prepare(
        "UPDATE users SET last_activity = NOW() WHERE id = ? AND status = 'aktif'"
    );

    if ($stmt_activity) {
        $uid_activity = (int) $_SESSION['user_id'];
        $stmt_activity->bind_param('i', $uid_activity);
        $stmt_activity->execute();
        $stmt_activity->close();
    }
}
