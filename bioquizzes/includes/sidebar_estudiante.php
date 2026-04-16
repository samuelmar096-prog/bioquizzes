<?php
// includes/sidebar_estudiante.php — solo el <aside>
$_se_u    = $_SESSION['usuario'];
$_se_uid  = $_se_u['id'];
$_se_msgs = mensajes_no_leidos($conn, $_se_uid);
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <a class="sidebar-logo" href="dashboard.php">BIO<span>QUIZZES</span></a>
  <div class="sidebar-subtitle">UV Virtual</div>

  <div class="nav-section">Mi Espacio</div>
  <a href="dashboard.php" class="nav-item <?= ($page_active==='dashboard') ?'active':'' ?>"><i class="fa-solid fa-house"></i> Inicio</a>
  <a href="mis_notas.php" class="nav-item <?= ($page_active==='notas')     ?'active':'' ?>"><i class="fa-solid fa-chart-bar"></i> Mis Notas</a>
  <a href="ranking.php"   class="nav-item <?= ($page_active==='ranking')   ?'active':'' ?>"><i class="fa-solid fa-trophy"></i> Ranking</a>

  <div class="nav-section">Comunicación</div>
  <a href="../mensajes.php" class="nav-item <?= ($page_active==='mensajes') ?'active':'' ?>">
    <i class="fa-solid fa-envelope"></i> Mensajes
    <?php if($_se_msgs > 0): ?><span class="nav-badge"><?= $_se_msgs ?></span><?php endif; ?>
  </a>

  <div class="sidebar-footer">
    <?php $_se_av = !empty($_se_u['avatar']) ? '/bioquizzes/uploads/avatares/'.$_se_u['avatar'] : null; ?>
    <a href="perfil.php" class="nav-item <?= ($page_active==='perfil') ?'active':'' ?>" style="display:flex;align-items:center;gap:10px;padding:.55rem .8rem">
      <div style="width:34px;height:34px;border-radius:50%;background:var(--green-dim);border:2px solid var(--green);display:flex;align-items:center;justify-content:center;font-family:'Rajdhani',sans-serif;font-size:1rem;font-weight:700;color:var(--green);overflow:hidden;flex-shrink:0">
        <?php if($_se_av): ?><img src="<?= htmlspecialchars($_se_av) ?>" style="width:100%;height:100%;object-fit:cover" alt="avatar"><?php else: echo strtoupper(mb_substr($_se_u['nombre'],0,1)); endif; ?>
      </div>
      <div style="overflow:hidden;min-width:0">
        <div style="font-size:.8rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--text)"><?= htmlspecialchars($_se_u['nombre']) ?></div>
        <div style="font-size:.65rem;color:var(--green);text-transform:uppercase;letter-spacing:1px">Estudiante · Mi Perfil</div>
      </div>
    </a>
    <a href="../logout.php" class="nav-item danger"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a>
  </div>
</aside>
