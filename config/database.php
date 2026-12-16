<?php
$host='localhost';$user='root';$password='';$database='cbt_almadani'; mysqli_report(MYSQLI_REPORT_OFF); $conn=@new mysqli($host,$user,$password,$database); if($conn->connect_errno){die('Koneksi database gagal: '.htmlspecialchars($conn->connect_error).'. Pastikan MySQL aktif dan database sudah di-import.');} $conn->set_charset('utf8mb4');
