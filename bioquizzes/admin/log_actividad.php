<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$logs=$conn->query("SELECT l.*,u.nombre,u.rol FROM log_actividad l JOIN usuarios u ON u.id=l.usuario_id ORDER BY l.fecha DESC LIMIT 200");
$page_active='log'; $page_title='<span>Actividad</span>'; $page_subtitle='Admin &rsaquo; Log de Actividad';
$icons=['crear_cuestionario'=>'fa-plus','editar_cuestionario'=>'fa-pen','eliminar_cuestionario'=>'fa-trash','duplicar_quiz'=>'fa-copy','exportar_csv'=>'fa-file-csv','crear_invitacion'=>'fa-ticket','login'=>'fa-right-to-bracket'];
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Actividad | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
<style>
/* ===== BIOLOGY THEME - PROFESSIONAL STYLES ===== */
/* Variables para tema claro */
:root {
    --bg-primary: #f5f7fa;
    --bg-card: #ffffff;
    --bg-input: #ffffff;
    --text-primary: #1a1a2e;
    --text-muted: #6c757d;
    --border: #e2e8f0;
    --bio-green: #2e7d32;
    --bio-green-dark: #1b5e20;
    --bio-green-light: #81c784;
    --bio-green-dim: rgba(46, 125, 50, 0.1);
    --bio-moss: #689f38;
    --bio-earth: #8d6e63;
    --bio-leaf: #66bb6a;
    --bio-dna: #7b1fa2;
    --bio-dna-light: #ce93d8;
    --orange: #f39c12;
    --red: #e74c3c;
    --shadow: 0 8px 32px rgba(0,0,0,0.08);
}

/* Variables para tema oscuro */
[data-tema="dark"] {
    --bg-primary: #0a0e1a;
    --bg-card: #141824;
    --bg-input: #1a1f2e;
    --text-primary: #eef2ff;
    --text-muted: #9ca3af;
    --border: #2d3748;
    --bio-green: #4caf50;
    --bio-green-dark: #388e3c;
    --bio-green-light: #81c784;
    --bio-green-dim: rgba(76, 175, 80, 0.15);
    --bio-moss: #8bc34a;
    --bio-earth: #a1887f;
    --bio-leaf: #81c784;
    --bio-dna: #ba68c8;
    --shadow: 0 8px 32px rgba(0,0,0,0.3);
}

/* Reset completo */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: var(--bg-primary);
    color: var(--text-primary);
    transition: background 0.3s ease, color 0.3s ease;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}

/* Animaciones */
@keyframes pulseGreen {
    0% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(76, 175, 80, 0); }
    100% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0); }
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.anim-fade {
    animation: fadeIn 0.4s ease;
}

/* Panel */
.panel {
    background: var(--bg-card);
    border-radius: 20px;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    overflow: hidden;
    margin-bottom: 2rem;
}

.panel-header {
    padding: 1.2rem 1.5rem;
    border-bottom: 2px solid var(--bio-green-dim);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
}

.panel-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--text-primary);
}

.panel-title .dot {
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
    animation: pulseGreen 2s infinite;
}

/* Tabla */
.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead th {
    background: var(--bio-green-dim);
    color: var(--text-primary);
    font-weight: 700;
    text-transform: uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.5px;
    padding: 1rem 1rem;
    border-bottom: 2px solid var(--bio-green);
    text-align: left;
}

.data-table tbody tr {
    border-bottom: 1px solid var(--border);
    transition: all 0.2s ease;
}

.data-table tbody tr:hover {
    background: var(--bio-green-dim);
}

.data-table tbody td {
    padding: 1rem;
    color: var(--text-primary);
}

/* Main content */
.main {
    margin-left: 260px;
    padding: 1.5rem 2rem;
    transition: all 0.3s ease;
    min-height: 100vh;
    background: var(--bg-primary);
}

@media (max-width: 768px) {
    .main {
        margin-left: 0;
        padding: 1rem;
    }
    
    .panel-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    .data-table {
        font-size: 0.85rem;
    }
    
    .data-table tbody td {
        padding: 0.75rem;
    }
}

/* Scrollbar personalizada */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: var(--bg-primary);
}

::-webkit-scrollbar-thumb {
    background: var(--bio-green-dim);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: var(--bio-green);
}

/* Badge para roles */
.role-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: 600;
    background: var(--bio-green-dim);
    color: var(--bio-green);
}

/* Icon container */
.icon-container {
    width: 28px;
    height: 28px;
    border-radius: 7px;
    background: var(--bio-green-dim);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.icon-container i {
    color: var(--bio-green);
    font-size: 0.75rem;
}

tr:hover .icon-container {
    transform: scale(1.05);
    background: var(--bio-green);
}

tr:hover .icon-container i {
    color: white;
}

/* IP y fecha styling */
.ip-text {
    font-family: 'SF Mono', 'Monaco', 'Cascadia Code', monospace;
    font-size: 0.78rem;
    color: var(--text-muted);
    letter-spacing: 0.3px;
}

.date-text {
    font-size: 0.78rem;
    color: var(--text-muted);
    white-space: nowrap;
}

/* Detalle truncado */
.detail-text {
    font-size: 0.82rem;
    color: var(--text-muted);
    max-width: 250px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Tooltip para detalles completos */
.detail-text:hover {
    white-space: normal;
    word-break: break-word;
    cursor: help;
}

/* Nombre de usuario */
.user-name {
    font-weight: 600;
    color: var(--text-primary);
}

/* Acción styling */
.action-text {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--bio-green);
}

/* Responsive table */
@media (max-width: 1024px) {
    .data-table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
    }
    
    .detail-text {
        max-width: 200px;
    }
}

/* Empty state */
.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>

<main class="main">
<?php include('../includes/topbar.php'); ?>

<div class="panel anim-fade">
  <div class="panel-header">
    <div class="panel-title">
      <span class="dot"></span> 
      Registro de Actividad
      <span style="font-size: 0.75rem; background: var(--bio-green-dim); padding: 2px 8px; border-radius: 20px; margin-left: 8px;">
        <i class="fa-solid fa-clock fa-xs"></i> Últimas 200 acciones
      </span>
    </div>
  </div>
  
  <?php if($logs->num_rows === 0): ?>
    <div class="empty-state">
      <i class="fa-solid fa-clipboard-list"></i>
      <p>No hay registros de actividad disponibles</p>
      <small style="color: var(--text-muted);">Las acciones de los usuarios aparecerán aquí</small>
    </div>
  <?php else: ?>
    <table class="data-table">
      <thead>
        <tr>
          <th>Acción</th>
          <th>Usuario</th>
          <th>Detalle</th>
          <th>IP</th>
          <th>Fecha</th>
        </tr>
      </thead>
      <tbody>
        <?php while($l=$logs->fetch_assoc()): 
          $ic=$icons[$l['accion']]??'fa-circle-dot'; 
          $accion_label = str_replace('_', ' ', $l['accion']);
          $accion_label = ucwords($accion_label);
        ?>
        <tr>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="icon-container">
                <i class="fa-solid <?=$ic?> fa-xs"></i>
              </div>
              <span class="action-text"><?=htmlspecialchars($accion_label)?></span>
            </div>
          </td>
          <td>
            <div class="user-name"><?=htmlspecialchars($l['nombre'])?></div>
            <span class="role-badge"><?=htmlspecialchars($l['rol'])?></span>
          </td>
          <td>
            <div class="detail-text" title="<?=htmlspecialchars($l['detalle']??'')?>">
              <?=htmlspecialchars($l['detalle']??'—')?>
            </div>
          </td>
          <td>
            <span class="ip-text">
              <i class="fa-solid fa-network-wired fa-xs" style="opacity:0.6"></i> 
              <?=htmlspecialchars($l['ip']??'—')?>
            </span>
          </td>
          <td>
            <span class="date-text">
              <i class="fa-regular fa-calendar fa-xs" style="opacity:0.6"></i> 
              <?=date('d M Y', strtotime($l['fecha']))?><br>
              <i class="fa-regular fa-clock fa-xs" style="opacity:0.6"></i> 
              <?=date('H:i:s', strtotime($l['fecha']))?>
            </span>
          </td>
        </tr>
        <?php endwhile;?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Script para manejar el tema oscuro/claro
document.addEventListener('DOMContentLoaded', function() {
    const temaActual = document.documentElement.getAttribute('data-tema');
    const toggleBtn = document.querySelector('.theme-toggle');
    
    if(toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            const newTema = document.documentElement.getAttribute('data-tema') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-tema', newTema);
            
            // Guardar preferencia del usuario via AJAX
            fetch('../ajax/cambiar_tema.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'tema=' + newTema
            }).catch(err => console.log('Error guardando tema:', err));
        });
    }
});
</script>
</body>
</html>