<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$uid=(int)$_SESSION['usuario']['id'];
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['id'])){
    $id=(int)$_POST['id'];
    $titulo=$conn->query("SELECT titulo FROM cuestionarios WHERE id=$id")->fetch_assoc()['titulo']??'';
    // Delete child records manually to avoid FK constraint errors
    // 1. Delete respuestas_intento for all intentos of this quiz
    $conn->query("DELETE ri FROM respuestas_intento ri JOIN intentos i ON i.id=ri.intento_id WHERE i.cuestionario_id=$id");
    // 2. Delete intentos
    $conn->query("DELETE FROM intentos WHERE cuestionario_id=$id");
    // 3. Delete preguntas (also cascades respuestas_intento but we already cleared them)
    $conn->query("DELETE FROM preguntas WHERE cuestionario_id=$id");
    // 4. Delete notificaciones related to this quiz
    $conn->query("DELETE FROM notificaciones WHERE url LIKE '%id=$id%'");
    // 5. Now delete the quiz
    $conn->query("DELETE FROM cuestionarios WHERE id=$id");
    log_actividad($conn,$uid,'eliminar_cuestionario',"Quiz ID $id: $titulo");
    header('Location: dashboard.php?msg=eliminado'); exit();
}
// GET: mostrar confirmación
$id=(int)($_GET['id']??0);
$quiz=$conn->query("SELECT * FROM cuestionarios WHERE id=$id")->fetch_assoc();
if(!$quiz){header('Location: dashboard.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=$uid")->fetch_assoc();
$tema=$u['tema']??'dark';
$page_title='Confirmar Eliminación'; $page_subtitle='Admin › Eliminar Quiz'; $page_active='';
?><!DOCTYPE html><html lang="es" data-tema="<?=$tema?>"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Eliminar | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
</head><body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>
<div style="max-width:500px;margin:3rem auto;text-align:center">
  <div class="panel" style="padding:2.5rem">
    <div style="width:56px;height:56px;background:var(--red-dim);border:1px solid rgba(224,82,82,.4);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 1.2rem"><i class="fa-solid fa-trash fa-lg" style="color:var(--red)"></i></div>
    <div style="font-family:'Rajdhani',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:.5rem">¿Eliminar cuestionario?</div>
    <div style="color:var(--text-muted);font-size:.88rem;margin-bottom:1.8rem">
      Estás a punto de eliminar <strong style="color:var(--text)"><?=htmlspecialchars($quiz['titulo'])?></strong> y todas sus preguntas e intentos. Esta acción no se puede deshacer.
    </div>
    <div style="display:flex;gap:10px;justify-content:center">
      <a href="dashboard.php" class="btn-secondary"><i class="fa-solid fa-arrow-left fa-xs"></i> Cancelar</a>
      <form method="POST" style="display:inline">
        <input type="hidden" name="id" value="<?=$id?>">
        <button type="submit" class="btn-danger"><i class="fa-solid fa-trash fa-xs"></i> Sí, eliminar</button>
      </form>
    </div>
  </div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
