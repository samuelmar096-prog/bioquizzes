<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='estudiante'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$ranking=$conn->query("SELECT u.id,u.nombre,u.avatar,ROUND(AVG(i.nota),2) prom,COUNT(i.id) tot,MAX(i.nota) max FROM usuarios u JOIN intentos i ON i.estudiante_id=u.id WHERE u.rol='estudiante' AND i.es_practica=0 GROUP BY u.id ORDER BY prom DESC,tot DESC");
$page_active='ranking'; $page_title='<span>Ranking</span>'; $page_subtitle='UV Virtual &rsaquo; Tabla de Posiciones';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ranking | BIOQUIZZES</title>
<?php include('../includes/head_estudiante.php'); ?>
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
    --gold: #fbbf24;
    --silver: #9ca3af;
    --bronze: #cd7f32;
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

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.anim-fade {
    animation: fadeIn 0.4s ease;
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
    animation: slideIn 0.3s ease;
    animation-fill-mode: backwards;
}

.data-table tbody tr:hover {
    background: var(--bio-green-dim);
}

.data-table tbody td {
    padding: 1rem;
    color: var(--text-primary);
}

/* Fila del usuario actual */
.user-row {
    background: var(--bio-green-dim);
    border-left: 3px solid var(--bio-green);
    position: relative;
}

.user-row:hover {
    background: var(--bio-green-dim);
}

/* Nota Badge */
.nota-badge {
    padding: 4px 12px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 0.85rem;
    display: inline-block;
}

.nota-badge.alta {
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-leaf) 100%);
    color: white;
}

.nota-badge.media {
    background: linear-gradient(135deg, #f9a825 0%, #ffb74d 100%);
    color: #1a1a2e;
}

.nota-badge.baja {
    background: linear-gradient(135deg, #c62828 0%, #ef5350 100%);
    color: white;
}

/* Avatar */
.avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: var(--bio-green-dim);
    border: 2px solid var(--bio-green);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.85rem;
    color: var(--bio-green);
    overflow: hidden;
    flex-shrink: 0;
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Posición */
.position-number {
    font-family: 'Rajdhani', sans-serif;
    font-size: 1.2rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.position-1 {
    color: var(--gold);
}

.position-2 {
    color: var(--silver);
}

.position-3 {
    color: var(--bronze);
}

.position-other {
    color: var(--text-muted);
}

/* Medalla */
.medal-icon {
    font-size: 1.2rem;
}

/* Badge "Tú" */
.you-badge {
    font-size: 0.65rem;
    color: var(--bio-green);
    background: var(--bio-green-dim);
    padding: 2px 8px;
    border-radius: 20px;
    margin-left: 6px;
    font-weight: 600;
}

/* Mejor nota */
.best-score {
    font-family: 'Rajdhani', sans-serif;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--bio-green);
}

/* Entregas count */
.submissions-count {
    color: var(--text-muted);
    font-weight: 600;
}

/* Estado vacío */
.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    display: block;
    opacity: 0.5;
}

.empty-state-title {
    font-weight: 600;
    font-size: 1rem;
    margin-bottom: 0.3rem;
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
@media (max-width: 1024px) {
    .data-table {
        display: block;
        overflow-x: auto;
    }
}

@media (max-width: 768px) {
    .panel-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .data-table tbody td {
        padding: 0.75rem;
    }
    
    .position-number {
        font-size: 1rem;
    }
    
    .avatar {
        width: 30px;
        height: 30px;
    }
}
</style>
</head>
<body>
<?php include('../includes/sidebar_estudiante.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>

<div class="panel anim-fade">
  <div class="panel-header">
    <div class="panel-title">
      <span class="dot"></span> 🏆 Tabla de Posiciones
    </div>
    <div style="font-size:.78rem;color:var(--text-muted);display:flex;align-items:center;gap:12px">
      <span><i class="fa-solid fa-chart-line fa-xs"></i> Ordenado por promedio</span>
      <span><i class="fa-regular fa-star"></i> Mejor nota destacada</span>
    </div>
  </div>
  
  <?php if($ranking->num_rows===0):?>
  <div class="empty-state">
    <i class="fa-regular fa-trophy"></i>
    <div class="empty-state-title">Aún no hay suficientes datos</div>
    <div style="font-size: 0.85rem;">Completa cuestionarios para aparecer en el ranking</div>
  </div>
  <?php else:?>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 70px">Posición</th>
        <th>Estudiante</th>
        <th>Promedio</th>
        <th>Mejor nota</th>
        <th>Entregas</th>
      </thead>
    <tbody>
    <?php 
    $pos=1; 
    while($r=$ranking->fetch_assoc()):
      $esYo=$r['id']==$uid;
      $medal='';
      $medalColor='';
      if($pos===1){
        $medal='🥇';
        $medalColor='var(--gold)';
      } elseif($pos===2){
        $medal='🥈';
        $medalColor='var(--silver)';
      } elseif($pos===3){
        $medal='🥉';
        $medalColor='var(--bronze)';
      }
      $nc=nota_color($r['prom']);
    ?>
    <tr class="<?=$esYo?'user-row':''?>" style="<?=$esYo?'':''?>">
      <td>
        <div class="position-number <?=$pos===1?'position-1':($pos===2?'position-2':($pos===3?'position-3':'position-other'))?>">
          <?php if($medal):?>
            <span class="medal-icon"><?=$medal?></span>
          <?php endif;?>
          <span>#<?=$pos?></span>
        </div>
      </div>
      <td>
        <div style="display:flex;align-items:center;gap:12px">
          <div class="avatar">
            <?php if(!empty($r['avatar'])):?>
              <img src="../uploads/avatares/<?=htmlspecialchars($r['avatar'])?>" alt="avatar">
            <?php else:?>
              <?=strtoupper(mb_substr($r['nombre'],0,1))?>
            <?php endif;?>
          </div>
          <div>
            <span style="font-weight:<?=$esYo?'700':'500'?>; color: <?=$esYo?'var(--bio-green)':'var(--text-primary)'?>">
              <?=htmlspecialchars($r['nombre'])?>
            </span>
            <?php if($esYo):?>
              <span class="you-badge">
                <i class="fa-regular fa-user"></i> Tú
              </span>
            <?php endif;?>
          </div>
        </div>
       </div>
      <td>
        <span class="nota-badge <?=$nc['label']?>">
          <i class="fa-regular fa-star"></i> <?=number_format($r['prom'],2)?>
        </span>
       </div>
      <td>
        <div class="best-score">
          <i class="fa-solid fa-crown fa-xs" style="color: var(--gold);"></i>
          <?=number_format($r['max'],2)?>
        </div>
       </div>
      <td>
        <div class="submissions-count">
          <i class="fa-regular fa-file-lines"></i> <?=$r['tot']?> entrega<?=$r['tot']!=1?'s':''?>
        </div>
       </div>
    </div>
    <?php $pos++; endwhile;?>
    </tbody>
  </table>
  <?php endif;?>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Script para manejar el cambio de tema
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.querySelector('.theme-toggle') || document.querySelector('#themeToggle') || document.querySelector('[data-theme-toggle]');
    
    if(toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-tema');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            html.setAttribute('data-tema', newTheme);
            localStorage.setItem('theme', newTheme);
            
            fetch('../ajax/cambiar_tema.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'tema=' + newTheme
            }).catch(err => console.log('Error guardando tema:', err));
        });
    } else {
        const observerBtn = new MutationObserver(function(mutations) {
            const btn = document.querySelector('.theme-toggle') || document.querySelector('#themeToggle');
            if(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const html = document.documentElement;
                    const currentTheme = html.getAttribute('data-tema');
                    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    html.setAttribute('data-tema', newTheme);
                    localStorage.setItem('theme', newTheme);
                    fetch('../ajax/cambiar_tema.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'tema=' + newTheme
                    }).catch(err => console.log('Error:', err));
                });
                observerBtn.disconnect();
            }
        });
        observerBtn.observe(document.body, { childList: true, subtree: true });
    }
    
    const savedTheme = localStorage.getItem('theme');
    if(savedTheme && savedTheme !== document.documentElement.getAttribute('data-tema')) {
        document.documentElement.setAttribute('data-tema', savedTheme);
    }
});
</script>
</body>
</html>