<?php
// includes/sidebar_admin.php
$_sa_u    = $_SESSION['usuario'];
$_sa_uid  = $_sa_u['id'];
$_sa_msgs = mensajes_no_leidos($conn, $_sa_uid);
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <a class="sidebar-logo" href="dashboard.php">BIO<span>QUIZZES</span></a>
  <div class="sidebar-subtitle">Panel de Administración</div>

  <div class="nav-section">Principal</div>
  <a href="dashboard.php"     class="nav-item <?= ($page_active==='dashboard') ?'active':'' ?>"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
  <a href="log_actividad.php" class="nav-item <?= ($page_active==='log')       ?'active':'' ?>"><i class="fa-solid fa-clock-rotate-left"></i> Actividad</a>

  <div class="nav-section">Cuestionarios</div>
  <a href="crear_cuestionario.php" class="nav-item <?= ($page_active==='crear')      ?'active':'' ?>"><i class="fa-solid fa-plus-circle"></i> Nuevo Quiz</a>
  <a href="periodos.php"           class="nav-item <?= ($page_active==='periodos')   ?'active':'' ?>"><i class="fa-solid fa-folder-open"></i> Períodos</a>
  <a href="calificar_abiertas.php" class="nav-item <?= ($page_active==='calificar')  ?'active':'' ?>"><i class="fa-solid fa-pen-to-square"></i> Calificar Abiertas</a>

  <div class="nav-section">Usuarios</div>
  <a href="ver_estudiantes.php" class="nav-item <?= ($page_active==='estudiantes')  ?'active':'' ?>"><i class="fa-solid fa-user-graduate"></i> Estudiantes</a>
  <a href="grupos.php"          class="nav-item <?= ($page_active==='grupos')       ?'active':'' ?>"><i class="fa-solid fa-layer-group"></i> Grupos</a>
  <a href="invitaciones.php"    class="nav-item <?= ($page_active==='invitaciones') ?'active':'' ?>"><i class="fa-solid fa-ticket"></i> Invitaciones</a>

  <div class="nav-section">Reportes</div>
  <a href="ver_resultados.php" class="nav-item <?= ($page_active==='resultados') ?'active':'' ?>"><i class="fa-solid fa-square-poll-vertical"></i> Resultados</a>
  <a href="../mensajes.php"    class="nav-item <?= ($page_active==='mensajes')   ?'active':'' ?>">
    <i class="fa-solid fa-envelope"></i> Mensajes
    <?php if($_sa_msgs > 0): ?><span class="nav-badge"><?= $_sa_msgs ?></span><?php endif; ?>
  </a>

  <div class="sidebar-footer">
    <?php $_sa_av = !empty($_sa_u['avatar']) ? '/bioquizzes/uploads/avatares/'.$_sa_u['avatar'] : null; ?>
    <a href="perfil.php" class="nav-item <?= ($page_active==='perfil') ?'active':'' ?>" style="display:flex;align-items:center;gap:10px;padding:.55rem .8rem">
      <div style="width:34px;height:34px;border-radius:50%;background:var(--green-dim);border:2px solid var(--green);display:flex;align-items:center;justify-content:center;font-family:'Rajdhani',sans-serif;font-size:1rem;font-weight:700;color:var(--green);overflow:hidden;flex-shrink:0">
        <?php if($_sa_av): ?><img src="<?= htmlspecialchars($_sa_av) ?>" style="width:100%;height:100%;object-fit:cover" alt="avatar"><?php else: echo strtoupper(mb_substr($_sa_u['nombre'],0,1)); endif; ?>
      </div>
      <div style="overflow:hidden;min-width:0">
        <div style="font-size:.8rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--text)"><?= htmlspecialchars($_sa_u['nombre']) ?></div>
        <div style="font-size:.65rem;color:var(--green);text-transform:uppercase;letter-spacing:1px">Admin · Mi Perfil</div>
      </div>
    </a>
    <a href="../logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
  </div>
</aside>
