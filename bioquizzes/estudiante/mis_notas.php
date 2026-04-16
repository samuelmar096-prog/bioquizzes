<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='estudiante'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$notas=$conn->query("SELECT i.*,c.titulo,c.nota_minima FROM intentos i JOIN cuestionarios c ON c.id=i.cuestionario_id WHERE i.estudiante_id=$uid AND i.es_practica=0 ORDER BY i.fecha_entrega ASC");
$stats=$conn->query("SELECT COUNT(*) tot,ROUND(AVG(nota),2) prom,MAX(nota) max,MIN(nota) min,SUM(i.nota>=c.nota_minima) aprobados FROM intentos i JOIN cuestionarios c ON c.id=i.cuestionario_id WHERE i.estudiante_id=$uid AND i.es_practica=0")->fetch_assoc();
$rows=[]; $notas->data_seek(0); while($r=$notas->fetch_assoc()) $rows[]=$r;
$page_active='notas'; $page_title='Mis <span>Notas</span>'; $page_subtitle='UV Virtual &rsaquo; Historial';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mis Notas | BIOQUIZZES</title>
<?php include('../includes/head_estudiante.php'); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
    color: var(--text-primary);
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

/* Botón icono */
.btn-icon {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 10px;
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    cursor: pointer;
    color: var(--text-muted);
    text-decoration: none;
}

.btn-icon:hover {
    background: var(--bio-green);
    border-color: var(--bio-green);
    color: white;
    transform: scale(1.05);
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

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem">
  <div class="stat-card anim-fade">
    <div class="stat-icon" style="background: rgba(76, 175, 80, 0.15);"><i class="fa-solid fa-star" style="color: var(--bio-green);"></i></div>
    <div class="stat-label">Promedio</div>
    <div class="stat-value"><?=number_format($stats['prom']??0,2)?></div>
  </div>
  <div class="stat-card anim-fade-2">
    <div class="stat-icon" style="background: rgba(59, 130, 246, 0.15);"><i class="fa-solid fa-clipboard-list" style="color: #3b82f6;"></i></div>
    <div class="stat-label">Intentos</div>
    <div class="stat-value"><?=$stats['tot']??0?></div>
  </div>
  <div class="stat-card anim-fade-3">
    <div class="stat-icon" style="background: rgba(76, 175, 80, 0.15);"><i class="fa-solid fa-circle-check" style="color: var(--bio-green);"></i></div>
    <div class="stat-label">Aprobados</div>
    <div class="stat-value"><?=$stats['aprobados']??0?></div>
  </div>
  <div class="stat-card anim-fade-3">
    <div class="stat-icon" style="background: rgba(243, 156, 18, 0.15);"><i class="fa-solid fa-trophy" style="color: #f39c12;"></i></div>
    <div class="stat-label">Mejor Nota</div>
    <div class="stat-value"><?=number_format($stats['max']??0,2)?></div>
  </div>
</div>

<!-- Gráfico de evolución -->
<?php if(count($rows)>1):?>
<div class="panel anim-fade" style="margin-bottom:1.5rem">
  <div class="panel-header">
    <div class="panel-title">
      <span class="dot"></span> 📈 Evolución de Notas
    </div>
  </div>
  <div style="padding:1.5rem">
    <canvas id="progChart" height="100"></canvas>
  </div>
</div>
<?php endif;?>

<!-- Historial -->
<div class="panel anim-fade-2">
  <div class="panel-header">
    <div class="panel-title">
      <span class="dot"></span> 📋 Historial Completo
      <span class="stat-label" style="margin-left: 8px; background: var(--bio-green-dim); padding: 2px 8px; border-radius: 20px;">
        <?=count($rows)?> intentos
      </span>
    </div>
  </div>
  
  <?php if(empty($rows)):?>
  <div class="empty-state">
    <i class="fa-regular fa-chart-bar"></i>
    <div style="font-weight: 600; margin-bottom: 0.3rem;">Aún no hay notas registradas</div>
    <div style="font-size: 0.85rem;">Completa tus primeros cuestionarios para ver tus resultados aquí</div>
  </div>
  <?php else:?>
  <table class="data-table">
    <thead>
      <tr>
        <th>Cuestionario</th>
        <th>Nota</th>
        <th>Estado</th>
        <th>Fecha</th>
        <th style="text-align: center">Acciones</th>
      </thead>
    <tbody>
    <?php foreach($rows as $n): $nc=nota_color($n['nota']); $ok=$n['nota']>=$n['nota_minima'];?>
    <tr>
      <td>
        <div style="font-weight:600; color: var(--bio-green);">
          <i class="fa-regular fa-file-lines"></i> <?=htmlspecialchars($n['titulo'])?>
        </div>
      </div>
      </td>
      <td>
        <?php if($n['nota'] !== null): $nc2=nota_color($n['nota']);?>
          <span class="nota-badge <?=$nc2['label']?>">
            <i class="fa-regular fa-star"></i> <?=number_format($n['nota'],2)?>
          </span>
        <?php else:?>
          <span style="font-size:.75rem;color:#3b82f6;font-weight:600">
            <i class="fa-solid fa-clock fa-xs"></i> Pendiente
          </span>
        <?php endif;?>
       </div>
      </td>
      <td>
        <?php if($n['nota'] !== null): $ok2=$n['nota']>=$n['nota_minima'];?>
          <span style="font-size:.75rem;font-weight:700;color:<?=$ok2?'var(--bio-green)':'var(--red)'?>">
            <i class="fa-solid <?=$ok2?'fa-circle-check':'fa-circle-xmark'?> fa-xs"></i>
            <?=$ok2?'Aprobado':'Reprobado'?>
          </span>
        <?php else:?>
          <span style="font-size:.75rem;color:var(--text-muted)">
            <i class="fa-solid fa-pen-ruler fa-xs"></i> En revisión
          </span>
        <?php endif;?>
       </div>
      </td>
      <td style="color:var(--text-muted);font-size:.8rem">
        <i class="fa-regular fa-calendar"></i> <?=date('d M Y',strtotime($n['fecha_entrega']))?>
       </div>
      <td>
        <div style="text-align: center">
          <a href="revisar_intento.php?id=<?=$n['id']?>" class="btn-icon" title="Ver detalles">
            <i class="fa-solid fa-eye fa-xs"></i>
          </a>
        </div>
       </div>
    </div>
    <?php endforeach;?>
    </tbody>
  </table>
  <?php endif;?>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Script para el gráfico con tema dinámico
<?php if(count($rows)>1):
  $labels=json_encode(array_map(fn($r)=>date('d M',strtotime($r['fecha_entrega'])),$rows));
  $data=json_encode(array_map(fn($r)=>(float)$r['nota'],$rows));
?>
function initChart() {
    const isDark = document.documentElement.getAttribute('data-tema') === 'dark';
    const gc = isDark ? 'rgba(255,255,255,.06)' : 'rgba(0,0,0,.06)';
    const tc = isDark ? '#9ca3af' : '#6c757d';
    const gridColor = isDark ? '#2d3748' : '#e2e8f0';
    
    const ctx = document.getElementById('progChart').getContext('2d');
    
    // Destruir gráfico existente si hay
    if(window.notasChart) window.notasChart.destroy();
    
    window.notasChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?=$labels?>,
            datasets: [{
                label: 'Nota',
                data: <?=$data?>,
                borderColor: '#4caf50',
                backgroundColor: 'rgba(76, 175, 80, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#4caf50',
                pointBorderColor: isDark ? '#0a0e1a' : '#ffffff',
                pointRadius: 6,
                pointHoverRadius: 8,
                borderWidth: 3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: isDark ? '#1a1f2e' : '#ffffff',
                    titleColor: isDark ? '#eef2ff' : '#1a1a2e',
                    bodyColor: isDark ? '#9ca3af' : '#6c757d',
                    borderColor: '#4caf50',
                    borderWidth: 1
                }
            },
            scales: {
                y: {
                    min: 0,
                    max: 5,
                    grid: {
                        color: gridColor
                    },
                    ticks: {
                        color: tc,
                        stepSize: 1
                    },
                    title: {
                        display: true,
                        text: 'Nota',
                        color: tc
                    }
                },
                x: {
                    grid: {
                        color: gridColor
                    },
                    ticks: {
                        color: tc
                    }
                }
            }
        }
    });
}

// Inicializar gráfico
initChart();

// Escuchar cambios de tema
const observer = new MutationObserver(function(mutations) {
    mutations.forEach(function(mutation) {
        if(mutation.attributeName === 'data-tema') {
            initChart();
        }
    });
});
observer.observe(document.documentElement, { attributes: true });

<?php endif; ?>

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