<?php
session_start(); include('config/database.php'); include('includes/helpers.php');
if($_SERVER['REQUEST_METHOD']==='POST'){
  $email=$conn->real_escape_string(trim($_POST['email']??''));
  $pass=$_POST['password']??'';
  $user=$conn->query("SELECT * FROM usuarios WHERE email='$email'")->fetch_assoc();
  if($user&&password_verify($pass,$user['password'])){
    $_SESSION['usuario']=$user;
    log_actividad($conn,$user['id'],'login',$_SERVER['HTTP_USER_AGENT']??'');
    header('Location: '.$user['rol'].'/dashboard.php');
  } else {
    session_destroy(); header('Location: login.php?err=1');
  }
} else header('Location: login.php');
exit();