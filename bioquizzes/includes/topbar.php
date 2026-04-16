<?php
// includes/topbar.php
$_tb_u      = $_SESSION['usuario'];
$_tb_uid    = $_tb_u['id'];
$_tb_notifs = notificaciones_no_leidas($conn, $_tb_uid);
$_tb_tema   = $_tb_u['tema'] ?? 'dark';
$_tb_isAdmin = (strpos($_SERVER['PHP_SELF'], '/admin/') !== false);
// Ruta absoluta desde la raíz web para evitar problemas de rutas relativas
$_tb_avBase = '/bioquizzes/uploads/avatares/';
$_tb_av = !empty($_tb_u['avatar']) ? $_tb_avBase . $_tb_u['avatar'] : null;
$_tb_temaNext = $_tb_tema === 'dark' ? 'light' : 'dark';
$_tb_temaIcon = $_tb_tema === 'dark' ? 'fa-sun' : 'fa-moon';
$_tb_temaLabel= $_tb_tema === 'dark' ? 'Claro'  : 'Oscuro';
?>
<div class="topbar">
  <div style="display:flex;align-items:center;gap:12px">
    <button class="hamburger" onclick="openSidebar()"><i class="fa-solid fa-bars fa-sm"></i></button>
    <div>
      <div class="page-title"><?= $page_title ?></div>
      <?php if(!empty($page_subtitle)): ?>
      <div class="page-breadcrumb"><?= $page_subtitle ?></div>
      <?php endif; ?>
    </div>
  </div>
  <div style="display:flex;align-items:center;gap:8px">
    <!-- Notificaciones -->
    <div style="position:relative">
      <a href="#" class="notif-btn" id="notifBtn" onclick="toggleNotif(event)">
        <i class="fa-solid fa-bell fa-sm"></i>
        <?php if($_tb_notifs > 0): ?><span class="notif-dot"></span><?php endif; ?>
      </a>
      <div id="notifDrop" style="display:none;position:absolute;right:0;top:calc(100% + 8px);width:300px;background:var(--surface);border:1px solid var(--border-dim);border-radius:12px;box-shadow:var(--shadow);z-index:200;overflow:hidden">
        <div style="padding:.8rem 1rem;border-bottom:1px solid var(--border-dim);font-size:.72rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted)">Notificaciones</div>
        <?php
        $__nlist = $conn->query("SELECT * FROM notificaciones WHERE usuario_id=$_tb_uid ORDER BY fecha DESC LIMIT 8");
        if($__nlist->num_rows === 0): ?>
        <div style="padding:1.2rem;text-align:center;color:var(--text-muted);font-size:.85rem">Sin notificaciones</div>
        <?php else: while($__n = $__nlist->fetch_assoc()): ?>
        <a href="<?= htmlspecialchars($__n['url']??'#') ?>" onclick="marcarLeida(<?=$__n['id']?>)" style="display:flex;align-items:flex-start;gap:10px;padding:.75rem 1rem;border-bottom:1px solid var(--border-dim);text-decoration:none;color:var(--text);<?= $__n['leida'] ? 'opacity:.5' : '' ?>">
          <i class="fa-solid fa-circle-info fa-xs" style="color:var(--green);margin-top:3px;flex-shrink:0"></i>
          <div>
            <div style="font-size:.83rem"><?= htmlspecialchars($__n['mensaje']) ?></div>
            <div style="font-size:.7rem;color:var(--text-muted);margin-top:2px"><?= tiempo_relativo($__n['fecha']) ?></div>
          </div>
        </a>
        <?php endwhile; endif; ?>
      </div>
    </div>
    <!-- Tema toggle -->
    <a href="<?= (strpos($_SERVER['PHP_SELF'],'/admin/')!==false||strpos($_SERVER['PHP_SELF'],'/estudiante/')!==false)?'../ajax':'ajax' ?>/set_tema.php?tema=<?= $_tb_temaNext ?>&redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>" class="tema-toggle">
      <i class="fa-solid <?= $_tb_temaIcon ?> fa-sm"></i> <?= $_tb_temaLabel ?>
    </a>
    <!-- User badge -->
    <div class="user-badge">
      <div class="user-avatar">
        <?php if($_tb_av): ?><img src="<?= $_tb_av ?>" alt="av"><?php else: echo strtoupper(mb_substr($_tb_u['nombre'],0,1)); endif; ?>
      </div>
      <span class="user-name"><?= htmlspecialchars($_tb_u['nombre']) ?></span>
    </div>
  </div>
</div>
<script>
function openSidebar(){document.getElementById('sidebar').classList.add('open');document.getElementById('sidebarOverlay').classList.add('active');}
function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebarOverlay').classList.remove('active');}
function toggleNotif(e){e.preventDefault();var d=document.getElementById('notifDrop');d.style.display=d.style.display==='none'?'block':'none';}
document.addEventListener('click',function(e){if(!e.target.closest('#notifBtn')&&!e.target.closest('#notifDrop'))document.getElementById('notifDrop').style.display='none';});
function marcarLeida(id){var base=(location.pathname.indexOf('/admin/')>-1||location.pathname.indexOf('/estudiante/')>-1)?'../ajax':'ajax';fetch(base+'/notif_leida.php?id='+id);}
</script>
