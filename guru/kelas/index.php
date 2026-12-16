<?php require_once __DIR__.'/../lib.php'; $rows=guru_classes(); layout_start('Kelas Saya','guru'); ?>
<div class="d-flex justify-content-between mb-3"><h2>Kelas Saya</h2><span class="text-muted">Kelas yang ditugaskan kepada Anda</span></div>
<div class="row">
<?php foreach($rows as $r): ?>
<div class="col-md-4 mb-3"><div class="card shadow-sm h-100"><div class="card-body"><div class="text-muted">Tingkat <?=e($r['tingkat'])?></div><h4><?=e($r['nama_kelas'])?></h4><div class="small text-muted mb-3">Tahun pelajaran <?=e($r['academic_year'])?></div><a class="btn btn-success mr-1" href="<?=url('guru/kelas/detail.php?id='.(int)$r['id'])?>">Lihat Siswa</a><a class="btn btn-secondary" target="_blank" href="<?=url('guru/cetak.php?type=kelas&id='.(int)$r['id'])?>"><i class="fas fa-print mr-1"></i>Cetak</a></div></div></div>
<?php endforeach; if(!$rows): ?><div class="col-12"><div class="alert alert-warning">Belum ada kelas yang ditugaskan.</div></div><?php endif; ?>
</div><?php layout_end(); ?>
