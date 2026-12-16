<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('admin/kelas/index.php');

$class_id = (int)($_POST['class_id'] ?? 0);
$academic_year = trim($_POST['academic_year'] ?? '');
$student_ids = $_POST['student_ids'] ?? [];

if (!$class_id || $academic_year === '') {
    $_SESSION['flash'] = 'Kelas dan tahun pelajaran wajib diisi.';
    go('admin/kelas/index.php');
}

$kelas = one('SELECT id, nama_kelas FROM classes WHERE id = ?', 'i', $class_id);
if (!$kelas) {
    $_SESSION['flash'] = 'Kelas tidak ditemukan.';
    go('admin/kelas/index.php');
}

// Bersihkan daftar ID dan cegah input palsu/duplikat.
$student_ids = array_values(array_unique(array_filter(array_map('intval', (array)$student_ids), function($id){ return $id > 0; })));
// Jika tidak ada siswa dicentang, artinya semua siswa dari kelas ini dikeluarkan.
// Ini tetap valid dan tidak boleh dianggap sebagai parameter kosong untuk query.

$conn->begin_transaction();
try {
    // Semua siswa yang sebelumnya aktif di kelas ini tetapi tidak dicentang
    // dikeluarkan dari kelas ini.
    $current = all('SELECT student_id FROM class_students WHERE class_id = ? AND academic_year = ? AND is_active = 1', 'is', $class_id, $academic_year);
    $keep = array_flip($student_ids);
    foreach ($current as $row) {
        $sid = (int)$row['student_id'];
        if (!isset($keep[$sid])) {
            q('UPDATE class_students SET is_active = 0 WHERE class_id = ? AND student_id = ? AND academic_year = ?', 'iis', $class_id, $sid, $academic_year);
        }
    }

    foreach ($student_ids as $sid) {
        $student = one('SELECT id FROM students WHERE id = ?', 'i', $sid);
        if (!$student) continue;

        // Pastikan satu siswa hanya memiliki satu kelas aktif pada tahun ini.
        q('UPDATE class_students SET is_active = 0 WHERE student_id = ? AND academic_year = ? AND class_id <> ?', 'isi', $sid, $academic_year, $class_id);

        $existing = one('SELECT id FROM class_students WHERE class_id = ? AND student_id = ? AND academic_year = ?', 'iis', $class_id, $sid, $academic_year);
        if ($existing) {
            q('UPDATE class_students SET is_active = 1 WHERE id = ?', 'i', (int)$existing['id']);
        } else {
            q('INSERT INTO class_students (class_id, student_id, academic_year, is_active) VALUES (?, ?, ?, 1)', 'iis', $class_id, $sid, $academic_year);
        }
    }

    $conn->commit();
    $_SESSION['flash'] = 'Penempatan siswa di kelas ' . $kelas['nama_kelas'] . ' berhasil disimpan.';
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['flash'] = 'Gagal menyimpan penempatan siswa: ' . $e->getMessage();
}

go('admin/kelas/kelola_siswa.php?id='.$class_id.'&tahun='.urlencode($academic_year));
