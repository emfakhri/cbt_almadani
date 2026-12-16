<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/auth_check.php';

checkRole('admin');

$page_title = 'Dashboard Admin';

function getCount($conn, $table)
{
    $allowed_tables = ['teachers', 'students', 'classes', 'subjects'];

    if (!in_array($table, $allowed_tables, true)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if (!$result) {
        return 0;
    }

    $row = $result->fetch_assoc();
    return (int) $row['total'];
}

$total_guru = getCount($conn, 'teachers');
$total_siswa = getCount($conn, 'students');
$total_kelas = getCount($conn, 'classes');
$total_mapel = getCount($conn, 'subjects');

// Pengguna yang masih aktif. Aktivitas diperbarui oleh auth_check.php
// dan heartbeat.php. Batas 5 menit dipakai sebagai penanda online.
$online_users = [];
$online_total = 0;

$result_online = $conn->query("
    SELECT
        u.id,
        u.username,
        u.role,
        u.last_login,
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

if ($result_online) {
    while ($row = $result_online->fetch_assoc()) {
        $online_users[] = $row;
    }
    $online_total = count($online_users);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div id="content-wrapper" class="d-flex flex-column">
    <div id="content">
        <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

        <div class="container-fluid">
            <div class="d-sm-flex align-items-center justify-content-between mb-4">
                <div>
                    <h1 class="h3 mb-1 page-title">Dashboard Admin</h1>
                    <p class="mb-0 text-gray-600">Selamat datang di sistem CBT Al Madani.</p>
                </div>
                <div class="text-right small text-muted">
                    <span class="badge badge-success mr-1">●</span>
                    <span id="online-summary"><?= $online_total ?> pengguna online</span>
                </div>
            </div>

            <div class="row">
                <?php
                $stats = [
                    ['Guru', $total_guru, 'fa-chalkboard-teacher'],
                    ['Siswa', $total_siswa, 'fa-user-graduate'],
                    ['Kelas', $total_kelas, 'fa-school'],
                    ['Mata Pelajaran', $total_mapel, 'fa-book'],
                ];
                foreach ($stats as [$label, $total, $icon]):
                ?>
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card cbt-card shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas <?= $icon ?> fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-success">
                                <i class="fas fa-users mr-1"></i> Pengguna Sedang Login
                            </h6>
                            <span class="badge badge-success" id="online-badge"><?= $online_total ?> Online</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="pl-4">Pengguna</th>
                                            <th>Username</th>
                                            <th>Role</th>
                                            <th>Aktivitas Terakhir</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="online-users-body">
                                    <?php if (!$online_users): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Belum ada pengguna lain yang terdeteksi online.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($online_users as $user): ?>
                                            <?php
                                            $role_label = [
                                                'admin' => 'Admin',
                                                'guru' => 'Guru',
                                                'siswa' => 'Siswa',
                                            ][$user['role']] ?? ucfirst($user['role']);
                                            $display_name = trim((string) ($user['nama_lengkap'] ?? '')) ?: $user['username'];
                                            ?>
                                            <tr>
                                                <td class="pl-4">
                                                    <div class="font-weight-bold text-gray-800">
                                                        <?= htmlspecialchars($display_name, ENT_QUOTES, 'UTF-8') ?>
                                                    </div>
                                                </td>
                                                <td><?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?></td>
                                                <td><span class="badge badge-light border"><?= htmlspecialchars($role_label, ENT_QUOTES, 'UTF-8') ?></span></td>
                                                <td class="small text-muted">
                                                    <?= date('d-m-Y H:i:s', strtotime($user['last_activity'])) ?>
                                                </td>
                                                <td>
                                                    <span class="text-success small font-weight-bold">
                                                        <i class="fas fa-circle mr-1" style="font-size:7px"></i>Online
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-white small text-muted">
                            Online berarti aktivitas tercatat dalam 5 menit terakhir. Daftar diperbarui otomatis.
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 mb-4">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Informasi Sistem</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-2">Selamat datang di <strong>CBT Al Madani</strong>.</p>
                            <p class="mb-0 text-gray-600">
                                Gunakan menu di sebelah kiri untuk mengelola guru, siswa, kelas,
                                mata pelajaran, periode ujian, jadwal, ujian, nilai dan laporan.
                            </p>
                        </div>
                    </div>

                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Status Sistem</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <span class="badge badge-success mr-2">Aktif</span>
                                Sistem CBT
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="badge badge-warning mr-2"><?= date('Y') ?></span>
                                Tahun berjalan
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</div>

<script>
(function () {
    const endpoint = '<?= BASE_URL ?>auth/heartbeat.php';
    const body = document.getElementById('online-users-body');
    const badge = document.getElementById('online-badge');
    const summary = document.getElementById('online-summary');

    function refreshOnlineUsers() {
        fetch(endpoint + '?list=1', { credentials: 'same-origin', cache: 'no-store' })
            .then(function (response) { return response.ok ? response.json() : null; })
            .then(function (data) {
                if (!data || !data.success) return;
                const users = data.users || [];
                const total = users.length;
                badge.textContent = total + ' Online';
                summary.textContent = total + ' pengguna online';

                if (!users.length) {
                    body.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengguna yang terdeteksi online.</td></tr>';
                    return;
                }

                body.innerHTML = users.map(function (user) {
                    return '<tr>' +
                        '<td class="pl-4"><div class="font-weight-bold text-gray-800">' + escapeHtml(user.nama_lengkap || user.username) + '</div></td>' +
                        '<td>' + escapeHtml(user.username) + '</td>' +
                        '<td><span class="badge badge-light border">' + escapeHtml(user.role_label) + '</span></td>' +
                        '<td class="small text-muted">' + escapeHtml(user.last_activity) + '</td>' +
                        '<td><span class="text-success small font-weight-bold"><i class="fas fa-circle mr-1" style="font-size:7px"></i>Online</span></td>' +
                    '</tr>';
                }).join('');
            })
            .catch(function () {});
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>'"]/g, function (char) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' })[char];
        });
    }

    refreshOnlineUsers();
    setInterval(refreshOnlineUsers, 30000);
})();
</script>
