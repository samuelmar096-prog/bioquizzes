<?php
session_start();
include('../config/database.php');
include('../includes/helpers.php');

if(!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] != 'estudiante'){
    header("Location: ../login.php"); exit();
}

$u = $conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario'] = $u;
$estudiante_id = $u['id'];
$intento_id    = (int)$_GET['id'];

// Verificar que el intento pertenece al estudiante (o admin puede ver)
$intento = $conn->query("SELECT i.*, c.titulo, c.descripcion, c.nota_minima
                          FROM intentos i
                          JOIN cuestionarios c ON i.cuestionario_id = c.id
                          WHERE i.id = $intento_id AND i.estudiante_id = $estudiante_id")
                ->fetch_assoc();

if(!$intento){ header("Location: mis_notas.php"); exit(); }

// Load questions with responses (all types)
$resultado = $conn->query("
    SELECT p.*, ri.respuesta_elegida, ri.respuesta_texto, ri.puntos_manual
    FROM preguntas p
    LEFT JOIN respuestas_intento ri ON ri.pregunta_id = p.id AND ri.intento_id = $intento_id
    WHERE p.cuestionario_id = {$intento['cuestionario_id']}
    ORDER BY p.id ASC
");

$total = 0; $correctas = 0;
$detalles = [];
while($row = $resultado->fetch_assoc()){
    $total++;
    $tid = $row['tipo'] ?? 'multiple';
    $cfg = $row['config_json'] ? json_decode($row['config_json'], true) : [];
    $es_correcta = false;
    $extra = [];

    switch($tid){
        case 'multiple':
        case 'vf':
            $es_correcta = ((int)$row['respuesta_elegida'] === (int)$row['correcta']);
            $extra = ['opciones'=>[$row['opcion1'],$row['opcion2'],$row['opcion3'],$row['opcion4']],'correcta_idx'=>(int)$row['correcta'],'elegida_idx'=>(int)$row['respuesta_elegida']];
            break;
        case 'corta':
            $corr = trim($cfg['respuesta_correcta']??'');
            $resp = trim($row['respuesta_texto']??'');
            $es_correcta = mb_strtolower($resp)===mb_strtolower($corr);
            $extra = ['correcta'=>$corr,'elegida'=>$resp];
            break;
        case 'abierta':
            $es_correcta = $row['puntos_manual'] !== null ? $row['puntos_manual'] >= 2.5 : null;
            $extra = ['texto'=>$row['respuesta_texto']??'','puntos_manual'=>$row['puntos_manual']];
            break;
        case 'escala':
            $es_correcta = true;
            $extra = ['valor'=>(int)$row['respuesta_elegida'],'min'=>$cfg['min']??1,'max'=>$cfg['max']??5,'emin'=>$cfg['etiqueta_min']??'','emax'=>$cfg['etiqueta_max']??''];
            break;
        case 'multiple_var':
            $elegidas = json_decode($row['respuesta_texto']??'[]',true)??[];
            $correctas_arr = array_map('intval',$cfg['correctas']??[]);
            sort($elegidas); sort($correctas_arr);
            $es_correcta = ($elegidas===$correctas_arr);
            $extra = ['opciones'=>$cfg['opciones']??[],'correctas_idx'=>$correctas_arr,'elegidas_idx'=>$elegidas];
            break;
        case 'emparejamiento':
            $elegidos = json_decode($row['respuesta_texto']??'[]',true)??[];
            $pares = $cfg['pares']??[];
            $ok=true;
            foreach($pares as $ki=>$par){ if(trim($elegidos[$ki]??'')!==trim($par['der'])) $ok=false; }
            $es_correcta=$ok;
            $extra=['pares'=>$pares,'elegidos'=>$elegidos];
            break;
        case 'completar':
            $blancos=$cfg['blancos']??[];
            $resp_arr=json_decode($row['respuesta_texto']??'[]',true)??[];
            $ok=true;
            foreach($blancos as $bi=>$b){ if(mb_strtolower(trim($resp_arr[$bi]??''))!==mb_strtolower(trim($b))) $ok=false; }
            $es_correcta=$ok;
            $extra=['frase'=>$cfg['frase']??'','blancos'=>$blancos,'resp_arr'=>$resp_arr];
            break;
        case 'ordenamiento':
            $items=$cfg['items']??[];
            $enviado=explode('|||',$row['respuesta_texto']??'');
            $es_correcta=($enviado===$items);
            $extra=['items'=>$items,'enviado'=>$enviado];
            break;
    }
    if($es_correcta===true) $correctas++;
    $detalles[]=['tipo'=>$tid,'pregunta'=>$row['pregunta'],'es_correcta'=>$es_correcta,'explicacion'=>$row['explicacion']??'','extra'=>$extra];
}

$nota_display = $intento['nota'];
$nota_minima  = (float)($intento['nota_minima']??3.5);
$tiene_pendiente = ($nota_display === null);
$letras = ['A','B','C','D','E','F','G','H'];

$page_active='notas'; $page_title='Revisión de <span>Intento</span>'; $page_subtitle='UV Virtual &rsaquo; Revisión';
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Revisión | UV Virtual</title>
<?php include('../includes/head_estudiante.php'); ?>
<style>
.pcard{background:var(--surface);border:1px solid var(--border-dim);border-radius:12px;padding:1.5rem;margin-bottom:1rem;}
.pcard.ok  {border-left:3px solid var(--green);}
.pcard.fail{border-left:3px solid var(--red);}
.pcard.open{border-left:3px solid #38bdf8;}
.pcard.pending{border-left:3px solid var(--orange);}
.pcard-top{display:flex;align-items:flex-start;gap:12px;margin-bottom:1rem;}
.ptxt{font-weight:600;font-size:.97rem;line-height:1.5;color:var(--text);}
.pnum-lbl{font-size:.68rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:.2rem;}
.opt-row{display:flex;align-items:center;gap:8px;padding:.55rem .8rem;border-radius:7px;margin-bottom:.4rem;font-size:.88rem;}
.opt-row.correcta   {background:rgba(118,185,0,.1);color:var(--green);}
.opt-row.elegida-mal{background:rgba(224,82,82,.1);color:var(--red);}
.opt-row.normal     {color:var(--text-muted);}
.retro{background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:.9rem 1.1rem;margin-top:.8rem;font-size:.85rem;color:var(--text);}
.retro-title{font-size:.68rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--green);margin-bottom:.3rem;}
.open-resp{background:var(--surface2);border:1px solid var(--border-dim);border-radius:8px;padding:.8rem 1rem;font-size:.88rem;white-space:pre-wrap;color:var(--text);line-height:1.6;}
.comp-word{display:inline-block;padding:.1rem .5rem;border-radius:4px;font-weight:700;margin:0 2px;}
.comp-ok  {background:rgba(118,185,0,.15);color:var(--green);}
.comp-fail{background:rgba(224,82,82,.15);color:var(--red);}
.emp-table{width:100%;border-collapse:collapse;font-size:.87rem;}
.emp-table td{padding:.5rem .7rem;border-bottom:1px solid var(--border-dim);color:var(--text);}
.emp-ok{color:var(--green);} .emp-fail{color:var(--red);}
.esc-pip{width:34px;height:34px;border-radius:50%;border:2px solid var(--border-dim);display:flex;align-items:center;justify-content:center;font-family:'Rajdhani',sans-serif;font-weight:700;font-size:.9rem;color:var(--text-muted);}
.esc-pip.sel{border-color:var(--green);background:var(--green-dim);color:var(--green);}
</style>
</head>
<body>
<?php include('../includes/sidebar_estudiante.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>

<!-- Score summary -->
<div class="panel anim-fade" style="margin-bottom:1.5rem;overflow:hidden">
  <div style="padding:2rem;text-align:center;position:relative">
    <div style="position:absolute;inset:0;background:radial-gradient(ellipse 60% 50% at 50% 0%,rgba(118,185,0,.07),transparent);pointer-events:none"></div>
    <div style="font-family:'Rajdhani',sans-serif;font-size:1.1rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:.3rem"><?=htmlspecialchars($intento['titulo'])?></div>
    <?php if($tiene_pendiente): ?>
    <div style="font-family:'Rajdhani',sans-serif;font-size:3.5rem;font-weight:700;color:#38bdf8;line-height:1">Pendiente</div>
    <div style="font-size:.75rem;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:1.2rem">Tu nota está en revisión</div>
    <?php else:
      $nc = nota_color($nota_display);
      $aprobado = $nota_display >= $nota_minima;
    ?>
    <div style="font-family:'Rajdhani',sans-serif;font-size:4.5rem;font-weight:700;color:<?=$nc['color']?>;line-height:1"><?=number_format($nota_display,2)?></div>
    <div style="font-size:.75rem;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:1.2rem">Calificación obtenida</div>
    <div style="display:inline-block;background:<?=$aprobado?'rgba(118,185,0,.15)':'rgba(224,82,82,.12)'?>;border:1px solid <?=$aprobado?'rgba(118,185,0,.4)':'rgba(224,82,82,.35)'?>;color:<?=$aprobado?'var(--green)':'var(--red)'?>;border-radius:20px;padding:4px 18px;font-size:.8rem;font-weight:700;margin-bottom:1.2rem">
        <?=$aprobado?'APROBADO':'REPROBADO'?> · Mínimo <?=number_format($nota_minima,1)?>
    </div>
    <?php endif; ?>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap">
      <div class="stat-card" style="padding:.8rem 1.4rem;text-align:center;min-width:90px">
        <div style="font-family:'Rajdhani',sans-serif;font-size:1.6rem;font-weight:700;color:var(--green)"><?=$correctas?></div>
        <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:1.5px;color:var(--text-muted)">Correctas</div>
      </div>
      <div class="stat-card" style="padding:.8rem 1.4rem;text-align:center;min-width:90px">
        <div style="font-family:'Rajdhani',sans-serif;font-size:1.6rem;font-weight:700"><?=$total?></div>
        <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:1.5px;color:var(--text-muted)">Total</div>
      </div>
      <div class="stat-card" style="padding:.8rem 1.4rem;text-align:center;min-width:90px">
        <div style="font-family:'Rajdhani',sans-serif;font-size:1.6rem;font-weight:700;color:var(--red)"><?=$total-$correctas?></div>
        <div style="font-size:.68rem;text-transform:uppercase;letter-spacing:1.5px;color:var(--text-muted)">Incorrectas</div>
      </div>
    </div>
  </div>
  <div style="padding:1rem 1.5rem;border-top:1px solid var(--border-dim);display:flex;gap:8px;justify-content:center">
    <a href="mis_notas.php" class="btn-secondary"><i class="fa-solid fa-chart-bar fa-xs"></i> Mis Notas</a>
    <a href="dashboard.php" class="btn-primary"><i class="fa-solid fa-house fa-xs"></i> Volver al panel</a>
  </div>
</div>

<!-- Detalle preguntas -->
<div style="font-family:'Rajdhani',sans-serif;font-size:.85rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--text-muted);margin-bottom:1rem;display:flex;align-items:center;gap:8px">
  <span style="width:3px;height:16px;background:var(--green);border-radius:2px;display:inline-block"></span>
  Revisión de Respuestas
</div>

<?php foreach($detalles as $idx => $d):
  $tipo = $d['tipo'];
  $ok   = $d['es_correcta'];
  $ex   = $d['extra'];
  $is_auto = !in_array($tipo,['abierta','escala']);
  if($ok === null)      $card_cls = 'pending';
  elseif(!$is_auto)     $card_cls = 'open';
  elseif($ok)           $card_cls = 'ok';
  else                  $card_cls = 'fail';
  $icon = ($ok===null) ? '⏳' : (!$is_auto ? '📝' : ($ok ? '✅' : '❌'));
?>
<div class="pcard <?=$card_cls?>">
  <div class="pcard-top">
    <span style="font-size:1.2rem;flex-shrink:0;margin-top:.1rem"><?=$icon?></span>
    <div>
      <div class="pnum-lbl">Pregunta <?=$idx+1?> &mdash; <?=$tipo?></div>
      <div class="ptxt"><?=htmlspecialchars($d['pregunta'])?></div>
    </div>
  </div>

  <?php if($tipo==='multiple'||$tipo==='vf'):
    for($i=0;$i<count($ex['opciones']);$i++): if(!$ex['opciones'][$i]) continue;
      $isC=($i+1===$ex['correcta_idx']); $isE=($i+1===$ex['elegida_idx']);
      $cls=$isC?'correcta':($isE&&!$isC?'elegida-mal':'normal');
  ?>
  <div class="opt-row <?=$cls?>">
    <span style="width:18px;text-align:center;font-size:.72rem;font-weight:700"><?=$tipo==='vf'?['V','F'][$i]:$letras[$i]?></span>
    <?=htmlspecialchars($ex['opciones'][$i])?>
    <?php if($isC&&$isE):?><span style="background:var(--green);color:#000;border-radius:4px;padding:1px 8px;font-size:.7rem;font-weight:700;margin-left:6px">TU RESP ✓</span>
    <?php elseif($isC):?><span style="background:var(--green);color:#000;border-radius:4px;padding:1px 8px;font-size:.7rem;font-weight:700;margin-left:6px">CORRECTA</span>
    <?php elseif($isE):?><span style="background:var(--red);color:#fff;border-radius:4px;padding:1px 8px;font-size:.7rem;font-weight:700;margin-left:6px">TU RESP</span><?php endif;?>
  </div>
  <?php endfor;

  elseif($tipo==='multiple_var'):
    foreach($ex['opciones'] as $ki=>$op):
      $isC=in_array($ki,$ex['correctas_idx']); $isE=in_array($ki,$ex['elegidas_idx']);
      $cls=($isC&&$isE)?'correcta':($isE&&!$isC?'elegida-mal':($isC?'correcta':'normal'));
  ?>
  <div class="opt-row <?=$cls?>">
    <span style="width:18px;text-align:center;font-size:.72rem;font-weight:700"><?=$letras[$ki]?></span>
    <?=htmlspecialchars($op)?>
    <?php if($isC&&$isE):?><span style="background:var(--green);color:#000;border-radius:4px;padding:1px 8px;font-size:.7rem;font-weight:700;margin-left:6px">✓</span>
    <?php elseif($isC):?><span style="background:var(--green);color:#000;border-radius:4px;padding:1px 8px;font-size:.7rem;font-weight:700;margin-left:6px">DEBÍAS MARCAR</span>
    <?php elseif($isE):?><span style="background:var(--red);color:#fff;border-radius:4px;padding:1px 8px;font-size:.7rem;font-weight:700;margin-left:6px">NO ERA</span><?php endif;?>
  </div>
  <?php endforeach;

  elseif($tipo==='corta'):?>
  <div style="display:flex;flex-wrap:wrap;gap:.8rem;font-size:.88rem;color:var(--text)">
    <div><span style="color:var(--text-muted)">Tu respuesta:</span> <strong style="color:<?=$ok?'var(--green)':'var(--red)'?>"><?=htmlspecialchars($ex['elegida'])?></strong></div>
    <?php if(!$ok):?><div><span style="color:var(--text-muted)">Respuesta correcta:</span> <strong style="color:var(--green)"><?=htmlspecialchars($ex['correcta'])?></strong></div><?php endif;?>
  </div>

  <?php elseif($tipo==='abierta'):?>
  <?php if($ok===null):?>
  <div style="font-size:.78rem;color:var(--orange);margin-bottom:.5rem"><i class="fa-solid fa-clock fa-xs"></i> Pendiente de revisión por el profesor</div>
  <?php else:?>
  <div style="font-size:.78rem;color:<?=$ok?'var(--green)':'var(--red)'?>;margin-bottom:.5rem;font-weight:700">
    <i class="fa-solid <?=$ok?'fa-circle-check':'fa-circle-xmark'?> fa-xs"></i> <?=$ok?'Respuesta correcta':'Respuesta incorrecta'?>
  </div>
  <?php endif;?>
  <div class="open-resp"><?=htmlspecialchars($ex['texto']?:'(Sin respuesta)')?></div>

  <?php elseif($tipo==='emparejamiento'):?>
  <table class="emp-table">
    <thead><tr>
      <th style="color:var(--text-muted);font-size:.68rem;text-transform:uppercase;letter-spacing:1px">Columna A</th>
      <th></th>
      <th style="color:var(--text-muted);font-size:.68rem;text-transform:uppercase;letter-spacing:1px">Tu respuesta</th>
      <th style="color:var(--text-muted);font-size:.68rem;text-transform:uppercase;letter-spacing:1px">Correcto</th>
    </tr></thead>
    <tbody>
    <?php foreach($ex['pares'] as $ki=>$par):
      $sel=$ex['elegidos'][$ki]??''; $eok=(trim($sel)===trim($par['der']));?>
    <tr>
      <td><?=htmlspecialchars($par['izq'])?></td>
      <td style="color:var(--text-muted)">→</td>
      <td class="<?=$eok?'emp-ok':'emp-fail'?>"><?=htmlspecialchars($sel?:'—')?> <?=$eok?'✓':'✗'?></td>
      <td style="color:var(--green)"><?=htmlspecialchars($par['der'])?></td>
    </tr>
    <?php endforeach;?>
    </tbody>
  </table>

  <?php elseif($tipo==='completar'):
    $partes=explode('___',$ex['frase']);?>
  <div style="font-size:.97rem;line-height:2.2;font-weight:500;color:var(--text)">
    <?php foreach($partes as $pi=>$parte):?>
    <?=htmlspecialchars($parte)?>
    <?php if($pi<count($partes)-1):$rv=$ex['resp_arr'][$pi]??'';$bv=$ex['blancos'][$pi]??'';$bok=(mb_strtolower(trim($rv))===mb_strtolower(trim($bv)));?>
    <span class="comp-word <?=$bok?'comp-ok':'comp-fail'?>"><?=htmlspecialchars($rv?:'(vacío)')?><?=$bok?'':'→'.$bv?></span>
    <?php endif;?>
    <?php endforeach;?>
  </div>

  <?php elseif($tipo==='ordenamiento'):?>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;font-size:.87rem">
    <div>
      <div style="font-size:.68rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:.4rem">Tu orden</div>
      <?php foreach($ex['enviado'] as $ei=>$ev): $eok=(($ev??'')===($ex['items'][$ei]??''));?>
      <div style="padding:.45rem .8rem;border-radius:7px;margin-bottom:.4rem;background:var(--surface2);color:<?=$eok?'var(--green)':'var(--red)'?>;border:1px solid <?=$eok?'rgba(118,185,0,.25)':'rgba(224,82,82,.25)'?>">
        <?=$ei+1?>. <?=htmlspecialchars($ev)?>
      </div>
      <?php endforeach;?>
    </div>
    <div>
      <div style="font-size:.68rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:.4rem">Orden correcto</div>
      <?php foreach($ex['items'] as $ci=>$cv):?>
      <div style="padding:.45rem .8rem;border-radius:7px;margin-bottom:.4rem;background:rgba(118,185,0,.08);color:var(--green);border:1px solid rgba(118,185,0,.2)">
        <?=$ci+1?>. <?=htmlspecialchars($cv)?>
      </div>
      <?php endforeach;?>
    </div>
  </div>

  <?php elseif($tipo==='escala'):?>
  <div style="font-size:.76rem;color:#38bdf8;margin-bottom:.6rem"><i class="fa-solid fa-info-circle fa-xs"></i> Escala de valoración</div>
  <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin-top:.3rem">
    <?php if($ex['emin']):?><span style="font-size:.75rem;color:var(--text-muted)"><?=htmlspecialchars($ex['emin'])?></span><?php endif;?>
    <?php for($sv=$ex['min'];$sv<=$ex['max'];$sv++):?>
    <div class="esc-pip <?=$sv===$ex['valor']?'sel':''?>"><?=$sv?></div>
    <?php endfor;?>
    <?php if($ex['emax']):?><span style="font-size:.75rem;color:var(--text-muted)"><?=htmlspecialchars($ex['emax'])?></span><?php endif;?>
  </div>
  <div style="font-size:.82rem;color:var(--text-muted);margin-top:.4rem">Respondiste: <strong style="color:var(--green)"><?=$ex['valor']?></strong></div>
  <?php endif;?>

  <?php if(!$ok && !empty($d['explicacion']) && $ok!==null):?>
  <div class="retro">
    <div class="retro-title"><i class="fa-solid fa-lightbulb fa-xs"></i> Retroalimentación</div>
    <?=htmlspecialchars($d['explicacion'])?>
  </div>
  <?php elseif($ok===false && $is_auto && empty($d['explicacion'])):?>
  <div class="retro" style="border-color:var(--border-dim)">
    <div style="font-size:.8rem;color:var(--text-muted)">El profesor no añadió retroalimentación para esta pregunta.</div>
  </div>
  <?php endif;?>
</div>
<?php endforeach;?>

<div style="text-align:center;margin-top:1.5rem;display:flex;gap:8px;justify-content:center">
  <a href="mis_notas.php" class="btn-secondary"><i class="fa-solid fa-chart-bar fa-xs"></i> Mis Notas</a>
  <a href="dashboard.php" class="btn-primary"><i class="fa-solid fa-house fa-xs"></i> Volver al panel</a>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
