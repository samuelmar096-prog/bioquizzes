<?php
session_start();
include('../config/database.php');
include('../includes/helpers.php');

if(!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] != 'estudiante'){
    header("Location: ../login.php"); exit();
}

$estudiante_id   = $_SESSION['usuario']['id'];
$cuestionario_id = (int)$_POST['cuestionario_id'];

$preguntas_res = $conn->query("SELECT * FROM preguntas WHERE cuestionario_id=$cuestionario_id ORDER BY id ASC");
$total     = 0;
$correctas = 0;
$detalles  = [];

while($p = $preguntas_res->fetch_assoc()){
    $total++;
    $tid  = $p['tipo'] ?? 'multiple';
    $cfg  = $p['config_json'] ? json_decode($p['config_json'], true) : [];
    $pid  = $p['id'];

    $es_correcta      = false;
    $respuesta_texto  = '';   // for text storage
    $respuesta_idx    = 0;    // for respuestas_intento.respuesta_elegida (legacy)
    $detalle_extra    = [];   // for display

    switch($tid){
        case 'multiple':
            $r = isset($_POST['preg'.$pid]) ? (int)$_POST['preg'.$pid] : 0;
            $respuesta_idx = $r;
            $es_correcta   = ($r === (int)$p['correcta']);
            $detalle_extra = ['opciones' => [$p['opcion1'],$p['opcion2'],$p['opcion3'],$p['opcion4']], 'correcta_idx' => (int)$p['correcta'], 'elegida_idx' => $r];
            break;

        case 'vf':
            $r = isset($_POST['preg'.$pid]) ? (int)$_POST['preg'.$pid] : 0;
            $respuesta_idx = $r;
            $es_correcta   = ($r === (int)$p['correcta']);
            $detalle_extra = ['opciones' => ['Verdadero','Falso'], 'correcta_idx' => (int)$p['correcta'], 'elegida_idx' => $r];
            break;

        case 'multiple_var':
            $elegidas  = isset($_POST['preg'.$pid]) ? array_map('intval', (array)$_POST['preg'.$pid]) : [];
            $correctas_idx = array_map('intval', $cfg['correctas'] ?? []);
            sort($elegidas); sort($correctas_idx);
            $es_correcta = ($elegidas === $correctas_idx);
            $respuesta_texto = json_encode($elegidas);
            $detalle_extra   = ['opciones' => $cfg['opciones']??[], 'correctas_idx' => $correctas_idx, 'elegidas_idx' => $elegidas];
            break;

        case 'corta':
            $r = trim($_POST['preg'.$pid] ?? '');
            $correcta_esp = trim($cfg['respuesta_correcta'] ?? '');
            $es_correcta  = (mb_strtolower($r) === mb_strtolower($correcta_esp));
            $respuesta_texto = $r;
            $detalle_extra   = ['correcta_texto' => $correcta_esp, 'elegida_texto' => $r];
            break;

        case 'abierta':
            $r = trim($_POST['preg'.$pid] ?? '');
            $es_correcta     = true; // always full mark – teacher reviews manually
            $respuesta_texto = $r;
            $detalle_extra   = ['elegida_texto' => $r];
            break;

        case 'emparejamiento':
            $pares     = $cfg['pares'] ?? [];
            $raw       = $_POST['preg'.$pid] ?? [];
            $ok        = true;
            $elegidos  = [];
            foreach($pares as $ki => $par){
                $sel = $raw[$ki] ?? '';
                $elegidos[] = $sel;
                if(trim($sel) !== trim($par['der'])) $ok = false;
            }
            $es_correcta     = $ok;
            $respuesta_texto = json_encode($elegidos);
            $detalle_extra   = ['pares' => $pares, 'elegidos' => $elegidos];
            break;

        case 'completar':
            $blancos   = $cfg['blancos'] ?? [];
            $raw       = $_POST['preg'.$pid] ?? [];
            $ok        = true;
            $resp_arr  = [];
            foreach($blancos as $bi => $b){
                $r = trim($raw[$bi] ?? '');
                $resp_arr[] = $r;
                if(mb_strtolower($r) !== mb_strtolower(trim($b))) $ok = false;
            }
            $es_correcta     = $ok;
            $respuesta_texto = json_encode($resp_arr);
            $detalle_extra   = ['frase' => $cfg['frase']??'', 'blancos' => $blancos, 'resp_arr' => $resp_arr];
            break;

        case 'ordenamiento':
            $orden_correcto = $cfg['orden_correcto'] ?? range(0, count($cfg['items']??[])-1);
            $items          = $cfg['items'] ?? [];
            $raw_val        = trim($_POST['preg'.$pid] ?? '');
            $enviado        = $raw_val ? explode('|||', $raw_val) : [];
            $correcto_arr   = array_map(fn($i) => $items[$i]??'', $orden_correcto);
            $ok = ($enviado === $correcto_arr);
            // fallback: compare as-is (items already in correct order by definition)
            if(!$ok && count($enviado) === count($items)){
                $ok = ($enviado === $items);
            }
            $es_correcta     = $ok;
            $respuesta_texto = $raw_val;
            $detalle_extra   = ['items_correctos' => $items, 'enviados' => $enviado];
            break;

        case 'escala':
            $r = isset($_POST['preg'.$pid]) ? (int)$_POST['preg'.$pid] : 0;
            $es_correcta     = true; // no auto-correction
            $respuesta_idx   = $r;
            $respuesta_texto = (string)$r;
            $detalle_extra   = ['valor' => $r, 'min' => $cfg['min']??1, 'max' => $cfg['max']??5, 'emin' => $cfg['etiqueta_min']??'', 'emax' => $cfg['etiqueta_max']??''];
            break;
    }

    if($es_correcta) $correctas++;

    $detalles[] = [
        'tipo'            => $tid,
        'pregunta'        => $p['pregunta'],
        'es_correcta'     => $es_correcta,
        'explicacion'     => $p['explicacion'] ?? '',
        'pregunta_id'     => $pid,
        'respuesta_idx'   => $respuesta_idx,
        'respuesta_texto' => $respuesta_texto,
        'extra'           => $detalle_extra,
    ];
}

// Check if there are open questions — nota will be NULL until teacher reviews
$tiene_abiertas = !empty(array_filter($detalles, fn($d) => $d['tipo'] === 'abierta'));
// For scoring: exclude abiertas from auto-score
$total_auto = count(array_filter($detalles, fn($d) => !in_array($d['tipo'],['abierta','escala'])));
$nota_auto  = $total_auto > 0 ? round(($correctas / $total) * 5, 2) : ($correctas > 0 ? round(($correctas/$total)*5,2) : 0);
// Escala 1-5: floor((correctas/total)*4)+1, máx 5
// Ej 5 preguntas: 0-1→1.0, 2→2.0, 3→3.0, 4→4.0, 5→5.0
$nota_calc = $total > 0 ? min(5, floor(($correctas / $total) * 4) + 1) : 1;
$nota      = $tiene_abiertas ? null : (float)$nota_calc;

// Guardar intento — nota NULL if has open questions (pending review)
$nota_sql = $nota !== null ? $nota : 'NULL';
$conn->query("INSERT INTO intentos (estudiante_id, cuestionario_id, nota)
              VALUES ($estudiante_id, $cuestionario_id, $nota_sql)");
$intento_id = $conn->insert_id;

// Guardar respuestas
foreach($detalles as $d){
    $pid  = (int)$d['pregunta_id'];
    $ri   = (int)$d['respuesta_idx'];
    $rt   = $conn->real_escape_string($d['respuesta_texto']);
    $conn->query("INSERT INTO respuestas_intento (intento_id, pregunta_id, respuesta_elegida, respuesta_texto)
                  VALUES ($intento_id, $pid, $ri, '$rt')");
}

// helpers
function badgeOk($txt='CORRECTO'){return "<span style='display:inline-block;background:#76b900;color:#000;border-radius:4px;padding:1px 8px;font-size:.72rem;font-weight:700;margin-left:6px'>$txt</span>";}
function badgeFail($txt='TU RESP'){return "<span style='display:inline-block;background:#e05252;color:#fff;border-radius:4px;padding:1px 8px;font-size:.72rem;font-weight:700;margin-left:6px'>$txt</span>";}
?>
<!DOCTYPE html>
<?php /* tema applied by head_estudiante.php */ ?><html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Resultado | BIOQUIZZES</title>
<?php include('../includes/head_estudiante.php'); ?>
<style>
/* resultado.php — specific styles only (app.css loaded via head_estudiante) */

/* SCORE CARD */
.score-card{background:var(--surf);border:1px solid var(--bdr2);border-radius:16px;padding:2.5rem;text-align:center;margin-bottom:2rem;position:relative;overflow:hidden;}
.score-card::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse 60% 50% at 50% 0%,rgba(118,185,0,.08),transparent);}
.score-num{font-family:'Rajdhani',sans-serif;font-size:5rem;font-weight:700;color:var(--green);line-height:1;}
.score-label{font-size:.72rem;letter-spacing:3px;text-transform:uppercase;color:var(--mut);margin-bottom:1.5rem;}
.score-stats{display:flex;gap:1.5rem;justify-content:center;flex-wrap:wrap;margin-bottom:1.8rem;}
.sstat{background:var(--surf2);border:1px solid var(--bdr2);border-radius:10px;padding:.8rem 1.4rem;text-align:center;}
.sstat-val{font-family:'Rajdhani',sans-serif;font-size:1.6rem;font-weight:700;}
.sstat-lbl{font-size:.68rem;text-transform:uppercase;letter-spacing:1.5px;color:var(--mut);}
.btn-dash{display:inline-flex;align-items:center;gap:8px;background:var(--green);color:#000;border:none;border-radius:9px;padding:.7rem 1.8rem;font-size:.88rem;font-weight:700;text-decoration:none;margin:.3rem;}
.btn-notas{display:inline-flex;align-items:center;gap:8px;background:transparent;color:var(--mut);border:1px solid var(--bdr2);border-radius:9px;padding:.7rem 1.4rem;font-size:.88rem;font-weight:600;text-decoration:none;margin:.3rem;}
.btn-notas:hover{border-color:var(--bdr);color:var(--text);}

/* REVIEW SECTION */
.sec-title{font-family:'Rajdhani',sans-serif;font-size:1rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--mut);margin-bottom:1rem;display:flex;align-items:center;gap:8px;}
.sec-title::before{content:'';width:3px;height:16px;background:var(--green);border-radius:2px;flex-shrink:0;}

/* PREGUNTA CARDS */
.pcard{background:var(--surf);border:1px solid var(--bdr2);border-radius:12px;padding:1.5rem;margin-bottom:1rem;}
.pcard.ok{border-left:3px solid var(--green);}
.pcard.fail{border-left:3px solid var(--red);}
.pcard.open{border-left:3px solid #38bdf8;}
.pcard-top{display:flex;align-items:flex-start;gap:12px;margin-bottom:1rem;}
.p-icon{font-size:1.2rem;flex-shrink:0;margin-top:.1rem;}
.ptxt{font-weight:600;font-size:.97rem;line-height:1.5;}
.pnum-lbl{font-size:.68rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--mut);margin-bottom:.2rem;}

/* OPCION ROWS */
.opt-row{display:flex;align-items:center;gap:8px;padding:.55rem .8rem;border-radius:7px;margin-bottom:.4rem;font-size:.88rem;}
.opt-row.correcta{background:rgba(118,185,0,.1);color:var(--green);}
.opt-row.elegida-mal{background:rgba(224,82,82,.1);color:var(--red);}
.opt-row.normal{color:var(--mut);}

/* RETRO BOX */
.retro{background:var(--surf2);border:1px solid var(--bdr);border-radius:8px;padding:.9rem 1.1rem;margin-top:.8rem;font-size:.85rem;}
.retro-title{font-size:.68rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--green);margin-bottom:.3rem;}

/* EMP TABLE */
.emp-table{width:100%;border-collapse:collapse;font-size:.87rem;}
.emp-table td{padding:.5rem .7rem;border-bottom:1px solid var(--bdr2);}
.emp-table tr:last-child td{border-bottom:none;}
.emp-ok{color:var(--green);}
.emp-fail{color:var(--red);}

/* COMP PHRASE */
.comp-word{display:inline-block;padding:.1rem .5rem;border-radius:4px;font-weight:700;margin:0 2px;}
.comp-ok{background:rgba(118,185,0,.15);color:var(--green);}
.comp-fail{background:rgba(224,82,82,.15);color:var(--red);}

/* OPEN / ESCALA */
.open-resp{background:var(--surf2);border:1px solid var(--bdr2);border-radius:8px;padding:.8rem 1rem;font-size:.88rem;white-space:pre-wrap;color:var(--text);}
.escala-bar{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin-top:.5rem;}
.esc-pip{width:34px;height:34px;border-radius:50%;border:2px solid var(--bdr2);display:flex;align-items:center;justify-content:center;font-family:'Rajdhani',sans-serif;font-weight:700;font-size:.9rem;color:var(--mut);}
.esc-pip.sel{border-color:var(--green);background:var(--green-dim);color:var(--green);}
</style>
</head>
<body>
<?php include('../includes/sidebar_estudiante.php'); ?>
<main class="main">
<?php
$page_active=''; $page_title='Resultado del <span>Cuestionario</span>'; $page_subtitle='UV Virtual &rsaquo; Resultado';
include('../includes/topbar.php');
?>
<div style="max-width:800px;margin:0 auto">
    <!-- Score Card -->
    <div class="score-card">
        <?php if($tiene_abiertas): ?>
        <div class="score-num" style="font-size:3rem;color:#38bdf8">Pendiente</div>
        <div class="score-label">Tu nota está pendiente de revisión del profesor</div>
        <div style="background:rgba(56,189,248,.08);border:1px solid rgba(56,189,248,.25);border-radius:10px;padding:.9rem 1.4rem;font-size:.88rem;color:#38bdf8;margin-bottom:1.5rem;display:inline-block">
            <i class="fa-solid fa-clock fa-xs"></i> Tienes preguntas abiertas que deben ser revisadas manualmente. Tu nota aparecerá en "Mis Notas" una vez el profesor las califique.
        </div>
        <?php else: ?>
        <div class="score-num"><?= number_format($nota, 2) ?></div>
        <div class="score-label">Calificación obtenida</div>
        <?php endif; ?>
        <div class="score-stats">
            <div class="sstat">
                <div class="sstat-val" style="color:var(--green)"><?= $correctas ?></div>
                <div class="sstat-lbl">Correctas</div>
            </div>
            <div class="sstat">
                <div class="sstat-val"><?= $total ?></div>
                <div class="sstat-lbl">Total</div>
            </div>
            <?php if(!$tiene_abiertas): ?>
            <div class="sstat">
                <div class="sstat-val" style="color:var(--red)"><?= $total - $correctas ?></div>
                <div class="sstat-lbl">Incorrectas</div>
            </div>
            <div class="sstat">
                <div class="sstat-val"><?= $total > 0 ? round(($correctas/$total)*100) : 0 ?>%</div>
                <div class="sstat-lbl">Porcentaje</div>
            </div>
            <?php endif; ?>
        </div>
        <a href="dashboard.php" class="btn-dash"><i class="fa-solid fa-house fa-sm"></i> Volver al panel</a>
    </div>

    <!-- Detalle -->
    <div class="sec-title"><i class="fa-solid fa-magnifying-glass fa-xs" style="color:var(--green)"></i> Revisión de respuestas</div>

    <?php foreach($detalles as $idx => $d):
        $tipo = $d['tipo'];
        $ok   = $d['es_correcta'];
        $ex   = $d['extra'];
        $is_auto = !in_array($tipo, ['abierta','escala']);
        $card_cls = !$is_auto ? 'open' : ($ok ? 'ok' : 'fail');
        $letras = ['A','B','C','D','E','F','G','H'];
    ?>
    <div class="pcard <?= $card_cls ?>">
        <div class="pcard-top">
            <span class="p-icon"><?= !$is_auto ? '📝' : ($ok ? '✅' : '❌') ?></span>
            <div>
                <div class="pnum-lbl">Pregunta <?= $idx+1 ?> &mdash; <?= $tipo ?></div>
                <div class="ptxt"><?= htmlspecialchars($d['pregunta']) ?></div>
            </div>
        </div>

        <?php if($tipo === 'multiple' || $tipo === 'vf'): ?>
        <?php for($i=0;$i<count($ex['opciones']);$i++): if(!$ex['opciones'][$i]) continue;
            $isC = ($i+1 === $ex['correcta_idx']);
            $isE = ($i+1 === $ex['elegida_idx']);
            $cls = $isC?'correcta':($isE&&!$isC?'elegida-mal':'normal');
        ?>
        <div class="opt-row <?=$cls?>">
            <span style="width:16px;text-align:center;font-size:.7rem;font-weight:700"><?= $tipo==='vf'?['V','F'][$i]:$letras[$i] ?></span>
            <?= htmlspecialchars($ex['opciones'][$i]) ?>
            <?php if($isC && $isE) echo badgeOk('TU RESP ✓'); elseif($isC) echo badgeOk('CORRECTA'); elseif($isE) echo badgeFail('TU RESP'); ?>
        </div>
        <?php endfor; ?>

        <?php elseif($tipo === 'multiple_var'): ?>
        <?php foreach($ex['opciones'] as $ki => $op):
            $isC = in_array($ki, $ex['correctas_idx']);
            $isE = in_array($ki, $ex['elegidas_idx']);
            $cls = ($isC&&$isE)?'correcta':($isE&&!$isC?'elegida-mal':($isC?'correcta':'normal'));
        ?>
        <div class="opt-row <?=$cls?>">
            <span style="width:16px;text-align:center;font-size:.7rem;font-weight:700"><?=$letras[$ki]?></span>
            <?= htmlspecialchars($op) ?>
            <?php if($isC&&$isE) echo badgeOk('CORRECTO ✓'); elseif($isC) echo badgeOk('DEBÍAS MARCAR'); elseif($isE) echo badgeFail('NO ERA'); ?>
        </div>
        <?php endforeach; ?>

        <?php elseif($tipo === 'corta'): ?>
        <div style="display:flex;flex-wrap:wrap;gap:.8rem;font-size:.88rem;margin-bottom:.3rem">
            <div><span style="color:var(--mut)">Tu respuesta:</span> <strong style="color:<?=$ok?'var(--green)':'var(--red)'?>"><?= htmlspecialchars($ex['elegida_texto']) ?></strong></div>
            <?php if(!$ok): ?><div><span style="color:var(--mut)">Respuesta correcta:</span> <strong style="color:var(--green)"><?= htmlspecialchars($ex['correcta_texto']) ?></strong></div><?php endif; ?>
        </div>

        <?php elseif($tipo === 'abierta'): ?>
        <div style="font-size:.76rem;color:#38bdf8;margin-bottom:.5rem"><i class="fa-solid fa-info-circle fa-xs"></i> Pregunta abierta — puntuación completa automática</div>
        <div class="open-resp"><?= htmlspecialchars($ex['elegida_texto'] ?: '(Sin respuesta)') ?></div>

        <?php elseif($tipo === 'emparejamiento'): ?>
        <table class="emp-table">
            <thead><tr><th style="color:var(--mut);font-size:.68rem;text-transform:uppercase;letter-spacing:1px">Columna A</th><th></th><th style="color:var(--mut);font-size:.68rem;text-transform:uppercase;letter-spacing:1px">Tu respuesta</th><th style="color:var(--mut);font-size:.68rem;text-transform:uppercase;letter-spacing:1px">Correcto</th></tr></thead>
            <tbody>
            <?php foreach($ex['pares'] as $ki => $par):
                $sel  = $ex['elegidos'][$ki] ?? '';
                $eok  = (trim($sel) === trim($par['der']));
            ?>
            <tr>
                <td><?= htmlspecialchars($par['izq']) ?></td>
                <td style="color:var(--mut)">→</td>
                <td class="<?=$eok?'emp-ok':'emp-fail'?>"><?= htmlspecialchars($sel ?: '—') ?> <?= $eok?'✓':'✗' ?></td>
                <td style="color:var(--green)"><?= htmlspecialchars($par['der']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php elseif($tipo === 'completar'):
            $frase  = $ex['frase'];
            $partes = explode('___', $frase);
            $blancos= $ex['blancos'];
            $resp   = $ex['resp_arr'];
        ?>
        <div style="font-size:.97rem;line-height:2.2;font-weight:500">
            <?php foreach($partes as $pi => $parte): ?>
            <?= htmlspecialchars($parte) ?>
            <?php if($pi < count($partes)-1):
                $rv = $resp[$pi] ?? '';
                $bv = $blancos[$pi] ?? '';
                $bok = (mb_strtolower(trim($rv)) === mb_strtolower(trim($bv)));
            ?>
            <span class="comp-word <?=$bok?'comp-ok':'comp-fail'?>"><?= htmlspecialchars($rv ?: '(vacío)') ?><?= $bok?'':'→'.$bv ?></span>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php elseif($tipo === 'ordenamiento'):
            $correctos = $ex['items_correctos'];
            $enviados  = $ex['enviados'];
        ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;font-size:.87rem">
            <div>
                <div style="font-size:.68rem;color:var(--mut);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:.4rem">Tu orden</div>
                <?php foreach($enviados as $ei => $ev): $eok = (($ev??'') === ($correctos[$ei]??'')); ?>
                <div style="padding:.45rem .8rem;border-radius:7px;margin-bottom:.4rem;background:var(--surf2);color:<?=$eok?'var(--green)':'var(--red)'?>;border:1px solid <?=$eok?'rgba(118,185,0,.25)':'rgba(224,82,82,.25)'?>">
                    <?=$ei+1?>. <?= htmlspecialchars($ev) ?>
                </div>
                <?php endforeach; ?>
            </div>
            <div>
                <div style="font-size:.68rem;color:var(--mut);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:.4rem">Orden correcto</div>
                <?php foreach($correctos as $ci => $cv): ?>
                <div style="padding:.45rem .8rem;border-radius:7px;margin-bottom:.4rem;background:rgba(118,185,0,.08);color:var(--green);border:1px solid rgba(118,185,0,.2)">
                    <?=$ci+1?>. <?= htmlspecialchars($cv) ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php elseif($tipo === 'escala'): ?>
        <div style="font-size:.76rem;color:#38bdf8;margin-bottom:.6rem"><i class="fa-solid fa-info-circle fa-xs"></i> Escala de valoración — puntuación completa automática</div>
        <div class="escala-bar">
            <?php if($ex['emin']): ?><span style="font-size:.75rem;color:var(--mut)"><?= htmlspecialchars($ex['emin']) ?></span><?php endif; ?>
            <?php for($sv=$ex['min'];$sv<=$ex['max'];$sv++): ?>
            <div class="esc-pip <?=$sv===$ex['valor']?'sel':''?>"><?=$sv?></div>
            <?php endfor; ?>
            <?php if($ex['emax']): ?><span style="font-size:.75rem;color:var(--mut)"><?= htmlspecialchars($ex['emax']) ?></span><?php endif; ?>
        </div>
        <div style="font-size:.82rem;color:var(--mut);margin-top:.4rem">Respondiste: <strong style="color:var(--green)"><?= $ex['valor'] ?></strong></div>
        <?php endif; ?>

        <?php if(!$ok && !empty($d['explicacion'])): ?>
        <div class="retro">
            <div class="retro-title"><i class="fa-solid fa-lightbulb fa-xs"></i> Retroalimentación</div>
            <?= htmlspecialchars($d['explicacion']) ?>
        </div>
        <?php elseif(!$ok && $is_auto): ?>
        <div class="retro" style="border-color:var(--bdr2)">
            <div style="font-size:.8rem;color:var(--mut)">El profesor no añadió retroalimentación para esta pregunta.</div>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <div style="text-align:center;margin-top:2rem">
        <a href="dashboard.php" class="btn-dash"><i class="fa-solid fa-house fa-sm"></i> Volver al panel</a>
        <a href="mis_notas.php" class="btn-notas" style="margin-left:.5rem"><i class="fa-solid fa-chart-bar fa-sm"></i> Mis Notas</a>
    </div>
</div>
</main>
</body>
</html>