<?php
$_sa_u    = $_SESSION['usuario'];
$_sa_uid  = $_sa_u['id'];
$_sa_msgs = mensajes_no_leidos($conn, $_sa_uid);
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <a class="sidebar-logo" href="admin/dashboard.php">BIO<span>QUIZZES</span></a>
  <div class="sidebar-subtitle">Panel de Administración</div>
  <div class="nav-section">Principal</div>
  <a href="admin/dashboard.php"     class="nav-item"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
  <a href="admin/log_actividad.php" class="nav-item"><i class="fa-solid fa-clock-rotate-left"></i> Actividad</a>
  <div class="nav-section">Cuestionarios</div>
  <a href="admin/crear_cuestionario.php" class="nav-item"><i class="fa-solid fa-plus-circle"></i> Nuevo Quiz</a>
  <a href="admin/periodos.php"           class="nav-item"><i class="fa-solid fa-folder-open"></i> Períodos</a>
  <a href="admin/calificar_abiertas.php" class="nav-item"><i class="fa-solid fa-pen-to-square"></i> Calificar Abiertas</a>
  <div class="nav-section">Usuarios</div>
  <a href="admin/ver_estudiantes.php" class="nav-item"><i class="fa-solid fa-user-graduate"></i> Estudiantes</a>
  <a href="admin/grupos.php"          class="nav-item"><i class="fa-solid fa-layer-group"></i> Grupos</a>
  <a href="admin/invitaciones.php"    class="nav-item"><i class="fa-solid fa-ticket"></i> Invitaciones</a>
  <div class="nav-section">Reportes</div>
  <a href="admin/ver_resultados.php" class="nav-item"><i class="fa-solid fa-square-poll-vertical"></i> Resultados</a>
  <a href="mensajes.php" class="nav-item active">
    <i class="fa-solid fa-envelope"></i> Mensajes
    <?php if($_sa_msgs > 0): ?><span class="nav-badge"><?= $_sa_msgs ?></span><?php endif; ?>
  </a>
  <div class="sidebar-footer">
    <a href="admin/perfil.php" class="nav-item"><i class="fa-solid fa-circle-user"></i> Mi Perfil</a>
    <a href="logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
  </div>
</aside>
