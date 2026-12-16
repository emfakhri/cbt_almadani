<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session tidak aktif.']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare('UPDATE users SET last_activity = NOW() WHERE id = ? AND status = \'aktif\'');
if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
}

$users = [];

if (isset($_GET['list']) && $_GET['list'] === '1' && ($_SESSION['role'] ?? '') === 'admin') {
    $result = $conn->query("
        SELECT
            u.username,
            u.role,
            u.last_activity,
            CASE
                WHEN u.role = 'guru' THEN t.nama_lengkap
                WHEN u.role = 'siswa' THEN s.nama_lengkap
                ELSE u.username
            END AS nama_lengkap
        FROM users u
        LEFT JOIN teachers t ON t.user_id = u.id
        LEFT JOIN students s ON s.user_id = u.id
        WHERE u.status = 'aktif'
          AND u.last_activity IS NOT NULL
          AND u.last_activity >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        ORDER BY u.last_activity DESC
    ");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $role_label = ['admin' => 'Admin', 'guru' => 'Guru', 'siswa' => 'Siswa'][$row['role']] ?? ucfirst($row['role']);
            $users[] = [
                'username' => $row['username'],
                'role_label' => $role_label,
                'nama_lengkap' => trim((string) ($row['nama_lengkap'] ?? '')) ?: $row['username'],
                'last_activity' => date('d-m-Y H:i:s', strtotime($row['last_activity'])),
            ];
        }
    }
}

echo json_encode(['success' => true, 'users' => $users]);
