<?php
session_start();
include("config/database.php");

$msg_ok = $msg_err = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre  = $conn->real_escape_string(trim($_POST['nombre'] ?? ''));
    $correo  = $conn->real_escape_string(trim($_POST['correo'] ?? ''));
    $asunto  = $conn->real_escape_string(trim($_POST['asunto'] ?? ''));
    $mensaje = $conn->real_escape_string(trim($_POST['mensaje'] ?? ''));

    if ($nombre && $correo && $asunto && $mensaje) {
        // Buscar el primer admin disponible como destinatario
        $admin = $conn->query("SELECT id FROM usuarios WHERE rol='admin' LIMIT 1")->fetch_assoc();

        if ($admin) {
            $dest_id = $admin['id'];

            // Si el visitante está logueado, usar su ID; si no, usar un ID genérico (0)
            $rem_id = isset($_SESSION['usuario']) ? (int)$_SESSION['usuario']['id'] : 0;

            // Guardamos en la tabla mensajes si hay sesión, o en tabla contacto_externo si no
            if ($rem_id > 0) {
                $asunto_esc = $conn->real_escape_string("[$nombre] $asunto");
                $body = $conn->real_escape_string("Nombre: $nombre\nCorreo: $correo\n\n$mensaje");
                $conn->query("INSERT INTO mensajes (remitente_id, destinatario_id, asunto, mensaje)
                              VALUES ($rem_id, $dest_id, '$asunto_esc', '$body')");
            } else {
                // Visitante sin login: guardar en tabla separada
                $conn->query("INSERT INTO contacto_externo (nombre, correo, asunto, mensaje)
                              VALUES ('$nombre', '$correo', '$asunto', '$mensaje')") ;
            }
            $msg_ok = true;
        }
    } else {
        $msg_err = "Por favor completa todos los campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Contacto | Bioquizzes</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="css/app.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;700;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<style>
:root { --ac: #10b981; --bg: #0f172a; --surf: rgba(30,41,59,.8); --bdr: rgba(255,255,255,.08); }
* { box-sizing: border-box; }
body { background: var(--bg); color: #e2e8f0; font-family: 'Inter', sans-serif; min-height: 100vh;
       background-image: radial-gradient(ellipse at 20% 50%, rgba(16,185,129,.07) 0%, transparent 60%),
                         radial-gradient(ellipse at 80% 20%, rgba(99,102,241,.07) 0%, transparent 50%); }
/* NAV */
.navbar { background: rgba(15,23,42,.9); backdrop-filter: blur(12px); border-bottom: 1px solid var(--bdr); }
.navbar-brand { font-weight: 900; letter-spacing: 2px; }
.navbar-brand span { color: var(--ac); }
/* HERO */
.hero { padding: 5rem 0 3rem; text-align: center; }
.hero-badge { display: inline-flex; align-items: center; gap: 6px; background: rgba(16,185,129,.1);
  border: 1px solid rgba(16,185,129,.25); color: var(--ac); padding: 5px 14px; border-radius: 30px;
  font-size: .78rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 1.5rem; }
.hero h1 { font-size: 2.8rem; font-weight: 900; line-height: 1.1; }
.hero h1 span { color: var(--ac); }
.hero p { color: #94a3b8; max-width: 500px; margin: 1rem auto 0; }
/* GRID */
.contact-grid { display: grid; grid-template-columns: 1fr 1.6fr; gap: 2rem; max-width: 900px; margin: 0 auto 5rem; padding: 0 1rem; }
/* INFO CARDS */
.info-card { background: var(--surf); border: 1px solid var(--bdr); border-radius: 16px; padding: 1.5rem;
             display: flex; align-items: flex-start; gap: 1rem; backdrop-filter: blur(10px); transition: .2s; }
.info-card:hover { border-color: rgba(16,185,129,.3); transform: translateY(-2px); }
.ic-icon { width: 44px; height: 44px; background: rgba(16,185,129,.12); border-radius: 10px;
           display: flex; align-items: center; justify-content: center; color: var(--ac); font-size: 1.1rem; flex-shrink: 0; }
.ic-title { font-weight: 700; font-size: .9rem; margin-bottom: 3px; }
.ic-sub { color: #94a3b8; font-size: .82rem; }
/* FORM CARD */
.form-card { background: var(--surf); border: 1px solid var(--bdr); border-radius: 20px;
             padding: 2.5rem; backdrop-filter: blur(10px); }
.form-card .card-tag { width: 40px; height: 4px; background: var(--ac); border-radius: 2px; margin-bottom: 1.5rem; }
.form-card h4 { font-weight: 800; font-size: 1.3rem; margin-bottom: .3rem; }
.form-card p  { color: #94a3b8; font-size: .85rem; margin-bottom: 1.5rem; }
.flabel { font-size: .8rem; color: #94a3b8; font-weight: 600; margin-bottom: .4rem; }
.form-control, .form-select {
    background: rgba(15,23,42,.8); border: 1px solid rgba(255,255,255,.1);
    color: #e2e8f0; border-radius: 10px; padding: .65rem 1rem; font-size: .9rem; }
.form-control:focus, .form-select:focus {
    background: rgba(15,23,42,1); color: #fff; border-color: var(--ac);
    box-shadow: 0 0 0 3px rgba(16,185,129,.15); }
.form-control::placeholder { color: #475569; }
.btn-enviar { background: var(--ac); border: none; color: #fff; width: 100%; padding: .8rem;
              border-radius: 10px; font-weight: 700; font-size: .95rem; cursor: pointer; transition: .2s;
              display: flex; align-items: center; justify-content: center; gap: 8px; }
.btn-enviar:hover { background: #059669; transform: translateY(-1px); box-shadow: 0 8px 25px rgba(16,185,129,.3); }
/* SUCCESS */
.success-card { text-align: center; padding: 3rem 2rem; }
.success-icon { width: 70px; height: 70px; background: rgba(16,185,129,.15); border-radius: 50%;
                display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem;
                font-size: 1.8rem; color: var(--ac); }
/* ALERT ERROR */
.aerr { background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.3); color: #fca5a5;
        border-radius: 10px; padding: .8rem 1rem; font-size: .85rem; margin-bottom: 1rem; }
/* LOGIN HINT */
.login-hint { background: rgba(99,102,241,.08); border: 1px solid rgba(99,102,241,.2);
              border-radius: 10px; padding: .8rem 1rem; font-size: .82rem; color: #a5b4fc; margin-bottom: 1.2rem; }
.login-hint a { color: #818cf8; font-weight: 600; }
/* FOOTER */
footer { border-top: 1px solid var(--bdr); padding: 1.5rem 0; text-align: center; color: #475569; font-size: .82rem; }
@media(max-width:768px){
  .contact-grid { grid-template-columns: 1fr; }
  .hero h1 { font-size: 2rem; }
}
</style>
</head>
<body>

<!-- NAV -->
<nav class="navbar navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand" href="index.php">BIO<span>QUIZZES</span></a>
    <div class="d-flex gap-2">
      <a href="index.php" class="btn btn-outline-light btn-sm">Inicio</a>
      <?php if(isset($_SESSION['usuario'])): ?>
        <a href="<?=$_SESSION['usuario']['rol']==='admin'?'admin/dashboard.php':'estudiante/dashboard.php'?>" class="btn btn-primary btn-sm">Mi Panel</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-primary btn-sm">Iniciar Sesión</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- HERO -->
<div class="hero">
  <div class="hero-badge"><i class="fa-solid fa-headset"></i> Soporte Académico</div>
  <h1>¿Tienes alguna <span>pregunta</span>?</h1>
  <p>Escríbele directamente al docente. Respondemos a la brevedad posible.</p>
</div>

<!-- GRID -->
<div class="contact-grid">

  <!-- COLUMNA IZQUIERDA: Info -->
  <div class="d-flex flex-column gap-3">
    <div class="info-card">
      <div class="ic-icon"><i class="fa-solid fa-envelope"></i></div>
      <div>
        <div class="ic-title">Correo</div>
        <div class="ic-sub">jose@gmail.com</div>
      </div>
    </div>
    <div class="info-card">
      <div class="ic-icon"><i class="fa-solid fa-clock"></i></div>
      <div>
        <div class="ic-title">Horario de atención</div>
        <div class="ic-sub">Lunes a Viernes<br>8:00 AM – 5:00 PM</div>
      </div>
    </div>
    <div class="info-card">
      <div class="ic-icon"><i class="fa-solid fa-graduation-cap"></i></div>
      <div>
        <div class="ic-title">Plataforma</div>
        <div class="ic-sub">UV Virtual — Bioquímica<br>Universidad del Valle</div>
      </div>
    </div>
    <div class="info-card">
      <div class="ic-icon"><i class="fa-solid fa-circle-info"></i></div>
      <div>
        <div class="ic-title">¿Eres estudiante?</div>
        <div class="ic-sub">Inicia sesión para enviar mensajes directamente desde tu panel.</div>
      </div>
    </div>
  </div>

  <!-- COLUMNA DERECHA: Formulario -->
  <div class="form-card">
    <?php if($msg_ok): ?>
    <!-- ÉXITO -->
    <div class="success-card">
      <div class="success-icon"><i class="fa-solid fa-check"></i></div>
      <h5 class="fw-bold mb-2">¡Mensaje enviado!</h5>
      <p style="color:#94a3b8;font-size:.9rem">Tu mensaje fue recibido correctamente. El docente te responderá pronto.</p>
      <a href="contacto.php" class="btn-enviar mt-3" style="max-width:200px;margin:1rem auto 0;text-decoration:none">
        <i class="fa-solid fa-arrow-left"></i> Volver
      </a>
    </div>
    <?php else: ?>

    <div class="card-tag"></div>
    <h4>Enviar Mensaje</h4>
    <p>Completa el formulario y nos pondremos en contacto contigo.</p>

    <?php if($msg_err): ?>
    <div class="aerr"><i class="fa-solid fa-circle-exclamation me-1"></i><?=$msg_err?></div>
    <?php endif; ?>

    <?php if(!isset($_SESSION['usuario'])): ?>
    <div class="login-hint">
      <i class="fa-solid fa-circle-info me-1"></i>
      ¿Tienes cuenta? <a href="login.php">Inicia sesión</a> para enviar mensajes desde tu bandeja personal.
    </div>
    <?php endif; ?>

    <form method="POST">
      <div class="row g-3">
        <div class="col-12">
          <label class="flabel">Nombre completo</label>
          <input type="text" name="nombre" class="form-control"
            value="<?=isset($_SESSION['usuario'])?htmlspecialchars($_SESSION['usuario']['nombre']):''?>"
            placeholder="Tu nombre" required>
        </div>
        <div class="col-12">
          <label class="flabel">Correo electrónico</label>
          <input type="email" name="correo" class="form-control"
            value="<?=isset($_SESSION['usuario'])?htmlspecialchars($_SESSION['usuario']['email']??''):''?>"
            placeholder="tu@correo.com" required>
        </div>
        <div class="col-12">
          <label class="flabel">Asunto</label>
          <input type="text" name="asunto" class="form-control" placeholder="¿Sobre qué quieres consultar?" required maxlength="255">
        </div>
        <div class="col-12">
          <label class="flabel">Mensaje</label>
          <textarea name="mensaje" class="form-control" rows="5" placeholder="Describe tu consulta con detalle..." required style="resize:vertical"></textarea>
        </div>
        <div class="col-12 mt-1">
          <button type="submit" class="btn-enviar">
            <i class="fa-solid fa-paper-plane"></i> Enviar Mensaje
          </button>
        </div>
      </div>
    </form>
    <?php endif; ?>
  </div>

</div>

<footer>
  <div class="container">&copy; 2026 Bioquizzes — Todos los derechos reservados.</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
