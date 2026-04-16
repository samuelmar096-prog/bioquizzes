<?php
include("config/database.php");

$nombre=$_POST['nombre'];
$email=$_POST['email'];
$password=password_hash($_POST['password'],PASSWORD_DEFAULT);
$rol=$_POST['rol'];

$conn->query("INSERT INTO usuarios(nombre,email,password,rol)
VALUES('$nombre','$email','$password','$rol')");

header("Location: login.php");
?>
