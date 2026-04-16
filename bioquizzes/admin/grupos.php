<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$ok=''; $err='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['crear_grupo'])){
    $nombre=$conn->real_escape_string(trim($_POST['nombre']));
    $desc=$conn->real_escape_string(trim($_POST['descripcion']??''));
    if(!$nombre) $err='El nombre es obligatorio.';
    else { $conn->query("INSERT INTO grupos (nombre,descripcion,creado_por) VALUES ('$nombre','$desc',$uid)"); $ok='Grupo creado.'; }
  } elseif(isset($_POST['asignar'])){
    $eid=(int)$_POST['estudiante_id']; $gid=(int)$_POST['grupo_id'];
    $conn->query("UPDATE usuarios SET grupo_id=".($gid?$gid:'NULL')." WHERE id=$eid AND rol='estudiante'");
    $ok='Asignación actualizada.';
  } elseif(isset($_POST['eliminar_grupo'])){
    $gid=(int)$_POST['gid'];
    $conn->query("UPDATE usuarios SET grupo_id=NULL WHERE grupo_id=$gid");
    $conn->query("DELETE FROM grupos WHERE id=$gid");
    $ok='Grupo eliminado.';
  }
}

$buscar=$_GET['q']??'';
$fgrupo=(int)($_GET['grupo']??0);
$where_e="WHERE u.rol='estudiante'";
if($buscar) $where_e.=" AND (u.nombre LIKE '%".$conn->real_escape_string($buscar)."%' OR u.email LIKE '%".$conn->real_escape_string($buscar)."%')";
if($fgrupo) $where_e.=" AND u.grupo_id=$fgrupo";

$grupos=$conn->query("SELECT g.*,COUNT(u.id) total FROM grupos g LEFT JOIN usuarios u ON u.grupo_id=g.id GROUP BY g.id ORDER BY g.nombre");
$estudiantes=$conn->query("SELECT u.*,g.nombre gnom FROM usuarios u LEFT JOIN grupos g ON g.id=u.grupo_id $where_e ORDER BY u.nombre");

$page_active='grupos'; $page_title='<span>Grupos</span>'; $page_subtitle='Admin › Grupos';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Grupos | BIOQUIZZES</title>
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
    
    [style*="display:grid;grid-template-columns:280px 1fr"] {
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
    margin-bottom: 1rem;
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
}

.btn-icon:hover {
    background: var(--bio-green-dim);
    border-color: var(--bio-green);
    color: var(--bio-green);
    transform: scale(1.05);
}

.del:hover {
    background: rgba(231, 76, 60, 0.2);
    border-color: var(--red);
    color: var(--red);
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

/* Grupo item */
.grupo-item {
    padding: 0.85rem 1.2rem;
    border-bottom: 1px solid var(--border-dim);
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: all 0.2s ease;
}

.grupo-item:hover {
    background: var(--bio-green-dim);
}

.grupo-nombre {
    font-weight: 600;
    color: var(--bio-green);
    text-decoration: none;
}

.grupo-nombre:hover {
    text-decoration: underline;
}

.grupo-stats {
    font-size: 0.75rem;
    color: var(--text-muted);
    margin-top: 2px;
}

/* Badge de grupo */
.grupo-badge {
    background: var(--bio-green-dim);
    color: var(--bio-green);
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.72rem;
    font-weight: 600;
    display: inline-block;
}

/* Input con icono */
.input-with-icon {
    position: relative;
    flex: 1;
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

/* Empty state */
.empty-state {
    text-align: center;
    padding: 2rem;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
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
    
    .data-table tbody td {
        padding: 0.75rem;
    }
}

/* Búsqueda panel */
.search-section {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--border-dim);
}
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>
<?php if($ok):?><div class="alert-flash alert-ok anim-fade"><i class="fa-solid fa-check fa-sm"></i> <?=htmlspecialchars($ok)?></div><?php endif;?>
<?php if($err):?><div class="alert-flash alert-err anim-fade"><i class="fa-solid fa-xmark fa-sm"></i> <?=htmlspecialchars($err)?></div><?php endif;?>

<div style="display:grid;grid-template-columns:280px 1fr;gap:1.5rem">
  <!-- Panel izquierdo: crear grupo + lista de grupos -->
  <div>
    <div class="panel" style="margin-bottom:1rem">
      <div class="panel-header"><div class="panel-title"><span class="dot"></span> 🌱 Nuevo Grupo</div></div>
      <div style="padding:1.2rem">
        <form method="POST">
          <div style="margin-bottom:.8rem">
            <label class="field-label"><i class="fa-regular fa-tag"></i> Nombre *</label>
            <input name="nombre" class="field-input" placeholder="Ej: 10B, Biología Avanzada" required>
          </div>
          <div style="margin-bottom:1rem">
            <label class="field-label"><i class="fa-regular fa-file-lines"></i> Descripción</label>
            <input name="descripcion" class="field-input" placeholder="Opcional">
          </div>
          <button type="submit" name="crear_grupo" class="btn-primary" style="width:100%">
            <i class="fa-solid fa-plus fa-xs"></i> Crear Grupo
          </button>
        </form>
      </div>
    </div>
    
    <div class="panel">
      <div class="panel-header"><div class="panel-title"><span class="dot"></span> 📁 Grupos (<?=$grupos->num_rows?>)</div></div>
      <?php $grupos->data_seek(0); if($grupos->num_rows===0):?>
      <div class="empty-state">
        <i class="fa-regular fa-folder-open"></i>
        <div>Sin grupos creados</div>
        <div style="font-size:0.75rem;">Crea tu primer grupo para organizar a los estudiantes</div>
      </div>
      <?php else: while($g=$grupos->fetch_assoc()):?>
      <div class="grupo-item">
        <div>
          <a href="?grupo=<?=$g['id']?>" class="grupo-nombre">
            <i class="fa-regular fa-folder"></i> <?=htmlspecialchars($g['nombre'])?>
          </a>
          <div class="grupo-stats">
            <i class="fa-regular fa-user"></i> <?=$g['total']?> estudiante<?=$g['total']!=1?'s':''?>
          </div>
        </div>
        <form method="POST">
          <input type="hidden" name="gid" value="<?=$g['id']?>">
          <button type="submit" name="eliminar_grupo" class="btn-icon del" onclick="return confirm('¿Eliminar grupo? Los estudiantes serán removidos del grupo.')">
            <i class="fa-solid fa-trash fa-xs"></i>
          </button>
        </form>
      </div>
      <?php endwhile; endif;?>
    </div>
  </div>

  <!-- Panel derecho: estudiantes y asignación -->
  <div class="panel">
    <div class="panel-header">
      <div class="panel-title">
        <span class="dot"></span>
        🧑‍🎓 Estudiantes 
        <?php if($fgrupo):?>
        <span class="grupo-badge" style="margin-left: 8px;">
          <i class="fa-regular fa-folder"></i> <?=htmlspecialchars($conn->query("SELECT nombre FROM grupos WHERE id=$fgrupo")->fetch_assoc()['nombre']??'')?>
        </span>
        <?php endif;?>
      </div>
    </div>
    
    <!-- Barra de búsqueda -->
    <div class="search-section">
      <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap">
        <?php if($fgrupo):?><input type="hidden" name="grupo" value="<?=$fgrupo?>"><?php endif;?>
        <div class="input-with-icon" style="flex:1; min-width: 200px;">
          <i class="fa-solid fa-search"></i>
          <input name="q" value="<?=htmlspecialchars($buscar)?>" placeholder="Buscar por nombre o email..." class="field-input">
        </div>
        <button type="submit" class="btn-secondary">
          <i class="fa-solid fa-filter fa-xs"></i> Buscar
        </button>
        <?php if($buscar):?>
        <a href="grupos.php<?=$fgrupo?"?grupo=$fgrupo":''?>" class="btn-secondary">
          <i class="fa-solid fa-xmark fa-xs"></i> Limpiar
        </a>
        <?php endif;?>
      </form>
    </div>
    
    <?php if($estudiantes->num_rows === 0):?>
    <div class="empty-state">
      <i class="fa-regular fa-user-slash"></i>
      <div>No se encontraron estudiantes</div>
      <?php if($buscar):?>
      <div style="font-size:0.8rem;">para "<?=htmlspecialchars($buscar)?>"</div>
      <?php endif;?>
    </div>
    <?php else:?>
    <table class="data-table">
      <thead>
        <tr>
          <th>Estudiante</th>
          <th>Grupo actual</th>
          <th>Cambiar grupo</th>
        </tr>
      </thead>
      <tbody>
      <?php $estudiantes->data_seek(0); while($e=$estudiantes->fetch_assoc()):?>
      <tr>
        <td>
          <div style="font-weight:600; color: var(--bio-green);">
            <i class="fa-regular fa-user"></i> <?=htmlspecialchars($e['nombre'])?>
          </div>
          <div style="font-size:.72rem;color:var(--text-muted)">
            <i class="fa-regular fa-envelope"></i> <?=htmlspecialchars($e['email'])?>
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
          <form method="POST" style="display:flex;gap:8px;align-items:center">
            <input type="hidden" name="estudiante_id" value="<?=$e['id']?>">
            <select name="grupo_id" class="field-input" style="max-width:160px; padding: 0.5rem 0.8rem;">
              <option value="0">📭 Sin grupo</option>
              <?php $grupos->data_seek(0); while($g=$grupos->fetch_assoc()):?>
              <option value="<?=$g['id']?>" <?=$e['grupo_id']==$g['id']?'selected':''?>>
                📁 <?=htmlspecialchars($g['nombre'])?>
              </option>
              <?php endwhile;?>
            </select>
            <button type="submit" name="asignar" class="btn-primary" style="padding:.5rem .9rem;">
              <i class="fa-solid fa-check fa-xs"></i> Asignar
            </button>
          </form>
        </td>
      </tr>
      <?php endwhile;?>
      </tbody>
    </table>
    <?php endif;?>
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