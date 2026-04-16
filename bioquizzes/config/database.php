<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "universidad";

$conn = new mysqli($host, $user, $pass, $db);
define('ANTHROPIC_API_KEY', 'sk-ant-...');
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>
