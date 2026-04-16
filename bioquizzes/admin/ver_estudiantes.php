<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';

$buscar=$_GET['q']??'';
$fgrupo=$_GET['grupo']??'';
$where="WHERE u.rol='estudiante'";
if($buscar) $where.=" AND (u.nombre LIKE '%".$conn->real_escape_string($buscar)."%' OR u.email LIKE '%".$conn->real_escape_string($buscar)."%')";
if($fgrupo) $where.=" AND u.grupo_id=".((int)$fgrupo);

$estudiantes=$conn->query("SELECT u.*,g.nombre gnom,COUNT(i.id) intentos,ROUND(AVG(i.nota),2) prom
  FROM usuarios u
  LEFT JOIN grupos g ON g.id=u.grupo_id
  LEFT JOIN intentos i ON i.estudiante_id=u.id AND i.es_practica=0
  $where GROUP BY u.id ORDER BY u.nombre");

$grupos=$conn->query("SELECT * FROM grupos ORDER BY nombre");
$total=$conn->query("SELECT COUNT(*) c FROM usuarios WHERE rol='estudiante'")->fetch_assoc()['c'];

$page_active='estudiantes'; $page_title='<span>Estudiantes</span>'; $page_subtitle='Admin › Estudiantes';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Estudiantes | BIOQUIZZES</title>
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

/* Avatar */
.avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--bio-green-dim);
    border: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--bio-green);
    font-weight: 700;
    font-size: 0.85rem;
    overflow: hidden;
    flex-shrink: 0;
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Badges */
.grupo-badge {
    background: var(--bio-green-dim);
    color: var(--bio-green);
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.72rem;
    font-weight: 600;
    display: inline-block;
}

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

/* Contador de resultados */
.result-counter {
    font-size: 0.75rem;
    color: var(--text-muted);
    font-weight: 400;
    margin-left: 8px;
}

/* Búsqueda panel */
.search-panel {
    margin-bottom: 1.2rem;
    overflow: visible;
}

/* Input con icono */
.input-with-icon {
    position: relative;
}

.input-with-icon i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    font-size: 0.8rem;
    pointer-events: none;
}

.input-with-icon input {
    padding-left: 32px;
}

/* Estado vacío */
.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 2.5rem;
    margin-bottom: 0.8rem;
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
}

@media (max-width: 768px) {
    .panel-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .avatar {
        width: 32px;
        height: 32px;
    }
    
    .data-table tbody td {
        padding: 0.75rem;
    }
}
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>

<!-- Barra de búsqueda -->
<div class="panel search-panel anim-fade">
  <div style="padding: 1.2rem 1.5rem">
    <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
      <div style="flex:1;min-width:200px">
        <label class="field-label">
          <i class="fa-regular fa-user"></i> Buscar estudiante
        </label>
        <div class="input-with-icon">
          <i class="fa-solid fa-search"></i>
          <input name="q" value="<?=htmlspecialchars($buscar)?>" placeholder="Nombre o email..." class="field-input">
        </div>
      </div>
      <div>
        <label class="field-label">
          <i class="fa-solid fa-layer-group"></i> Grupo
        </label>
        <select name="grupo" class="field-input" style="min-width:160px">
          <option value="">📁 Todos los grupos</option>
          <option value="-1" <?=$fgrupo==='-1'?'selected':''?>>📭 Sin grupo</option>
          <?php $grupos->data_seek(0); while($g=$grupos->fetch_assoc()):?>
          <option value="<?=$g['id']?>" <?=$fgrupo==$g['id']?'selected':''?>><?=htmlspecialchars($g['nombre'])?></option>
          <?php endwhile;?>
        </select>
      </div>
      <button type="submit" class="btn-primary">
        <i class="fa-solid fa-filter fa-xs"></i> Filtrar
      </button>
      <?php if($buscar||$fgrupo):?>
      <a href="ver_estudiantes.php" class="btn-secondary">
        <i class="fa-solid fa-xmark fa-xs"></i> Limpiar
      </a>
      <?php endif;?>
    </form>
  </div>
</div>

<div class="panel anim-fade-2">
  <div class="panel-header">
    <div class="panel-title">
      <span class="dot"></span>
      🌱 Estudiantes
      <span class="result-counter">
        <?=$estudiantes->num_rows?> de <?=$total?> <?=$buscar||$fgrupo?'(filtrado)':''?>
      </span>
    </div>
    <a href="grupos.php" class="btn-secondary">
      <i class="fa-solid fa-layer-group fa-xs"></i> Gestionar Grupos
    </a>
  </div>
  
  <?php if($estudiantes->num_rows===0):?>
  <div class="empty-state">
    <i class="fa-regular fa-user-slash"></i>
    <div style="font-weight: 600; margin-bottom: 0.3rem;">No se encontraron estudiantes</div>
    <?php if($buscar):?>
    <div style="font-size: 0.85rem;">para "<?=htmlspecialchars($buscar)?>"</div>
    <?php endif;?>
  </div>
  <?php else:?>
  <table class="data-table">
    <thead>
      <tr>
        <th>Estudiante</th>
        <th>Grupo</th>
        <th>Intentos</th>
        <th>Promedio</th>
        <th>Registro</th>
        <th style="text-align: center">Acciones</th>
      </tr>
    </thead>
    <tbody>
    <?php while($e=$estudiantes->fetch_assoc()): $nc=nota_color($e['prom']??0); ?>
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:12px">
          <div class="avatar">
            <?php if(!empty($e['avatar'])):?>
              <img src="../uploads/avatares/<?=htmlspecialchars($e['avatar'])?>" alt="avatar">
            <?php else:?>
              <?=strtoupper(mb_substr($e['nombre'],0,1))?>
            <?php endif;?>
          </div>
          <div>
            <div style="font-weight:600; color: var(--bio-green);">
              <?=htmlspecialchars($e['nombre'])?>
            </div>
            <div style="font-size:.7rem;color:var(--text-muted)">
              <i class="fa-regular fa-envelope"></i> <?=htmlspecialchars($e['email'])?>
            </div>
          </div>
        </div>
      </td>
      <td>
        <?php if($e['gnom']):?>
        <span class="grupo-badge">
          <i class="fa-regular fa-folder"></i> <?=htmlspecialchars($e['gnom'])?>
        </span>
        <?php else:?>
        <span style="color:var(--text-muted);font-size:.8rem">
          <i class="fa-regular fa-folder-open"></i> Sin grupo
        </span>
        <?php endif;?>
      </td>
      <td>
        <span style="font-family:'Rajdhani',sans-serif;font-size:1.2rem;font-weight:800;color:var(--bio-green)">
          <?=$e['intentos']?>
        </span>
      </td>
      <td>
        <?php if($e['prom']):?>
        <span class="nota-badge <?=$nc['label']?>">
          <i class="fa-regular fa-star"></i> <?=number_format($e['prom'],2)?>
        </span>
        <?php else:?>
        <span style="color:var(--text-muted)">—</span>
        <?php endif;?>
      </td>
      <td style="color:var(--text-muted);font-size:.78rem">
        <i class="fa-regular fa-calendar"></i> <?=date('d M Y',strtotime($e['fecha_registro']??'now'))?>
      </td>
      <td style="text-align: center">
        <div style="display:flex;gap:6px;justify-content:center">
          <a href="perfil_estudiante.php?id=<?=$e['id']?>" class="btn-icon" title="Ver perfil">
            <i class="fa-solid fa-eye fa-xs"></i>
          </a>
          <a href="ver_resultados.php?est=<?=$e['id']?>" class="btn-icon" title="Ver notas">
            <i class="fa-solid fa-chart-bar fa-xs"></i>
          </a>
        </div>
      </td>
    </tr>
    <?php endwhile;?>
    </tbody>
  </table>
  <?php endif;?>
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