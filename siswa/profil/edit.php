<?php
require_once __DIR__ . '/../../includes/app.php';
require_role('siswa');

$userId = (int)($_SESSION['user_id'] ?? 0);
$student = one(
    "SELECT id, nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, no_hp, email, alamat
     FROM students WHERE user_id = ? LIMIT 1",
    'i', $userId
);

if (!$student) {
    layout_start('Edit Profil', 'siswa');
    echo '<div class="alert alert-warning">Data siswa belum ditemukan.</div>';
    layout_end();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $noHp = trim($_POST['no_hp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '') {
        $error = 'Nama lengkap wajib diisi.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } else {
        q(
            "UPDATE students SET nama_lengkap = ?, no_hp = ?, email = ?, alamat = ? WHERE id = ? AND user_id = ?",
            'ssssii', $nama, $noHp, $email, $alamat, (int)$student['id'], $userId
        );
        $_SESSION['flash'] = 'Profil berhasil diperbarui.';
        go('siswa/profil/index.php');
    }
}

layout_start('Edit Profil Siswa', 'siswa');
?>
<div class="card shadow-sm">
    <div class="card-body">
        <h2 class="mb-4">Edit Profil</h2>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <div class="form-group"><label>NISN</label><input class="form-control" value="<?= e($student['nisn']) ?>" readonly></div>
            <div class="form-group"><label>Nama Lengkap</label><input class="form-control" name="nama_lengkap" value="<?= e($_POST['nama_lengkap'] ?? $student['nama_lengkap']) ?>" required></div>
            <div class="form-group"><label>No. HP</label><input class="form-control" name="no_hp" value="<?= e($_POST['no_hp'] ?? $student['no_hp']) ?>"></div>
            <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email'] ?? $student['email']) ?>"></div>
            <div class="form-group"><label>Alamat</label><textarea class="form-control" name="alamat" rows="4"><?= e($_POST['alamat'] ?? $student['alamat']) ?></textarea></div>
            <button class="btn btn-success"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>
            <a class="btn btn-secondary" href="<?= e(url('siswa/profil/index.php')) ?>">Batal</a>
        </form>
    </div>
</div>
<?php layout_end(); ?>
