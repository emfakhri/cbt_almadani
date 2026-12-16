<?php
require_once __DIR__.'/../lib.php';
$id=(int)($_GET['id']??0);
go('guru/soal/tambah.php?id='.$id);
