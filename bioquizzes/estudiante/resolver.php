<?php
session_start();
include('../config/database.php');
include('../includes/helpers.php');

if(!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] != 'estudiante'){
    header("Location: ../login.php"); exit();
}

$cuestionario_id = (int)$_GET['id'];
$estudiante_id   = $_SESSION['usuario']['id'];

$ya = $conn->query("SELECT id FROM intentos WHERE estudiante_id=$estudiante_id AND cuestionario_id=$cuestionario_id")->num_rows;
if($ya){ header("Location: dashboard.php"); exit(); }

$quiz = $conn->query("SELECT * FROM cuestionarios WHERE id=$cuestionario_id")->fetch_assoc();
if(!$quiz){ header("Location: dashboard.php"); exit(); }

$res = $conn->query("SELECT * FROM preguntas WHERE cuestionario_id=$cuestionario_id ORDER BY id ASC");
$preguntas = [];
while($p = $res->fetch_assoc()){
    $p['config'] = $p['config_json'] ? json_decode($p['config_json'], true) : [];
    $p['tipo']   = $p['tipo'] ?? 'multiple';
    $preguntas[] = $p;
}
$total = count($preguntas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($quiz['titulo']) ?> | BIOQUIZZES</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
:root{--green:#76b900;--green-dim:rgba(118,185,0,.12);--glow:rgba(118,185,0,.35);--bg:#060808;--surf:#0d1210;--surf2:#111914;--bdr:rgba(118,185,0,.18);--bdr2:rgba(255,255,255,.06);--text:#d4ddd4;--mut:#5a6b5a;}
*{box-sizing:border-box;margin:0;padding:0;}
body{background:var(--bg);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh;}

/* TOPBAR */
.topbar{background:var(--surf);border-bottom:1px solid var(--bdr2);padding:.85rem 2rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
.tb-logo{font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.15rem;color:#fff;letter-spacing:2px;text-decoration:none;}
.tb-logo span{color:var(--green);}
.tb-info{display:flex;align-items:center;gap:10px;}
.active-badge{background:var(--green-dim);border:1px solid var(--bdr);color:var(--green);border-radius:20px;padding:.25rem .8rem;font-size:.72rem;font-weight:700;letter-spacing:1px;}
.tb-quiz-title{font-size:.88rem;font-weight:600;color:var(--text);max-width:280px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;}
.timer{background:var(--surf2);border:1px solid var(--bdr2);border-radius:10px;padding:.4rem .9rem;font-size:.85rem;font-weight:700;color:var(--green);display:flex;align-items:center;gap:7px;font-family:'Rajdhani',sans-serif;}
.timer.warn{color:#f59e0b;border-color:rgba(245,158,11,.4);}
.timer.danger{color:#ef4444;border-color:rgba(239,68,68,.4);animation:blink .7s infinite;}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.5}}

/* PROGRESS */
.prog-bar{background:var(--surf2);height:3px;position:sticky;top:53px;z-index:99;}
.prog-fill{height:100%;background:var(--green);transition:width .4s;}

/* NAV DOTS */
.nav-dots{position:fixed;right:1.4rem;top:50%;transform:translateY(-50%);display:flex;flex-direction:column;gap:7px;z-index:200;}
.ndot{width:10px;height:10px;border-radius:50%;background:var(--surf2);border:1px solid var(--bdr2);cursor:pointer;transition:.2s;}
.ndot:hover{background:rgba(118,185,0,.4);}
.ndot.ok{background:var(--green);}
.ndot.cur{background:var(--green);box-shadow:0 0 8px var(--glow);transform:scale(1.35);}

/* MAIN */
.quiz-wrap{max-width:740px;margin:0 auto;padding:2.5rem 1.5rem 8rem;}

/* QUIZ HEADER */
.quiz-hdr{background:var(--surf);border:1px solid var(--bdr2);border-left:4px solid var(--green);border-radius:12px;padding:1.5rem;margin-bottom:2rem;}
.meta-pill{display:inline-flex;align-items:center;gap:5px;background:var(--green-dim);border:1px solid var(--bdr);color:var(--green);border-radius:20px;padding:.2rem .75rem;font-size:.72rem;font-weight:600;margin:.2rem;}

/* PREGUNTA CARD */
.pcard{background:var(--surf);border:1px solid var(--bdr2);border-radius:12px;padding:1.6rem;margin-bottom:1.4rem;transition:.3s;scroll-margin-top:80px;}
.pcard.answered{border-color:var(--bdr);}
.pnum{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;background:var(--green);color:#000;font-family:'Rajdhani',sans-serif;font-weight:700;font-size:.85rem;border-radius:7px;margin-bottom:.8rem;}
.ptxt{font-weight:600;font-size:1rem;line-height:1.55;margin-bottom:1.2rem;}
.tipo-tag{display:inline-flex;align-items:center;gap:5px;background:var(--surf2);border:1px solid var(--bdr2);border-radius:6px;padding:.2rem .65rem;font-size:.68rem;color:var(--mut);margin-left:.5rem;vertical-align:middle;}

/* OPTION STYLES (multiple / vf) */
.opts{display:flex;flex-direction:column;gap:.5rem;}
.opt-label{display:flex;align-items:center;gap:12px;padding:.85rem 1.1rem;border-radius:9px;border:1px solid var(--bdr2);background:var(--surf2);cursor:pointer;transition:.2s;user-select:none;}
.opt-label:hover{border-color:var(--bdr);background:rgba(118,185,0,.06);}
.opt-label:has(input:checked){border-color:var(--green);background:var(--green-dim);}
.opt-label input{display:none;}
.opt-radio{width:19px;height:19px;border-radius:50%;border:2px solid var(--mut);flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:.2s;}
.opt-label:has(input[type=radio]:checked) .opt-radio{border-color:var(--green);background:var(--green);}
.opt-radio::after{content:'';width:7px;height:7px;border-radius:50%;background:#fff;opacity:0;}
.opt-label:has(input[type=radio]:checked) .opt-radio::after{opacity:1;}
.opt-check{width:19px;height:19px;border-radius:5px;border:2px solid var(--mut);flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:.2s;}
.opt-label:has(input[type=checkbox]:checked) .opt-check{border-color:var(--green);background:var(--green);}
.opt-check::after{content:'✓';color:#000;font-size:.75rem;font-weight:700;opacity:0;}
.opt-label:has(input[type=checkbox]:checked) .opt-check::after{opacity:1;}
.opt-letra{font-size:.72rem;font-weight:700;color:var(--mut);width:16px;text-align:center;}
.opt-label:has(input:checked) .opt-letra{color:var(--green);}

/* VF */
.vf-wrap{display:flex;gap:12px;}
.vf-card{flex:1;padding:1.2rem;border:2px solid var(--bdr2);border-radius:10px;cursor:pointer;text-align:center;transition:.2s;background:var(--surf2);}
.vf-card:has(input:checked){border-color:var(--green);background:var(--green-dim);}
.vf-card.vf-false:has(input:checked){border-color:#e05252;background:rgba(224,82,82,.12);}
.vf-card i{font-size:1.5rem;display:block;margin-bottom:.4rem;color:var(--mut);}
.vf-card:has(input:checked) i{color:var(--green);}
.vf-card.vf-false:has(input:checked) i{color:#e05252;}
.vf-card input{display:none;}

/* CORTA / ABIERTA */
.txt-input{width:100%;background:var(--surf2);border:1px solid var(--bdr2);border-radius:8px;padding:.75rem 1rem;color:var(--text);font-size:.9rem;font-family:'DM Sans',sans-serif;outline:none;transition:border-color .2s;resize:vertical;}
.txt-input:focus{border-color:var(--green);}
.txt-input::placeholder{color:var(--mut);}

/* EMPAREJAMIENTO */
.emp-grid{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
.emp-col-title{font-size:.68rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--mut);margin-bottom:.5rem;}
.emp-item{background:var(--surf2);border:1px solid var(--bdr2);border-radius:8px;padding:.65rem .9rem;font-size:.88rem;margin-bottom:.5rem;}
.emp-select{width:100%;background:var(--surf2);border:1px solid var(--bdr2);border-radius:8px;padding:.65rem .9rem;color:var(--text);font-size:.88rem;outline:none;transition:border-color .2s;}
.emp-select:focus{border-color:var(--green);}
.emp-select option{background:var(--surf2);}

/* COMPLETAR */
.comp-frase{font-size:1rem;line-height:2.2;font-weight:500;}
.blank-input{display:inline-block;border:none;border-bottom:2px solid var(--green);background:transparent;color:var(--green);width:120px;font-size:.95rem;font-family:'DM Sans',sans-serif;outline:none;text-align:center;padding:0 4px;margin:0 4px;}

/* ORDENAMIENTO */
.ord-list{display:flex;flex-direction:column;gap:.5rem;}
.ord-item{display:flex;align-items:center;gap:10px;padding:.75rem 1rem;background:var(--surf2);border:1px solid var(--bdr2);border-radius:9px;cursor:grab;user-select:none;transition:.2s;}
.ord-item:active{cursor:grabbing;border-color:var(--green);background:var(--green-dim);}
.ord-item.dragging{opacity:.4;}
.ord-item.drag-over{border-color:var(--green);}
.ord-handle{color:var(--mut);font-size:.8rem;}
.ord-num{width:22px;height:22px;border-radius:5px;background:var(--green);color:#000;font-family:'Rajdhani',sans-serif;font-weight:700;font-size:.75rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.ord-hint{font-size:.72rem;color:var(--mut);margin-top:.5rem;}
input.ord-hidden{display:none;}

/* ESCALA */
.escala-wrap{display:flex;flex-direction:column;gap:.5rem;}
.escala-labels{display:flex;justify-content:space-between;font-size:.72rem;color:var(--mut);}
.escala-dots{display:flex;justify-content:center;gap:.6rem;flex-wrap:wrap;}
.esc-dot-label{display:flex;flex-direction:column;align-items:center;gap:5px;}
.esc-dot{width:42px;height:42px;border-radius:50%;border:2px solid var(--bdr2);background:var(--surf2);cursor:pointer;display:flex;align-items:center;justify-content:center;font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1rem;color:var(--mut);transition:.2s;}
.esc-dot:hover,.esc-dot.sel{border-color:var(--green);background:var(--green-dim);color:var(--green);box-shadow:0 0 10px var(--glow);}
.esc-dot input{display:none;}

/* FOOTER */
.qfooter{background:var(--surf);border-top:1px solid var(--bdr2);padding:1rem 2rem;position:fixed;bottom:0;width:100%;display:flex;align-items:center;justify-content:space-between;z-index:100;}
.ans-txt{font-size:.82rem;color:var(--mut);}
.ans-txt strong{color:var(--text);}
.btn-fin{display:inline-flex;align-items:center;gap:8px;background:var(--green);color:#000;border:none;border-radius:9px;padding:.7rem 1.8rem;font-size:.9rem;font-weight:800;font-family:'Rajdhani',sans-serif;letter-spacing:1px;cursor:pointer;transition:.2s;}
.btn-fin:hover:not(:disabled){background:#8fd400;transform:translateY(-1px);box-shadow:0 4px 16px var(--glow);}
.btn-fin:disabled{opacity:.3;cursor:not-allowed;}

/* CONFIRM */
.modal-bq .modal-content{background:var(--surf);border:1px solid var(--bdr2);border-radius:14px;color:var(--text);}
.modal-bq .modal-header,.modal-bq .modal-footer{border-color:var(--bdr2);}
.modal-bq .modal-title{font-family:'Rajdhani',sans-serif;font-weight:700;letter-spacing:1px;}
.btn-conf{background:var(--green);color:#000;border:none;border-radius:8px;padding:.6rem 1.4rem;font-weight:700;cursor:pointer;}
.btn-conf:hover{background:#8fd400;}
.btn-canc{background:transparent;color:var(--mut);border:1px solid var(--bdr2);border-radius:8px;padding:.6rem 1.4rem;font-weight:600;cursor:pointer;}
</style>
</head>
<body>

<div class="topbar">
    <a href="dashboard.php" class="tb-logo" onclick="return confirm('¿Salir? Perderás tu progreso.')">BIO<span>QUIZZES</span></a>
    <div class="tb-info">
        <span class="active-badge"><i class="fa-solid fa-bolt fa-xs"></i> EN CURSO</span>
        <span class="tb-quiz-title"><?= htmlspecialchars($quiz['titulo']) ?></span>
    </div>
    <div style="display:flex;align-items:center;gap:12px">
        <div class="timer" id="timer"><i class="fa-regular fa-clock fa-sm"></i><span id="tdisp">--:--</span></div>
        <a href="dashboard.php" onclick="return confirm('¿Salir? Perderás tu progreso.')" style="color:var(--mut);text-decoration:none;font-size:.9rem"><i class="fa-solid fa-xmark"></i></a>
    </div>
</div>

<div class="prog-bar"><div class="prog-fill" id="progFill" style="width:0%"></div></div>

<div class="nav-dots" id="navDots">
    <?php for($i=0;$i<$total;$i++): ?>
    <div class="ndot" id="dot-<?=$i?>" onclick="scrollTo_q(<?=$i?>)" title="Pregunta <?=$i+1?>"></div>
    <?php endfor; ?>
</div>

<div class="quiz-wrap">
    <!-- Header -->
    <div class="quiz-hdr">
        <div style="font-size:.7rem;color:var(--green);text-transform:uppercase;letter-spacing:1.5px;font-weight:700;margin-bottom:.3rem">Evaluación</div>
        <h1 style="font-family:'Rajdhani',sans-serif;font-size:1.5rem;font-weight:700;color:#fff;margin-bottom:.5rem"><?= htmlspecialchars($quiz['titulo']) ?></h1>
        <?php if($quiz['descripcion']): ?>
        <p style="color:var(--mut);font-size:.88rem;margin-bottom:.8rem"><?= htmlspecialchars($quiz['descripcion']) ?></p>
        <?php endif; ?>
        <span class="meta-pill"><i class="fa-solid fa-list-check fa-xs"></i><?= $total ?> preguntas</span>
        <span class="meta-pill"><i class="fa-solid fa-star fa-xs"></i>Nota sobre 5.0</span>
        <span class="meta-pill"><i class="fa-solid fa-rotate-left fa-xs"></i>Un solo intento</span>
    </div>

    <form action="resultado.php" method="POST" id="qform">
        <input type="hidden" name="cuestionario_id" value="<?= $cuestionario_id ?>">

        <?php
        $letras = ['A','B','C','D','E','F','G','H'];
        foreach($preguntas as $idx => $p):
            $tid = $p['tipo'];
            $cfg = $p['config'];
        ?>
        <div class="pcard" id="q-<?=$idx?>">
            <div class="pnum"><?=$idx+1?></div>
            <?php
            $tipo_labels = [
                'multiple'=>'Opción múltiple','multiple_var'=>'Varias respuestas','vf'=>'Verdadero/Falso',
                'corta'=>'Respuesta corta','abierta'=>'Pregunta abierta','emparejamiento'=>'Emparejamiento',
                'completar'=>'Completar frase','ordenamiento'=>'Ordenamiento','escala'=>'Escala'
            ];
            $tipo_icons = [
                'multiple'=>'fa-circle-dot','multiple_var'=>'fa-square-check','vf'=>'fa-circle-half-stroke',
                'corta'=>'fa-pen-line','abierta'=>'fa-comment-dots','emparejamiento'=>'fa-arrows-left-right',
                'completar'=>'fa-fill-drip','ordenamiento'=>'fa-list-ol','escala'=>'fa-sliders'
            ];
            ?>
            <div class="ptxt">
                <?= htmlspecialchars($p['pregunta']) ?>
                <span class="tipo-tag"><i class="fa-solid <?= $tipo_icons[$tid]??'fa-circle-dot' ?> fa-xs"></i> <?= $tipo_labels[$tid]??$tid ?></span>
            </div>

            <?php if($tid === 'multiple'): ?>
            <div class="opts">
                <?php for($i=1;$i<=4;$i++): if(!$p['opcion'.$i]) continue; ?>
                <label class="opt-label" onclick="markAnswered(<?=$idx?>)">
                    <input type="radio" name="preg<?=$p['id']?>" value="<?=$i?>" required>
                    <div class="opt-radio"></div>
                    <span class="opt-letra"><?=$letras[$i-1]?></span>
                    <span><?= htmlspecialchars($p['opcion'.$i]) ?></span>
                </label>
                <?php endfor; ?>
            </div>

            <?php elseif($tid === 'multiple_var'): ?>
            <p style="font-size:.76rem;color:var(--mut);margin-bottom:.7rem"><i class="fa-solid fa-info-circle fa-xs"></i> Selecciona todas las que apliquen</p>
            <div class="opts">
                <?php foreach(($cfg['opciones']??[]) as $ki => $op): ?>
                <label class="opt-label" onclick="markAnswered(<?=$idx?>)">
                    <input type="checkbox" name="preg<?=$p['id']?>[]" value="<?=$ki?>">
                    <div class="opt-check"></div>
                    <span class="opt-letra"><?=$letras[$ki]?></span>
                    <span><?= htmlspecialchars($op) ?></span>
                </label>
                <?php endforeach; ?>
            </div>

            <?php elseif($tid === 'vf'): ?>
            <div class="vf-wrap">
                <div class="vf-card" onclick="markAnswered(<?=$idx?>)">
                    <input type="radio" name="preg<?=$p['id']?>" value="1" required>
                    <i class="fa-solid fa-circle-check"></i>
                    <div style="font-weight:700;font-size:.95rem">Verdadero</div>
                </div>
                <div class="vf-card vf-false" onclick="markAnswered(<?=$idx?>)">
                    <input type="radio" name="preg<?=$p['id']?>" value="2" required>
                    <i class="fa-solid fa-circle-xmark"></i>
                    <div style="font-weight:700;font-size:.95rem">Falso</div>
                </div>
            </div>

            <?php elseif($tid === 'corta'): ?>
            <input type="text" name="preg<?=$p['id']?>" class="txt-input" placeholder="Escribe tu respuesta aquí…" oninput="markAnswered(<?=$idx?>)">

            <?php elseif($tid === 'abierta'): ?>
            <textarea name="preg<?=$p['id']?>" class="txt-input" rows="4" placeholder="Desarrolla tu respuesta aquí…" oninput="markAnswered(<?=$idx?>)" style="min-height:110px"></textarea>

            <?php elseif($tid === 'emparejamiento'):
                $pares = $cfg['pares'] ?? [];
                $der_opts = array_column($pares, 'der');
                shuffle($der_opts);
            ?>
            <p style="font-size:.76rem;color:var(--mut);margin-bottom:.8rem"><i class="fa-solid fa-info-circle fa-xs"></i> Relaciona cada elemento de la columna A con su par correcto</p>
            <div class="emp-grid">
                <div>
                    <div class="emp-col-title">Columna A</div>
                    <?php foreach($pares as $ki => $par): ?>
                    <div class="emp-item"><?= htmlspecialchars($par['izq']) ?></div>
                    <?php endforeach; ?>
                </div>
                <div>
                    <div class="emp-col-title">Columna B — selecciona el par</div>
                    <?php foreach($pares as $ki => $par): ?>
                    <select name="preg<?=$p['id']?>[<?=$ki?>]" class="emp-select" style="margin-bottom:.5rem" onchange="markAnswered(<?=$idx?>)" required>
                        <option value="">— seleccionar —</option>
                        <?php foreach($der_opts as $dop): ?>
                        <option value="<?= htmlspecialchars($dop) ?>"><?= htmlspecialchars($dop) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php elseif($tid === 'completar'):
                $frase   = $cfg['frase']   ?? '';
                $blancos = $cfg['blancos']  ?? [];
                $partes  = explode('___', $frase);
                $bk = 0;
            ?>
            <p style="font-size:.76rem;color:var(--mut);margin-bottom:.8rem"><i class="fa-solid fa-info-circle fa-xs"></i> Completa la frase con las palabras correctas</p>
            <div class="comp-frase">
                <?php foreach($partes as $pi => $parte): ?>
                <?= htmlspecialchars($parte) ?>
                <?php if($pi < count($partes)-1): ?>
                <input type="text" name="preg<?=$p['id']?>[<?=$bk?>]" class="blank-input" placeholder="<?= isset($blancos[$bk]) ? str_repeat('_',strlen($blancos[$bk])) : '___' ?>" oninput="markAnswered(<?=$idx?>)" autocomplete="off">
                <?php $bk++; ?>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <?php elseif($tid === 'ordenamiento'):
                $items = $cfg['items'] ?? [];
                $shuffled = $items;
                shuffle($shuffled);
            ?>
            <p style="font-size:.76rem;color:var(--mut);margin-bottom:.8rem"><i class="fa-solid fa-arrows-up-down fa-xs"></i> Arrastra los elementos para ponerlos en el orden correcto</p>
            <div class="ord-list" id="ordList-<?=$p['id']?>" ondragover="event.preventDefault()">
                <?php foreach($shuffled as $si => $item): ?>
                <div class="ord-item" draggable="true" id="ordItem-<?=$p['id']?>-<?=$si?>"
                    ondragstart="dragStart(event,'<?=$p['id']?>')"
                    ondragover="dragOver(event)"
                    ondrop="drop(event,'<?=$p['id']?>')"
                    ondragend="dragEnd(event)"
                    data-val="<?= htmlspecialchars($item) ?>">
                    <span class="ord-handle"><i class="fa-solid fa-grip-vertical fa-xs"></i></span>
                    <div class="ord-num"><?=$si+1?></div>
                    <span style="font-size:.9rem"><?= htmlspecialchars($item) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="preg<?=$p['id']?>" id="ordHidden-<?=$p['id']?>" value="">
            <p class="ord-hint"><i class="fa-solid fa-hand-pointer fa-xs"></i> Arrastra para reordenar</p>

            <?php elseif($tid === 'escala'):
                $smin    = $cfg['min']          ?? 1;
                $smax    = $cfg['max']          ?? 5;
                $emin    = $cfg['etiqueta_min'] ?? '';
                $emax    = $cfg['etiqueta_max'] ?? '';
            ?>
            <div class="escala-wrap">
                <?php if($emin || $emax): ?>
                <div class="escala-labels"><span><?= htmlspecialchars($emin) ?></span><span><?= htmlspecialchars($emax) ?></span></div>
                <?php endif; ?>
                <div class="escala-dots">
                    <?php for($sv=$smin;$sv<=$smax;$sv++): ?>
                    <div class="esc-dot-label">
                        <div class="esc-dot" onclick="selEscala(this,<?=$p['id']?>,<?=$sv?>,<?=$idx?>)">
                            <input type="radio" name="preg<?=$p['id']?>" value="<?=$sv?>">
                            <?=$sv?>
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </form>
</div>

<div class="qfooter">
    <div class="ans-txt">Respondidas: <strong id="ansCount">0</strong> de <?=$total?></div>
    <button class="btn-fin" id="btnFin" disabled onclick="showModal()">
        <i class="fa-solid fa-paper-plane fa-sm"></i> Finalizar Evaluación
    </button>
</div>

<div class="modal fade modal-bq" id="confModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-2">
            <div class="modal-header">
                <h5 class="modal-title">¿Finalizar evaluación?</h5>
            </div>
            <div class="modal-body">
                <p style="color:var(--mut)">Has respondido <strong id="mcount" style="color:var(--text)">0</strong> de <?=$total?> preguntas.</p>
                <p style="font-size:.83rem;color:var(--mut);margin:0">No podrás modificar tus respuestas después de enviar.</p>
            </div>
            <div class="modal-footer gap-2">
                <button class="btn-canc" data-bs-dismiss="modal">Seguir respondiendo</button>
                <button class="btn-conf" onclick="submitQuiz()"><i class="fa-solid fa-paper-plane fa-xs me-1"></i> Enviar ahora</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const TOTAL = <?=$total?>;
let answered = new Set();
let modal = new bootstrap.Modal(document.getElementById('confModal'));

// Timer
let secs = TOTAL * 3 * 60;
const timerEl = document.getElementById('timer');
const tdEl    = document.getElementById('tdisp');
const iv = setInterval(()=>{
    if(secs<=0){clearInterval(iv);submitQuiz();return;}
    secs--;
    tdEl.textContent = String(Math.floor(secs/60)).padStart(2,'0')+':'+String(secs%60).padStart(2,'0');
    timerEl.classList.remove('warn','danger');
    if(secs<=60) timerEl.classList.add('danger');
    else if(secs<=180) timerEl.classList.add('warn');
},1000);

function markAnswered(idx){
    answered.add(idx);
    document.getElementById('q-'+idx).classList.add('answered');
    document.getElementById('dot-'+idx).classList.add('ok');
    document.getElementById('ansCount').textContent = answered.size;
    document.getElementById('progFill').style.width = (answered.size/TOTAL*100)+'%';
    document.getElementById('btnFin').disabled = answered.size < TOTAL;
}

function scrollTo_q(i){
    document.getElementById('q-'+i).scrollIntoView({behavior:'smooth',block:'center'});
    document.querySelectorAll('.ndot').forEach((d,j)=>d.classList.toggle('cur',i==j));
}

// Intersection observer
const obs = new IntersectionObserver(ents=>{
    ents.forEach(e=>{
        if(e.isIntersecting){
            const i=parseInt(e.target.id.split('-')[1]);
            document.querySelectorAll('.ndot').forEach((d,j)=>d.classList.toggle('cur',j==i));
        }
    });
},{threshold:.5});
for(let i=0;i<TOTAL;i++) obs.observe(document.getElementById('q-'+i));

// Escala
function selEscala(el, pid, val, idx){
    document.querySelectorAll(`[onclick*="selEscala"][onclick*="${pid}"]`).forEach(d=>d.classList.remove('sel'));
    el.classList.add('sel');
    el.querySelector('input').checked = true;
    markAnswered(idx);
}

// Drag & Drop (ordenamiento)
let dragSrc = null;
function dragStart(e, pid){
    dragSrc = e.currentTarget;
    dragSrc.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
}
function dragOver(e){
    e.preventDefault();
    e.currentTarget.classList.add('drag-over');
}
function drop(e, pid){
    e.preventDefault();
    e.currentTarget.classList.remove('drag-over');
    if(dragSrc && dragSrc !== e.currentTarget){
        const list = document.getElementById('ordList-'+pid);
        const items = [...list.querySelectorAll('.ord-item')];
        const srcIdx = items.indexOf(dragSrc);
        const tgtIdx = items.indexOf(e.currentTarget);
        if(srcIdx < tgtIdx) list.insertBefore(dragSrc, e.currentTarget.nextSibling);
        else                list.insertBefore(dragSrc, e.currentTarget);
        // Update nums & hidden
        updateOrdNums(pid);
    }
}
function dragEnd(e){
    e.currentTarget.classList.remove('dragging');
    document.querySelectorAll('.ord-item').forEach(i=>i.classList.remove('drag-over'));
    dragSrc = null;
}
function updateOrdNums(pid){
    const list = document.getElementById('ordList-'+pid);
    const items = [...list.querySelectorAll('.ord-item')];
    const order = items.map((it,i)=>{
        it.querySelector('.ord-num').textContent = i+1;
        return it.dataset.val;
    });
    const hid = document.getElementById('ordHidden-'+pid);
    if(hid) hid.value = order.join('|||');
    // Find idx and mark answered
    const allHiddens = document.querySelectorAll('[id^="ordHidden-"]');
    allHiddens.forEach(h=>{
        const qid = h.id.split('-')[1];
        if(h.value){
            // Find matching pcard
            document.querySelectorAll('.pcard').forEach((c,i)=>{
                if(c.querySelector('#ordList-'+qid)) markAnswered(i);
            });
        }
    });
}

function showModal(){
    document.getElementById('mcount').textContent = answered.size;
    modal.show();
}
function submitQuiz(){
    clearInterval(iv);
    // Sync ord hiddens (ensure values set)
    document.querySelectorAll('[id^="ordList-"]').forEach(list=>{
        const pid = list.id.split('-')[1];
        updateOrdNums(pid);
    });
    modal.hide();
    document.getElementById('qform').submit();
}
</script>
</body>
</html>