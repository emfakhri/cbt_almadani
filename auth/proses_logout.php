<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';

if (!empty($_SESSION['user_id'])) {
    require_once __DIR__ . '/../config/database.php';
    $stmt_activity = $conn->prepare('UPDATE users SET last_activity = NULL WHERE id = ?');
    if ($stmt_activity) {
        $uid_activity = (int) $_SESSION['user_id'];
        $stmt_activity->bind_param('i', $uid_activity);
        $stmt_activity->execute();
        $stmt_activity->close();
    }
}

$_SESSION = [];

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

header("Location: " . BASE_URL . "login.php");
exit;