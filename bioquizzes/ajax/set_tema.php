<?php
session_start(); include('../config/database.php');
if(!isset($_SESSION['usuario'])){header('Location: ../login.php');exit();}
$tema = ($_GET['tema']==='light') ? 'light' : 'dark';
$uid  = (int)$_SESSION['usuario']['id'];
$conn->query("UPDATE usuarios SET tema='$tema' WHERE id=$uid");
$_SESSION['usuario']['tema'] = $tema;
// Redirect back
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : (
    $_SESSION['usuario']['rol']==='admin' ? '../admin/dashboard.php' : '../estudiante/dashboard.php'
);
// Sanitize redirect – only allow relative paths
if(strpos($redirect,'//') !== false || strpos($redirect,'http') === 0) {
    $redirect = $_SESSION['usuario']['rol']==='admin' ? '../admin/dashboard.php' : '../estudiante/dashboard.php';
}
?><!DOCTYPE html><html><head>
<script>
localStorage.setItem('bq_tema','<?=$tema?>');
document.location.href='<?=htmlspecialchars($redirect)?>';
</script></head><body></body></html>
