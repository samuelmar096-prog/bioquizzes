<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$uid=$u['id']; $tema=$u['tema']??'dark';
$ok='';

// Procesar toggle banco
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_banco'], $_POST['pid'])) {
    $pid = (int)$_POST['pid'];
    // Obtener estado actual del banco
    $result = $conn->query("SELECT banco FROM preguntas WHERE id = $pid");
    if($result && $row = $result->fetch_assoc()) {
        $nuevo_banco = $row['banco'] ? 0 : 1;
        $conn->query("UPDATE preguntas SET banco = $nuevo_banco WHERE id = $pid");
        $ok = $nuevo_banco ? 'Pregunta añadida al banco' : 'Pregunta removida del banco';
    }
}

$fq=(int)($_GET['quiz']??0);
$where=$fq?"WHERE p.cuestionario_id=$fq":'';
$pregs=$conn->query("SELECT p.*,c.titulo qtit FROM preguntas p LEFT JOIN cuestionarios c ON c.id=p.cuestionario_id $where ORDER BY p.cuestionario_id,p.id");
$quizzes=$conn->query("SELECT id,titulo FROM cuestionarios ORDER BY titulo");
$page_active=''; $page_title='<span>Preguntas</span>'; $page_subtitle='Admin &rsaquo; Ver Preguntas';
?><!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Preguntas | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
</head><body>
<?php include('../includes/sidebar_admin.php'); ?>

<main class="main">
<?php include('../includes/topbar.php'); ?>
<?php if($ok):?><div class="alert-flash alert-ok"><i class="fa-solid fa-check fa-sm"></i> <?=htmlspecialchars($ok)?></div><?php endif;?>
<div style="display:flex;gap:12px;align-items:flex-end;margin-bottom:1.2rem;flex-wrap:wrap">
  <form method="GET" style="display:flex;gap:8px;align-items:flex-end">
    <div><label class="field-label">Filtrar por quiz</label><select name="quiz" class="field-input" style="min-width:200px"><option value="">Todos</option><?php while($q=$quizzes->fetch_assoc()):?><option value="<?=$q['id']?>" <?=$fq==$q['id']?'selected':''?>><?=htmlspecialchars($q['titulo'])?></option><?php endwhile;?></select></div>
    <button type="submit" class="btn-primary"><i class="fa-solid fa-filter fa-xs"></i> Filtrar</button>
  </form>
  <a href="banco_preguntas.php" class="btn-secondary"><i class="fa-solid fa-database fa-xs"></i> Ver Banco</a>
</div>
<div class="panel anim-fade">
  <div class="panel-header"><div class="panel-title"><span class="dot"></span>Preguntas (<?=$pregs->num_rows?>)</div></div>
  <table class="data-table"><thead><tr><th>#</th><th>Pregunta</th><th>Tipo</th><th>Quiz</th><th>Banco</th></tr></thead><tbody>
  <?php $i=1; while($p=$pregs->fetch_assoc()):?>
   <tr>
    <td><?=$i++?></td>
    <td style="max-width:350px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600"><?=htmlspecialchars($p['pregunta'])?></td>
    <td><span style="font-size:.72rem;background:var(--green-dim);color:var(--green);padding:2px 8px;border-radius:20px"><?=htmlspecialchars($p['tipo'])?></span></td>
    <td style="font-size:.82rem;color:var(--text-muted)"><?=htmlspecialchars($p['qtit']??'—')?></td>
    <td>
      <form method="POST" style="display:inline">
        <input type="hidden" name="pid" value="<?=$p['id']?>">
        <button type="submit" name="toggle_banco" class="btn-icon" title="<?=$p['banco']?'Quitar del banco':'Añadir al banco'?>" style="<?=$p['banco']?'color:var(--green);border-color:var(--green);background:var(--green-dim)':''?>">
          <i class="fa-solid fa-star fa-xs" style="<?=$p['banco']?'':'color:var(--text-muted)'?>"></i>
        </button>
      </form>
    </td>
   </tr>
  <?php endwhile;?>
  </tbody></table>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body></html>