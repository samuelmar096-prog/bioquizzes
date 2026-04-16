<?php
// ajax/subir_avatar.php — sube el avatar y devuelve JSON
session_start();
include('../config/database.php');
include('../includes/helpers.php');

header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['ok' => false, 'err' => 'No autorizado']);
    exit();
}

$uid = (int)$_SESSION['usuario']['id'];

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== 0) {
    $phpErr = $_FILES['avatar']['error'] ?? -1;
    echo json_encode(['ok' => false, 'err' => "Error al recibir el archivo (código $phpErr)"]);
    exit();
}

$ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
    echo json_encode(['ok' => false, 'err' => 'Formato no permitido. Usa JPG, PNG o WEBP.']);
    exit();
}

// Verificar que sea imagen real
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
finfo_close($finfo);
if (!in_array($mime, ['image/jpeg','image/png','image/gif','image/webp'])) {
    echo json_encode(['ok' => false, 'err' => 'El archivo no es una imagen válida.']);
    exit();
}

// Carpeta destino usando ruta física absoluta
$dir = __DIR__ . '/../uploads/avatares/';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

// Borrar avatar anterior si existe
$old = $conn->query("SELECT avatar FROM usuarios WHERE id=$uid")->fetch_assoc();
if (!empty($old['avatar'])) {
    $oldFile = $dir . $old['avatar'];
    if (file_exists($oldFile)) @unlink($oldFile);
}

$fn = $uid . '_' . time() . '.' . $ext;
$dest = $dir . $fn;

if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
    echo json_encode(['ok' => false, 'err' => 'No se pudo guardar el archivo. Verifica permisos de la carpeta uploads/avatares/']);
    exit();
}

// Guardar en BD y sesión
$conn->query("UPDATE usuarios SET avatar='$fn' WHERE id=$uid");
$_SESSION['usuario']['avatar'] = $fn;
$_SESSION['usuario'] = $conn->query("SELECT * FROM usuarios WHERE id=$uid")->fetch_assoc();

$url = '/bioquizzes/uploads/avatares/' . $fn;
echo json_encode(['ok' => true, 'url' => $url, 'msg' => 'Avatar actualizado correctamente']);
