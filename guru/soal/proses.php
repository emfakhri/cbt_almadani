<?php
require_once __DIR__.'/../lib.php';
$mode=$_POST['mode']??'tambah';
if($mode==='bulk'){
    $teacher=guru_id(); $subject=(int)($_POST['subject_id']??0); $class=(int)($_POST['class_id']??0);
    $types=['pilihan_ganda','pilihan_ganda_kompleks','menjodohkan','benar_salah','isian'];
    $texts=$_POST['question_text']??[]; $questionTypes=$_POST['type']??[]; $scores=$_POST['score']??[]; $statuses=$_POST['status']??[]; $explanations=$_POST['explanation']??[];
    if(!$subject||!$class||!is_array($texts)||!is_array($questionTypes)||count($texts)<1)die('Data soal banyak tidak lengkap atau tidak valid.');
    $count=count($texts);
    if($count>50)die('Maksimal 50 soal sekali simpan.');
    if(count($questionTypes)!==$count||count($scores)!==$count||count($statuses)!==$count||count($explanations)!==$count)die('Data setiap nomor soal tidak lengkap.');
    if(!one("SELECT ts.id FROM teacher_subjects ts WHERE ts.teacher_id=? AND ts.subject_id=? AND ts.academic_year=?",'iis',$teacher,$subject,guru_active_academic_year()))die('Mata pelajaran bukan tugas Anda.');
    if(!one("SELECT tc.id FROM teacher_classes tc WHERE tc.teacher_id=? AND tc.class_id=? AND tc.academic_year=?",'iis',$teacher,$class,guru_active_academic_year()))die('Kelas bukan kelas Anda.');
    global $conn;
    $conn->begin_transaction();
    try{
        foreach($texts as $i=>$rawText){
            $text=trim((string)$rawText); $type=(string)($questionTypes[$i]??''); $score=(float)($scores[$i]??0); $status=$statuses[$i]??'aktif'; $explanation=trim((string)($explanations[$i]??''));
            if($text===''||!in_array($type,$types,true)||$score<0||!in_array($status,['aktif','draft','nonaktif'],true))throw new Exception('Soal nomor '.($i+1).' belum lengkap atau tidak valid.');
            q("INSERT INTO questions(teacher_id,subject_id,class_id,type,question_text,score,explanation,status) VALUES(?,?,?,?,?,?,?,?)",'iiissdss',$teacher,$subject,$class,$type,$text,$score,$explanation,$status);
            $qid=$conn->insert_id; $opts=[];
            if($type==='pilihan_ganda'||$type==='pilihan_ganda_kompleks'){
                $arr=$_POST['option_text'][$i]??[]; $correct=array_map('strval',$_POST['correct'][$i]??[]);
                foreach(array_values($arr) as $j=>$t){$t=trim((string)$t);if($t==='')throw new Exception('Pilihan jawaban nomor '.($i+1).' belum lengkap.');$opts[]=['code'=>chr(65+$j),'text'=>$t,'match'=>null,'correct'=>in_array((string)$j,$correct,true)?1:0];}
                if(count($opts)!==4)throw new Exception('Soal nomor '.($i+1).' harus memiliki 4 pilihan jawaban.');
                $correctCount=count(array_filter($opts,fn($o)=>(int)$o['correct']===1));
                if($correctCount<1)throw new Exception('Soal nomor '.($i+1).' harus memiliki minimal satu jawaban benar.');
                if($type==='pilihan_ganda'&&$correctCount!==1)throw new Exception('Soal nomor '.($i+1).' hanya boleh memiliki satu jawaban benar.');
            }elseif($type==='benar_salah'){
                $cs=(string)($_POST['correct_single'][$i]??'');if(!in_array($cs,['0','1'],true))throw new Exception('Jawaban Benar/Salah nomor '.($i+1).' belum dipilih.');
                foreach(['Benar','Salah'] as $j=>$t)$opts[]=['code'=>$j===0?'B':'S','text'=>$t,'match'=>null,'correct'=>$cs===(string)$j?1:0];
            }elseif($type==='menjodohkan'){
                $left=$_POST['match_left'][$i]??[];$right=$_POST['match_right'][$i]??[];
                foreach(array_values($left) as $j=>$l){$r=trim((string)($right[$j]??''));$l=trim((string)$l);if($l===''&&$r==='')continue;if($l===''||$r==='')throw new Exception('Pasangan nomor '.($i+1).' belum lengkap.');$opts[]=['code'=>chr(65+$j),'text'=>$l,'match'=>$r,'correct'=>1];}
                if(!$opts)throw new Exception('Pasangan nomor '.($i+1).' belum diisi.');
            }else{
                foreach(explode('|',(string)($_POST['answer_keys'][$i]??'')) as $j=>$key){$key=trim($key);if($key!=='')$opts[]=['code'=>'K'.($j+1),'text'=>$key,'match'=>null,'correct'=>1];}
                if(!$opts)throw new Exception('Kunci jawaban nomor '.($i+1).' belum diisi.');
            }
            foreach($opts as $j=>$o)q("INSERT INTO question_options(question_id,option_code,option_text,match_key,is_correct,sort_order) VALUES(?,?,?,?,?,?)",'isssii',$qid,$o['code'],$o['text'],$o['match'],$o['correct'],$j);
        }
        $conn->commit(); $_SESSION['flash']=$count.' soal berhasil dibuat sekaligus.'; go('guru/soal/index.php');
    }catch(Throwable $ex){$conn->rollback();die('Gagal menyimpan soal: '.e($ex->getMessage()));}
}
$id=(int)($_POST['id']??0);$next_action=$_POST['next_action']??'save';$teacher=guru_id();$subject=(int)($_POST['subject_id']??0);$class=(int)($_POST['class_id']??0);$type=$_POST['type']??'';$text=trim($_POST['question_text']??'');$score=(float)($_POST['score']??0);$status=$_POST['status']??'aktif';$explanation=trim($_POST['explanation']??'');
$types=['pilihan_ganda','pilihan_ganda_kompleks','menjodohkan','benar_salah','isian'];
if(!$subject||!$class||!in_array($type,$types,true)||$text===''||$score<0)die('Data soal tidak lengkap atau tidak valid.');
if(!one("SELECT ts.id FROM teacher_subjects ts WHERE ts.teacher_id=? AND ts.subject_id=? AND ts.academic_year=?",'iis',$teacher,$subject,guru_active_academic_year()))die('Mata pelajaran bukan tugas Anda.');
if(!one("SELECT tc.id FROM teacher_classes tc WHERE tc.teacher_id=? AND tc.class_id=? AND tc.academic_year=?",'iis',$teacher,$class,guru_active_academic_year()))die('Kelas bukan kelas Anda.');
if($mode==='edit'){if(!$id||!guru_question($id))die('Soal tidak ditemukan.');q("UPDATE questions SET subject_id=?,class_id=?,type=?,question_text=?,score=?,explanation=?,status=? WHERE id=?",'iissdssi',$subject,$class,$type,$text,$score,$explanation,$status,$id);q('DELETE FROM question_options WHERE question_id=?','i',$id);}else{q("INSERT INTO questions(teacher_id,subject_id,class_id,type,question_text,score,explanation,status) VALUES(?,?,?,?,?,?,?,?)",'iiissdss',$teacher,$subject,$class,$type,$text,$score,$explanation,$status);$id=$conn->insert_id;}
$opts=[];$texts=$_POST['option_text']??[];$correct=array_map('strval',$_POST['correct']??[]);if($type==='pilihan_ganda'||$type==='pilihan_ganda_kompleks'){foreach(array_values($texts) as $i=>$t){$t=trim($t);if($t==='')continue;$opts[]=['code'=>chr(65+$i),'text'=>$t,'match'=>null,'correct'=>in_array((string)$i,$correct,true)?1:0];}}elseif($type==='benar_salah'){$cs=(string)($_POST['correct_single']??'');foreach(['Benar','Salah'] as $i=>$t)$opts[]=['code'=>$i===0?'B':'S','text'=>$t,'match'=>null,'correct'=>$cs===(string)$i?1:0];}elseif($type==='menjodohkan'){foreach(array_values($_POST['match_left']??[]) as $i=>$left){$right=trim($_POST['match_right'][$i]??'');$left=trim($left);if($left===''||$right==='')continue;$opts[]=['code'=>chr(65+$i),'text'=>$left,'match'=>$right,'correct'=>1];}}else{foreach(explode('|',$_POST['answer_keys']??'') as $i=>$key){$key=trim($key);if($key!=='')$opts[]=['code'=>'K'.($i+1),'text'=>$key,'match'=>null,'correct'=>1];}}
if(!$opts)die('Pilihan atau kunci jawaban belum diisi.');foreach($opts as $i=>$o)q("INSERT INTO question_options(question_id,option_code,option_text,match_key,is_correct,sort_order) VALUES(?,?,?,?,?,?)",'isssii',$id,$o['code'],$o['text'],$o['match'],$o['correct'],$i);
$_SESSION['flash']=$mode==='edit'?'Soal berhasil diperbarui.':'Soal berhasil dibuat.';
if($mode==='tambah' && $next_action==='next'){
    // Kembali ke form baru dengan mapel, kelas, dan tipe soal terakhir tetap terpilih.
    $next='guru/soal/tambah.php?subject_id='.$subject.'&class_id='.$class.'&type='.rawurlencode($type);
    go($next);
}
go('guru/soal/index.php');
