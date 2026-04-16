<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='estudiante'){header('Location: ../login.php');exit();}
$uid=(int)$_SESSION['usuario']['id'];
$u=$conn->query("SELECT * FROM usuarios WHERE id=$uid")->fetch_assoc();
$_SESSION['usuario']=$u; $tema=$u['tema']??'dark';
$ok=''; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(isset($_POST['cambiar_pass'])){
    $actual=$_POST['pass_actual']??''; $nueva=$_POST['pass_nueva']??''; $conf=$_POST['pass_conf']??'';
    if(!password_verify($actual,$u['password'])) $err='Contraseña actual incorrecta.';
    elseif(strlen($nueva)<6) $err='Mínimo 6 caracteres.';
    elseif($nueva!==$conf) $err='Las contraseñas no coinciden.';
    else{$hash=password_hash($nueva,PASSWORD_DEFAULT);$conn->query("UPDATE usuarios SET password='$hash' WHERE id=$uid");$ok='Contraseña actualizada.';}
  }
}
$stats=$conn->query("SELECT COUNT(*) tot,ROUND(AVG(nota),2) prom,MAX(nota) max FROM intentos WHERE estudiante_id=$uid AND es_practica=0")->fetch_assoc();
$recientes=$conn->query("SELECT i.*,c.titulo FROM intentos i JOIN cuestionarios c ON c.id=i.cuestionario_id WHERE i.estudiante_id=$uid AND i.es_practica=0 ORDER BY i.fecha_entrega DESC LIMIT 5");
$page_active='perfil'; $page_title='Mi <span>Perfil</span>'; $page_subtitle='UV Virtual &rsaquo; Perfil';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mi Perfil | BIOQUIZZES</title>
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

/* Stat Cards */
.stat-card {
    background: var(--bg-card);
    border-radius: 16px;
    padding: 0.8rem;
    box-shadow: var(--shadow-sm);
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.stat-label {
    font-size: 0.6rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
    color: var(--text-muted);
    margin-bottom: 0.25rem;
}

.stat-value {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--bio-green);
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

/* Avatar */
.avatar-circle {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: var(--bio-green-dim);
    border: 3px solid var(--bio-green);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Rajdhani', sans-serif;
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--bio-green);
    margin: 0 auto 0.8rem;
    overflow: hidden;
    position: relative;
    cursor: pointer;
    transition: all 0.3s ease;
}

.avatar-circle:hover {
    filter: brightness(0.85);
    transform: scale(1.02);
}

.avatar-overlay {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    opacity: 0;
    transition: opacity 0.2s;
    pointer-events: none;
    background: rgba(0,0,0,0.5);
    color: white;
}

.avatar-circle:hover .avatar-overlay {
    opacity: 1;
}

/* Progress bar */
.avatar-progress {
    display: none;
    width: 100%;
    height: 4px;
    background: var(--border-dim);
    border-radius: 2px;
    margin-top: 0.6rem;
    overflow: hidden;
}

.avatar-progress-bar {
    height: 100%;
    background: var(--bio-green);
    width: 0%;
    transition: width 0.25s;
    border-radius: 2px;
}

.avatar-msg {
    font-size: 0.78rem;
    margin-top: 0.5rem;
    min-height: 1.2em;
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
</style>
</head>
<body>
<?php include('../includes/sidebar_estudiante.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>
<?php if($ok):?><div class="alert-flash alert-ok anim-fade"><i class="fa-solid fa-check fa-sm"></i> <?=htmlspecialchars($ok)?></div><?php endif;?>
<?php if($err):?><div class="alert-flash alert-err anim-fade"><i class="fa-solid fa-xmark fa-sm"></i> <?=htmlspecialchars($err)?></div><?php endif;?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:1.5rem">
  <!-- Columna izquierda: Avatar y estadísticas -->
  <div>
    <div class="panel" style="text-align:center;padding:2rem;margin-bottom:1rem">
      <div class="avatar-circle" id="avatar-circle" title="Clic para cambiar foto" onclick="document.getElementById('avatarInput').click()">
        <?php if(!empty($u['avatar'])):?>
          <img id="avatar-img" src="/bioquizzes/uploads/avatares/<?=htmlspecialchars($u['avatar'])?>" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">
        <?php else:?>
          <span id="avatar-inicial"><?=strtoupper(mb_substr($u['nombre'],0,1))?></span>
        <?php endif;?>
        <div class="avatar-overlay">
          <i class="fa-solid fa-camera"></i>
        </div>
      </div>
      <div class="avatar-progress" id="avatar-progress">
        <div class="avatar-progress-bar" id="avatar-progress-bar"></div>
      </div>
      <div class="avatar-msg" id="avatar-msg">
        <i class="fa-regular fa-image"></i> Clic en la foto para cambiarla
      </div>
      <input type="file" id="avatarInput" accept="image/*" style="display:none">
      <div style="font-family:'Rajdhani',sans-serif;font-size:1.4rem;font-weight:700;margin-top:0.8rem;color:var(--bio-green)">
        <?=htmlspecialchars($u['nombre'])?>
      </div>
      <div style="color:var(--text-muted);font-size:.82rem;margin-top:4px">
        <i class="fa-regular fa-envelope"></i> <?=htmlspecialchars($u['email'])?>
      </div>
      <div style="margin-top:0.5rem;padding:4px 10px;background:var(--bio-green-dim);border-radius:20px;display:inline-block;font-size:0.7rem;color:var(--bio-green)">
        <i class="fa-regular fa-user"></i> Estudiante
      </div>
    </div>
    
    <!-- Stats rápidos -->
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.6rem;margin-bottom:1rem">
      <div class="stat-card" style="text-align:center">
        <div class="stat-label">Promedio</div>
        <div class="stat-value"><?=number_format($stats['prom']??0,2)?></div>
      </div>
      <div class="stat-card" style="text-align:center">
        <div class="stat-label">Intentos</div>
        <div class="stat-value"><?=$stats['tot']??0?></div>
      </div>
      <div class="stat-card" style="text-align:center">
        <div class="stat-label">Mejor</div>
        <div class="stat-value"><?=number_format($stats['max']??0,2)?></div>
      </div>
    </div>
  </div>
  
  <!-- Columna derecha: Cambiar contraseña y últimas entregas -->
  <div>
    <div class="panel" style="margin-bottom:1rem">
      <div class="panel-header">
        <div class="panel-title">
          <span class="dot"></span> 🔐 Cambiar Contraseña
        </div>
      </div>
      <div style="padding:1.5rem;max-width:380px">
        <form method="POST">
          <div style="margin-bottom:.8rem">
            <label class="field-label"><i class="fa-solid fa-lock"></i> Contraseña actual</label>
            <input type="password" name="pass_actual" class="field-input" required>
          </div>
          <div style="margin-bottom:.8rem">
            <label class="field-label"><i class="fa-solid fa-key"></i> Nueva contraseña</label>
            <input type="password" name="pass_nueva" class="field-input" required minlength="6">
          </div>
          <div style="margin-bottom:1rem">
            <label class="field-label"><i class="fa-solid fa-check-double"></i> Confirmar</label>
            <input type="password" name="pass_conf" class="field-input" required>
          </div>
          <button type="submit" name="cambiar_pass" class="btn-primary">
            <i class="fa-solid fa-arrow-right-to-bracket fa-xs"></i> Actualizar Contraseña
          </button>
        </form>
      </div>
    </div>
    
    <div class="panel">
      <div class="panel-header">
        <div class="panel-title">
          <span class="dot"></span> 📋 Últimas Entregas
        </div>
      </div>
      <?php if($recientes->num_rows === 0):?>
      <div style="text-align:center;padding:2rem;color:var(--text-muted)">
        <i class="fa-regular fa-clock" style="font-size:2rem;opacity:0.5;margin-bottom:0.5rem;display:block"></i>
        No hay entregas recientes
      </div>
      <?php else:?>
      <table class="data-table">
        <thead>
          <tr>
            <th>Cuestionario</th>
            <th>Nota</th>
            <th>Fecha</th>
            <th style="text-align:center">Acciones</th>
          </thead>
        <tbody>
        <?php while($r=$recientes->fetch_assoc()): $nc=nota_color($r['nota']);?>
        <tr>
          <td>
            <div style="font-weight:600;color:var(--bio-green)">
              <i class="fa-regular fa-file-lines"></i> <?=htmlspecialchars($r['titulo'])?>
            </div>
           </div>
          <td>
            <span class="nota-badge <?=$nc['label']?>">
              <i class="fa-regular fa-star"></i> <?=number_format($r['nota'],2)?>
            </span>
           </div>
          <td style="font-size:.78rem;color:var(--text-muted)">
            <i class="fa-regular fa-calendar"></i> <?=date('d M Y',strtotime($r['fecha_entrega']))?>
          </td>
          <td style="text-align:center">
            <a href="revisar_intento.php?id=<?=$r['id']?>" class="btn-icon" title="Ver detalles">
              <i class="fa-solid fa-eye fa-xs"></i>
            </a>
          </td>
        </div>
        <?php endwhile;?>
        </tbody>
       </table>
      <?php endif;?>
    </div>
  </div>
</div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Avatar upload
document.getElementById('avatarInput').addEventListener('change',function(){
  var file=this.files[0]; if(!file)return;
  var msgEl=document.getElementById('avatar-msg');
  var prog=document.getElementById('avatar-progress');
  var bar=document.getElementById('avatar-progress-bar');
  var reader=new FileReader();
  reader.onload=function(e){
    var circle=document.getElementById('avatar-circle');
    var existing=document.getElementById('avatar-img');
    var inicial=document.getElementById('avatar-inicial');
    if(existing){
      existing.src=e.target.result;
    } else {
      if(inicial) inicial.remove();
      var img=document.createElement('img');
      img.id='avatar-img';
      img.src=e.target.result;
      img.style.cssText='width:100%;height:100%;object-fit:cover;position:absolute;inset:0';
      circle.insertBefore(img, circle.firstChild);
    }
  };
  reader.readAsDataURL(file);
  msgEl.innerHTML='<i class="fa-solid fa-spinner fa-spin"></i> Subiendo…';
  msgEl.style.color='var(--text-muted)';
  prog.style.display='block';
  bar.style.width='0%';
  var fd=new FormData(); fd.append('avatar',file);
  var xhr=new XMLHttpRequest();
  xhr.open('POST','../ajax/subir_avatar.php');
  xhr.upload.onprogress=function(e){
    if(e.lengthComputable) bar.style.width=Math.round(e.loaded/e.total*100)+'%';
  };
  xhr.onload=function(){
    prog.style.display='none';
    try{
      var res=JSON.parse(xhr.responseText);
      if(res.ok){
        msgEl.innerHTML='<i class="fa-solid fa-check-circle"></i> '+res.msg;
        msgEl.style.color='var(--bio-green)';
        var t='?t='+Date.now();
        var im=document.getElementById('avatar-img');
        if(im) im.src=res.url+t;
        var tbImg=document.querySelector('.user-avatar img');
        var sbImg=document.querySelector('.sidebar-footer img');
        if(tbImg) tbImg.src=res.url+t;
        if(sbImg) sbImg.src=res.url+t;
      } else {
        msgEl.innerHTML='<i class="fa-solid fa-circle-exclamation"></i> '+res.err;
        msgEl.style.color='var(--red)';
      }
    } catch(e){
      msgEl.innerHTML='<i class="fa-solid fa-circle-exclamation"></i> Error del servidor';
      msgEl.style.color='var(--red)';
    }
  };
  xhr.onerror=function(){
    prog.style.display='none';
    msgEl.innerHTML='<i class="fa-solid fa-circle-exclamation"></i> Error de conexión';
    msgEl.style.color='var(--red)';
  };
  xhr.send(fd);
});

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