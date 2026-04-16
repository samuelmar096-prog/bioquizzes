<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='estudiante'){header('Location: ../login.php');exit();}
$uid=(int)$_SESSION['usuario']['id'];
$u=$conn->query("SELECT * FROM usuarios WHERE id=$uid")->fetch_assoc();
$tema=$u['tema']??'dark';
$qid=(int)($_GET['id']??0);
$uid_check=(int)$_SESSION['usuario']['id'];
$u_check=$conn->query("SELECT grupo_id FROM usuarios WHERE id=$uid_check")->fetch_assoc();
$gid_check=(int)($u_check['grupo_id']??0);
$quiz=$conn->query("SELECT * FROM cuestionarios WHERE id=$qid")->fetch_assoc();
if(!$quiz){header('Location: dashboard.php');exit();}
// Verify access: quiz must belong to student's group or have no group
if($quiz['grupo_id'] && $quiz['grupo_id'] != $gid_check){header('Location: dashboard.php');exit();}
$est=cuestionario_disponible($quiz);
$restantes=intentos_restantes($conn,$qid,$uid);
$total_preg=$conn->query("SELECT COUNT(*) c FROM preguntas WHERE cuestionario_id=$qid")->fetch_assoc()['c'];
$historial=$conn->query("SELECT * FROM intentos WHERE cuestionario_id=$qid AND estudiante_id=$uid AND es_practica=0 ORDER BY fecha_entrega DESC");
?><!DOCTYPE html><?php /* tema applied by head_estudiante.php */ ?><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instrucciones | UV Virtual</title>
<?php include('../includes/head_estudiante.php'); ?>
</head>
<body>
<?php include('../includes/sidebar_estudiante.php'); ?>
<div style="margin-left:250px;min-height:100vh;padding:3rem 2.5rem">
<div style="max-width:680px;margin:0 auto">
  <a href="dashboard.php" style="display:inline-flex;align-items:center;gap:7px;color:var(--text-muted);text-decoration:none;font-size:.85rem;margin-bottom:2rem"><i class="fa-solid fa-arrow-left fa-xs"></i> Volver al panel</a>
  <div style="background:var(--surface);border:1px solid var(--border-dim);border-radius:16px;overflow:hidden;margin-bottom:1.5rem">
    <div style="background:var(--green);padding:2rem;position:relative">
      <div style="font-family:'Rajdhani',sans-serif;font-size:2rem;font-weight:700;color:#000;line-height:1.2"><?=htmlspecialchars($quiz['titulo'])?></div>
      <?php if($quiz['descripcion']):?><div style="color:#000;opacity:.7;font-size:.9rem;margin-top:.5rem"><?=htmlspecialchars($quiz['descripcion'])?></div><?php endif;?>
    </div>
    <div style="padding:2rem">
      <!-- Datos del quiz -->
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem">
        <?php foreach([
          ['fa-list-check','Preguntas',$total_preg],
          ['fa-clock','Tiempo',$quiz['tiempo_limite']?$quiz['tiempo_limite'].' min':'Sin límite'],
          ['fa-rotate-left','Intentos',$quiz['intentos_max']?$quiz['intentos_max'].' máx':'Ilimitados']
        ] as $d):?>
        <div style="text-align:center;background:var(--surface2);border:1px solid var(--border-dim);border-radius:10px;padding:1rem">
          <i class="fa-solid <?=$d[0]?>" style="color:var(--green);font-size:1.1rem;display:block;margin-bottom:.4rem"></i>
          <div style="font-size:.7rem;text-transform:uppercase;letter-spacing:1.5px;color:var(--text-muted);margin-bottom:.2rem"><?=$d[1]?></div>
          <div style="font-family:'Rajdhani',sans-serif;font-size:1.2rem;font-weight:700"><?=$d[2]?></div>
        </div>
        <?php endforeach;?>
      </div>
      <!-- Nota mínima -->
      <div style="background:rgba(118,185,0,.08);border:1px solid rgba(118,185,0,.2);border-radius:10px;padding:1rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:12px">
        <i class="fa-solid fa-graduation-cap" style="color:var(--green);font-size:1.2rem;flex-shrink:0"></i>
        <div><div style="font-weight:600;font-size:.9rem">Nota mínima para aprobar: <span style="color:var(--green);font-family:'Rajdhani',sans-serif;font-size:1.1rem"><?=number_format($quiz['nota_minima'],1)?></span></div>
        <div style="font-size:.78rem;color:var(--text-muted)">La evaluación se califica sobre 5.0</div></div>
      </div>
      <!-- Instrucciones -->
      <?php if(!empty($quiz['instrucciones'])):?>
      <div style="margin-bottom:1.5rem">
        <div style="font-size:.72rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:.6rem">Instrucciones del profesor</div>
        <div style="font-size:.9rem;line-height:1.65;color:var(--text)"><?=nl2br(htmlspecialchars($quiz['instrucciones']))?></div>
      </div>
      <?php endif;?>
      <!-- Advertencias -->
      <div style="background:var(--red-dim);border:1px solid rgba(224,82,82,.3);border-radius:10px;padding:1rem;margin-bottom:1.8rem">
        <div style="font-size:.78rem;font-weight:700;color:var(--red);margin-bottom:.4rem"><i class="fa-solid fa-triangle-exclamation fa-xs"></i> Importante</div>
        <ul style="margin:0;padding-left:1.2rem;font-size:.82rem;color:var(--text-muted);line-height:1.8">
          <li>No actualices la página durante la evaluación.</li>
          <li>No copies ni compartas las preguntas.</li>
          <?php if($quiz['tiempo_limite']):?><li>El tiempo corre al entrar. El formulario se envía automáticamente al terminar.</li><?php endif;?>
          <li>Tienes <strong style="color:var(--text)"><?=$restantes?></strong> intento(s) restante(s).</li>
        </ul>
      </div>
      <?php if($est==='abierto'&&$restantes>0):?>
      <div style="display:flex;gap:12px">
        <a href="dashboard.php" class="btn-secondary" style="flex:1;justify-content:center">Cancelar</a>
        <a href="resolver.php?id=<?=$qid?>" class="btn-primary" style="flex:2;justify-content:center;font-size:.95rem;padding:.85rem"><i class="fa-solid fa-play fa-xs"></i> Iniciar Evaluación</a>
      </div>
      <?php elseif($est!=='abierto'):?>
      <div style="text-align:center;padding:1rem;color:var(--red);font-weight:600"><i class="fa-solid fa-lock fa-sm"></i> Este cuestionario <?=$est==='pendiente'?'aún no está disponible':'ya no está disponible'?>.</div>
      <?php else:?>
      <div style="text-align:center;padding:1rem;color:var(--text-muted)"><i class="fa-solid fa-check-circle fa-sm" style="color:var(--green)"></i> Has agotado tus intentos para este cuestionario.</div>
      <?php endif;?>
    </div>
  </div>
  <!-- Historial -->
  <?php if($historial->num_rows>0):?>
  <div style="background:var(--surface);border:1px solid var(--border-dim);border-radius:12px;overflow:hidden">
    <div style="padding:1rem 1.2rem;border-bottom:1px solid var(--border-dim);font-family:'Rajdhani',sans-serif;font-weight:700;font-size:.85rem;letter-spacing:1.5px;text-transform:uppercase;color:var(--text-muted)">Mis intentos anteriores</div>
    <?php while($h=$historial->fetch_assoc()):$nc=nota_color($h['nota']);?>
    <div style="padding:.8rem 1.2rem;border-bottom:1px solid var(--border-dim);display:flex;align-items:center;justify-content:space-between;last-child:border-bottom:0">
      <div><span class="nota-badge <?=$nc['label']?>"><?=number_format($h['nota'],2)?></span></div>
      <div style="font-size:.78rem;color:var(--text-muted)"><?=date('d M Y H:i',strtotime($h['fecha_entrega']))?></div>
      <a href="revisar_intento.php?id=<?=$h['id']?>" class="btn-secondary" style="font-size:.72rem;padding:.35rem .8rem"><i class="fa-solid fa-eye fa-xs"></i> Ver</a>
    </div>
    <?php endwhile;?>
  </div>
  <?php endif;?>
</div>
</div>
</body></html>