<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$mode=$_GET['mode']??'tambah';
$id=(int)($_GET['id']??0);
$period_id=(int)($_POST['period_id']??0);
$teacher_id=(int)($_POST['teacher_id']??0);
$subject_id=(int)($_POST['subject_id']??0);
$class_id=(int)($_POST['class_id']??0);
$judul=trim($_POST['judul_ujian']??'');
$jenis=$_POST['jenis_ujian']??'reguler';
$tanggal=trim($_POST['tanggal_ujian']??'');
$mulai=trim($_POST['jam_mulai']??'');
$selesai=trim($_POST['jam_selesai']??'');
$durasi=(int)($_POST['durasi_menit']??0);
$jumlah=(int)($_POST['jumlah_soal']??0);
$acak_soal=(int)($_POST['acak_soal']??1);
$acak_jawaban=(int)($_POST['acak_jawaban']??1);
$nilai=(float)($_POST['nilai_minimal']??75);
$status=$_POST['status']??'draft';
$ket=trim($_POST['keterangan']??'');
$allowedJenis=['reguler','remedial','susulan'];
$allowedStatus=['draft','aktif','selesai','dibatalkan'];
if(!$period_id||!$teacher_id||!$subject_id||!$class_id||$judul===''||$tanggal===''||$mulai===''||$selesai===''||$durasi<1||!in_array($jenis,$allowedJenis,true)||!in_array($status,$allowedStatus,true)) die('Data jadwal belum lengkap atau tidak valid.');
if($selesai <= $mulai) die('Jam selesai harus lebih besar dari jam mulai.');
$period=one("SELECT id,tahun_pelajaran FROM exam_periods WHERE id=?",'i',$period_id);
if(!$period) die('Periode ujian tidak ditemukan.');

if($mode==='edit'){
    if(!$id) die('ID jadwal tidak valid.');
    q("UPDATE exams SET period_id=?,teacher_id=?,subject_id=?,class_id=?,judul_ujian=?,jenis_ujian=?,tanggal_ujian=?,jam_mulai=?,jam_selesai=?,durasi_menit=?,jumlah_soal=?,acak_soal=?,acak_jawaban=?,nilai_minimal=?,status=?,keterangan=? WHERE id=?",
      'iiiisssssiiiidssi',$period_id,$teacher_id,$subject_id,$class_id,$judul,$jenis,$tanggal,$mulai,$selesai,$durasi,$jumlah,$acak_soal,$acak_jawaban,$nilai,$status,$ket,$id);
    $_SESSION['flash']='Jadwal ujian berhasil diperbarui.';
    go('admin/jadwal/index.php');
}

$conn->begin_transaction();
try {
    q("INSERT INTO exams (period_id,teacher_id,subject_id,class_id,judul_ujian,jenis_ujian,tanggal_ujian,jam_mulai,jam_selesai,durasi_menit,jumlah_soal,acak_soal,acak_jawaban,nilai_minimal,status,keterangan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
      'iiiisssssiiiidss',$period_id,$teacher_id,$subject_id,$class_id,$judul,$jenis,$tanggal,$mulai,$selesai,$durasi,$jumlah,$acak_soal,$acak_jawaban,$nilai,$status,$ket);
    $exam_id=$conn->insert_id;
    $students=all("SELECT cs.student_id FROM class_students cs WHERE cs.class_id=? AND cs.academic_year=? AND cs.is_active=1",'is',$class_id,$period['tahun_pelajaran']);
    foreach($students as $st) q("INSERT IGNORE INTO exam_participants (exam_id,student_id,status) VALUES (?,?, 'belum')",'ii',$exam_id,(int)$st['student_id']);
    $conn->commit();
    $_SESSION['flash']='Jadwal ujian berhasil ditambahkan. Peserta kelas otomatis dimasukkan.';
    go('admin/jadwal/index.php');
} catch(Throwable $e) {
    $conn->rollback();
    die('Database error: '.e($e->getMessage()));
}
