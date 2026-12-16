<?php
require_once __DIR__ . '/../includes/app.php';
require_role('siswa');

$userId = (int)($_SESSION['user_id'] ?? 0);

// Identitas siswa + kelas aktif.
$student = one(
    "SELECT st.id, st.nisn, st.nama_lengkap, st.jenis_kelamin, st.foto,
            c.id AS class_id, c.nama_kelas, cs.academic_year
     FROM students st
     LEFT JOIN class_students cs
       ON cs.student_id = st.id AND cs.is_active = 1
     LEFT JOIN classes c ON c.id = cs.class_id AND c.status = 'aktif'
     WHERE st.user_id = ?
     ORDER BY cs.academic_year DESC, cs.id DESC
     LIMIT 1",
    'i', $userId
);

if (!$student) {
    layout_start('Dashboard Siswa', 'siswa');
    echo '<div class="alert alert-warning"><h5>Data siswa belum ditemukan</h5><p>Akun ini belum terhubung dengan data siswa.</p></div>';
    layout_end();
    exit;
}

$studentId = (int)$student['id'];
$classId   = (int)($student['class_id'] ?? 0);

// Semua ujian yang ditujukan untuk kelas siswa.
$exams = [];
if ($classId > 0) {
    $exams = all(
        "SELECT e.id, e.judul_ujian, e.jenis_ujian, e.tanggal_ujian,
                e.jam_mulai, e.jam_selesai, e.durasi_menit, e.jumlah_soal,
                e.nilai_minimal, e.status AS exam_status, e.keterangan,
                s.nama_mapel,
                g.final_score, g.status AS grade_status,
                ep.nama_periode,
                COALESCE(p.status, 'belum') AS participant_status,
                p.started_at, p.finished_at
         FROM exams e
         INNER JOIN subjects s ON s.id = e.subject_id
         INNER JOIN exam_periods ep ON ep.id = e.period_id
         LEFT JOIN exam_participants p
           ON p.exam_id = e.id AND p.student_id = ?
         LEFT JOIN grades g
           ON g.exam_id = e.id AND g.student_id = ?
         WHERE e.class_id = ?
           AND e.status <> 'dibatalkan'
         ORDER BY e.tanggal_ujian ASC, e.jam_mulai ASC, e.id ASC",
        'iii', $studentId, $studentId, $classId
    );
}

$today = date('Y-m-d');
$now   = date('H:i:s');

$total = count($exams);
$belum = 0;
$selesai = 0;
$sedang = 0;
$remedial = 0;
$susulan = 0;
$tidakHadir = 0;
$perluRemedial = 0;

foreach ($exams as &$exam) {
    $jenis = strtolower((string)$exam['jenis_ujian']);
    $ps = strtolower((string)$exam['participant_status']);
    $grade = $exam['final_score'] !== null ? (float)$exam['final_score'] : null;
    $minimal = (float)$exam['nilai_minimal'];

    if ($ps === 'selesai') {
        $statusLabel = 'Sudah Ujian';
        $statusClass = 'success';
        $selesai++;
    } elseif ($ps === 'sedang') {
        $statusLabel = 'Sedang Ujian';
        $statusClass = 'warning';
        $sedang++;
    } elseif ($ps === 'tidak_hadir') {
        $statusLabel = 'Tidak Hadir';
        $statusClass = 'danger';
        $tidakHadir++;
    } elseif ($jenis === 'remedial') {
        $statusLabel = 'Remedial';
        $statusClass = 'danger';
        $remedial++;
        $belum++;
    } elseif ($jenis === 'susulan') {
        $statusLabel = 'Susulan';
        $statusClass = 'info';
        $susulan++;
        $belum++;
    } elseif ($grade !== null && $grade < $minimal && in_array($exam['grade_status'], ['terkirim', 'dikunci'], true)) {
        $statusLabel = 'Perlu Remedial';
        $statusClass = 'danger';
        $perluRemedial++;
        $belum++;
    } else {
        $statusLabel = 'Belum Ujian';
        $statusClass = 'secondary';
        $belum++;
    }

    $exam['status_label'] = $statusLabel;
    $exam['status_class'] = $statusClass;
    $exam['can_start'] = false;

    // Tombol mulai hanya untuk ujian aktif dan waktu sekarang berada di antara jam mulai-selesai.
    if ($ps !== 'selesai' && $ps !== 'tidak_hadir'
        && $exam['exam_status'] === 'aktif'
        && $exam['tanggal_ujian'] === $today
        && $now >= $exam['jam_mulai']
        && $now <= $exam['jam_selesai']) {
        $exam['can_start'] = true;
    }
}
unset($exam);

// Ujian terdekat: tanggal/jam paling dekat yang belum selesai.
$upcoming = null;
foreach ($exams as $exam) {
    if (in_array($exam['participant_status'], ['selesai', 'tidak_hadir'], true)) continue;
    if ($exam['tanggal_ujian'] < $today) continue;
    if ($exam['tanggal_ujian'] === $today && $exam['jam_selesai'] < $now) continue;
    $upcoming = $exam;
    break;
}

// Kartu peserta: ambil periode aktif terbaru yang memiliki nomor peserta siswa.
$participantCard = one(
    "SELECT eps.nomor_peserta, ep.nama_periode, ep.tahun_pelajaran,
            ep.semester, ep.tanggal_mulai, ep.tanggal_selesai
     FROM exam_period_students eps
     INNER JOIN exam_periods ep ON ep.id = eps.exam_period_id
     WHERE eps.student_id = ? AND eps.status = 'aktif'
     ORDER BY (ep.status = 'aktif') DESC, ep.tanggal_mulai DESC, ep.id DESC
     LIMIT 1",
    'i', $studentId
);

layout_start('Dashboard Siswa', 'siswa');
?>

<style>
.student-hero{background:linear-gradient(135deg,#1cc88a,#198754);color:#fff;border-radius:14px;overflow:hidden}
.student-avatar{width:78px;height:78px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.8);background:#fff}
.stat-card{border:0;border-radius:12px;box-shadow:0 .15rem 1.25rem rgba(58,59,69,.10);height:100%}
.stat-number{font-size:1.65rem;font-weight:700;line-height:1}
.exam-row{border:1px solid #e8eaf0;border-radius:10px;padding:14px;margin-bottom:10px}
.exam-row:last-child{margin-bottom:0}
.small-muted{font-size:.82rem;color:#858796}
</style>

<div class="student-hero p-4 mb-4 shadow-sm">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div class="d-flex align-items-center">
            <?php if (!empty($student['foto'])): ?>
                <img class="student-avatar mr-3" src="<?= e(url('uploads/' . ltrim($student['foto'], '/'))) ?>" alt="Foto siswa">
            <?php else: ?>
                <div class="student-avatar mr-3 d-flex align-items-center justify-content-center text-success">
                    <i class="fas fa-user fa-2x"></i>
                </div>
            <?php endif; ?>
            <div>
                <div class="small text-white-50">DASHBOARD SISWA</div>
                <h3 class="mb-1"><?= e($student['nama_lengkap']) ?></h3>
                <div>
                    Kelas <strong><?= e($student['nama_kelas'] ?? '-') ?></strong>
                    &nbsp;•&nbsp; NISN <strong><?= e($student['nisn']) ?></strong>
                </div>
            </div>
        </div>
        <div class="mt-3 mt-md-0">
            <?php if ($participantCard): ?>
                <a class="btn btn-light text-success font-weight-bold" href="<?= e(url('siswa/kartu_peserta.php')) ?>">
                    <i class="fas fa-id-card mr-1"></i> Kartu Peserta
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-left-primary">
            <div class="card-body">
                <div class="small-muted text-uppercase">Total Ujian</div>
                <div class="stat-number text-primary mt-2"><?= $total ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-left-warning">
            <div class="card-body">
                <div class="small-muted text-uppercase">Belum Ujian</div>
                <div class="stat-number text-warning mt-2"><?= $belum ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-left-success">
            <div class="card-body">
                <div class="small-muted text-uppercase">Sudah Ujian</div>
                <div class="stat-number text-success mt-2"><?= $selesai ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-left-danger">
            <div class="card-body">
                <div class="small-muted text-uppercase">Remedial / Susulan</div>
                <div class="stat-number text-danger mt-2"><?= $remedial + $susulan + $perluRemedial ?></div>
                <div class="small-muted mt-1"><?= $remedial ?> remedial • <?= $susulan ?> susulan</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white font-weight-bold text-success">
                <i class="fas fa-clock mr-1"></i> Ujian Terdekat
            </div>
            <div class="card-body">
                <?php if ($upcoming): ?>
                    <h4 class="mb-1"><?= e($upcoming['judul_ujian']) ?></h4>
                    <div class="text-success font-weight-bold mb-3"><?= e($upcoming['nama_mapel']) ?></div>
                    <p class="mb-1"><i class="far fa-calendar-alt mr-2"></i><?= date('d/m/Y', strtotime($upcoming['tanggal_ujian'])) ?></p>
                    <p class="mb-1"><i class="far fa-clock mr-2"></i><?= e(substr($upcoming['jam_mulai'],0,5)) ?> - <?= e(substr($upcoming['jam_selesai'],0,5)) ?></p>
                    <p class="mb-3"><i class="fas fa-tag mr-2"></i><?= ucfirst(e($upcoming['jenis_ujian'])) ?></p>
                    <?php if ($upcoming['can_start']): ?>
                        <a class="btn btn-success btn-block" href="<?= e(url('siswa/kerjakan.php?id=' . (int)$upcoming['id'])) ?>">
                            <i class="fas fa-play mr-1"></i> Mulai Ujian
                        </a>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">Ujian akan tersedia sesuai tanggal dan jam yang ditentukan.</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-calendar-check fa-2x mb-2"></i>
                        <p class="mb-0">Tidak ada ujian terdekat.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7 mb-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white font-weight-bold text-success">
                <i class="fas fa-id-card mr-1"></i> Kartu Peserta Ujian
            </div>
            <div class="card-body">
                <?php if ($participantCard): ?>
                    <div class="row">
                        <div class="col-sm-7">
                            <div class="small-muted">Periode</div>
                            <h5><?= e($participantCard['nama_periode']) ?></h5>
                            <div class="small-muted">Tahun Pelajaran</div>
                            <p><?= e($participantCard['tahun_pelajaran']) ?></p>
                        </div>
                        <div class="col-sm-5">
                            <div class="small-muted">Nomor Peserta</div>
                            <div class="h4 text-primary font-weight-bold"><?= e($participantCard['nomor_peserta']) ?></div>
                            <a href="<?= e(url('siswa/kartu_peserta.php')) ?>" class="btn btn-primary">
                                <i class="fas fa-print mr-1"></i> Cetak Kartu
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">Nomor peserta belum tersedia untuk akun ini.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
        <span class="font-weight-bold text-success"><i class="fas fa-calendar-alt mr-1"></i> Jadwal & Status Ujian Saya</span>
        <span class="small-muted">Kelas <?= e($student['nama_kelas'] ?? '-') ?></span>
    </div>
    <div class="card-body">
        <?php if (!$exams): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-calendar-times fa-2x mb-2"></i>
                <p class="mb-0">Belum ada jadwal ujian untuk kelas Anda.</p>
            </div>
        <?php else: ?>
            <?php foreach ($exams as $exam): ?>
                <div class="exam-row">
                    <div class="row align-items-center">
                        <div class="col-lg-4 mb-2 mb-lg-0">
                            <div class="small-muted"><?= e(date('d/m/Y', strtotime($exam['tanggal_ujian']))) ?> • <?= e(substr($exam['jam_mulai'],0,5)) ?> - <?= e(substr($exam['jam_selesai'],0,5)) ?></div>
                            <div class="font-weight-bold"><?= e($exam['judul_ujian']) ?></div>
                            <div class="text-success"><?= e($exam['nama_mapel']) ?></div>
                        </div>
                        <div class="col-lg-2 mb-2 mb-lg-0">
                            <span class="badge badge-<?= e($exam['status_class']) ?> p-2"><?= e($exam['status_label']) ?></span>
                        </div>
                        <div class="col-lg-2 mb-2 mb-lg-0">
                            <span class="badge badge-light border"><?= e(ucfirst($exam['jenis_ujian'])) ?></span>
                            <?php if ($exam['final_score'] !== null): ?>
                                <div class="small-muted mt-1">Nilai: <strong><?= e(number_format((float)$exam['final_score'], 2)) ?></strong></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-lg-4 text-lg-right">
                            <?php if ($exam['can_start']): ?>
                                <a class="btn btn-sm btn-success" href="<?= e(url('siswa/kerjakan.php?id=' . (int)$exam['id'])) ?>"><i class="fas fa-play mr-1"></i> Mulai</a>
                            <?php elseif ($exam['participant_status'] === 'selesai'): ?>
                                <span class="text-success"><i class="fas fa-check-circle mr-1"></i> Selesai dikerjakan</span>
                            <?php elseif ($exam['jenis_ujian'] === 'remedial' || $exam['jenis_ujian'] === 'susulan'): ?>
                                <span class="text-info"><i class="fas fa-info-circle mr-1"></i> Jadwal <?= e(ucfirst($exam['jenis_ujian'])) ?></span>
                            <?php else: ?>
                                <span class="text-muted"><i class="far fa-clock mr-1"></i> Menunggu jadwal</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php layout_end(); ?>
