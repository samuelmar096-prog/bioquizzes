<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$msgs=$conn->query("SELECT m.*,u.nombre remnom FROM mensajes m JOIN usuarios u ON u.id=m.remitente_id WHERE m.destinatario_id=$uid ORDER BY m.fecha DESC");
$page_active='mensajes'; $page_title='<span>Mensajes</span>'; $page_subtitle='Admin &rsaquo; Bandeja de Entrada';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mensajes | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
<style>
/* ===== BIOLOGY THEME - PROFESSIONAL STYLES ===== */
/* Variables para tema claro */
:root {
    --bg-primary: #f5f7fa;
    --bg-card: #ffffff;
    --bg-input: #ffffff;
    --surface2: #f8f9fa;
    --text-primary: #1a1a2e;
    --text-muted: #6c757d;
    --border: #e2e8f0;
    --border-dim: #e9ecef;
    --bio-green: #2e7d32;
    --bio-green-dark: #1b5e20;
    --bio-green-light: #81c784;
    --bio-green-dim: rgba(46, 125, 50, 0.1);
    --bio-moss: #689f38;
    --bio-leaf: #66bb6a;
    --orange: #f39c12;
    --red: #e74c3c;
    --shadow: 0 8px 32px rgba(0,0,0,0.08);
    --shadow-sm: 0 2px 4px rgba(0,0,0,0.04);
}

/* Variables para tema oscuro */
[data-tema="dark"] {
    --bg-primary: #0a0e1a;
    --bg-card: #141824;
    --bg-input: #1a1f2e;
    --surface2: #1e2438;
    --text-primary: #eef2ff;
    --text-muted: #9ca3af;
    --border: #2d3748;
    --border-dim: #2a2f3f;
    --bio-green: #4caf50;
    --bio-green-dark: #388e3c;
    --bio-green-light: #81c784;
    --bio-green-dim: rgba(76, 175, 80, 0.15);
    --bio-moss: #8bc34a;
    --shadow: 0 8px 32px rgba(0,0,0,0.3);
    --shadow-sm: 0 2px 4px rgba(0,0,0,0.2);
}

/* Reset */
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
}

/* Panel */
.panel {
    background: var(--bg-card);
    border-radius: 20px;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    overflow: hidden;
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

/* Mensaje item */
.mensaje-item {
    padding: 1.2rem 1.5rem;
    border-bottom: 1px solid var(--border-dim);
    transition: all 0.2s ease;
    position: relative;
}

.mensaje-item:hover {
    background: var(--bio-green-dim);
}

.mensaje-no-leido {
    background: var(--bio-green-dim);
    border-left: 3px solid var(--bio-green);
}

.mensaje-leido {
    opacity: 0.7;
}

.mensaje-asunto {
    font-weight: 700;
    font-size: 1rem;
    margin-bottom: 0.3rem;
    color: var(--text-primary);
}

.mensaje-asunto-leido {
    font-weight: 500;
}

.mensaje-metadata {
    font-size: 0.75rem;
    color: var(--text-muted);
    margin-bottom: 0.6rem;
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.mensaje-contenido {
    font-size: 0.88rem;
    line-height: 1.6;
    color: var(--text-primary);
    word-wrap: break-word;
}

/* Badge de remitente */
.remitente-badge {
    background: var(--bio-green-dim);
    color: var(--bio-green);
    padding: 2px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* Indicador de no leído */
.unread-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--bio-green);
    flex-shrink: 0;
    animation: pulseGreen 2s infinite;
}

/* Estado vacío */
.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 3.5rem;
    margin-bottom: 1rem;
    display: block;
    opacity: 0.5;
}

.empty-state-title {
    font-weight: 600;
    font-size: 1.1rem;
    margin-bottom: 0.3rem;
    color: var(--text-primary);
}

/* Tiempo relativo */
.tiempo-relativo {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.7rem;
    color: var(--text-muted);
}

/* Scrollbar */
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

/* Responsive */
@media (max-width: 768px) {
    .panel-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .mensaje-item {
        padding: 1rem;
    }
    
    .mensaje-asunto {
        font-size: 0.9rem;
    }
    
    .mensaje-contenido {
        font-size: 0.82rem;
    }
    
    .mensaje-metadata {
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
    }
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
      📬 Bandeja de Entrada
      <span class="remitente-badge" style="margin-left: 8px;">
        <i class="fa-regular fa-envelope"></i> 
        <?=$msgs->num_rows?> mensaje<?=$msgs->num_rows!=1?'s':''?>
      </span>
    </div>
  </div>
  
  <?php if($msgs->num_rows === 0):?>
  <div class="empty-state">
    <i class="fa-regular fa-envelope-open"></i>
    <div class="empty-state-title">📭 Bandeja vacía</div>
    <div style="font-size: 0.85rem;">No hay mensajes en tu bandeja de entrada</div>
    <div style="font-size: 0.75rem; margin-top: 0.5rem;">Los mensajes de estudiantes aparecerán aquí</div>
  </div>
  <?php else: 
    while($m=$msgs->fetch_assoc()): 
      $esNoLeido = !$m['leido'];
      if($esNoLeido) {
          $conn->query("UPDATE mensajes SET leido=1 WHERE id={$m['id']}");
      }
  ?>
  <div class="mensaje-item <?=$esNoLeido ? 'mensaje-no-leido' : 'mensaje-leido'?>">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
      <div style="flex:1;">
        <div class="mensaje-asunto <?=$esNoLeido ? '' : 'mensaje-asunto-leido'?>">
          <?php if($esNoLeido):?>
          <i class="fa-regular fa-envelope" style="color: var(--bio-green); margin-right: 6px;"></i>
          <?php else:?>
          <i class="fa-regular fa-envelope-open" style="color: var(--text-muted); margin-right: 6px;"></i>
          <?php endif;?>
          <?=htmlspecialchars($m['asunto'])?>
        </div>
        
        <div class="mensaje-metadata">
          <span class="remitente-badge">
            <i class="fa-regular fa-user"></i> 
            <?=htmlspecialchars($m['remnom'])?>
          </span>
          <span class="tiempo-relativo">
            <i class="fa-regular fa-clock"></i> 
            <?=tiempo_relativo($m['fecha'])?>
          </span>
          <span class="tiempo-relativo">
            <i class="fa-regular fa-calendar"></i> 
            <?=date('d M Y H:i', strtotime($m['fecha']))?>
          </span>
        </div>
        
        <div class="mensaje-contenido">
          <?=nl2br(htmlspecialchars($m['mensaje']))?>
        </div>
      </div>
      
      <?php if($esNoLeido):?>
      <div class="unread-dot" title="No leído"></div>
      <?php endif;?>
    </div>
  </div>
  <?php endwhile; endif;?>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Script para manejar el tema oscuro/claro
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.querySelector('.theme-toggle');
    if(toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            const newTema = document.documentElement.getAttribute('data-tema') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-tema', newTema);
            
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