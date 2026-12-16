<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');
$id=(int)($_GET['id']??0);
$row=one("SELECT * FROM exams WHERE id=?",'i',$id);
if(!$row) die('Jadwal tidak ditemukan.');
$periods=all("SELECT id,nama_periode,tahun_pelajaran FROM exam_periods ORDER BY tanggal_mulai DESC,id DESC");
$subjects=all("SELECT id,kode_mapel,nama_mapel FROM subjects WHERE status='aktif' ORDER BY nama_mapel");
$classes=all("SELECT id,nama_kelas,tingkat FROM classes WHERE status='aktif' ORDER BY tingkat,nama_kelas");
$teachers=all("SELECT id,nama_lengkap FROM teachers ORDER BY nama_lengkap");
layout_start('Edit Jadwal Ujian','admin');
?>
<div class="d-flex justify-content-between mb-3"><h2>Edit Jadwal Ujian</h2><a class="btn btn-secondary" href="<?=url('admin/jadwal/index.php')?>">Kembali</a></div>
<div class="card shadow"><div class="card-body">
<form method="post" action="<?=url('admin/jadwal/proses.php?mode=edit&id='.$id)?>">
<div class="row">
<div class="col-md-6 form-group"><label>Periode Ujian *</label><select class="form-control" name="period_id" required><option value="">- pilih -</option><?php foreach($periods as $p): ?><option value="<?=$p['id']?>" <?=$row['period_id']==$p['id']?'selected':''?>><?=e($p['nama_periode'].' - '.$p['tahun_pelajaran'])?></option><?php endforeach;?></select></div>
<div class="col-md-6 form-group"><label>Judul Ujian *</label><input class="form-control" name="judul_ujian" value="<?=e($row['judul_ujian'])?>" required></div>
<div class="col-md-4 form-group"><label>Mata Pelajaran *</label><select class="form-control" name="subject_id" required><?php foreach($subjects as $s): ?><option value="<?=$s['id']?>" <?=$row['subject_id']==$s['id']?'selected':''?>><?=e($s['kode_mapel'].' - '.$s['nama_mapel'])?></option><?php endforeach;?></select></div>
<div class="col-md-4 form-group"><label>Kelas *</label><select class="form-control" name="class_id" required><?php foreach($classes as $c): ?><option value="<?=$c['id']?>" <?=$row['class_id']==$c['id']?'selected':''?>><?=e($c['tingkat'].' - '.$c['nama_kelas'])?></option><?php endforeach;?></select></div>
<div class="col-md-4 form-group"><label>Guru *</label><select class="form-control" name="teacher_id" required><?php foreach($teachers as $t): ?><option value="<?=$t['id']?>" <?=$row['teacher_id']==$t['id']?'selected':''?>><?=e($t['nama_lengkap'])?></option><?php endforeach;?></select></div>
<div class="col-md-4 form-group"><label>Jenis Ujian *</label><select class="form-control" name="jenis_ujian" required><?php foreach(['reguler'=>'Reguler','remedial'=>'Remedial','susulan'=>'Susulan'] as $k=>$v): ?><option value="<?=$k?>" <?=$row['jenis_ujian']===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select></div>
<div class="col-md-4 form-group"><label>Tanggal Ujian *</label><input class="form-control" type="date" name="tanggal_ujian" value="<?=e($row['tanggal_ujian'])?>" required></div>
<div class="col-md-2 form-group"><label>Jam Mulai *</label><input class="form-control" type="time" name="jam_mulai" value="<?=e(substr($row['jam_mulai'],0,5))?>" required></div>
<div class="col-md-2 form-group"><label>Jam Selesai *</label><input class="form-control" type="time" name="jam_selesai" value="<?=e(substr($row['jam_selesai'],0,5))?>" required></div>
<div class="col-md-3 form-group"><label>Durasi (menit) *</label><input class="form-control" type="number" min="1" name="durasi_menit" value="<?=e($row['durasi_menit'])?>" required></div>
<div class="col-md-3 form-group"><label>Jumlah Soal</label><input class="form-control" type="number" min="0" name="jumlah_soal" value="<?=e($row['jumlah_soal'])?>"></div>
<div class="col-md-3 form-group"><label>Nilai Minimal</label><input class="form-control" type="number" min="0" max="100" step="0.01" name="nilai_minimal" value="<?=e($row['nilai_minimal'])?>"></div>
<div class="col-md-3 form-group"><label>Status *</label><select class="form-control" name="status" required><?php foreach(['draft'=>'Draft','aktif'=>'Aktif','selesai'=>'Selesai','dibatalkan'=>'Dibatalkan'] as $k=>$v): ?><option value="<?=$k?>" <?=$row['status']===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select></div>
<div class="col-md-3 form-group"><label>Acak Soal</label><select class="form-control" name="acak_soal"><option value="1" <?=$row['acak_soal']?'selected':''?>>Ya</option><option value="0" <?=!$row['acak_soal']?'selected':''?>>Tidak</option></select></div>
<div class="col-md-3 form-group"><label>Acak Jawaban</label><select class="form-control" name="acak_jawaban"><option value="1" <?=$row['acak_jawaban']?'selected':''?>>Ya</option><option value="0" <?=!$row['acak_jawaban']?'selected':''?>>Tidak</option></select></div>
<div class="col-md-6 form-group"><label>Keterangan</label><textarea class="form-control" name="keterangan" rows="3"><?=e($row['keterangan']??'')?></textarea></div>
</div>
<button class="btn btn-success"><i class="fas fa-save"></i> Simpan Perubahan</button> <a class="btn btn-secondary" href="<?=url('admin/jadwal/index.php')?>">Batal</a>
</form></div></div>
<?php layout_end(); ?>
