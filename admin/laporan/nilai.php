<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$period_id = (int)($_GET['periode'] ?? 0);
$class_id  = (int)($_GET['kelas'] ?? 0);
$subject_id = (int)($_GET['mapel'] ?? 0);

$periods = all("SELECT id, nama_periode, tahun_pelajaran FROM exam_periods ORDER BY tanggal_mulai DESC, id DESC");
$classes = all("SELECT id, nama_kelas, tingkat FROM classes ORDER BY tingkat, nama_kelas");
$subjects = all("SELECT id, kode_mapel, nama_mapel FROM subjects ORDER BY nama_mapel");

$where = [];
$types = '';
$args = [];
if ($period_id > 0) { $where[] = 'e.period_id=?'; $types .= 'i'; $args[] = $period_id; }
if ($class_id > 0) { $where[] = 'e.class_id=?'; $types .= 'i'; $args[] = $class_id; }
if ($subject_id > 0) { $where[] = 'e.subject_id=?'; $types .= 'i'; $args[] = $subject_id; }
$where_sql = $where ? 'WHERE '.implode(' AND ', $where) : '';

$rows = all("SELECT st.nisn, st.nama_lengkap, c.nama_kelas, s.nama_mapel,
                    e.judul_ujian, e.tanggal_ujian, e.nilai_minimal, p.nama_periode,
                    g.automatic_score, g.manual_score, g.final_score, g.status
             FROM grades g
             JOIN students st ON st.id=g.student_id
             JOIN exams e ON e.id=g.exam_id
             JOIN exam_periods p ON p.id=e.period_id
             JOIN subjects s ON s.id=e.subject_id
             JOIN classes c ON c.id=e.class_id
             $where_sql
             ORDER BY e.tanggal_ujian DESC, c.tingkat, c.nama_kelas, s.nama_mapel, st.nama_lengkap",
             $types, ...$args);

$total = count($rows);
$sum = 0; $highest = null; $lowest = null; $lulus = 0; $belum = 0;
foreach ($rows as $r) {
    $score = (float)$r['final_score'];
    $sum += $score;
    $highest = $highest === null ? $score : max($highest, $score);
    $lowest = $lowest === null ? $score : min($lowest, $score);
    // Kelulusan mengikuti nilai minimal yang ditetapkan pada masing-masing ujian.
    $exam_min = (float)$r['nilai_minimal'];
    if ($score >= $exam_min) $lulus++; else $belum++;
}
$average = $total ? $sum / $total : 0;

$print_query = http_build_query([
    'type' => 'nilai',
    'periode' => $period_id ?: null,
    'kelas' => $class_id ?: null,
    'mapel' => $subject_id ?: null,
]);

layout_start('Nilai','admin'); flash();
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="mb-1">Daftar Nilai</h2>
        <p class="text-muted mb-0">Filter nilai berdasarkan periode, kelas, dan mata pelajaran.</p>
    </div>
    <a class="btn btn-secondary" target="_blank" href="<?=e(url('admin/cetak.php?'.$print_query))?>"><i class="fas fa-print"></i> Cetak</a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-filter mr-1"></i> Filter Nilai</h6>
    </div>
    <div class="card-body">
        <form method="get" action="<?=e(url('admin/laporan/nilai.php'))?>">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="periode">Periode Ujian</label>
                    <select class="form-control" id="periode" name="periode">
                        <option value="0">Semua Periode</option>
                        <?php foreach ($periods as $p): ?>
                            <option value="<?=e($p['id'])?>" <?=($period_id===(int)$p['id']?'selected':'')?> >
                                <?=e($p['nama_periode'])?><?=($p['tahun_pelajaran']?' - '.e($p['tahun_pelajaran']):'')?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="kelas">Kelas</label>
                    <select class="form-control" id="kelas" name="kelas">
                        <option value="0">Semua Kelas</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?=e($c['id'])?>" <?=($class_id===(int)$c['id']?'selected':'')?> >
                                <?=e($c['nama_kelas'])?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="mapel">Mata Pelajaran</label>
                    <select class="form-control" id="mapel" name="mapel">
                        <option value="0">Semua Mata Pelajaran</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?=e($s['id'])?>" <?=($subject_id===(int)$s['id']?'selected':'')?> >
                                <?=e($s['kode_mapel'].' - '.$s['nama_mapel'])?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button class="btn btn-success mr-1" type="submit"><i class="fas fa-search"></i> Tampilkan</button>
            <a class="btn btn-light border" href="<?=e(url('admin/laporan/nilai.php'))?>"><i class="fas fa-undo"></i> Reset</a>
        </form>
    </div>
</div>

<div class="row">
    <div class="col-xl-2 col-md-4 col-6 mb-3"><div class="card shadow h-100"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Jumlah Nilai</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?=e($total)?></div></div></div></div>
    <div class="col-xl-2 col-md-4 col-6 mb-3"><div class="card shadow h-100"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Rata-rata</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?=number_format($average,2,',','.')?></div></div></div></div>
    <div class="col-xl-2 col-md-4 col-6 mb-3"><div class="card shadow h-100"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Tertinggi</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?= $highest===null ? '-' : number_format($highest,2,',','.') ?></div></div></div></div>
    <div class="col-xl-2 col-md-4 col-6 mb-3"><div class="card shadow h-100"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Terendah</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?= $lowest===null ? '-' : number_format($lowest,2,',','.') ?></div></div></div></div>
    <div class="col-xl-2 col-md-4 col-6 mb-3"><div class="card shadow h-100"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Lulus</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?=e($lulus)?></div></div></div></div>
    <div class="col-xl-2 col-md-4 col-6 mb-3"><div class="card shadow h-100"><div class="card-body"><div class="text-xs font-weight-bold text-success text-uppercase mb-1">Belum Lulus</div><div class="h5 mb-0 font-weight-bold text-gray-800"><?=e($belum)?></div></div></div></div>
</div>

<div class="card shadow">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-success">Hasil Daftar Nilai</h6>
        <span class="badge badge-light border"><?=e($total)?> data</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr><th>#</th><th>NISN</th><th>Nama Siswa</th><th>Kelas</th><th>Mata Pelajaran</th><th>Periode</th><th>Ujian</th><th>Tanggal</th><th>Nilai Otomatis</th><th>Nilai Manual</th><th>Nilai Akhir</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="12" class="text-center text-muted py-4">Tidak ada nilai yang sesuai dengan filter.</td></tr>
                <?php else: ?>
                    <?php $i=1; foreach($rows as $r): ?>
                        <tr>
                            <td><?=e($i++)?></td>
                            <td><?=e($r['nisn'])?></td>
                            <td><?=e($r['nama_lengkap'])?></td>
                            <td><?=e($r['nama_kelas'])?></td>
                            <td><?=e($r['nama_mapel'])?></td>
                            <td><?=e($r['nama_periode'])?></td>
                            <td><?=e($r['judul_ujian'])?></td>
                            <td><?=e($r['tanggal_ujian'])?></td>
                            <td><?=e($r['automatic_score'])?></td>
                            <td><?=e($r['manual_score'] ?? '-')?></td>
                            <td class="font-weight-bold"><?=e($r['final_score'])?></td>
                            <td><?=e($r['status'])?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php layout_end(); ?>
