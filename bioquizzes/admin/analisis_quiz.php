<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$uid=$u['id']; $tema=$u['tema']??'dark';
$qid=(int)($_GET['id']??0);
if(!$qid){header('Location: dashboard.php');exit();}
$quiz=$conn->query("SELECT * FROM cuestionarios WHERE id=$qid")->fetch_assoc();
if(!$quiz){header('Location: dashboard.php');exit();}
$preguntas=$conn->query("SELECT * FROM preguntas WHERE cuestionario_id=$qid ORDER BY id");
$total_intentos=$conn->query("SELECT COUNT(*) c FROM intentos WHERE cuestionario_id=$qid AND es_practica=0")->fetch_assoc()['c'];
$stats=$conn->query("SELECT COUNT(*) tot,ROUND(AVG(nota),2) prom,MAX(nota) max,MIN(nota) min,SUM(nota>={$quiz['nota_minima']}) aprobados FROM intentos WHERE cuestionario_id=$qid AND es_practica=0")->fetch_assoc();
$page_active='resultados'; $page_title='Análisis de <span>Quiz</span>'; $page_subtitle='Admin &rsaquo; Análisis';
?><!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Análisis | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head><body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>
<div style="margin-bottom:1.5rem"><a href="dashboard.php" class="btn-secondary"><i class="fa-solid fa-arrow-left fa-xs"></i> Volver</a></div>
<div style="margin-bottom:1.5rem">
  <div style="font-family:'Rajdhani',sans-serif;font-size:1.5rem;font-weight:700;color:var(--text)"><?=htmlspecialchars($quiz['titulo'])?></div>
  <div style="color:var(--text-muted);font-size:.85rem"><?=htmlspecialchars($quiz['descripcion']??'')?></div>
</div>
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem">
  <?php foreach([['Entregas',$stats['tot'],'fa-clipboard'],['Promedio',number_format($stats['prom']??0,2),'fa-star'],['Aprobados',$stats['aprobados'],'fa-circle-check'],['Tasa',round(($stats['tot']>0?$stats['aprobados']/$stats['tot']:0)*100).'%','fa-percent']] as $s):?>
  <div class="stat-card"><div class="stat-icon"><i class="fa-solid <?=$s[2]?>"></i></div><div class="stat-label"><?=$s[0]?></div><div class="stat-value"><?=$s[1]?></div></div>
  <?php endforeach;?>
</div>
<!-- Chart notas -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:2rem">
  <div class="panel"><div class="panel-header"><div class="panel-title"><span class="dot"></span>Distribución de Notas</div></div>
    <div style="padding:1.5rem"><canvas id="notasChart" height="200"></canvas></div></div>
  <div class="panel"><div class="panel-header"><div class="panel-title"><span class="dot"></span>Aciertos por Pregunta</div></div>
    <div style="padding:1.5rem"><canvas id="pregChart" height="200"></canvas></div></div>
</div>
<!-- Tabla preguntas -->
<div class="panel">
  <div class="panel-header"><div class="panel-title"><span class="dot"></span>Detalle por Pregunta</div></div>
  <table class="data-table"><thead><tr><th>#</th><th>Pregunta</th><th>Tipo</th><th>Aciertos</th><th>% Correcto</th></tr></thead><tbody>
  <?php
  $labels=[]; $data=[]; $i=1;
  $preguntas->data_seek(0);
  while($p=$preguntas->fetch_assoc()):
    $pid=$p['id'];
    $total_resp=$conn->query("SELECT COUNT(*) c FROM respuestas_intento ri JOIN intentos it ON it.id=ri.intento_id WHERE ri.pregunta_id=$pid AND it.cuestionario_id=$qid AND it.es_practica=0")->fetch_assoc()['c'];
    $correctas_resp=0;
    if($p['tipo']==='multiple'||$p['tipo']==='vf'){
      $correctas_resp=$conn->query("SELECT COUNT(*) c FROM respuestas_intento ri JOIN intentos it ON it.id=ri.intento_id WHERE ri.pregunta_id=$pid AND ri.respuesta_elegida={$p['correcta']} AND it.cuestionario_id=$qid AND it.es_practica=0")->fetch_assoc()['c'];
    }
    $pct=$total_resp>0?round($correctas_resp/$total_resp*100):0;
    $labels[]='P'.$i; $data[]=$pct;
    $color=$pct>=70?'var(--green)':($pct>=40?'var(--orange)':'var(--red)');
  ?>
  <tr>
    <td><span style="font-family:'Rajdhani',sans-serif;font-weight:700"><?=$i?></span></td>
    <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=htmlspecialchars($p['pregunta'])?></td>
    <td><span style="font-size:.72rem;background:var(--green-dim);color:var(--green);padding:2px 8px;border-radius:20px"><?=$p['tipo']?></span></td>
    <td><?=$correctas_resp?>/<?=$total_resp?></td>
    <td>
      <div style="display:flex;align-items:center;gap:10px">
        <div style="flex:1;height:6px;background:var(--surface2);border-radius:3px"><div style="width:<?=$pct?>%;height:100%;background:<?=$color?>;border-radius:3px"></div></div>
        <span style="font-weight:700;color:<?=$color?>;min-width:36px;text-align:right"><?=$pct?>%</span>
      </div>
    </td>
  </tr>
  <?php $i++; endwhile;?>
  </tbody></table>
</div>
<script>
const green='#76b900',isDark=document.body.classList.contains('tema-dark');
const gridColor=isDark?'rgba(255,255,255,.06)':'rgba(0,0,0,.06)';
const textColor=isDark?'#7a8a80':'#5a6b5a';
// Distribución notas
const notas=<?php
$nb=$conn->query("SELECT nota FROM intentos WHERE cuestionario_id=$qid AND es_practica=0");
$buckets=[0,0,0,0,0];
while($r=$nb->fetch_assoc()){$b=min(4,(int)floor($r['nota']));$buckets[$b]++;}
echo json_encode($buckets); ?>;
new Chart(document.getElementById('notasChart'),{type:'bar',data:{labels:['0-1','1-2','2-3','3-4','4-5'],datasets:[{data:notas,backgroundColor:green+'55',borderColor:green,borderWidth:1}]},options:{plugins:{legend:{display:false}},scales:{y:{grid:{color:gridColor},ticks:{color:textColor}},x:{grid:{color:gridColor},ticks:{color:textColor}}}}});
// Aciertos
new Chart(document.getElementById('pregChart'),{type:'radar',data:{labels:<?=json_encode($labels)?>,datasets:[{label:'% Correcto',data:<?=json_encode($data)?>,backgroundColor:green+'33',borderColor:green,borderWidth:2}]},options:{plugins:{legend:{display:false}},scales:{r:{grid:{color:gridColor},ticks:{color:textColor,stepSize:25},pointLabels:{color:textColor}}}}});
</script>
</main></body></html>