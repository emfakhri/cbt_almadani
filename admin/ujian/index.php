<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');
$rows=all("SELECT e.id,e.judul_ujian,p.nama_periode,s.nama_mapel,c.nama_kelas,t.nama_lengkap AS guru,
                  e.jenis_ujian,e.tanggal_ujian,e.durasi_menit,e.jumlah_soal,e.nilai_minimal,e.status,
                  (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id=e.id) AS soal_terhubung,
                  (SELECT COUNT(*) FROM exam_participants ep WHERE ep.exam_id=e.id) AS peserta
           FROM exams e
           JOIN exam_periods p ON p.id=e.period_id
           JOIN subjects s ON s.id=e.subject_id
           JOIN classes c ON c.id=e.class_id
           JOIN teachers t ON t.id=e.teacher_id
           ORDER BY e.tanggal_ujian DESC,e.id DESC");
layout_start('Data Ujian','admin'); flash();
echo '<div class="d-flex justify-content-between mb-3"><h2>Data Ujian</h2><a class="btn btn-secondary" target="_blank" href="'.url('admin/cetak.php?type=ujian').'"><i class="fas fa-print"></i> Cetak</a></div>';
echo '<div class="card shadow"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>#</th><th>Judul</th><th>Periode</th><th>Mapel</th><th>Kelas</th><th>Guru</th><th>Jenis</th><th>Tanggal</th><th>Durasi</th><th>Soal</th><th>Nilai Minimal</th><th>Status</th><th>Peserta</th></tr></thead><tbody>';
$i=1;
foreach($rows as $r){
 echo '<tr><td>'.$i++.'</td><td>'.e($r['judul_ujian']).'</td><td>'.e($r['nama_periode']).'</td><td>'.e($r['nama_mapel']).'</td><td>'.e($r['nama_kelas']).'</td><td>'.e($r['guru']).'</td><td>'.e($r['jenis_ujian']).'</td><td>'.e($r['tanggal_ujian']).'</td><td>'.e($r['durasi_menit']).' menit</td><td>'.e($r['jumlah_soal']).'</td><td>'.e($r['nilai_minimal']).'</td><td>'.e($r['status']).'</td><td>'.e($r['peserta']).'</td></tr>';
}
echo '</tbody></table></div></div>'; layout_end();
