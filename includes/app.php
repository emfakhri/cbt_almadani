<?php
require_once __DIR__.'/../config/config.php';require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../config/session.php';
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');} function url($p=''){return BASE_URL.ltrim($p,'/');} function go($p){header('Location: '.url($p));exit;}
function q($sql,$types='',...$args){
    global $conn;
    $s=$conn->prepare($sql);
    if(!$s) die('SQL error: '.e($conn->error));
    if($types!==''){
        if(strlen($types)!==count($args)) die('Parameter error: jumlah parameter tidak sesuai.');
        $refs=[];
        foreach($args as $k=>&$v){$refs[$k]=&$v;}
        $bind_args=array_merge([$types],$refs);
        if(!call_user_func_array([$s,'bind_param'],$bind_args)) die('Parameter error: '.e($s->error));
    }
    if(!$s->execute()) die('Database error: '.e($s->error));
    return $s;
}
function one($sql,$types='',...$args){$s=q($sql,$types,...$args);$r=$s->get_result();return $r?$r->fetch_assoc():null;} function all($sql,$types='',...$args){$s=q($sql,$types,...$args);$r=$s->get_result();$a=[];if($r)while($x=$r->fetch_assoc())$a[]=$x;return $a;}
function require_role($r){require_once __DIR__.'/auth_check.php';checkRole($r);} function flash(){if(isset($_SESSION['flash'])){echo '<div class="alert alert-success">'.e($_SESSION['flash']).'</div>';unset($_SESSION['flash']);}}
function layout_start($title,$role){global $page_title;$page_title=$title;require __DIR__.'/header.php';require __DIR__.'/sidebar_'.$role.'.php';echo '<main class="content flex-grow-1 p-4">';require __DIR__.'/navbar.php';}function layout_end(){echo '</main>';require __DIR__.'/footer.php';}
function table_page($role,$title,$table,$columns,$add,$edit,$delete){
    require_role($role);
    $rows=all("SELECT * FROM `$table` ORDER BY id DESC");
    layout_start($title,$role);
    flash();
    $print_type = ['classes'=>'kelas','subjects'=>'mapel','exam_periods'=>'periode'][$table] ?? '';
    echo '<div class="d-flex justify-content-between mb-3"><h2>'.e($title).'</h2><div>';
    echo '<a class="btn btn-success mr-1" href="'.url($add).'">Tambah</a>';
    if($print_type) echo '<a class="btn btn-secondary" target="_blank" href="'.url('admin/cetak.php?type='.$print_type).'"><i class="fas fa-print"></i> Cetak</a>';
    echo '</div></div><div class="card shadow"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>#</th>';
    foreach($columns as $c=>$n)echo '<th>'.e($n).'</th>';
    echo '<th>Aksi</th></tr></thead><tbody>';
    $i=1;
    foreach($rows as $r){
        echo '<tr><td>'.$i++.'</td>';
        foreach($columns as $c=>$n)echo '<td>'.e($r[$c]??'').'</td>';
        echo '<td><a class="btn btn-sm btn-primary" href="'.url($edit.'?id='.$r['id']).'">Edit</a> <a class="btn btn-sm btn-danger" onclick="return confirm(\'Hapus data?\')" href="'.url($delete.'?id='.$r['id']).'">Hapus</a></td></tr>';
    }
    echo '</tbody></table></div></div>';
    layout_end();
}
function form_page($role,$title,$action,$fields,$values=[]){require_role($role);layout_start($title,$role);echo '<div class="card shadow"><div class="card-body"><h2>'.e($title).'</h2><form method="post" action="'.url($action).'">';foreach($fields as $name=>$f){$v=$values[$name]??'';$type=$f['type']??'text';echo '<div class="form-group"><label>'.e($f['label']??$name).'</label>';if($type==='select'){echo '<select class="form-control" name="'.e($name).'" required><option value="">- pilih -</option>';foreach($f['options'] as $k=>$label)echo '<option value="'.e($k).'" '.((string)$v===(string)$k?'selected':'').'>'.e($label).'</option>';echo '</select>';}elseif($type==='textarea')echo '<textarea class="form-control" name="'.e($name).'" rows="4">'.e($v).'</textarea>';else echo '<input class="form-control" type="'.e($type).'" name="'.e($name).'" value="'.e($v).'" '.(($f['required']??true)?'required':'').'>';echo '</div>';}echo '<button class="btn btn-success">Simpan</button> <a class="btn btn-secondary" href="javascript:history.back()">Batal</a></form></div></div>';layout_end();}
