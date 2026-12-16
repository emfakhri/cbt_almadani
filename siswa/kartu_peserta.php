<?php
require_once __DIR__ . '/../includes/app.php';
require_role('siswa');

$userId = (int)($_SESSION['user_id'] ?? 0);
$student = one(
    "SELECT st.id, st.nisn, st.nama_lengkap, st.jenis_kelamin, st.foto,
            c.nama_kelas
     FROM students st
     LEFT JOIN class_students cs ON cs.student_id = st.id AND cs.is_active = 1
     LEFT JOIN classes c ON c.id = cs.class_id AND c.status = 'aktif'
     WHERE st.user_id = ?
     ORDER BY cs.academic_year DESC, cs.id DESC
     LIMIT 1",
    'i', $userId
);

if (!$student) {
    go('siswa/dashboard.php');
}

$studentId = (int)$student['id'];
$periodId = (int)($_GET['periode'] ?? 0);

if ($periodId > 0) {
    $card = one(
        "SELECT eps.nomor_peserta, ep.id AS period_id, ep.nama_periode,
                ep.tahun_pelajaran, ep.semester, ep.tanggal_mulai, ep.tanggal_selesai
         FROM exam_period_students eps
         INNER JOIN exam_periods ep ON ep.id = eps.exam_period_id
         WHERE eps.student_id = ? AND eps.exam_period_id = ? AND eps.status = 'aktif'
         LIMIT 1",
        'ii', $studentId, $periodId
    );
} else {
    $card = one(
        "SELECT eps.nomor_peserta, ep.id AS period_id, ep.nama_periode,
                ep.tahun_pelajaran, ep.semester, ep.tanggal_mulai, ep.tanggal_selesai
         FROM exam_period_students eps
         INNER JOIN exam_periods ep ON ep.id = eps.exam_period_id
         WHERE eps.student_id = ? AND eps.status = 'aktif'
         ORDER BY (ep.status = 'aktif') DESC, ep.tanggal_mulai DESC, ep.id DESC
         LIMIT 1",
        'i', $studentId
    );
}

$periods = all(
    "SELECT ep.id, ep.nama_periode, ep.tahun_pelajaran, ep.status
     FROM exam_period_students eps
     INNER JOIN exam_periods ep ON ep.id = eps.exam_period_id
     WHERE eps.student_id = ? AND eps.status = 'aktif'
     ORDER BY (ep.status = 'aktif') DESC, ep.tanggal_mulai DESC, ep.id DESC",
    'i', $studentId
);

layout_start('Kartu Peserta Ujian', 'siswa');
?>

<style>
@media print {
    body * { visibility:hidden !important; }
    #kartu-cetak, #kartu-cetak * { visibility:visible !important; }
    #kartu-cetak { position:absolute; left:0; top:0; width:100%; }
    .no-print { display:none !important; }
}
.kartu-wrap{max-width:850px;margin:auto}
.kartu{border:2px solid #343a40;border-radius:10px;background:#fff;overflow:hidden}
.kartu-head{background:#1cc88a;color:#fff;padding:22px;text-align:center}
.kartu-body{padding:28px}
.kartu-foto{width:130px;height:160px;object-fit:cover;border:1px solid #ccc;border-radius:4px}
.nomor{font-size:28px;font-weight:800;letter-spacing:2px}
</style>

<div class="kartu-wrap">
    <div class="no-print mb-3 d-flex justify-content-between flex-wrap">
        <a class="btn btn-secondary mb-2" href="<?= e(url('siswa/dashboard.php')) ?>"><i class="fas fa-arrow-left mr-1"></i> Dashboard</a>
        <?php if ($periods): ?>
            <form method="get" class="form-inline mb-2">
                <label class="mr-2">Periode:</label>
                <select name="periode" class="form-control mr-2" onchange="this.form.submit()">
                    <?php foreach ($periods as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= $card && (int)$card['period_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama_periode']) ?> - <?= e($p['tahun_pelajaran']) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$card): ?>
        <div class="alert alert-warning">Kartu peserta belum tersedia karena nomor peserta belum dibuat oleh admin.</div>
    <?php else: ?>
        <div id="kartu-cetak" class="kartu shadow-sm">
            <div class="kartu-head">
                <div class="font-weight-bold" style="font-size:22px"><?= e(SCHOOL_NAME) ?></div>
                <div style="font-size:16px">KARTU PESERTA UJIAN</div>
            </div>
            <div class="kartu-body">
                <div class="text-center mb-4">
                    <h4 class="mb-1"><?= e($card['nama_periode']) ?></h4>
                    <div><?= e($card['tahun_pelajaran']) ?><?= $card['semester'] ? ' • Semester ' . e(ucfirst($card['semester'])) : '' ?></div>
                </div>
                <div class="row align-items-center">
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <?php if (!empty($student['foto'])): ?>
                            <img class="kartu-foto" src="<?= e(url('uploads/' . ltrim($student['foto'], '/'))) ?>" alt="Foto siswa">
                        <?php else: ?>
                            <div class="kartu-foto d-inline-flex align-items-center justify-content-center text-muted"><i class="fas fa-user fa-4x"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-9">
                        <table class="table table-borderless mb-2">
                            <tr><td width="150"><strong>Nama</strong></td><td>: <?= e($student['nama_lengkap']) ?></td></tr>
                            <tr><td><strong>NISN</strong></td><td>: <?= e($student['nisn']) ?></td></tr>
                            <tr><td><strong>Kelas</strong></td><td>: <?= e($student['nama_kelas'] ?? '-') ?></td></tr>
                            <tr><td><strong>Nomor Peserta</strong></td><td>: <span class="nomor"><?= e($card['nomor_peserta']) ?></span></td></tr>
                        </table>
                    </div>
                </div>
                <hr>
                <div class="row small text-muted">
                    <div class="col-8">Kartu ini digunakan sebagai identitas peserta ujian.</div>
                    <div class="col-4 text-right"><?= date('d/m/Y') ?></div>
                </div>
            </div>
        </div>
        <div class="no-print text-center mt-3">
            <button class="btn btn-primary btn-lg" onclick="window.print()"><i class="fas fa-print mr-1"></i> Cetak Kartu Peserta</button>
        </div>
    <?php endif; ?>
</div>

<?php layout_end(); ?>
