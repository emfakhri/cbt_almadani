<?php
require_once __DIR__ . '/../../includes/app.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('admin/penugasan_guru/index.php');
}

$teacher_id = (int)($_POST['teacher_id'] ?? 0);
$academic_year = trim((string)($_POST['academic_year'] ?? ''));
$class_ids = $_POST['class_ids'] ?? [];
$subject_ids = $_POST['subject_ids'] ?? [];

if ($teacher_id <= 0 || $academic_year === '') {
    $_SESSION['flash'] = 'Guru dan tahun pelajaran wajib diisi.';
    go('admin/penugasan_guru/index.php');
}

$teacher = one("SELECT t.id, t.nama_lengkap FROM teachers t JOIN users u ON u.id=t.user_id WHERE t.id=? AND u.status='aktif'", 'i', $teacher_id);
if (!$teacher) {
    $_SESSION['flash'] = 'Data guru tidak ditemukan atau akun guru tidak aktif.';
    go('admin/penugasan_guru/index.php');
}

// Validasi hanya mata pelajaran dan kelas aktif yang benar-benar ada.
$valid_subjects = all("SELECT id FROM subjects WHERE status='aktif'");
$valid_subject_map = [];
foreach ($valid_subjects as $s) $valid_subject_map[(int)$s['id']] = true;

$selected_subjects = [];
if (is_array($subject_ids)) {
    foreach ($subject_ids as $subject_id) {
        $subject_id = (int)$subject_id;
        if ($subject_id > 0 && isset($valid_subject_map[$subject_id])) $selected_subjects[$subject_id] = true;
    }
}

// Validasi kelas aktif yang benar-benar ada.
$valid_classes = all("SELECT id FROM classes WHERE status='aktif'");
$valid_map = [];
foreach ($valid_classes as $c) $valid_map[(int)$c['id']] = true;

$selected = [];
if (is_array($class_ids)) {
    foreach ($class_ids as $class_id) {
        $class_id = (int)$class_id;
        if ($class_id > 0 && isset($valid_map[$class_id])) $selected[$class_id] = true;
    }
}

// Simpan atomik: hapus penugasan untuk guru+tahun yang sedang diedit,
// kemudian masukkan kembali kelas yang dicentang.
global $conn;
$conn->begin_transaction();
try {
    $stmt = $conn->prepare('DELETE FROM teacher_classes WHERE teacher_id=? AND academic_year=?');
    if (!$stmt) throw new Exception($conn->error);
    $stmt->bind_param('is', $teacher_id, $academic_year);
    if (!$stmt->execute()) throw new Exception($stmt->error);
    $stmt->close();

    // Sinkronkan mata pelajaran guru untuk tahun pelajaran yang sama.
    $stmt = $conn->prepare('DELETE FROM teacher_subjects WHERE teacher_id=? AND academic_year=?');
    if (!$stmt) throw new Exception($conn->error);
    $stmt->bind_param('is', $teacher_id, $academic_year);
    if (!$stmt->execute()) throw new Exception($stmt->error);
    $stmt->close();

    if ($selected_subjects) {
        $stmt = $conn->prepare('INSERT INTO teacher_subjects (teacher_id,subject_id,academic_year) VALUES (?,?,?)');
        if (!$stmt) throw new Exception($conn->error);
        foreach (array_keys($selected_subjects) as $subject_id) {
            $stmt->bind_param('iis', $teacher_id, $subject_id, $academic_year);
            if (!$stmt->execute()) throw new Exception($stmt->error);
        }
        $stmt->close();
    }

    if ($selected) {
        $stmt = $conn->prepare('INSERT INTO teacher_classes (teacher_id,class_id,academic_year) VALUES (?,?,?)');
        if (!$stmt) throw new Exception($conn->error);
        foreach (array_keys($selected) as $class_id) {
            $stmt->bind_param('iis', $teacher_id, $class_id, $academic_year);
            if (!$stmt->execute()) throw new Exception($stmt->error);
        }
        $stmt->close();
    }

    $conn->commit();
    $_SESSION['flash'] = 'Penugasan untuk ' . $teacher['nama_lengkap'] . ' tahun ' . $academic_year . ' berhasil disimpan (' . count($selected_subjects) . ' mapel, ' . count($selected) . ' kelas).';
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['flash'] = 'Penugasan gagal disimpan: ' . $e->getMessage();
}

go('admin/penugasan_guru/index.php?teacher_id='.$teacher_id.'&tahun='.rawurlencode($academic_year));
