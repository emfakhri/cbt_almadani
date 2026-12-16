<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$rows = all("SELECT e.id,e.tanggal_ujian,e.jam_mulai,e.jam_selesai,e.judul_ujian,
                    s.nama_mapel,c.nama_kelas,t.nama_lengkap AS guru,
                    p.nama_periode,e.jenis_ujian,e.durasi_menit,e.status
             FROM exams e
             JOIN subjects s ON s.id=e.subject_id
             JOIN classes c ON c.id=e.class_id
             JOIN teachers t ON t.id=e.teacher_id
             JOIN exam_periods p ON p.id=e.period_id
             ORDER BY e.tanggal_ujian DESC,e.jam_mulai DESC,e.id DESC");

layout_start('Jadwal Ujian','admin');
flash();
?>

<div class="d-flex justify-content-between mb-3">
    <div>
        <h2 class="mb-1">Jadwal Ujian</h2>
        <div class="text-muted">Buat dan kelola jadwal ujian berdasarkan periode, mata pelajaran, kelas, dan guru.</div>
    </div>
    <div>
        <a class="btn btn-success mr-1" href="<?=url('admin/jadwal/tambah.php')?>"><i class="fas fa-plus"></i> Tambah Jadwal</a>
        <a class="btn btn-secondary" target="_blank" href="<?=url('admin/cetak.php?type=jadwal')?>"><i class="fas fa-print"></i> Cetak</a>
    </div>
</div>

<div class="card shadow">
    <div class="card-body table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>#</th><th>Tanggal</th><th>Mulai</th><th>Selesai</th>
                    <th>Ujian</th><th>Mapel</th><th>Kelas</th><th>Guru</th>
                    <th>Periode</th><th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="11" class="text-center text-muted">Belum ada jadwal ujian.</td></tr>
            <?php else: $i=1; foreach($rows as $r): ?>
                <tr>
                    <td><?=$i++?></td>
                    <td><?=e($r['tanggal_ujian'])?></td>
                    <td><?=e(substr($r['jam_mulai'],0,5))?></td>
                    <td><?=e(substr($r['jam_selesai'],0,5))?></td>
                    <td><?=e($r['judul_ujian'])?></td>
                    <td><?=e($r['nama_mapel'])?></td>
                    <td><?=e($r['nama_kelas'])?></td>
                    <td><?=e($r['guru'])?></td>
                    <td><?=e($r['nama_periode'])?></td>
                    <td><span class="badge badge-<?= $r['status']==='aktif'?'success':($r['status']==='dibatalkan'?'danger':'secondary') ?>"><?=e($r['status'])?></span></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-primary" href="<?=url('admin/jadwal/edit.php?id='.$r['id'])?>"><i class="fas fa-edit"></i></a>
                        <a class="btn btn-sm btn-danger" onclick="return confirm('Hapus jadwal ujian ini?')" href="<?=url('admin/jadwal/hapus.php?id='.$r['id'])?>"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php layout_end(); ?>
