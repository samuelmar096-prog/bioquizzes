<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';

$total_quizzes  =$conn->query("SELECT COUNT(*) c FROM cuestionarios")->fetch_assoc()['c'];
$total_alumnos  =$conn->query("SELECT COUNT(*) c FROM usuarios WHERE rol='estudiante'")->fetch_assoc()['c'];
$total_intentos =$conn->query("SELECT COUNT(*) c FROM intentos WHERE es_practica=0")->fetch_assoc()['c'];
$promedio_global=$conn->query("SELECT ROUND(AVG(nota),2) p FROM intentos WHERE es_practica=0")->fetch_assoc()['p']??0;
$pendientes     =$conn->query("SELECT COUNT(*) c FROM respuestas_intento ri JOIN preguntas p ON p.id=ri.pregunta_id WHERE p.tipo='abierta' AND ri.puntos_manual IS NULL")->fetch_assoc()['c'];

$buscar=$_GET['q']??'';
$where_q=$buscar?"WHERE c.titulo LIKE '%".$conn->real_escape_string($buscar)."%'":'';
$quizzes=$conn->query("SELECT c.*,COUNT(DISTINCT i.id) tot,ROUND(AVG(i.nota),2) prom,per.nombre periodo_nombre
  FROM cuestionarios c
  LEFT JOIN intentos i ON i.cuestionario_id=c.id AND i.es_practica=0
  LEFT JOIN periodos per ON per.id=c.periodo_id
  $where_q GROUP BY c.id ORDER BY c.fecha_creacion DESC");

$periodos_list=$conn->query("SELECT * FROM periodos ORDER BY fecha_inicio DESC LIMIT 10");
$page_active='dashboard'; $page_title='Panel de <span>Control</span>'; $page_subtitle='Admin &rsaquo; Dashboard';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard | BIOQUIZZES</title>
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

/* Animación de hojas */
@keyframes leafFloat {
    0% { transform: translateY(0px) rotate(0deg); opacity: 0.3; }
    50% { transform: translateY(-10px) rotate(5deg); opacity: 0.6; }
    100% { transform: translateY(0px) rotate(0deg); opacity: 0.3; }
}

@keyframes pulseGreen {
    0% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(76, 175, 80, 0); }
    100% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0); }
}

/* Mejora de stat cards */
.stat-card {
    background: var(--bg-card);
    border-left: 4px solid var(--bio-green);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
    padding: 1.5rem;
    border-radius: 20px;
    box-shadow: var(--shadow);
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 32px rgba(0,0,0,0.12);
    border-left-width: 6px;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle, var(--bio-green-dim) 0%, transparent 70%);
    pointer-events: none;
}

.stat-icon {
    background: var(--bio-green-dim);
    border-radius: 12px;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.75rem;
}

.stat-icon i {
    font-size: 1.6rem;
    color: var(--bio-green);
}

.stat-label {
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    color: var(--text-muted);
    margin-bottom: 0.25rem;
}

.stat-value {
    font-size: 2.2rem;
    font-weight: 800;
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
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

/* Badges */
.nota-badge {
    padding: 4px 12px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 0.85rem;
    display: inline-block;
    transition: all 0.2s ease;
}

.nota-badge.alta {
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-leaf) 100%);
    color: white;
    box-shadow: 0 2px 8px rgba(46,125,50,0.3);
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
    border-radius: 12px;
    padding: 0.6rem 1.2rem;
    font-weight: 600;
    color: white;
    transition: all 0.3s ease;
    box-shadow: 0 2px 4px rgba(46,125,50,0.2);
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(46,125,50,0.3);
    filter: brightness(1.05);
    color: white;
    text-decoration: none;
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
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-secondary:hover {
    background: var(--bio-green);
    color: white;
    transform: translateY(-2px);
    text-decoration: none;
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
    transform: scale(1.1);
    color: white;
    text-decoration: none;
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
    background: rgba(198,40,40,0.15);
    border-left: 4px solid #c62828;
    color: #c62828;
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

/* Inputs */
.field-input {
    border: 2px solid var(--border);
    border-radius: 12px;
    padding: 0.5rem 1rem;
    transition: all 0.3s ease;
    background: var(--bg-input);
    color: var(--text-primary);
}

.field-input:focus {
    border-color: var(--bio-green);
    box-shadow: 0 0 0 3px var(--bio-green-dim);
    outline: none;
}

.field-input::placeholder {
    color: var(--text-muted);
}

/* Badge período */
[style*="background:var(--green-dim)"] {
    background: var(--bio-green-dim) !important;
    border: 1px solid var(--bio-green);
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
    
    .stat-card {
        margin-bottom: 0;
    }
    
    .panel-header {
        flex-direction: column;
        align-items: stretch;
    }
    
    [style*="display:grid;grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: repeat(2,1fr) !important;
    }
}

/* Card utility */
.card {
    background: var(--bg-card);
    border-radius: 20px;
    box-shadow: var(--shadow);
}

/* Animaciones */
.anim-fade {
    animation: fadeIn 0.4s ease;
}

.anim-fade-2 {
    animation: fadeIn 0.5s ease;
}

.anim-fade-3 {
    animation: fadeIn 0.6s ease;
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

/* Links */
a {
    text-decoration: none;
}

/* Eliminar botón del */
.del:hover {
    background: #c62828 !important;
    border-color: #c62828 !important;
}

.del:hover i {
    color: white !important;
}
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>

<?php if(isset($_GET['msg'])&&$_GET['msg']==='eliminado'):?><div class="alert-flash alert-ok"><i class="fa-solid fa-check fa-sm"></i> Cuestionario eliminado correctamente.</div><?php endif;?>
<?php if($pendientes>0):?><div class="alert-flash alert-err"><i class="fa-solid fa-triangle-exclamation fa-sm"></i> Hay <strong><?=$pendientes?></strong> respuesta(s) abiertas pendientes. <a href="calificar_abiertas.php" style="color:#c62828;font-weight:700;margin-left:6px;text-decoration:underline">Calificar &rarr;</a></div><?php endif;?>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem">
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-dna"></i></div>
    <div class="stat-label">Cuestionarios</div>
    <div class="stat-value"><?=$total_quizzes?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-leaf"></i></div>
    <div class="stat-label">Estudiantes</div>
    <div class="stat-value"><?=$total_alumnos?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-microscope"></i></div>
    <div class="stat-label">Entregas</div>
    <div class="stat-value"><?=$total_intentos?></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"><i class="fa-solid fa-chart-line"></i></div>
    <div class="stat-label">Promedio Global</div>
    <div class="stat-value"><?=number_format($promedio_global,2)?></div>
  </div>
</div>

<!-- Quizzes panel -->
<div class="panel">
  <div class="panel-header">
    <div class="panel-title"><span class="dot"></span> Cuestionarios de Biología</div>
    <div style="display:flex;gap:8px;align-items:center">
      <form method="GET" style="display:flex;gap:6px">
        <input name="q" value="<?=htmlspecialchars($buscar)?>" placeholder="Buscar cuestionario..." class="field-input" style="width:220px;padding:.42rem .9rem">
        <button type="submit" class="btn-secondary" style="padding:.42rem .8rem"><i class="fa-solid fa-search fa-xs"></i></button>
        <?php if($buscar):?><a href="dashboard.php" class="btn-secondary" style="padding:.42rem .8rem"><i class="fa-solid fa-xmark fa-xs"></i></a><?php endif;?>
      </form>
      <a href="crear_cuestionario.php" class="btn-primary"><i class="fa-solid fa-plus fa-xs"></i> Nuevo Quiz</a>
    </div>
  </div>
  <table class="data-table">
    <thead>
      <tr>
        <th>Título</th>
        <th>Período</th>
        <th>Entregas</th>
        <th>Promedio</th>
        <th>Estado</th>
        <th style="text-align:right">Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php if($quizzes->num_rows===0):?>
      <tr>
        <td colspan="6" style="text-align:center;padding:2rem;color:var(--text-muted)">🌿 No hay resultados<?=$buscar?' para "'.htmlspecialchars($buscar).'"':''?>. Crea tu primer cuestionario de biología.</td>
      </tr>
    <?php else: while($q=$quizzes->fetch_assoc()):$est=cuestionario_disponible($q);$ec=$est==='abierto'?'var(--bio-green)':($est==='pendiente'?'var(--orange)':'var(--red)');$el=ucfirst($est);$nc=nota_color($q['prom']??0);?>
      <tr>
        <td><div style="font-weight:700;color:var(--bio-green)"><?=htmlspecialchars($q['titulo'])?></div><div style="font-size:.65rem;color:var(--text-muted)">ID: #<?=$q['id']?></div></td>
        <td><?=$q['periodo_nombre']?'<span style="background:var(--bio-green-dim);color:var(--bio-green);padding:4px 12px;border-radius:20px;font-size:.7rem;font-weight:600">🌱 '.htmlspecialchars($q['periodo_nombre']).'</span>':'<span style="color:var(--text-muted)">—</span>'?></td>
        <td><span style="font-family:\'Rajdhani\',sans-serif;font-size:1.2rem;font-weight:800;color:var(--bio-green)"><?=$q['tot']?></span></td>
        <td><?php if($q['prom']):?><span class="nota-badge <?=$nc['label']?>"><?=number_format($q['prom'],2)?></span><?php else:?>—<?php endif;?></td>
        <td><span style="font-size:.75rem;font-weight:700;color:<?=$ec?>"><i class="fa-solid fa-circle fa-xs" style="color:<?=$ec?>"></i> <?=$el?></span></td>
        <td><div style="display:flex;gap:6px;justify-content:flex-end">
          <a href="analisis_quiz.php?id=<?=$q['id']?>" class="btn-icon" title="Análisis"><i class="fa-solid fa-chart-pie fa-xs"></i></a>
          <a href="duplicar_quiz.php?id=<?=$q['id']?>" class="btn-icon" title="Duplicar"><i class="fa-solid fa-copy fa-xs"></i></a>
          <a href="editar_cuestionario.php?id=<?=$q['id']?>" class="btn-icon" title="Editar"><i class="fa-solid fa-pen fa-xs"></i></a>
          <a href="ver_resultados.php?quiz=<?=$q['id']?>" class="btn-icon" title="Resultados"><i class="fa-solid fa-square-poll-vertical fa-xs"></i></a>
          <a href="eliminar_cuestionario.php?id=<?=$q['id']?>" class="btn-icon del" title="Eliminar"><i class="fa-solid fa-trash fa-xs"></i></a>
        </div></td>
      </tr>
    <?php endwhile; endif;?>
    </tbody>
  </table>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>