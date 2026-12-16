<?php
require_once __DIR__.'/lib.php';
$guru = guru_data();
if (!$guru) { layout_start('Dashboard Guru','guru'); echo '<div class="alert alert-warning">Akun guru belum terhubung dengan data guru.</div>'; layout_end(); exit; }
$classes = guru_classes();
$subjects = guru_subjects();
$gid = guru_id();
$exams = all("SELECT e.id,e.judul_ujian,e.jenis_ujian,e.tanggal_ujian,e.jam_mulai,e.jam_selesai,e.status,s.nama_mapel,c.nama_kelas,
                     (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id=e.id) jumlah_soal,
                     (SELECT COUNT(*) FROM exam_participants ep WHERE ep.exam_id=e.id) peserta,
                     (SELECT COUNT(*) FROM grades g WHERE g.exam_id=e.id AND g.status='terkirim') terkirim
              FROM exams e JOIN subjects s ON s.id=e.subject_id JOIN classes c ON c.id=e.class_id
              WHERE e.teacher_id=? ORDER BY e.tanggal_ujian DESC,e.jam_mulai DESC,e.id DESC LIMIT 8", 'i', $gid);
$today=date('Y-m-d');
$upcoming=0;$active=0;$sent=0;
foreach($exams as $x){ if($x['tanggal_ujian'] >= $today && $x['status']!=='dibatalkan') $upcoming++; if($x['status']==='aktif') $active++; if((int)$x['terkirim']>0) $sent++; }
layout_start('Dashboard Guru','guru'); flash();
?>
<style>.hero-guru{background:linear-gradient(135deg,#198754,#20c997);color:#fff;border-radius:14px}.stat-guru{border:0;border-radius:12px;box-shadow:0 .15rem 1.25rem rgba(58,59,69,.10);height:100%}.class-pill{border:1px solid #e5e7eb;border-radius:10px;padding:12px;background:#fff}</style>
<div class="hero-guru p-4 mb-4 shadow-sm"><div class="d-flex justify-content-between align-items-center flex-wrap"><div><div class="small text-white-50">DASHBOARD GURU</div><h2 class="mb-1"><?=e($guru['nama_lengkap'])?></h2><div>NIP: <?=e($guru['nip'] ?: '-')?></div></div><div class="mt-3 mt-md-0"><a class="btn btn-light text-success font-weight-bold mr-1" href="<?=url('guru/soal/tambah.php')?>"><i class="fas fa-plus mr-1"></i> Buat Soal</a><a class="btn btn-light text-success font-weight-bold" href="<?=url('guru/ujian/index.php')?>"><i class="fas fa-file-alt mr-1"></i> Kelola Ujian</a></div></div></div>
<div class="row mb-4">
<?php foreach([['Kelas Saya',count($classes),'primary','fa-school'],['Mapel',count($subjects),'info','fa-book'],['Ujian Mendatang',$upcoming,'warning','fa-calendar-alt'],['Ujian Aktif',$active,'success','fa-play-circle']] as $s): ?><div class="col-md-3 mb-3"><div class="card stat-guru border-left-<?=$s[2]?>"><div class="card-body"><div class="text-xs text-uppercase text-muted"><?=e($s[0])?></div><div class="h3 font-weight-bold text-<?=$s[2]?> mt-2 mb-0"><?=$s[1]?></div><i class="fas <?=$s[3]?> float-right text-muted"></i></div></div></div><?php endforeach; ?>
</div>
<div class="row"><div class="col-lg-5 mb-4"><div class="card shadow-sm h-100"><div class="card-header bg-white font-weight-bold text-success"><i class="fas fa-school mr-1"></i> Kelas yang Saya Ajar</div><div class="card-body"><?php if(!$classes): ?><div class="alert alert-warning mb-0">Belum ada kelas yang ditugaskan kepada Anda.</div><?php else: foreach($classes as $c): ?><div class="class-pill mb-2"><strong><?=e($c['tingkat'].' - '.$c['nama_kelas'])?></strong><div class="small text-muted">Tahun pelajaran <?=e($c['academic_year'])?></div></div><?php endforeach; endif; ?></div></div></div>
<div class="col-lg-7 mb-4"><div class="card shadow-sm h-100"><div class="card-header bg-white d-flex justify-content-between"><span class="font-weight-bold text-success"><i class="fas fa-calendar-alt mr-1"></i> Ujian Terbaru</span><a href="<?=url('guru/ujian/index.php')?>">Lihat semua</a></div><div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Ujian</th><th>Kelas</th><th>Tanggal</th><th>Soal</th><th></th></tr></thead><tbody><?php if(!$exams): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal ujian untuk guru ini.</td></tr><?php else: foreach($exams as $x): ?><tr><td><strong><?=e($x['judul_ujian'])?></strong><div class="small text-muted"><?=e($x['nama_mapel'])?> • <?=e(ucfirst($x['jenis_ujian']))?></div></td><td><?=e($x['nama_kelas'])?></td><td><?=e(date('d/m/Y',strtotime($x['tanggal_ujian'])))?></td><td><?=e($x['jumlah_soal'])?></td><td><a class="btn btn-sm btn-primary" href="<?=url('guru/ujian/detail.php?id='.(int)$x['id'])?>">Kelola</a></td></tr><?php endforeach; endif; ?></tbody></table></div></div></div></div></div>
<?php layout_end(); ?>
