<?php
// ── helpers.php ── funciones compartidas ──────────────────────

function log_actividad($conn, $usuario_id, $accion, $detalle = '') {
    $uid = (int)$usuario_id;
    $a   = $conn->real_escape_string($accion);
    $d   = $conn->real_escape_string($detalle);
    $ip  = $conn->real_escape_string($_SERVER['REMOTE_ADDR'] ?? '');
    $conn->query("INSERT INTO log_actividad (usuario_id, accion, detalle, ip) VALUES ($uid,'$a','$d','$ip')");
}

function crear_notificacion($conn, $usuario_id, $tipo, $mensaje, $url = '') {
    $uid = (int)$usuario_id;
    $t   = $conn->real_escape_string($tipo);
    $m   = $conn->real_escape_string($mensaje);
    $u   = $conn->real_escape_string($url);
    $conn->query("INSERT INTO notificaciones (usuario_id, tipo, mensaje, url) VALUES ($uid,'$t','$m','$u')");
}

function notificaciones_no_leidas($conn, $uid) {
    return (int)$conn->query("SELECT COUNT(*) c FROM notificaciones WHERE usuario_id=$uid AND leida=0")->fetch_assoc()['c'];
}

function mensajes_no_leidos($conn, $uid) {
    return (int)$conn->query("SELECT COUNT(*) c FROM mensajes WHERE destinatario_id=$uid AND leido=0")->fetch_assoc()['c'];
}

function nota_color($nota) {
    if ($nota >= 3.5) return ['bg' => 'rgba(118,185,0,.15)', 'border' => 'rgba(118,185,0,.4)', 'color' => '#76b900', 'label' => 'nota-alta'];
    if ($nota >= 2.5) return ['bg' => 'rgba(240,165,0,.12)', 'border' => 'rgba(240,165,0,.35)', 'color' => '#f0a500', 'label' => 'nota-media'];
    return ['bg' => 'rgba(224,82,82,.12)', 'border' => 'rgba(224,82,82,.35)', 'color' => '#e05252', 'label' => 'nota-baja'];
}

function tema_usuario($conn, $uid) {
    $r = $conn->query("SELECT tema FROM usuarios WHERE id=$uid")->fetch_assoc();
    return $r['tema'] ?? 'dark';
}

function avatar_url($usuario) {
    if (!empty($usuario['avatar'])) return '/bioquizzes/uploads/avatares/' . $usuario['avatar'];
    return null;
}

function avatar_inicial($nombre) {
    return strtoupper(mb_substr($nombre, 0, 1));
}

function tiempo_relativo($fecha) {
    $diff = time() - strtotime($fecha);
    if ($diff < 60)     return 'hace un momento';
    if ($diff < 3600)   return 'hace ' . round($diff/60) . ' min';
    if ($diff < 86400)  return 'hace ' . round($diff/3600) . ' h';
    return date('d M Y', strtotime($fecha));
}

function cuestionario_disponible($quiz) {
    $now = date('Y-m-d H:i:s');
    if (!empty($quiz['fecha_apertura']) && $now < $quiz['fecha_apertura']) return 'pendiente';
    if (!empty($quiz['fecha_cierre'])   && $now > $quiz['fecha_cierre'])   return 'cerrado';
    return 'abierto';
}

function intentos_restantes($conn, $cuestionario_id, $estudiante_id) {
    $q = $conn->query("SELECT intentos_max FROM cuestionarios WHERE id=$cuestionario_id")->fetch_assoc();
    $max = (int)$q['intentos_max'];
    if ($max === 0) return 999; // ilimitado
    $usados = (int)$conn->query("SELECT COUNT(*) c FROM intentos WHERE cuestionario_id=$cuestionario_id AND estudiante_id=$estudiante_id AND es_practica=0")->fetch_assoc()['c'];
    return max(0, $max - $usados);
}
?>
