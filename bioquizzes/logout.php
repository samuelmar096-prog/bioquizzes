<?php
session_start(); include('config/database.php'); include('includes/helpers.php');
if(isset($_SESSION['usuario'])){
  log_actividad($conn,$_SESSION['usuario']['id'],'logout','');
  session_destroy();
}
header('Location: login.php'); exit();