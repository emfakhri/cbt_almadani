<?php
require_once __DIR__.'/../includes/app.php';
require_role('admin');

$class_id = (int)($_GET['id'] ?? 0);
$kelas = one('SELECT * FROM classes WHERE id = ?', 'i', $class_id);
if (!$kelas) die('Kelas tidak ditemukan.');

$setting = one("SELECT setting_value FROM settings WHERE setting_key = 'academic_year' LIMIT 1");
$academic_year = $setting['setting_value'] ?? date('Y') . '/' . (date('Y') + 1);
$year = trim($_GET['tahun'] ?? $academic_year);
if ($year === '') $year = $academic_year;

$students = all("SELECT s.nisn, s.nama_lengkap, s.jenis_kelamin
                 FROM class_students cs
                 INNER JOIN students s ON s.id = cs.student_id
                 WHERE cs.class_id = ?
                   AND cs.academic_year = ?
                   AND cs.is_active = 1
                 ORDER BY s.nama_lengkap ASC", 'is', $class_id, $year);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Daftar Siswa - <?=e($kelas['nama_kelas'])?></title>
<style>
    @page { size: A4 portrait; margin: 15mm; }
    body { font-family: Arial, Helvetica, sans-serif; color:#111; font-size:12px; margin:0; }
    .header { text-align:center; margin-bottom:18px; }
    .header h2 { margin:0 0 5px; font-size:18px; }
    .header h3 { margin:0 0 5px; font-size:15px; }
    .header p { margin:2px 0; font-size:12px; }
    table { width:100%; border-collapse:collapse; margin-top:12px; }
    th, td { border:1px solid #333; padding:7px 8px; }
    th { text-align:center; background:#eee; }
    td.no { width:45px; text-align:center; }
    td.nisn { width:140px; }
    td.jk { width:55px; text-align:center; }
    .footer { margin-top:12px; font-size:11px; }
    .toolbar { margin-bottom:15px; }
    .toolbar button { padding:8px 14px; border:1px solid #888; background:#fff; cursor:pointer; }
    @media print { .toolbar { display:none; } }
</style>
</head>
<body>
<div class="toolbar"><button onclick="window.print()">🖨 Cetak</button></div>
<div class="header">
    <h2>CBT AL MADANI</h2>
    <h3>DAFTAR ANGGOTA KELAS</h3>
    <p>Kelas: <strong><?=e($kelas['nama_kelas'])?></strong> &nbsp; | &nbsp; Tingkat: <strong><?=e($kelas['tingkat'])?></strong></p>
    <p>Tahun Pelajaran: <strong><?=e($year)?></strong></p>
</div>
<table>
    <thead>
        <tr><th>No</th><th>NISN</th><th>Nama Siswa</th><th>L/P</th></tr>
    </thead>
    <tbody>
    <?php if (!$students): ?>
        <tr><td colspan="4" style="text-align:center">Belum ada anggota kelas.</td></tr>
    <?php else: foreach ($students as $i => $s): ?>
        <tr>
            <td class="no"><?= $i + 1 ?></td>
            <td class="nisn"><?=e($s['nisn'])?></td>
            <td><?=e($s['nama_lengkap'])?></td>
            <td class="jk"><?=e($s['jenis_kelamin'] ?? '-')?></td>
        </tr>
    <?php endforeach; endif; ?>
    </tbody>
</table>
<div class="footer">Jumlah siswa: <strong><?=count($students)?></strong></div>
</body>
</html>
