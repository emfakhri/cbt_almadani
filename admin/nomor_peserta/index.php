<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$period_id = (int)($_GET['periode'] ?? 0);
$class_id = (int)($_GET['kelas'] ?? 0);

$periods = all("SELECT id, nama_periode, tahun_pelajaran, status FROM exam_periods ORDER BY tanggal_mulai DESC, id DESC");
$classes = all("SELECT id, nama_kelas, tingkat FROM classes WHERE status='aktif' ORDER BY tingkat, nama_kelas");

$rows = [];
if ($period_id > 0) {
    $where = 'WHERE eps.exam_period_id=?';
    $types = 'i'; $args = [$period_id];
    if ($class_id > 0) {
        $where .= ' AND EXISTS (SELECT 1 FROM class_students cs2 WHERE cs2.student_id=s.id AND cs2.class_id=? AND cs2.is_active=1)';
        $types .= 'i'; $args[] = $class_id;
    }
    $rows = all("SELECT eps.id, eps.nomor_peserta, eps.status, s.nisn, s.nama_lengkap,
                        c.nama_kelas, c.tingkat
                 FROM exam_period_students eps
                 INNER JOIN students s ON s.id=eps.student_id
                 LEFT JOIN class_students cs ON cs.student_id=s.id AND cs.is_active=1
                 LEFT JOIN classes c ON c.id=cs.class_id
                 $where
                 GROUP BY eps.id
                 ORDER BY c.tingkat, c.nama_kelas, s.nama_lengkap", $types, ...$args);
}

layout_start('Nomor Peserta Ujian','admin');
flash();
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <div>
        <h2 class="mb-1">Nomor Peserta Ujian</h2>
        <div class="text-muted">Generate nomor peserta berdasarkan periode dan kelas.</div>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="get" class="form-row align-items-end">
            <div class="form-group col-md-5">
                <label>Periode Ujian</label>
                <select name="periode" class="form-control" required>
                    <option value="">- Pilih Periode -</option>
                    <?php foreach($periods as $p): ?>
                        <option value="<?=$p['id']?>" <?= $period_id===(int)$p['id']?'selected':'' ?>>
                            <?=e($p['nama_periode'].' - '.$p['tahun_pelajaran'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-3">
                <label>Kelas</label>
                <select name="kelas" class="form-control">
                    <option value="0">Semua Kelas</option>
                    <?php foreach($classes as $c): ?>
                        <option value="<?=$c['id']?>" <?= $class_id===(int)$c['id']?'selected':'' ?>><?=e($c['nama_kelas'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group col-md-4">
                <button class="btn btn-primary mr-1"><i class="fas fa-search"></i> Tampilkan</button>
                <?php if($period_id>0): ?>
                    <button formaction="<?=url('admin/nomor_peserta/proses.php')?>" name="aksi" value="generate" class="btn btn-success" onclick="return confirm('Generate ulang nomor peserta untuk data yang belum memiliki nomor? Nomor yang sudah ada tidak akan diubah.')">
                        <i class="fas fa-magic"></i> Generate
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if($period_id>0): ?>
<div class="card shadow">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Daftar Nomor Peserta</strong>
        <div>
            <a class="btn btn-sm btn-secondary mr-1" target="_blank" href="<?=url('admin/nomor_peserta/cetak.php?periode='.$period_id.'&kelas='.$class_id)?>"><i class="fas fa-print"></i> Cetak Daftar</a>
            <a class="btn btn-sm btn-info" target="_blank" href="<?=url('admin/nomor_peserta/cetak.php?mode=kartu&periode='.$period_id.'&kelas='.$class_id)?>"><i class="fas fa-id-card"></i> Cetak Kartu</a>
        </div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-striped table-hover mb-0">
            <thead><tr><th>#</th><th>Nomor Peserta</th><th>NISN</th><th>Nama Siswa</th><th>Kelas</th><th>Status</th></tr></thead>
            <tbody>
            <?php if(!$rows): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada nomor peserta. Klik <strong>Generate</strong> untuk membuat nomor.</td></tr>
            <?php else: foreach($rows as $i=>$r): ?>
                <tr><td><?=$i+1?></td><td><strong><?=e($r['nomor_peserta'])?></strong></td><td><?=e($r['nisn'])?></td><td><?=e($r['nama_lengkap'])?></td><td><?=e($r['nama_kelas']??'-')?></td><td><?=e($r['status'])?></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php layout_end(); ?>
