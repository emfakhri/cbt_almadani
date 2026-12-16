<?php
require_once __DIR__ . '/../../includes/app.php';
require_role('siswa');

$userId = (int)($_SESSION['user_id'] ?? 0);
$student = one(
    "SELECT st.id, st.nisn, st.nama_lengkap, st.jenis_kelamin,
            st.tempat_lahir, st.tanggal_lahir, st.no_hp, st.email, st.alamat, st.foto,
            u.username,
            c.nama_kelas, cs.academic_year
     FROM students st
     INNER JOIN users u ON u.id = st.user_id
     LEFT JOIN class_students cs ON cs.student_id = st.id AND cs.is_active = 1
     LEFT JOIN classes c ON c.id = cs.class_id AND c.status = 'aktif'
     WHERE st.user_id = ?
     ORDER BY cs.academic_year DESC, cs.id DESC
     LIMIT 1",
    'i', $userId
);

layout_start('Profil Siswa', 'siswa');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Profil Siswa</h2>
    <?php if ($student): ?>
        <a class="btn btn-success" href="<?= e(url('siswa/profil/edit.php')) ?>"><i class="fas fa-edit mr-1"></i> Edit Profil</a>
    <?php endif; ?>
</div>

<?php if (!$student): ?>
    <div class="alert alert-warning">Data siswa belum ditemukan atau akun belum terhubung dengan data siswa.</div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 text-center mb-4 mb-md-0">
                    <?php if (!empty($student['foto'])): ?>
                        <img src="<?= e(url('uploads/' . ltrim($student['foto'], '/'))) ?>" alt="Foto siswa" style="width:150px;height:180px;object-fit:cover;border-radius:8px;border:1px solid #ddd">
                    <?php else: ?>
                        <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted" style="width:150px;height:180px;border-radius:8px;border:1px solid #ddd"><i class="fas fa-user fa-5x"></i></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-9">
                    <table class="table table-borderless mb-0">
                        <tr><th width="180">Username</th><td><?= e($student['username']) ?></td></tr>
                        <tr><th>NISN</th><td><?= e($student['nisn']) ?></td></tr>
                        <tr><th>Nama Lengkap</th><td><?= e($student['nama_lengkap']) ?></td></tr>
                        <tr><th>Jenis Kelamin</th><td><?= e($student['jenis_kelamin'] ?: '-') ?></td></tr>
                        <tr><th>Tempat, Tanggal Lahir</th><td><?= e($student['tempat_lahir'] ?: '-') ?><?= !empty($student['tanggal_lahir']) ? ', ' . e(date('d-m-Y', strtotime($student['tanggal_lahir']))) : '' ?></td></tr>
                        <tr><th>Kelas</th><td><?= e($student['nama_kelas'] ?: '-') ?></td></tr>
                        <tr><th>Tahun Pelajaran</th><td><?= e($student['academic_year'] ?: '-') ?></td></tr>
                        <tr><th>No. HP</th><td><?= e($student['no_hp'] ?: '-') ?></td></tr>
                        <tr><th>Email</th><td><?= e($student['email'] ?: '-') ?></td></tr>
                        <tr><th>Alamat</th><td><?= nl2br(e($student['alamat'] ?: '-')) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php layout_end(); ?>
