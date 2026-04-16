<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='estudiante'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$grupo_id=(int)($u['grupo_id']??0);

// Only quizzes assigned to the student's group (or with no group = all)
$group_filter = $grupo_id > 0
    ? "WHERE (c.grupo_id=$grupo_id OR c.grupo_id IS NULL)"
    : "WHERE c.grupo_id IS NULL"; // no group = see nothing (must be in a group)

$nuevos=$conn->query("SELECT COUNT(*) c FROM cuestionarios c $group_filter AND c.fecha_creacion>(SELECT fecha_registro FROM usuarios WHERE id=$uid) AND c.id NOT IN (SELECT cuestionario_id FROM intentos WHERE estudiante_id=$uid)")->fetch_assoc()['c'];
$stats=$conn->query("SELECT COUNT(*) tot,ROUND(AVG(nota),2) prom,MAX(nota) max FROM intentos WHERE estudiante_id=$uid AND es_practica=0")->fetch_assoc();
$total_quizzes=$conn->query("SELECT COUNT(*) c FROM cuestionarios c $group_filter")->fetch_assoc()['c'];
$quizzes=$conn->query("SELECT c.*,i.nota,i.id intento_id,i.fecha_entrega FROM cuestionarios c LEFT JOIN intentos i ON i.cuestionario_id=c.id AND i.estudiante_id=$uid AND i.es_practica=0 $group_filter ORDER BY c.fecha_creacion DESC");
$pendientes=$total_quizzes-$stats['tot'];
$aprobados=$conn->query("SELECT COUNT(*) c FROM intentos i JOIN cuestionarios c ON c.id=i.cuestionario_id WHERE i.estudiante_id=$uid AND i.nota>=c.nota_minima AND i.es_practica=0")->fetch_assoc()['c'];
$page_active='dashboard'; $page_title='Mi <span>Panel</span>'; $page_subtitle='UV Virtual &rsaquo; Inicio';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Inicio | BIOQUIZZES</title>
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
    --blue: #2563eb;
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
    --blue: #3b82f6;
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

/* Stat Cards */
.stat-card {
    background: var(--bg-card);
    border-radius: 20px;
    padding: 1.2rem;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow);
}

.stat-icon {
    width: 45px;
    height: 45px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.8rem;
    background: var(--bio-green-dim);
}

.stat-icon i {
    font-size: 1.3rem;
}

.stat-label {
    font-size: 0.7rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    color: var(--text-muted);
    margin-bottom: 0.25rem;
}

.stat-value {
    font-size: 1.8rem;
    font-weight: 800;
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

.anim-fade-2 {
    animation: fadeIn 0.5s ease;
}

/* Alertas */
.alert-flash {
    border-radius: 16px;
    padding: 1rem 1.5rem;
    margin-bottom: 1.5rem;
    backdrop-filter: blur(10px);
    animation: slideDown 0.4s ease;
}

.alert-ok {
    background: var(--bio-green-dim);
    border-left: 4px solid var(--bio-green);
    color: var(--bio-green);
}

.alert-err {
    background: rgba(231, 76, 60, 0.15);
    border-left: 4px solid var(--red);
    color: var(--red);
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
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

/* Botones */
.btn-primary {
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    border: none;
    border-radius: 10px;
    padding: 0.4rem 0.8rem;
    font-weight: 600;
    color: white;
    transition: all 0.3s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    text-decoration: none;
    font-size: 0.75rem;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(46,125,50,0.3);
    filter: brightness(1.05);
    color: white;
}

.btn-secondary {
    background: transparent;
    border: 2px solid var(--bio-green);
    color: var(--bio-green);
    border-radius: 10px;
    padding: 0.4rem 0.8rem;
    font-weight: 600;
    transition: all 0.3s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    text-decoration: none;
    font-size: 0.75rem;
}

.btn-secondary:hover {
    background: var(--bio-green);
    color: white;
    transform: translateY(-2px);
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
    
    [style*="display:grid;grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: repeat(2,1fr) !important;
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
}
</style>
</head>
<body>
<?php include('../includes/sidebar_estudiante.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>

<?php if($grupo_id===0):?>
<div class="alert-flash alert-err anim-fade"><i class="fa-solid fa-triangle-exclamation fa-sm"></i> No estás asignado a ningún grupo. Contacta a tu docente.</div>
<?php endif;?>

<?php if($nuevos>0):?>
<div class="alert-flash alert-ok anim-fade"><i class="fa-solid fa-bell fa-sm"></i> Tienes <strong><?=$nuevos?></strong> cuestionario(s) nuevo(s) disponible(s).</div>
<?php endif;?>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem">
  <div class="stat-card anim-fade">
    <div class="stat-icon" style="background: rgba(76, 175, 80, 0.15);"><i class="fa-solid fa-star" style="color: var(--bio-green);"></i></div>
    <div class="stat-label">Promedio</div>
    <div class="stat-value" style="color: var(--bio-green);"><?=number_format($stats['prom']??0,2)?></div>
  </div>
  <div class="stat-card anim-fade-2">
    <div class="stat-icon" style="background: rgba(59, 130, 246, 0.15);"><i class="fa-solid fa-circle-check" style="color: #3b82f6;"></i></div>
    <div class="stat-label">Completados</div>
    <div class="stat-value" style="color: #3b82f6;"><?=$stats['tot']?></div>
  </div>
  <div class="stat-card anim-fade-3">
    <div class="stat-icon" style="background: rgba(243, 156, 18, 0.15);"><i class="fa-solid fa-hourglass-half" style="color: #f39c12;"></i></div>
    <div class="stat-label">Pendientes</div>
    <div class="stat-value" style="color: #f39c12;"><?=$pendientes?></div>
  </div>
  <div class="stat-card anim-fade-3">
    <div class="stat-icon" style="background: rgba(76, 175, 80, 0.15);"><i class="fa-solid fa-trophy" style="color: var(--bio-green);"></i></div>
    <div class="stat-label">Aprobados</div>
    <div class="stat-value" style="color: var(--bio-green);"><?=$aprobados?></div>
  </div>
</div>

<div class="panel anim-fade-2">
  <div class="panel-header">
    <div class="panel-title">
      <span class="dot"></span> 🌱 Mis Cuestionarios
    </div>
  </div>
  <table class="data-table">
    <thead>
      <tr>
        <th>Título</th>
        <th>Disponibilidad</th>
        <th>Nota</th>
        <th>Estado</th>
        <th>Acción</th>
      </thead>
    <tbody>
    <?php $quizzes->data_seek(0); while($q=$quizzes->fetch_assoc()):
      $est=cuestionario_disponible($q); $entregado=!is_null($q['nota']);
      $restantes=intentos_restantes($conn,$q['id'],$uid);
      $nc=nota_color($q['nota']??0);
      $aprobado=$q['nota']>=$q['nota_minima'];
    ?>
    <tr>
      <td>
        <div style="font-weight:600; color: var(--bio-green);"><?=htmlspecialchars($q['titulo'])?></div>
        <?php if(!empty($q['descripcion'])):?><div style="font-size:.7rem;color:var(--text-muted)"><?=htmlspecialchars($q['descripcion'])?></div><?php endif;?>
       </td>
      <td>
        <?php if($est==='abierto'):?>
        <span style="color:var(--bio-green);font-size:.75rem;font-weight:700"><i class="fa-solid fa-circle fa-xs"></i> Abierto</span>
        <?php elseif($est==='pendiente'):?>
        <span style="color:#f39c12;font-size:.75rem;font-weight:700"><i class="fa-solid fa-clock fa-xs"></i> Próximamente</span>
        <?php else:?>
        <span style="color:var(--red);font-size:.75rem;font-weight:700"><i class="fa-solid fa-lock fa-xs"></i> Cerrado</span>
        <?php endif;?>
       </td>
      <td>
        <?php if($entregado && $q['nota']!==null):$nc=nota_color($q['nota']);?>
          <span class="nota-badge <?=$nc['label']?>"><i class="fa-regular fa-star"></i> <?=number_format($q['nota'],2)?></span>
        <?php elseif($entregado):?>
          <span style="font-size:.75rem;color:#3b82f6;font-weight:600"><i class="fa-solid fa-clock fa-xs"></i> Pendiente</span>
        <?php else:?><span style="color:var(--text-muted)">—</span><?php endif;?>
       </td>
      <td>
        <?php if($entregado && $q['nota']!==null):$aprobado2=$q['nota']>=$q['nota_minima'];?>
          <span style="font-size:.75rem;font-weight:700;color:<?=$aprobado2?'var(--bio-green)':'var(--red)'?>">
            <i class="fa-solid <?=$aprobado2?'fa-circle-check':'fa-circle-xmark'?> fa-xs"></i>
            <?=$aprobado2?'Aprobado':'Reprobado'?>
          </span>
        <?php elseif($entregado):?>
          <span style="font-size:.75rem;color:#3b82f6"><i class="fa-solid fa-pen-ruler fa-xs"></i> En revisión</span>
        <?php elseif($est==='abierto'&&$restantes>0):?>
          <span style="font-size:.75rem;color:var(--text-muted)"><i class="fa-regular fa-hourglass-half"></i> Pendiente</span>
        <?php else:?>
          <span style="font-size:.75rem;color:var(--text-muted)">—</span>
        <?php endif;?>
       </td>
      <td>
        <?php if($entregado&&$q['intento_id']):?>
          <div style="display: flex; gap: 6px; flex-wrap: wrap;">
            <a href="revisar_intento.php?id=<?=$q['intento_id']?>" class="btn-secondary"><i class="fa-solid fa-eye fa-xs"></i> Revisar</a>
            <?php if($restantes>0&&$est==='abierto'):?>
            <a href="briefing.php?id=<?=$q['id']?>" class="btn-primary"><i class="fa-solid fa-rotate-right fa-xs"></i> Reintentar</a>
            <?php endif;?>
          </div>
        <?php elseif($est==='abierto'&&$restantes>0):?>
          <a href="briefing.php?id=<?=$q['id']?>" class="btn-primary"><i class="fa-solid fa-play fa-xs"></i> Comenzar</a>
        <?php else:?>
          <span style="color:var(--text-muted);font-size:.78rem">No disponible</span>
        <?php endif;?>
       </td>
    </tr>
    <?php endwhile;?>
    </tbody>
  </table>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Script para manejar el cambio de tema
document.addEventListener('DOMContentLoaded', function() {
    // Buscar el botón de cambio de tema
    const toggleBtn = document.querySelector('.theme-toggle') || document.querySelector('#themeToggle') || document.querySelector('[data-theme-toggle]');
    
    if(toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-tema');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            // Cambiar el atributo data-tema
            html.setAttribute('data-tema', newTheme);
            
            // Guardar en localStorage
            localStorage.setItem('theme', newTheme);
            
            // Enviar al servidor para guardar en sesión
            fetch('../ajax/cambiar_tema.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'tema=' + newTheme
            }).catch(err => console.log('Error guardando tema:', err));
        });
    } else {
        // MutationObserver para detectar el botón dinámicamente
        const observer = new MutationObserver(function(mutations) {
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
                observer.disconnect();
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }
    
    // Recuperar tema guardado
    const savedTheme = localStorage.getItem('theme');
    if(savedTheme && savedTheme !== document.documentElement.getAttribute('data-tema')) {
        document.documentElement.setAttribute('data-tema', savedTheme);
    }
});
</script>
</body>
</html>