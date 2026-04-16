<?php
session_start();
include("config/database.php");
include("includes/helpers.php");

if (!isset($_SESSION['usuario'])) { header("Location: login.php"); exit(); }

$u   = $conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario'] = $u;
$uid = $u['id'];
$rol = $u['rol'];
$nom = $u['nombre'];
$tema = $u['tema'] ?? 'dark';

// Enviar / Responder
$msg_ok = $msg_err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action']??'', ['enviar','responder'])) {
    $dest  = (int)($_POST['destinatario_id'] ?? 0);
    $asunt = $conn->real_escape_string(trim($_POST['asunto'] ?? ''));
    $body  = $conn->real_escape_string(trim($_POST['mensaje'] ?? ''));
    if ($dest && $asunt && $body) {
        if ($conn->query("SELECT id FROM usuarios WHERE id=$dest")->num_rows > 0) {
            $conn->query("INSERT INTO mensajes (remitente_id,destinatario_id,asunto,mensaje) VALUES ($uid,$dest,'$asunt','$body')");
            $msg_ok = "Mensaje enviado correctamente.";
        } else { $msg_err = "Destinatario no encontrado."; }
    } else { $msg_err = "Completa todos los campos."; }
}

// Marcar leído
if (isset($_GET['leer']) && is_numeric($_GET['leer'])) {
    $conn->query("UPDATE mensajes SET leido=1 WHERE id=".(int)$_GET['leer']." AND destinatario_id=$uid");
}

$vista  = $_GET['vista'] ?? 'recibidos';
$ver_id = isset($_GET['ver']) ? (int)$_GET['ver'] : 0;

// Detalle
$detalle = null;
if ($vista === 'ver' && $ver_id) {
    $r = $conn->query("SELECT m.*,u.nombre AS rnom,u.rol AS rrol FROM mensajes m
        JOIN usuarios u ON u.id=m.remitente_id
        WHERE m.id=$ver_id AND (m.destinatario_id=$uid OR m.remitente_id=$uid)");
    $detalle = $r->fetch_assoc();
    if ($detalle && $detalle['destinatario_id']==$uid && !$detalle['leido'])
        $conn->query("UPDATE mensajes SET leido=1 WHERE id=$ver_id");
}

$recibidos = $conn->query("SELECT m.*,u.nombre AS rnom FROM mensajes m
    JOIN usuarios u ON u.id=m.remitente_id WHERE m.destinatario_id=$uid ORDER BY m.fecha DESC");
$enviados  = $conn->query("SELECT m.*,u.nombre AS dnom FROM mensajes m
    JOIN usuarios u ON u.id=m.destinatario_id WHERE m.remitente_id=$uid ORDER BY m.fecha DESC");
$no_leidos = mensajes_no_leidos($conn, $uid);

if ($rol === 'admin')
    $destinatarios = $conn->query("SELECT id,nombre,rol FROM usuarios WHERE id!=$uid ORDER BY nombre");
else
    $destinatarios = $conn->query("SELECT id,nombre,rol FROM usuarios WHERE rol='admin' ORDER BY nombre");

// For sidebar includes
$page_active = 'mensajes';
$page_title  = 'Bandeja de <span>Mensajes</span>';
$page_subtitle = '';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mensajes | BIOQUIZZES</title>
<?php if($rol==='admin'): include('includes/head_admin_root.php'); else: include('includes/head_estudiante_root.php'); endif; ?>
<style>
/* ===== BIOLOGY THEME - PROFESSIONAL STYLES ===== */
/* Variables para tema claro */
:root {
    --bg-primary: #f5f7fa;
    --bg-card: #ffffff;
    --bg-input: #ffffff;
    --surface: #ffffff;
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
    --surface: #141824;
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

/* Alertas */
.alert-flash {
    border-radius: 16px;
    padding: 1rem 1.5rem;
    margin-bottom: 1rem;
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

/* Mensajes layout */
.msg-layout { 
    display: grid; 
    grid-template-columns: 300px 1fr; 
    gap: 1.2rem; 
    height: calc(100vh - 160px); 
}

@media (max-width: 768px) {
    .msg-layout { 
        grid-template-columns: 1fr; 
        height: auto;
        gap: 1rem;
    }
}

.msg-list-panel { 
    background: var(--surface); 
    border: 1px solid var(--border-dim); 
    border-radius: 20px; 
    display: flex; 
    flex-direction: column; 
    overflow: hidden; 
    box-shadow: var(--shadow-sm);
}

.msg-tabs { 
    display: flex; 
    border-bottom: 2px solid var(--border-dim); 
}

.msg-tab { 
    flex: 1; 
    padding: 0.8rem; 
    background: none; 
    border: none; 
    color: var(--text-muted); 
    font-size: 0.82rem; 
    font-weight: 600; 
    cursor: pointer; 
    transition: 0.2s; 
    text-decoration: none; 
    text-align: center; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    gap: 6px; 
}

.msg-tab.active { 
    color: var(--bio-green); 
    border-bottom: 2px solid var(--bio-green); 
}

.msg-tab:hover { 
    color: var(--text-primary); 
}

.msg-scroll { 
    overflow-y: auto; 
    flex: 1; 
}

.msg-item { 
    padding: 0.9rem 1.1rem; 
    border-bottom: 1px solid var(--border-dim); 
    text-decoration: none; 
    display: block; 
    transition: 0.15s; 
    color: var(--text-primary); 
}

.msg-item:hover { 
    background: var(--bio-green-dim); 
}

.msg-item.unread { 
    border-left: 3px solid var(--bio-green); 
    background: var(--bio-green-dim);
}

.msg-item.selected { 
    background: var(--bio-green-dim);
    border-left: 3px solid var(--bio-green);
}

.msg-item-name { 
    font-weight: 600; 
    font-size: 0.87rem; 
    color: var(--text-primary); 
}

.msg-item-subj { 
    font-size: 0.78rem; 
    color: var(--text-muted); 
    margin-top: 2px; 
    white-space: nowrap; 
    overflow: hidden; 
    text-overflow: ellipsis; 
}

.msg-item-date { 
    font-size: 0.7rem; 
    color: var(--text-muted); 
    margin-top: 3px; 
}

.msg-detail-panel { 
    background: var(--surface); 
    border: 1px solid var(--border-dim); 
    border-radius: 20px; 
    display: flex; 
    flex-direction: column; 
    overflow: hidden; 
    box-shadow: var(--shadow-sm);
}

.msg-detail-head { 
    padding: 1.2rem 1.5rem; 
    border-bottom: 2px solid var(--border-dim); 
    background: var(--surface);
}

.msg-detail-body { 
    padding: 1.5rem; 
    flex: 1; 
    overflow-y: auto; 
}

.msg-detail-foot { 
    padding: 1rem 1.5rem; 
    border-top: 1px solid var(--border-dim); 
    display: flex; 
    gap: 0.5rem; 
    flex-wrap: wrap; 
    background: var(--surface);
}

.msg-empty { 
    display: flex; 
    flex-direction: column; 
    align-items: center; 
    justify-content: center; 
    height: 100%; 
    color: var(--text-muted); 
    gap: 0.5rem; 
}

.msg-body-text { 
    background: var(--surface2); 
    border: 1px solid var(--border-dim); 
    border-radius: 12px; 
    padding: 1.2rem; 
    line-height: 1.7; 
    font-size: 0.92rem; 
    white-space: pre-wrap; 
    word-wrap: break-word; 
    color: var(--text-primary); 
}

.msg-reply-box { 
    background: var(--surface2); 
    border-radius: 12px; 
    padding: 1.2rem; 
    margin-top: 1rem; 
    border: 1px solid var(--border-dim); 
}

.role-badge { 
    font-size: 0.68rem; 
    padding: 2px 8px; 
    border-radius: 20px; 
    font-weight: 700; 
    text-transform: uppercase; 
}

.role-admin { 
    background: rgba(56, 189, 248, 0.12); 
    color: var(--blue); 
    border: 1px solid rgba(56, 189, 248, 0.25); 
}

.role-est { 
    background: var(--bio-green-dim); 
    color: var(--bio-green); 
    border: 1px solid rgba(118, 185, 0, 0.3); 
}

.nav-badge {
    background: var(--bio-green);
    color: white;
    font-size: 0.7rem;
    padding: 2px 6px;
    border-radius: 20px;
    margin-left: 4px;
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

/* Animaciones */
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
</style>
</head>
<body>
<?php if($rol==='admin'): include('includes/sidebar_admin_root.php'); else: include('includes/sidebar_estudiante_root.php'); endif; ?>

<main class="main">
<?php include('includes/topbar.php'); ?>

<?php if($msg_ok):?><div class="alert-flash alert-ok anim-fade"><i class="fa-solid fa-check fa-sm"></i> <?=htmlspecialchars($msg_ok)?></div><?php endif;?>
<?php if($msg_err):?><div class="alert-flash alert-err anim-fade"><i class="fa-solid fa-xmark fa-sm"></i> <?=htmlspecialchars($msg_err)?></div><?php endif;?>

<div class="msg-layout">
<!-- LISTA IZQUIERDA -->
<div class="msg-list-panel">
  <div class="msg-tabs">
    <a href="mensajes.php?vista=recibidos" class="msg-tab <?=in_array($vista,['recibidos','ver','nuevo'])?'active':''?>">
      <i class="fa-solid fa-inbox fa-xs"></i> Recibidos
      <?php if($no_leidos>0):?><span class="nav-badge"><?=$no_leidos?></span><?php endif;?>
    </a>
    <a href="mensajes.php?vista=enviados" class="msg-tab <?=$vista==='enviados'?'active':''?>">
      <i class="fa-solid fa-paper-plane fa-xs"></i> Enviados
    </a>
  </div>
  <div class="msg-scroll">
  <?php
  $cnt=0;
  if(in_array($vista,['recibidos','ver','nuevo'])){
      while($m=$recibidos->fetch_assoc()){
          $cnt++;
          $cls=($m['leido']?'':' unread').($ver_id==$m['id']?' selected':'');
          echo '<a href="mensajes.php?vista=ver&ver='.$m['id'].'&leer='.$m['id'].'" class="msg-item'.$cls.'">';
          echo '<div class="msg-item-name">'.(!$m['leido']?'<span style="color:var(--bio-green)">●</span> ':'').htmlspecialchars($m['rnom']).'</div>';
          echo '<div class="msg-item-subj">'.htmlspecialchars($m['asunto']).'</div>';
          echo '<div class="msg-item-date"><i class="fa-regular fa-clock fa-xs"></i> '.date('d M Y H:i',strtotime($m['fecha'])).'</div></a>';
      }
      if(!$cnt) echo '<div style="padding:2.5rem;text-align:center;color:var(--text-muted);font-size:.85rem"><i class="fa-regular fa-envelope" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3"></i>Sin mensajes recibidos</div>';
  } else {
      while($m=$enviados->fetch_assoc()){
          $cnt++; $cls=($ver_id==$m['id']?' selected':'');
          echo '<a href="mensajes.php?vista=ver&ver='.$m['id'].'" class="msg-item'.$cls.'">';
          echo '<div class="msg-item-name"><i class="fa-solid fa-arrow-right fa-xs" style="color:var(--text-muted)"></i> '.htmlspecialchars($m['dnom']).'</div>';
          echo '<div class="msg-item-subj">'.htmlspecialchars($m['asunto']).'</div>';
          echo '<div class="msg-item-date"><i class="fa-regular fa-clock fa-xs"></i> '.date('d M Y H:i',strtotime($m['fecha'])).'</div></a>';
      }
      if(!$cnt) echo '<div style="padding:2.5rem;text-align:center;color:var(--text-muted);font-size:.85rem"><i class="fa-solid fa-paper-plane" style="font-size:2rem;display:block;margin-bottom:.5rem;opacity:.3"></i>No has enviado mensajes</div>';
  }
  ?>
  </div>
</div>

<!-- PANEL DERECHO -->
<div class="msg-detail-panel">
<?php if($vista==='nuevo'): ?>
  <div class="msg-detail-head">
    <div style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1rem;letter-spacing:1px;text-transform:uppercase;color:var(--text-primary)">
      <i class="fa-solid fa-pen-to-square fa-sm" style="color:var(--bio-green);margin-right:6px"></i>Nuevo Mensaje
    </div>
  </div>
  <div class="msg-detail-body">
    <form method="POST" action="mensajes.php?vista=recibidos">
      <input type="hidden" name="action" value="enviar">
      <div style="margin-bottom:1rem">
        <label class="field-label"><i class="fa-regular fa-user"></i> Para</label>
        <select name="destinatario_id" class="field-input" required>
          <option value="">— Selecciona destinatario —</option>
          <?php while($d=$destinatarios->fetch_assoc()):?>
          <option value="<?=$d['id']?>"><?=htmlspecialchars($d['nombre'])?> (<?=$d['rol']==='admin'?'Docente':'Estudiante'?>)</option>
          <?php endwhile;?>
        </select>
      </div>
      <div style="margin-bottom:1rem">
        <label class="field-label"><i class="fa-regular fa-tag"></i> Asunto</label>
        <input type="text" name="asunto" class="field-input" placeholder="Asunto del mensaje..." required maxlength="255">
      </div>
      <div style="margin-bottom:1.2rem">
        <label class="field-label"><i class="fa-regular fa-message"></i> Mensaje</label>
        <textarea name="mensaje" class="field-input" rows="8" placeholder="Escribe tu mensaje aquí..." required style="resize:vertical"></textarea>
      </div>
      <div style="display:flex;gap:8px">
        <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane fa-xs"></i> Enviar</button>
        <a href="mensajes.php" class="btn-secondary">Cancelar</a>
      </div>
    </form>
  </div>

<?php elseif($vista==='ver' && $detalle): ?>
  <div class="msg-detail-head">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.8rem">
      <div>
        <div style="font-weight:700;font-size:1rem;color:var(--text-primary);margin-bottom:.4rem">
          <i class="fa-regular fa-envelope" style="color:var(--bio-green);margin-right:6px"></i>
          <?=htmlspecialchars($detalle['asunto'])?>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
          <span style="font-size:.82rem;color:var(--text-muted)">De: <strong style="color:var(--text-primary)"><?=htmlspecialchars($detalle['rnom'])?></strong></span>
          <span class="role-badge <?=$detalle['rrol']==='admin'?'role-admin':'role-est'?>"><?=$detalle['rrol']==='admin'?'Docente':'Estudiante'?></span>
          <span style="font-size:.75rem;color:var(--text-muted)"><i class="fa-regular fa-clock fa-xs"></i> <?=date('d M Y H:i',strtotime($detalle['fecha']))?></span>
        </div>
      </div>
      <a href="mensajes.php?vista=<?=$detalle['remitente_id']==$uid?'enviados':'recibidos'?>" class="btn-secondary" style="font-size:.75rem;padding:.38rem .8rem"><i class="fa-solid fa-arrow-left fa-xs"></i> Volver</a>
    </div>
  </div>
  <div class="msg-detail-body">
    <div class="msg-body-text"><?=nl2br(htmlspecialchars($detalle['mensaje']))?></div>
    <?php if($detalle['destinatario_id']==$uid): ?>
    <div class="msg-reply-box" id="rb" style="display:none">
      <div style="font-size:.82rem;font-weight:700;color:var(--bio-green);margin-bottom:.8rem"><i class="fa-solid fa-reply fa-xs"></i> Responder</div>
      <form method="POST">
        <input type="hidden" name="action" value="responder">
        <input type="hidden" name="destinatario_id" value="<?=$detalle['remitente_id']?>">
        <input type="hidden" name="asunto" value="Re: <?=htmlspecialchars(addslashes($detalle['asunto']))?>">
        <textarea name="mensaje" class="field-input" rows="4" placeholder="Escribe tu respuesta..." required style="resize:vertical;margin-bottom:.8rem"></textarea>
        <div style="display:flex;gap:8px">
          <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane fa-xs"></i> Enviar</button>
          <button type="button" class="btn-secondary" onclick="document.getElementById('rb').style.display='none'">Cancelar</button>
        </div>
      </form>
    </div>
    <?php endif; ?>
  </div>
  <div class="msg-detail-foot">
    <?php if($detalle['destinatario_id']==$uid): ?>
    <button class="btn-primary" onclick="var b=document.getElementById('rb');b.style.display='block';b.scrollIntoView({behavior:'smooth'})">
      <i class="fa-solid fa-reply fa-xs"></i> Responder
    </button>
    <?php endif; ?>
    <a href="mensajes.php?vista=nuevo" class="btn-secondary"><i class="fa-solid fa-pen-to-square fa-xs"></i> Nuevo mensaje</a>
  </div>

<?php else: ?>
  <div class="msg-empty">
    <i class="fa-regular fa-envelope" style="font-size:3rem;opacity:.15"></i>
    <div style="color:var(--text-muted);font-size:.9rem">Selecciona un mensaje para leerlo</div>
    <a href="mensajes.php?vista=nuevo" class="btn-primary" style="margin-top:.5rem"><i class="fa-solid fa-pen-to-square fa-xs"></i> Nuevo Mensaje</a>
  </div>
<?php endif; ?>
</div>

</div><!-- msg-layout -->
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
            
            fetch('ajax/cambiar_tema.php', {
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
                    fetch('ajax/cambiar_tema.php', {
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