<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$ok=''; $err='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['crear'])){
    $nom=$conn->real_escape_string(trim($_POST['nombre']));
    $desc=$conn->real_escape_string(trim($_POST['descripcion']??''));
    $fi=$_POST['fecha_inicio']??''; $ff=$_POST['fecha_fin']??'';
    if(!$nom){ $err='El nombre es obligatorio.'; }
    else {
      $fi_val=$fi?"'$fi'":'NULL'; $ff_val=$ff?"'$ff'":'NULL';
      $conn->query("INSERT INTO periodos (nombre,descripcion,fecha_inicio,fecha_fin,creado_por) VALUES ('$nom','$desc',$fi_val,$ff_val,$uid)");
      $ok='Período creado correctamente.';
      log_actividad($conn,$uid,'crear_periodo',"Período: $nom");
    }
  } elseif(isset($_POST['asignar_quiz'])){
    $qid=(int)$_POST['quiz_id']; $pid=(int)$_POST['periodo_id'];
    $conn->query("UPDATE cuestionarios SET periodo_id=".($pid?$pid:'NULL')." WHERE id=$qid");
    $ok='Cuestionario asignado al período.';
  } elseif(isset($_POST['toggle_activo'])){
    $pid=(int)$_POST['pid'];
    $conn->query("UPDATE periodos SET activo=NOT activo WHERE id=$pid");
    $ok='Estado actualizado.';
  } elseif(isset($_POST['eliminar_periodo'])){
    $pid=(int)$_POST['pid'];
    $conn->query("UPDATE cuestionarios SET periodo_id=NULL WHERE periodo_id=$pid");
    $conn->query("DELETE FROM periodos WHERE id=$pid");
    $ok='Período eliminado.';
  }
}

$periodos=$conn->query("SELECT p.*,COUNT(c.id) total_quizzes FROM periodos p LEFT JOIN cuestionarios c ON c.periodo_id=p.id GROUP BY p.id ORDER BY p.fecha_inicio DESC,p.fecha_creacion DESC");
$quizzes=$conn->query("SELECT c.*,p.nombre pnom FROM cuestionarios c LEFT JOIN periodos p ON p.id=c.periodo_id ORDER BY c.titulo");

$page_active='periodos'; $page_title='<span>Períodos</span>'; $page_subtitle='Admin › Períodos / Carpetas';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Períodos | BIOQUIZZES</title>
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
    
    [style*="display:grid;grid-template-columns:300px 1fr"] {
        grid-template-columns: 1fr !important;
    }
}

/* Panel */
.panel {
    background: var(--bg-card);
    border-radius: 20px;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    overflow: hidden;
    margin-bottom: 0;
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
}

.btn-icon:hover {
    background: var(--bio-green-dim);
    border-color: var(--bio-green);
    transform: scale(1.05);
}

.del:hover {
    background: rgba(231, 76, 60, 0.2);
    border-color: var(--red);
    color: var(--red);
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

/* Período item */
.periodo-item {
    padding: 0.85rem 1.2rem;
    border-bottom: 1px solid var(--border-dim);
    transition: all 0.2s ease;
}

.periodo-item:hover {
    background: var(--bio-green-dim);
}

.periodo-nombre {
    font-weight: 700;
    font-size: 0.92rem;
    color: var(--text-primary);
}

.periodo-desc {
    font-size: 0.75rem;
    color: var(--text-muted);
    margin-top: 1px;
}

.periodo-badge {
    font-size: 0.7rem;
    background: var(--bio-green-dim);
    color: var(--bio-green);
    padding: 2px 8px;
    border-radius: 20px;
}

/* Badge de período en tabla */
.periodo-tag {
    background: var(--bio-green-dim);
    color: var(--bio-green);
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.72rem;
    font-weight: 600;
    display: inline-block;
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

/* Empty state */
.empty-state {
    text-align: center;
    padding: 2rem;
    color: var(--text-muted);
}

/* Iconos de fecha */
.date-icon {
    font-size: 0.7rem;
    color: var(--text-muted);
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

/* Grid responsivo */
@media (max-width: 1024px) {
    .data-table {
        display: block;
        overflow-x: auto;
    }
}
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>
<?php if($ok):?><div class="alert-flash alert-ok anim-fade"><i class="fa-solid fa-check fa-sm"></i> <?=htmlspecialchars($ok)?></div><?php endif;?>
<?php if($err):?><div class="alert-flash alert-err"><i class="fa-solid fa-xmark fa-sm"></i> <?=htmlspecialchars($err)?></div><?php endif;?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:1.5rem">
  <!-- Panel izquierdo: crear + lista períodos -->
  <div style="display:flex;flex-direction:column;gap:1rem">
    <!-- Crear período -->
    <div class="panel">
      <div class="panel-header"><div class="panel-title"><span class="dot"></span>🌱 Nuevo Período</div></div>
      <div style="padding:1.2rem">
        <form method="POST">
          <div style="margin-bottom:.8rem">
            <label class="field-label"><i class="fa-regular fa-folder"></i> Nombre *</label>
            <input name="nombre" class="field-input" placeholder="Ej: 2025-1, Primer Trimestre" required>
          </div>
          <div style="margin-bottom:.8rem">
            <label class="field-label"><i class="fa-regular fa-file-lines"></i> Descripción</label>
            <input name="descripcion" class="field-input" placeholder="Opcional">
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-bottom:1rem">
            <div>
              <label class="field-label"><i class="fa-regular fa-calendar"></i> Inicio</label>
              <input type="date" name="fecha_inicio" class="field-input">
            </div>
            <div>
              <label class="field-label"><i class="fa-regular fa-calendar-check"></i> Fin</label>
              <input type="date" name="fecha_fin" class="field-input">
            </div>
          </div>
          <button type="submit" name="crear" class="btn-primary" style="width:100%"><i class="fa-solid fa-folder-plus fa-xs"></i> Crear Período</button>
        </form>
      </div>
    </div>

    <!-- Lista de períodos -->
    <div class="panel">
      <div class="panel-header"><div class="panel-title"><span class="dot"></span>📁 Períodos (<?=$periodos->num_rows?>)</div></div>
      <?php $periodos->data_seek(0); if($periodos->num_rows===0):?>
      <div class="empty-state">
        <i class="fa-regular fa-folder-open" style="font-size: 2rem; opacity: 0.5; margin-bottom: 0.5rem; display: block;"></i>
        Sin períodos creados.
      </div>
      <?php else: while($p=$periodos->fetch_assoc()):?>
      <div class="periodo-item" style="<?=$p['activo']?'':'opacity:.6'?>">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem">
          <div style="flex:1;min-width:0">
            <div class="periodo-nombre">
              <?php if($p['activo']):?><i class="fa-solid fa-circle" style="color: var(--bio-green); font-size: 0.6rem;"></i><?php endif;?>
              <?=htmlspecialchars($p['nombre'])?>
            </div>
            <?php if($p['descripcion']):?><div class="periodo-desc"><?=htmlspecialchars($p['descripcion'])?></div><?php endif;?>
            <div style="display:flex;gap:12px;margin-top:.35rem;flex-wrap:wrap">
              <?php if($p['fecha_inicio']):?>
              <span class="date-icon"><i class="fa-regular fa-calendar"></i> <?=date('d M Y',strtotime($p['fecha_inicio']))?></span>
              <?php endif;?>
              <?php if($p['fecha_fin']):?>
              <span class="date-icon"><i class="fa-regular fa-calendar-check"></i> <?=date('d M Y',strtotime($p['fecha_fin']))?></span>
              <?php endif;?>
              <span class="periodo-badge"><i class="fa-regular fa-file"></i> <?=$p['total_quizzes']?> quizzes</span>
            </div>
          </div>
          <div style="display:flex;gap:4px;flex-shrink:0">
            <form method="POST" style="display:inline"><input type="hidden" name="pid" value="<?=$p['id']?>">
              <button type="submit" name="toggle_activo" class="btn-icon" style="width:28px;height:28px" title="<?=$p['activo']?'Desactivar':'Activar'?>">
                <i class="fa-solid <?=$p['activo']?'fa-toggle-on':'fa-toggle-off'?> fa-xs" style="color:<?=$p['activo']?'var(--bio-green)':'var(--text-muted)'?>"></i>
              </button>
            </form>
            <form method="POST" style="display:inline"><input type="hidden" name="pid" value="<?=$p['id']?>">
              <button type="submit" name="eliminar_periodo" class="btn-icon del" style="width:28px;height:28px" onclick="return confirm('¿Eliminar período? Los quizzes no se borran.')">
                <i class="fa-solid fa-trash fa-xs"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
      <?php endwhile; endif;?>
    </div>
  </div>

  <!-- Panel derecho: asignar quizzes a períodos -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title"><span class="dot"></span> 📚 Cuestionarios por Período</div>
      <div style="font-size:.78rem;color:var(--text-muted)">
        <i class="fa-solid fa-arrows-up-down-left-right fa-xs"></i> Asigna cada quiz a un período
      </div>
    </div>
    <table class="data-table">
      <thead>
        <tr>
          <th>Cuestionario</th>
          <th>Período actual</th>
          <th>Reasignar</th>
        </tr>
      </thead>
      <tbody>
      <?php $quizzes->data_seek(0); while($q=$quizzes->fetch_assoc()):?>
      <tr>
        <td>
          <div style="font-weight:600; color: var(--bio-green);"><?=htmlspecialchars($q['titulo'])?></div>
          <div style="font-size:.65rem;color:var(--text-muted)">ID: #<?=$q['id']?></div>
        </td>
        <td>
          <?php if($q['pnom']): ?>
          <span class="periodo-tag"><i class="fa-regular fa-folder"></i> <?=htmlspecialchars($q['pnom'])?></span>
          <?php else: ?>
          <span style="color:var(--text-muted);font-size:.82rem"><i class="fa-regular fa-folder-open"></i> Sin período</span>
          <?php endif;?>
        </td>
        <td>
          <form method="POST" style="display:flex;gap:6px;align-items:center">
            <input type="hidden" name="quiz_id" value="<?=$q['id']?>">
            <select name="periodo_id" class="field-input" style="max-width:200px; padding: 0.4rem 0.8rem;">
              <option value="0">📁 Sin período</option>
              <?php $periodos->data_seek(0); while($p=$periodos->fetch_assoc()):?>
              <option value="<?=$p['id']?>" <?=$q['periodo_id']==$p['id']?'selected':''?>><?=htmlspecialchars($p['nombre'])?></option>
              <?php endwhile;?>
            </select>
            <button type="submit" name="asignar_quiz" class="btn-primary" style="padding:.4rem .9rem; gap:4px;">
              <i class="fa-solid fa-check fa-xs"></i> Asignar
            </button>
          </form>
        </td>
      </tr>
      <?php endwhile;?>
      </tbody>
    </table>
  </div>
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