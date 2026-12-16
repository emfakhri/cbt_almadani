<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');

$periods = all("SELECT id,nama_periode,tahun_pelajaran FROM exam_periods ORDER BY tanggal_mulai DESC,id DESC");
$subjects = all("SELECT id,kode_mapel,nama_mapel FROM subjects WHERE status='aktif' ORDER BY nama_mapel");
$classes = all("SELECT id,nama_kelas,tingkat FROM classes WHERE status='aktif' ORDER BY tingkat,nama_kelas");
$teachers = all("SELECT id,nama_lengkap FROM teachers ORDER BY nama_lengkap");

layout_start('Tambah Jadwal Ujian','admin');
flash();
?>
<div class="d-flex justify-content-between mb-3">
    <h2>Tambah Jadwal Ujian</h2>
    <a class="btn btn-secondary" href="<?=url('admin/jadwal/index.php')?>">Kembali</a>
</div>

<div class="card shadow">
<div class="card-body">
<form method="post" action="<?=url('admin/jadwal/proses.php')?>">
    <div class="row">
        <div class="col-md-6 form-group">
            <label>Periode Ujian *</label>
            <select class="form-control" name="period_id" required>
                <option value="">- pilih periode -</option>
                <?php foreach($periods as $p): ?><option value="<?=$p['id']?>"><?=e($p['nama_periode'].' - '.$p['tahun_pelajaran'])?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6 form-group">
            <label>Judul Ujian *</label>
            <input class="form-control" name="judul_ujian" required placeholder="Contoh: Penilaian Akhir Semester Matematika">
        </div>
        <div class="col-md-4 form-group">
            <label>Mata Pelajaran *</label>
            <select class="form-control" name="subject_id" required>
                <option value="">- pilih mata pelajaran -</option>
                <?php foreach($subjects as $s): ?><option value="<?=$s['id']?>"><?=e($s['kode_mapel'].' - '.$s['nama_mapel'])?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 form-group">
            <label>Kelas *</label>
            <select class="form-control" name="class_id" required>
                <option value="">- pilih kelas -</option>
                <?php foreach($classes as $c): ?><option value="<?=$c['id']?>"><?=e($c['tingkat'].' - '.$c['nama_kelas'])?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 form-group">
            <label>Guru *</label>
            <select class="form-control" name="teacher_id" required>
                <option value="">- pilih guru -</option>
                <?php foreach($teachers as $t): ?><option value="<?=$t['id']?>"><?=e($t['nama_lengkap'])?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4 form-group">
            <label>Jenis Ujian *</label>
            <select class="form-control" name="jenis_ujian" required>
                <option value="reguler">Reguler</option>
                <option value="remedial">Remedial</option>
                <option value="susulan">Susulan</option>
            </select>
        </div>
        <div class="col-md-4 form-group">
            <label>Tanggal Ujian *</label>
            <input class="form-control" type="date" name="tanggal_ujian" required>
        </div>
        <div class="col-md-2 form-group">
            <label>Jam Mulai *</label>
            <input class="form-control" type="time" name="jam_mulai" required>
        </div>
        <div class="col-md-2 form-group">
            <label>Jam Selesai *</label>
            <input class="form-control" type="time" name="jam_selesai" required>
        </div>
        <div class="col-md-3 form-group">
            <label>Durasi (menit) *</label>
            <input class="form-control" type="number" min="1" name="durasi_menit" value="60" required>
        </div>
        <div class="col-md-3 form-group">
            <label>Jumlah Soal</label>
            <input class="form-control" type="number" min="0" name="jumlah_soal" value="0">
        </div>
        <div class="col-md-3 form-group">
            <label>Nilai Minimal</label>
            <input class="form-control" type="number" min="0" max="100" step="0.01" name="nilai_minimal" value="75">
        </div>
        <div class="col-md-3 form-group">
            <label>Status *</label>
            <select class="form-control" name="status" required>
                <option value="draft">Draft</option><option value="aktif">Aktif</option><option value="selesai">Selesai</option><option value="dibatalkan">Dibatalkan</option>
            </select>
        </div>
        <div class="col-md-3 form-group">
            <label>Acak Soal</label>
            <select class="form-control" name="acak_soal"><option value="1">Ya</option><option value="0">Tidak</option></select>
        </div>
        <div class="col-md-3 form-group">
            <label>Acak Jawaban</label>
            <select class="form-control" name="acak_jawaban"><option value="1">Ya</option><option value="0">Tidak</option></select>
        </div>
        <div class="col-md-6 form-group">
            <label>Keterangan</label>
            <textarea class="form-control" name="keterangan" rows="3"></textarea>
        </div>
    </div>
    <div class="alert alert-info">Saat jadwal disimpan, siswa aktif yang berada di kelas tersebut pada tahun pelajaran periode otomatis dimasukkan sebagai peserta ujian.</div>
    <button class="btn btn-success"><i class="fas fa-save"></i> Simpan Jadwal</button>
    <a class="btn btn-secondary" href="<?=url('admin/jadwal/index.php')?>">Batal</a>
</form>
</div>
</div>
<?php layout_end(); ?>
