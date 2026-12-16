<?php
require_once __DIR__.'/../../includes/app.php';
require_role('admin');
$id=(int)($_GET['id']??0);
if($id) q("DELETE FROM exams WHERE id=?",'i',$id);
$_SESSION['flash']='Jadwal ujian berhasil dihapus.';
go('admin/jadwal/index.php');
