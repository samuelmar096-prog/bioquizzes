<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';

// Parámetros de búsqueda
$fq      = $_GET['quiz'] ?? '';
$fnombre = trim($_GET['nombre'] ?? '');
$fgrupo  = (int)($_GET['grupo'] ?? 0);
$buscado = isset($_GET['buscar']); // solo mostrar resultados si se buscó

$grupos  = $conn->query("SELECT id,nombre FROM grupos ORDER BY nombre");
$quizzes = $conn->query("SELECT id,titulo FROM cuestionarios ORDER BY titulo");

$where = "WHERE i.es_practica=0";
if($fq)      $where .= " AND i.cuestionario_id=".(int)$fq;
if($fgrupo)  $where .= " AND u.grupo_id=$fgrupo";
if($fnombre) $where .= " AND u.nombre LIKE '%".$conn->real_escape_string($fnombre)."%'";

// Solo ejecutar consultas pesadas si hay búsqueda activa
$res   = null;
$stats = ['tot'=>0,'prom'=>0,'max'=>0,'min'=>0];
if($buscado && ($fnombre || $fgrupo || $fq)){
    $res   = $conn->query("SELECT i.*,u.nombre est_nombre,g.nombre gnom,c.titulo quiz_titulo,c.nota_minima FROM intentos i JOIN usuarios u ON u.id=i.estudiante_id LEFT JOIN grupos g ON g.id=u.grupo_id JOIN cuestionarios c ON c.id=i.cuestionario_id $where ORDER BY i.fecha_entrega DESC");
    $stats = $conn->query("SELECT COUNT(*) tot,ROUND(AVG(nota),2) prom,MAX(nota) max,MIN(nota) min FROM intentos i JOIN usuarios u ON u.id=i.estudiante_id $where")->fetch_assoc();
}
$page_active='resultados'; $page_title='<span>Resultados</span>'; $page_subtitle='Admin &rsaquo; Resultados';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Resultados | BIOQUIZZES</title>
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

.anim-fade-2 {
    animation: fadeIn 0.5s ease;
}

/* Stat Cards */
.stat-card {
    background: var(--bg-card);
    border-left: 4px solid var(--bio-green);
    padding: 1.2rem;
    border-radius: 16px;
    box-shadow: var(--shadow-sm);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.stat-icon {
    background: var(--bio-green-dim);
    border-radius: 10px;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.8rem;
}

.stat-icon i {
    font-size: 1.2rem;
    color: var(--bio-green);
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
    font-size: 1.5rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* Inputs */
.field-label {
    display: block;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    margin-bottom: 0.4rem;
}

.field-input {
    width: 100%;
    padding: 0.6rem 0.9rem;
    background: var(--bg-input);
    border: 2px solid var(--border);
    border-radius: 12px;
    color: var(--text-primary);
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.field-input:focus {
    outline: none;
    border-color: var(--bio-green);
    box-shadow: 0 0 0 3px var(--bio-green-dim);
}

/* Botones */
.btn-primary {
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    border: none;
    border-radius: 12px;
    padding: 0.6rem 1.2rem;
    font-weight: 600;
    color: white;
    transition: all 0.3s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(46,125,50,0.3);
    filter: brightness(1.05);
}

.btn-secondary {
    background: transparent;
    border: 2px solid var(--bio-green);
    color: var(--bio-green);
    border-radius: 12px;
    padding: 0.6rem 1.2rem;
    font-weight: 600;
    transition: all 0.3s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.btn-secondary:hover {
    background: var(--bio-green);
    color: white;
    transform: translateY(-2px);
}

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

/* Estado badge */
.status-badge {
    font-size: 0.75rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
    display: inline-block;
}

.status-approved {
    background: rgba(76, 175, 80, 0.15);
    color: var(--bio-green);
}

.status-failed {
    background: rgba(231, 76, 60, 0.15);
    color: var(--red);
}

/* Filtros panel */
.filters-panel {
    margin-bottom: 1.2rem;
    overflow: visible;
}

.filters-container {
    padding: 1.2rem 1.8rem;
    display: flex;
    gap: 12px;
    align-items: flex-end;
    flex-wrap: wrap;
}

/* Stats grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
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
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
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
    
    .filters-container {
        flex-direction: column;
        align-items: stretch;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .data-table tbody td {
        padding: 0.75rem;
    }
}

/* Estudiante link */
.estudiante-link {
    color: var(--bio-green);
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s ease;
}

.estudiante-link:hover {
    text-decoration: underline;
    color: var(--bio-green-dark);
}

/* Quiz title */
.quiz-title {
    font-weight: 500;
    color: var(--text-primary);
}

/* Fecha */
.fecha-text {
    color: var(--text-muted);
    font-size: 0.8rem;
    white-space: nowrap;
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
    display: block;
    opacity: 0.5;
}
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>

<main class="main">
<?php include('../includes/topbar.php'); ?>

<!-- Buscador -->
<div class="panel filters-panel anim-fade" style="margin-bottom:1.5rem">
  <div style="padding:1.5rem 1.8rem">
    <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);margin-bottom:1rem">
      <i class="fa-solid fa-magnifying-glass"></i> Buscar Estudiante
    </div>
    <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">

      <!-- Nombre -->
      <div style="flex:1;min-width:200px">
        <label class="field-label"><i class="fa-regular fa-user"></i> Nombre del estudiante</label>
        <div style="position:relative">
          <input type="text" name="nombre" class="field-input" placeholder="Ej: Ana García…"
                 value="<?=htmlspecialchars($fnombre)?>"
                 autocomplete="off" id="inputNombre"
                 style="padding-left:2.2rem">
          <i class="fa-solid fa-magnifying-glass" style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:.8rem;pointer-events:none"></i>
        </div>
        <!-- Sugerencias AJAX -->
        <div id="sugerencias" style="position:absolute;z-index:99;background:var(--bg-card);border:1.5px solid var(--bio-green);border-radius:12px;box-shadow:var(--shadow);width:280px;display:none;margin-top:4px;overflow:hidden"></div>
      </div>

      <!-- Grado/Grupo -->
      <div style="min-width:160px">
        <label class="field-label"><i class="fa-solid fa-layer-group"></i> Grado / Grupo</label>
        <select name="grupo" class="field-input">
          <option value="">🏫 Todos los grados</option>
          <?php $grupos->data_seek(0); while($g=$grupos->fetch_assoc()):?>
          <option value="<?=$g['id']?>" <?=$fgrupo==$g['id']?'selected':''?>><?=htmlspecialchars($g['nombre'])?></option>
          <?php endwhile;?>
        </select>
      </div>

      <!-- Cuestionario (opcional) -->
      <div style="min-width:180px">
        <label class="field-label"><i class="fa-regular fa-file-lines"></i> Cuestionario (opcional)</label>
        <select name="quiz" class="field-input">
          <option value="">📋 Todos</option>
          <?php $quizzes->data_seek(0); while($q=$quizzes->fetch_assoc()):?>
          <option value="<?=$q['id']?>" <?=$fq==$q['id']?'selected':''?>><?=htmlspecialchars($q['titulo'])?></option>
          <?php endwhile;?>
        </select>
      </div>

      <div style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
        <button type="submit" name="buscar" class="btn-primary">
          <i class="fa-solid fa-magnifying-glass fa-xs"></i> Buscar
        </button>
        <a href="ver_resultados.php" class="btn-secondary">
          <i class="fa-solid fa-xmark fa-xs"></i> Limpiar
        </a>
        <?php if($buscado && $res && $res->num_rows > 0):?>
        <a href="exportar_csv.php?quiz=<?=urlencode($fq)?>&grupo=<?=$fgrupo?>&nombre=<?=urlencode($fnombre)?>" class="btn-secondary">
          <i class="fa-solid fa-file-csv fa-xs"></i> CSV
        </a>
        <?php if($fq):?>
        <a href="analisis_quiz.php?id=<?=$fq?>" class="btn-secondary">
          <i class="fa-solid fa-chart-pie fa-xs"></i> Análisis
        </a>
        <?php endif;?>
        <?php endif;?>
      </div>
    </form>
  </div>
</div>

<!-- Stats row — solo cuando hay resultados -->
<?php if($buscado && ($fnombre||$fgrupo||$fq)):?>
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-clipboard-check"></i></div>
    <div class="stat-label">Entregas</div>
    <div class="stat-value"><?=$stats['tot']??0?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-star"></i></div>
    <div class="stat-label">Promedio</div>
    <div class="stat-value"><?=number_format($stats['prom']??0,2)?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-arrow-trend-up"></i></div>
    <div class="stat-label">Más alta</div>
    <div class="stat-value"><?=number_format($stats['max']??0,2)?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-arrow-trend-down"></i></div>
    <div class="stat-label">Más baja</div>
    <div class="stat-value"><?=number_format($stats['min']??0,2)?></div>
  </div>
</div>
<?php endif;?>

<!-- Tabla resultados -->
<?php if(!$buscado || (!$fnombre && !$fgrupo && !$fq)):?>
<!-- Estado inicial: pedir búsqueda -->
<div class="panel anim-fade" style="text-align:center;padding:3.5rem 2rem">
  <div style="width:64px;height:64px;background:var(--bio-green-dim);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.2rem">
    <i class="fa-solid fa-magnifying-glass" style="font-size:1.6rem;color:var(--bio-green)"></i>
  </div>
  <div style="font-family:'Rajdhani',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:.5rem;color:var(--text-primary)">
    Busca un estudiante o grado
  </div>
  <div style="color:var(--text-muted);font-size:.9rem;max-width:400px;margin:0 auto">
    Ingresa el nombre del estudiante o selecciona un grado para ver sus resultados.<br>
    También puedes filtrar por cuestionario específico.
  </div>
</div>

<?php elseif($res->num_rows === 0):?>
<!-- Sin resultados -->
<div class="panel anim-fade">
  <div class="empty-state">
    <i class="fa-regular fa-chart-bar"></i>
    <div style="font-weight:600;margin-bottom:.3rem">Sin resultados</div>
    <div style="font-size:.85rem">No se encontraron entregas con los filtros aplicados</div>
  </div>
</div>

<?php else:?>
<div class="panel anim-fade-2">
  <div class="panel-header">
    <div class="panel-title">
      <span class="dot"></span> 📊 Resultados
      <span class="status-badge status-approved" style="margin-left:8px;font-size:.7rem">
        <i class="fa-solid fa-filter"></i> <?=$res->num_rows?> entrega<?=$res->num_rows!=1?'s':''?>
      </span>
      <?php if($fnombre):?>
      <span style="font-size:.75rem;color:var(--text-muted);margin-left:4px">
        · <?=htmlspecialchars($fnombre)?>
      </span>
      <?php endif;?>
      <?php if($fgrupo):?>
      <?php $grupos->data_seek(0); while($gg=$grupos->fetch_assoc()){if($gg['id']==$fgrupo){echo '<span style="font-size:.75rem;color:var(--bio-green);margin-left:4px;font-weight:700">· '.htmlspecialchars($gg['nombre']).'</span>';break;}}?>
      <?php endif;?>
    </div>
  </div>
  <table class="data-table">
    <thead>
      <tr>
        <th>Estudiante</th>
        <th>Grado</th>
        <th>Cuestionario</th>
        <th>Nota</th>
        <th>Estado</th>
        <th>Fecha</th>
        <th style="text-align:center">Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php $res->data_seek(0); while($r=$res->fetch_assoc()):$nc=nota_color($r['nota']);$aprobado=$r['nota']>=$r['nota_minima'];?>
    <tr>
      <td>
        <a href="perfil_estudiante.php?id=<?=$r['estudiante_id']?>" class="estudiante-link">
          <i class="fa-regular fa-user"></i> <?=htmlspecialchars($r['est_nombre'])?>
        </a>
      </td>
      <td>
        <span style="font-size:.75rem;background:var(--bio-green-dim);color:var(--bio-green);padding:2px 10px;border-radius:20px;font-weight:600">
          <?=htmlspecialchars($r['gnom']??'—')?>
        </span>
      </td>
      <td class="quiz-title">
        <i class="fa-regular fa-file-lines"></i> <?=htmlspecialchars($r['quiz_titulo'])?>
      </td>
      <td>
        <span class="nota-badge <?=$nc['label']?>">
          <i class="fa-regular fa-star"></i> <?=number_format($r['nota'],2)?>
        </span>
      </td>
      <td>
        <span class="status-badge <?=$aprobado?'status-approved':'status-failed'?>">
          <i class="fa-solid <?=$aprobado?'fa-circle-check':'fa-circle-xmark'?> fa-xs"></i>
          <?=$aprobado?'Aprobado':'Reprobado'?>
        </span>
      </td>
      <td class="fecha-text">
        <i class="fa-regular fa-calendar"></i> <?=date('d M Y',strtotime($r['fecha_entrega']))?><br>
        <i class="fa-regular fa-clock"></i> <?=date('H:i',strtotime($r['fecha_entrega']))?>
      </td>
      <td style="text-align:center">
        <a href="../estudiante/revisar_intento.php?id=<?=$r['id']?>&admin=1" class="btn-icon" title="Ver detalles">
          <i class="fa-solid fa-eye fa-xs"></i>
        </a>
      </td>
    </tr>
    <?php endwhile;?>
    </tbody>
  </table>
</div>
<?php endif;?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Tema oscuro/claro ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.querySelector('.theme-toggle');
    if(toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            const newTema = document.documentElement.getAttribute('data-tema') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-tema', newTema);
            fetch('../ajax/cambiar_tema.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'tema=' + newTema
            }).catch(err => console.log('Error guardando tema:', err));
        });
    }
});

// ── Autocompletado de nombre de estudiante ─────────────────────────
(function(){
    const input = document.getElementById('inputNombre');
    const box   = document.getElementById('sugerencias');
    if(!input || !box) return;

    let timer;

    input.addEventListener('input', function(){
        clearTimeout(timer);
        const q = this.value.trim();
        if(q.length < 2){ box.style.display='none'; return; }
        timer = setTimeout(() => buscar(q), 250);
    });

    input.addEventListener('keydown', function(e){
        const items = box.querySelectorAll('.sug-item');
        const active = box.querySelector('.sug-item.active');
        if(e.key === 'ArrowDown'){
            e.preventDefault();
            const next = active ? active.nextElementSibling : items[0];
            if(next){ active && active.classList.remove('active'); next.classList.add('active'); }
        } else if(e.key === 'ArrowUp'){
            e.preventDefault();
            const prev = active ? active.previousElementSibling : items[items.length-1];
            if(prev){ active && active.classList.remove('active'); prev.classList.add('active'); }
        } else if(e.key === 'Enter' && active){
            e.preventDefault();
            input.value = active.dataset.nombre;
            box.style.display = 'none';
        } else if(e.key === 'Escape'){
            box.style.display = 'none';
        }
    });

    document.addEventListener('click', function(e){
        if(!input.contains(e.target) && !box.contains(e.target)) box.style.display='none';
    });

    function buscar(q){
        const grupo = document.querySelector('select[name="grupo"]')?.value || '';
        fetch(`../ajax/buscar_estudiantes.php?q=${encodeURIComponent(q)}&grupo=${grupo}`)
            .then(r => r.json())
            .then(data => {
                box.innerHTML = '';
                if(!data.length){ box.style.display='none'; return; }
                data.forEach(e => {
                    const d = document.createElement('div');
                    d.className = 'sug-item';
                    d.dataset.nombre = e.nombre;
                    d.innerHTML = `<i class="fa-regular fa-user" style="color:var(--bio-green);margin-right:6px"></i>
                        <strong>${resaltar(e.nombre, q)}</strong>
                        ${e.gnom ? `<span style="font-size:.72rem;color:var(--text-muted);margin-left:8px">· ${e.gnom}</span>` : ''}`;
                    d.addEventListener('mousedown', function(ev){
                        ev.preventDefault();
                        input.value = e.nombre;
                        box.style.display = 'none';
                    });
                    box.appendChild(d);
                });
                // Posicionar relativo al input
                const rect = input.getBoundingClientRect();
                box.style.width = input.offsetWidth + 'px';
                box.style.display = 'block';
            })
            .catch(() => { box.style.display='none'; });
    }

    function resaltar(texto, q){
        const re = new RegExp(`(${q.replace(/[.*+?^${}()|[\]\\]/g,'\\$&')})`, 'gi');
        return texto.replace(re, '<mark style="background:rgba(76,175,80,.25);color:inherit;border-radius:2px;padding:0 1px">$1</mark>');
    }
})();
</script>
<style>
.sug-item {
    padding: .6rem 1rem;
    cursor: pointer;
    font-size: .88rem;
    transition: background .15s;
    color: var(--text-primary);
}
.sug-item:hover, .sug-item.active {
    background: var(--bio-green-dim);
}
.sug-item:not(:last-child){
    border-bottom: 1px solid var(--border-dim);
}
</style>
</body>
</html>