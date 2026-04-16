<?php
$_se_u    = $_SESSION['usuario'];
$_se_uid  = $_se_u['id'];
$_se_msgs = mensajes_no_leidos($conn, $_se_uid);
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <a class="sidebar-logo" href="estudiante/dashboard.php">BIO<span>QUIZZES</span></a>
  <div class="sidebar-subtitle">UV Virtual</div>
  <div class="nav-section">Mi Espacio</div>
  <a href="estudiante/dashboard.php" class="nav-item"><i class="fa-solid fa-house"></i> Inicio</a>
  <a href="estudiante/mis_notas.php" class="nav-item"><i class="fa-solid fa-chart-bar"></i> Mis Notas</a>
  <a href="estudiante/ranking.php"   class="nav-item"><i class="fa-solid fa-trophy"></i> Ranking</a>
  <div class="nav-section">Comunicación</div>
  <a href="mensajes.php" class="nav-item active">
    <i class="fa-solid fa-envelope"></i> Mensajes
    <?php if($_se_msgs > 0): ?><span class="nav-badge"><?= $_se_msgs ?></span><?php endif; ?>
  </a>
  <div class="sidebar-footer">
    <a href="estudiante/perfil.php" class="nav-item"><i class="fa-solid fa-circle-user"></i> Mi Perfil</a>
    <a href="logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
  </div>
</aside>