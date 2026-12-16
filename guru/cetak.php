<?php
require_once __DIR__ . '/lib.php';
require_role('guru');

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$guru = guru_data();
if (!$guru) die('Data guru tidak ditemukan.');
$active_year = guru_active_academic_year();

function print_header_html($title, $subtitle='') {
    global $guru;
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).'</title><style>
    *{box-sizing:border-box}body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:24px;font-size:12px}.head{text-align:center;border-bottom:2px solid #111;padding-bottom:10px;margin-bottom:14px}.head h1{font-size:18px;margin:0 0 4px}.head h2{font-size:15px;margin:0 0 4px}.meta{margin:10px 0}.meta strong{display:inline-block;min-width:105px}table{width:100%;border-collapse:collapse;margin-top:10px}th,td{border:1px solid #555;padding:6px 7px}th{background:#eee;text-align:center}.center{text-align:center}.right{text-align:right}.actions{margin-bottom:14px}.btn{border:1px solid #777;background:#fff;padding:7px 12px;cursor:pointer;border-radius:4px}.note{margin-top:12px;font-size:11px}.signature{margin-top:40px;text-align:right}.no-border td{border:0;padding:3px}.badge{display:inline-block;border:1px solid #777;padding:2px 5px;border-radius:3px}.page-break{page-break-after:always}@media print{body{margin:10mm}.actions{display:none}th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}}@page{size:A4 portrait;margin:12mm}</style></head><body><div class="actions"><button class="btn" onclick="window.print()">Cetak / Print</button> <button class="btn" onclick="window.close()">Tutup</button></div><div class="head"><h1>'.e(SCHOOL_NAME).'</h1><h2>'.e($title).'</h2>'.($subtitle?'<div>'.e($subtitle).'</div>':'').'</div>';
}
function print_footer_html(){echo '<div class="signature">Banjarmasin, '.date('d-m-Y').'<br><br><br><strong>'.e(guru_data()['nama_lengkap']).'</strong><br>NIP. '.e(guru_data()['nip'] ?: '-').'</div></body></html>';}

if ($type === 'kelas') {
    $kelas = one("SELECT c.*, tc.academic_year FROM classes c JOIN teacher_classes tc ON tc.class_id=c.id WHERE c.id=? AND tc.teacher_id=? AND tc.academic_year=? AND c.status='aktif' LIMIT 1", 'iis', $id, guru_id(), $active_year);
    if (!$kelas) die('Kelas tidak ditemukan atau bukan kelas aktif yang diajar guru ini.');
    $students = all("SELECT st.nisn,st.nama_lengkap,st.jenis_kelamin FROM class_students cs JOIN students st ON st.id=cs.student_id WHERE cs.class_id=? AND cs.academic_year=? AND cs.is_active=1 ORDER BY st.nama_lengkap", 'is', $id, $active_year);
    print_header_html('DAFTAR SISWA KELAS', 'Guru: '.$guru['nama_lengkap'].' | Tingkat '.$kelas['tingkat'].' | Kelas '.$kelas['nama_kelas'].' | Tahun Pelajaran '.$kelas['academic_year']);
    echo '<table><thead><tr><th width="45">No</th><th>NISN</th><th>Nama Siswa</th><th width="90">JK</th></tr></thead><tbody>';
    foreach($students as $i=>$s) echo '<tr><td class="center">'.($i+1).'</td><td>'.e($s['nisn']).'</td><td>'.e($s['nama_lengkap']).'</td><td class="center">'.e($s['jenis_kelamin']).'</td></tr>';
    if(!$students) echo '<tr><td colspan="4" class="center">Belum ada siswa.</td></tr>';
    echo '</tbody></table><div class="note">Jumlah siswa: <strong>'.count($students).'</strong></div>';
    print_footer_html(); exit;
}

if ($type === 'nilai') {
    $exam = guru_exam($id);
    if (!$exam) die('Ujian tidak ditemukan atau bukan ujian guru ini.');
    recalculate_exam($id);
    $rows = all("SELECT st.nisn,st.nama_lengkap,p.status participant_status,g.automatic_score,g.manual_score,g.final_score,g.status grade_status FROM exam_participants p JOIN students st ON st.id=p.student_id LEFT JOIN grades g ON g.exam_id=p.exam_id AND g.student_id=p.student_id WHERE p.exam_id=? ORDER BY st.nama_lengkap", 'i', $id);
    $jenis = ucfirst($exam['jenis_ujian']);
    print_header_html('DAFTAR NILAI UJIAN', $exam['judul_ujian'].' | '.$exam['nama_mapel'].' | Kelas '.$exam['nama_kelas'].' | '.$jenis.' | '.date('d-m-Y',strtotime($exam['tanggal_ujian'])));
    echo '<div class="meta"><strong>Guru</strong>: '.e($guru['nama_lengkap']).'<br><strong>Nilai Minimal</strong>: '.e($exam['nilai_minimal']).'</div>';
    echo '<table><thead><tr><th width="35">No</th><th>NISN</th><th>Nama Siswa</th><th>Status Ujian</th><th>Otomatis</th><th>Manual</th><th>Nilai Akhir</th><th>Status Nilai</th></tr></thead><tbody>';
    foreach($rows as $i=>$r) echo '<tr><td class="center">'.($i+1).'</td><td>'.e($r['nisn']).'</td><td>'.e($r['nama_lengkap']).'</td><td>'.e(ucwords(str_replace('_',' ',$r['participant_status']))).'</td><td class="center">'.number_format((float)$r['automatic_score'],2).'</td><td class="center">'.($r['manual_score']!==null?number_format((float)$r['manual_score'],2):'-').'</td><td class="center"><strong>'.number_format((float)$r['final_score'],2).'</strong></td><td class="center">'.e($r['grade_status'] ?: 'draft').'</td></tr>';
    if(!$rows) echo '<tr><td colspan="8" class="center">Belum ada peserta.</td></tr>';
    echo '</tbody></table><div class="note">Jumlah peserta: <strong>'.count($rows).'</strong>. Nilai otomatis dihitung berdasarkan bobot soal; nilai manual digunakan bila diinput guru.</div>';
    print_footer_html(); exit;
}

die('Jenis cetak tidak valid.');
