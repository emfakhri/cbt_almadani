<?php
require_once __DIR__.'/../includes/app.php';
require_once __DIR__.'/../includes/grading.php';
require_role('siswa');
$examId=(int)($_GET['id']??$_POST['exam_id']??0);
$student=one('SELECT id,nama_lengkap FROM students WHERE user_id=?','i',(int)$_SESSION['user_id']);
$exam=one("SELECT e.*,s.nama_mapel,c.nama_kelas FROM exams e JOIN subjects s ON s.id=e.subject_id JOIN classes c ON c.id=e.class_id WHERE e.id=?",'i',$examId);
if(!$student||!$exam)go('siswa/dashboard.php');
$studentId=(int)$student['id'];
$part=one('SELECT * FROM exam_participants WHERE exam_id=? AND student_id=?','ii',$examId,$studentId);
if(!$part)go('siswa/dashboard.php');
if($part['status']==='selesai')go('siswa/selesai.php?id='.$examId);
$nowTs=time();$startTs=strtotime($exam['tanggal_ujian'].' '.$exam['jam_mulai']);$endTs=strtotime($exam['tanggal_ujian'].' '.$exam['jam_selesai']);
if($_SERVER['REQUEST_METHOD']!=='POST' && $exam['status']!=='aktif')die('Ujian belum aktif.');
if($_SERVER['REQUEST_METHOD']!=='POST' && ($nowTs<$startTs||$nowTs>$endTs))die('Ujian belum atau sudah melewati waktu pelaksanaan.');
if(!$part['started_at']){q("UPDATE exam_participants SET started_at=NOW(),status='sedang',ip_address=?,user_agent=? WHERE id=?",'ssi',$_SERVER['REMOTE_ADDR']??'',$_SERVER['HTTP_USER_AGENT']??'',(int)$part['id']);$part=one('SELECT * FROM exam_participants WHERE id=?','i',(int)$part['id']);}
$qs=all("SELECT q.*,COALESCE(eq.score_override,q.score) effective_score FROM exam_questions eq JOIN questions q ON q.id=eq.question_id WHERE eq.exam_id=? ORDER BY eq.sort_order,eq.id",'i',$examId);
if($_SERVER['REQUEST_METHOD']==='POST'){
    foreach($qs as $qst){$qid=(int)$qst['id'];$type=$qst['type'];$raw=$_POST['q'][$qid]??null;$answerText='';$data=null;
        if($type==='pilihan_ganda'||$type==='benar_salah'){$answerText=is_string($raw)?trim($raw):'';}
        elseif($type==='pilihan_ganda_kompleks'){$arr=is_array($raw)?array_values(array_unique(array_map('strval',$raw))):[];$answerText=implode(',',$arr);$data=json_encode($arr,JSON_UNESCAPED_UNICODE);}
        elseif($type==='menjodohkan'){$arr=is_array($raw)?$raw:[];$clean=[];foreach($arr as $k=>$v)$clean[(string)$k]=trim((string)$v);$answerText=json_encode($clean,JSON_UNESCAPED_UNICODE);$data=$answerText;}
        else{$answerText=is_string($raw)?trim($raw):'';}
        q("INSERT INTO student_answers(exam_id,student_id,question_id,answer_text,answer_data,answered_at) VALUES(?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE answer_text=VALUES(answer_text),answer_data=VALUES(answer_data),answered_at=NOW()",'iiiss',$examId,$studentId,$qid,$answerText,$data);
    }
    q("UPDATE exam_participants SET finished_at=NOW(),status='selesai' WHERE id=?",'i',(int)$part['id']);
    calculate_exam_grade($examId,$studentId);
    $_SESSION['flash']='Jawaban berhasil dikirim dan akan dikoreksi otomatis.';go('siswa/selesai.php?id='.$examId);
}
$answers=[];foreach(all('SELECT question_id,answer_text,answer_data FROM student_answers WHERE exam_id=? AND student_id=?','ii',$examId,$studentId) as $a)$answers[(int)$a['question_id']]=$a;
$deadline=min($endTs,strtotime($part['started_at'])+((int)$exam['durasi_menit']*60));
layout_start('Kerjakan Ujian','siswa');
?>
<style>.question-card{border:0;border-radius:12px}.match-select{min-width:220px}</style>
<div class="d-flex justify-content-between align-items-center mb-3"><div><h2><?=e($exam['judul_ujian'])?></h2><div class="text-muted"><?=e($exam['nama_mapel'].' • '.$exam['nama_kelas'].' • '.ucfirst($exam['jenis_ujian']))?></div></div><div class="badge badge-danger p-2" id="timer">Waktu...</div></div>
<form method="post" id="examForm"><input type="hidden" name="exam_id" value="<?=$examId?>">
<?php foreach($qs as $i=>$qst): $qid=(int)$qst['id'];$a=$answers[$qid]??[];$type=$qst['type'];$opts=all('SELECT * FROM question_options WHERE question_id=? ORDER BY sort_order,id','i',$qid); ?><div class="card shadow-sm question-card mb-3"><div class="card-body"><div class="font-weight-bold mb-3"><?=$i+1?>. <?=nl2br(e($qst['question_text']))?> <span class="badge badge-light border float-right"><?=e($qst['effective_score'])?> poin</span></div>
<?php if($type==='pilihan_ganda'||$type==='benar_salah'): foreach($opts as $o): $checked=(($a['answer_text']??'')===$o['option_code']); ?><div class="form-check mb-2"><input class="form-check-input" type="radio" name="q[<?=$qid?>]" value="<?=e($o['option_code'])?>" <?=$checked?'checked':''?>><label class="form-check-label"><strong><?=e($o['option_code'])?>.</strong> <?=e($o['option_text'])?></label></div><?php endforeach;
elseif($type==='pilihan_ganda_kompleks'): $sel=json_decode((string)($a['answer_data']??''),true);if(!is_array($sel))$sel=[];foreach($opts as $o): ?><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="q[<?=$qid?>][]" value="<?=e($o['option_code'])?>" <?=in_array((string)$o['option_code'],$sel,true)?'checked':''?>><label class="form-check-label"><strong><?=e($o['option_code'])?>.</strong> <?=e($o['option_text'])?></label></div><?php endforeach;
elseif($type==='menjodohkan'): $sel=json_decode((string)($a['answer_data']??''),true);if(!is_array($sel))$sel=[];$choices=[];foreach($opts as $o)$choices[]=$o['match_key'];$choices=array_values(array_unique(array_filter($choices,'strlen')));foreach($opts as $o): ?><div class="row align-items-center mb-2"><div class="col-md-6"><?=e($o['option_code'])?>. <?=e($o['option_text'])?></div><div class="col-md-6"><select class="form-control match-select" name="q[<?=$qid?>][<?=e($o['option_code'])?>]"><option value="">- pilih pasangan -</option><?php foreach($choices as $c): ?><option value="<?=e($c)?>" <?=isset($sel[$o['option_code']])&&$sel[$o['option_code']] === $c?'selected':''?>><?=e($c)?></option><?php endforeach; ?></select></div></div><?php endforeach;
else: ?><input class="form-control" type="text" name="q[<?=$qid?>]" value="<?=e($a['answer_text']??'')?>" placeholder="Ketik jawaban Anda"><?php endif; ?></div></div><?php endforeach; ?>
<?php if(!$qs): ?><div class="alert alert-warning">Belum ada soal yang terhubung ke ujian.</div><?php else: ?><button class="btn btn-success btn-lg" type="submit" onclick="return confirm('Yakin semua jawaban sudah benar?')"><i class="fas fa-paper-plane mr-1"></i> Kirim Jawaban</button><?php endif; ?></form>
<script>let deadline=<?=((int)$deadline)?>*1000;function tick(){let left=Math.max(0,Math.floor((deadline-Date.now())/1000));let h=Math.floor(left/3600),m=Math.floor((left%3600)/60),s=left%60;document.getElementById('timer').textContent='Sisa '+String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');if(left<=0){document.getElementById('examForm').submit();}else setTimeout(tick,1000)}tick();</script>
<?php layout_end(); ?>
