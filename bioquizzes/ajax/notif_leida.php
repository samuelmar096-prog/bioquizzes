<?php
session_start();
include('../config/database.php');
if(isset($_SESSION['usuario']) && isset($_GET['id'])){
    $id  = (int)$_GET['id'];
    $uid = (int)$_SESSION['usuario']['id'];
    $conn->query("UPDATE notificaciones SET leida=1 WHERE id=$id AND usuario_id=$uid");
}
echo 'ok';
