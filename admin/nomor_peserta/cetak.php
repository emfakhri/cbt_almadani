<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$period_id=(int)($_GET['periode']??0); $class_id=(int)($_GET['kelas']??0); $mode=$_GET['mode']??'daftar';
$period=one("SELECT * FROM exam_periods WHERE id=?",'i',$period_id);
if(!$period) exit('Periode tidak ditemukan.');
$where='WHERE eps.exam_period_id=?'; $types='i'; $args=[$period_id];
if($class_id>0){$where.=" AND EXISTS (SELECT 1 FROM class_students cs2 WHERE cs2.student_id=s.id AND cs2.class_id=? AND cs2.is_active=1)";$types.='i';$args[]=$class_id;}
$rows=all("SELECT eps.nomor_peserta,s.nisn,s.nama_lengkap,c.nama_kelas FROM exam_period_students eps INNER JOIN students s ON s.id=eps.student_id LEFT JOIN class_students cs ON cs.student_id=s.id AND cs.is_active=1 LEFT JOIN classes c ON c.id=cs.class_id $where GROUP BY eps.id ORDER BY c.tingkat,c.nama_kelas,s.nama_lengkap",$types,...$args);
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Nomor Peserta - <?=e($period['nama_periode'])?></title><style>
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;padding:25px;color:#111;font-size:13px}.kop{text-align:center;border-bottom:2px solid #000;padding-bottom:12px;margin-bottom:18px}.kop h2{margin:0;font-size:20px}.kop h3{margin:4px 0;font-size:16px}.nomor{font-weight:700;font-size:15px}.no-print{margin-bottom:18px}.no-print button{padding:6px 12px;margin-right:4px;border:1px solid #777;background:#f3f3f3;border-radius:3px;cursor:pointer}.print-table{width:100%;border-collapse:collapse;margin-top:10px}.print-table th,.print-table td{border:1px solid #333;padding:8px 7px;vertical-align:middle}.print-table th{background:#eee;text-align:center;font-weight:700}.print-table td:first-child,.print-table td:nth-child(2),.print-table td:nth-child(3),.print-table td:nth-child(5){text-align:center}.kartu-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.kartu{border:1.5px solid #333;padding:18px;min-height:190px}.kartu h3{text-align:center;font-size:16px;margin:0 0 12px}.kartu .big{text-align:center;font-size:24px;font-weight:800;letter-spacing:2px;margin:15px 0}.kartu table{width:100%;font-size:13px}.kartu table td{padding:3px 0}@media print{.no-print{display:none!important}body{padding:0}.print-table th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.kartu{break-inside:avoid}}
</style></head><body>
<div class="no-print mb-3"><button class="btn btn-primary" onclick="window.print()">🖨 Cetak</button> <button class="btn btn-secondary" onclick="window.close()">Tutup</button></div>
<?php if($mode==='kartu'): ?>
<div class="kop"><h2><?=e(SCHOOL_NAME)?></h2><h3>KARTU PESERTA UJIAN</h3><div><?=e($period['nama_periode'])?> - <?=e($period['tahun_pelajaran'])?></div></div>
<div class="kartu-grid"><?php foreach($rows as $r): ?><div class="kartu"><h3>KARTU PESERTA UJIAN</h3><div class="big"><?=e($r['nomor_peserta'])?></div><table><tr><td width="100">Nama</td><td>: <?=e($r['nama_lengkap'])?></td></tr><tr><td>NISN</td><td>: <?=e($r['nisn'])?></td></tr><tr><td>Kelas</td><td>: <?=e($r['nama_kelas']??'-')?></td></tr></table></div><?php endforeach; ?></div>
<?php else: ?>
<div class="kop"><h2><?=e(SCHOOL_NAME)?></h2><h3>DAFTAR NOMOR PESERTA UJIAN</h3><div><?=e($period['nama_periode'])?> - <?=e($period['tahun_pelajaran'])?></div></div>
<table class="print-table"><thead><tr><th>No</th><th>Nomor Peserta</th><th>NISN</th><th>Nama Siswa</th><th>Kelas</th></tr></thead><tbody><?php foreach($rows as $i=>$r): ?><tr><td><?=$i+1?></td><td class="nomor"><?=e($r['nomor_peserta'])?></td><td><?=e($r['nisn'])?></td><td><?=e($r['nama_lengkap'])?></td><td><?=e($r['nama_kelas']??'-')?></td></tr><?php endforeach; ?></tbody></table>
<?php endif; ?></body></html>
