<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$period_id = (int)($_GET['periode'] ?? $_POST['periode'] ?? 0);
$class_id = (int)($_GET['kelas'] ?? $_POST['kelas'] ?? 0);
$aksi = $_POST['aksi'] ?? $_GET['aksi'] ?? '';

if ($period_id <= 0 || $aksi !== 'generate') {
    $_SESSION['flash'] = 'Parameter generate nomor peserta tidak valid.';
    go('admin/nomor_peserta/index.php');
}

$period = one("SELECT * FROM exam_periods WHERE id=?", 'i', $period_id);
if (!$period) {
    $_SESSION['flash'] = 'Periode ujian tidak ditemukan.';
    go('admin/nomor_peserta/index.php');
}

$year = preg_replace('/\D/', '', (string)$period['tahun_pelajaran']);
$yy = strlen($year) >= 2 ? substr($year, -2) : date('y');

if ($class_id > 0) {
    $students = all("SELECT DISTINCT s.id FROM class_students cs INNER JOIN students s ON s.id=cs.student_id WHERE cs.class_id=? AND cs.is_active=1 AND cs.academic_year=? ORDER BY s.nama_lengkap", 'is', $class_id, $period['tahun_pelajaran']);
    if (!$students) {
        $students = all("SELECT DISTINCT s.id FROM class_students cs INNER JOIN students s ON s.id=cs.student_id WHERE cs.class_id=? AND cs.is_active=1 ORDER BY s.nama_lengkap", 'i', $class_id);
    }
} else {
    $students = all("SELECT DISTINCT s.id FROM class_students cs INNER JOIN students s ON s.id=cs.student_id WHERE cs.is_active=1 AND cs.academic_year=? ORDER BY s.nama_lengkap", 's', $period['tahun_pelajaran']);
}

$created = 0;
$seqByClass = [];
foreach ($students as $st) {
    $sid = (int)$st['id'];
    $existing = one("SELECT id FROM exam_period_students WHERE exam_period_id=? AND student_id=? LIMIT 1", 'ii', $period_id, $sid);
    if ($existing) continue;

    $studentClass = one("SELECT c.id FROM class_students cs INNER JOIN classes c ON c.id=cs.class_id WHERE cs.student_id=? AND cs.is_active=1 ORDER BY (cs.academic_year=? ) DESC, cs.academic_year DESC, cs.id DESC LIMIT 1", 'is', $sid, $period['tahun_pelajaran']);
    $cid = $class_id > 0 ? $class_id : (int)($studentClass['id'] ?? 0);
    if (!isset($seqByClass[$cid])) {
        $max = one("SELECT MAX(CAST(SUBSTRING_INDEX(nomor_peserta,'-',-1) AS UNSIGNED)) AS m FROM exam_period_students eps WHERE eps.exam_period_id=? AND eps.nomor_peserta LIKE ?", 'is', $period_id, $yy.'-'.$cid.'-%');
        $seqByClass[$cid] = (int)($max['m'] ?? 0);
    }
    $seqByClass[$cid]++;
    $nomor = $yy.'-'.str_pad((string)$cid, 2, '0', STR_PAD_LEFT).'-'.str_pad((string)$seqByClass[$cid], 3, '0', STR_PAD_LEFT);
    q("INSERT INTO exam_period_students (exam_period_id,student_id,nomor_peserta,status) VALUES (?,?,?,'aktif')", 'iis', $period_id, $sid, $nomor);
    $created++;
}

$_SESSION['flash'] = $created > 0 ? "$created nomor peserta berhasil dibuat." : 'Tidak ada nomor baru yang dibuat. Siswa yang sudah memiliki nomor tidak diubah.';
go('admin/nomor_peserta/index.php?periode='.$period_id.'&kelas='.$class_id);
