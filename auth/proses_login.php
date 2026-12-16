<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = "Username dan password wajib diisi.";
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT id, username, password, role, status
    FROM users
    WHERE username = ?
    LIMIT 1
");

$stmt->bind_param("s", $username);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $_SESSION['login_error'] = "Username atau password salah.";
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$user = $result->fetch_assoc();

if ($user['status'] !== 'aktif') {
    $_SESSION['login_error'] = "Akun Anda tidak aktif.";
    header("Location: " . BASE_URL . "login.php");
    exit;
}

if (!password_verify($password, $user['password'])) {
    $_SESSION['login_error'] = "Username atau password salah.";
    header("Location: " . BASE_URL . "login.php");
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];

$stmt_update = $conn->prepare("
    UPDATE users
    SET last_login = NOW(),
        last_activity = NOW()
    WHERE id = ?
");

$stmt_update->bind_param("i", $user['id']);
$stmt_update->execute();

switch ($user['role']) {

    case 'admin':
        header("Location: " . BASE_URL . "admin/dashboard.php");
        break;

    case 'guru':
        header("Location: " . BASE_URL . "guru/dashboard.php");
        break;

    case 'siswa':
        header("Location: " . BASE_URL . "siswa/dashboard.php");
        break;

    default:
        session_destroy();

        header("Location: " . BASE_URL . "login.php");
        break;
}

exit;