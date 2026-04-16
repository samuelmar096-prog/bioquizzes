<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$_SESSION['usuario']=$u; $uid=$u['id']; $tema=$u['tema']??'dark';
$ok='';

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['guardar'])){
    foreach($_POST['correcto'] as $rid => $val){
        $rid = (int)$rid;
        $pts = (int)$val === 1 ? 5.00 : 0.00;
        $conn->query("UPDATE respuestas_intento SET puntos_manual=$pts WHERE id=$rid");
    }

    foreach(array_unique(array_keys($_POST['intento_id'] ?? [])) as $rid){
        $iid = (int)$_POST['intento_id'][$rid];
        $intento = $conn->query("SELECT * FROM intentos WHERE id=$iid")->fetch_assoc();
        if(!$intento) continue;
        $qid = (int)$intento['cuestionario_id'];

        $total_q = (int)$conn->query("SELECT COUNT(*) c FROM preguntas WHERE cuestionario_id=$qid")->fetch_assoc()['c'];

        $r = $conn->query("
            SELECT SUM(
                CASE
                    WHEN p.tipo = 'abierta' THEN COALESCE(ri.puntos_manual, 0) / 5
                    WHEN p.tipo = 'escala'  THEN 1
                    WHEN p.tipo IN ('multiple','vf') AND ri.respuesta_elegida = p.correcta THEN 1
                    WHEN p.tipo = 'multiple_var' THEN
                        CASE WHEN ri.respuesta_texto IS NOT NULL AND ri.respuesta_texto != '' THEN 0.5 ELSE 0 END
                    ELSE 0
                END
            ) AS s
            FROM respuestas_intento ri
            JOIN preguntas p ON p.id = ri.pregunta_id
            WHERE ri.intento_id = $iid
        ")->fetch_assoc();

        $suma = (float)($r['s'] ?? 0);
        $nota_final = $total_q > 0 ? round(($suma / $total_q) * 5, 2) : 0;

        $pending = (int)$conn->query("
            SELECT COUNT(*) c FROM respuestas_intento ri
            JOIN preguntas p ON p.id = ri.pregunta_id
            WHERE ri.intento_id = $iid AND p.tipo = 'abierta' AND ri.puntos_manual IS NULL
        ")->fetch_assoc()['c'];

        if($pending === 0){
            $conn->query("UPDATE intentos SET nota = $nota_final, nota_final = $nota_final WHERE id = $iid");
        }
    }

    $ok = 'Calificaciones guardadas correctamente.';
    log_actividad($conn, $uid, 'calificar_abiertas', 'Calificación manual guardada');
}

$pendientes = $conn->query("
    SELECT ri.id, ri.intento_id, ri.respuesta_texto,
           p.pregunta, p.tipo, p.explicacion,
           u.nombre AS est,
           c.titulo AS quiz
    FROM respuestas_intento ri
    JOIN preguntas p   ON p.id   = ri.pregunta_id
    JOIN intentos it   ON it.id  = ri.intento_id
    JOIN usuarios u    ON u.id   = it.estudiante_id
    JOIN cuestionarios c ON c.id = it.cuestionario_id
    WHERE p.tipo = 'abierta' AND ri.puntos_manual IS NULL
    ORDER BY it.fecha_entrega ASC
");

$page_active='calificar'; $page_title='Calificar <span>Abiertas</span>'; $page_subtitle='Admin &rsaquo; Preguntas Abiertas';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Calificar | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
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
}

/* Panel */
.panel {
    background: var(--bg-card);
    border-radius: 20px;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    overflow: hidden;
    margin-bottom: 1rem;
}

.panel-header {
    padding: 1.2rem 1.5rem;
    border-bottom: 2px solid var(--bio-green-dim);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.5rem;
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

@keyframes pulseGreen {
    0% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.4); }
    70% { box-shadow: 0 0 0 10px rgba(76, 175, 80, 0); }
    100% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0); }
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

/* Badges */
.badge-open {
    font-size: 0.72rem;
    background: var(--bio-green-dim);
    color: var(--bio-green);
    padding: 4px 12px;
    border-radius: 20px;
    font-weight: 600;
}

/* Respuesta card */
.answer-card {
    background: var(--surface2);
    border-radius: 12px;
    padding: 1rem 1.2rem;
    margin-bottom: 1.2rem;
    border: 1px solid var(--border-dim);
    transition: all 0.2s ease;
}

.answer-card:hover {
    border-color: var(--bio-green-dim);
    box-shadow: var(--shadow-sm);
}

.answer-text {
    font-size: 0.9rem;
    color: var(--text-primary);
    line-height: 1.6;
    white-space: pre-wrap;
}

/* Opciones de calificación */
.grade-option {
    display: flex;
    align-items: center;
    gap: 7px;
    cursor: pointer;
    padding: 0.5rem 1.1rem;
    border-radius: 12px;
    transition: all 0.2s ease;
    font-size: 0.85rem;
    font-weight: 600;
}

.grade-correct {
    border: 2px solid rgba(76, 175, 80, 0.3);
    background: rgba(76, 175, 80, 0.08);
    color: var(--bio-green);
}

.grade-correct:hover {
    background: rgba(76, 175, 80, 0.15);
    transform: translateY(-1px);
}

.grade-incorrect {
    border: 2px solid rgba(231, 76, 60, 0.3);
    background: rgba(231, 76, 60, 0.08);
    color: var(--red);
}

.grade-incorrect:hover {
    background: rgba(231, 76, 60, 0.15);
    transform: translateY(-1px);
}

.grade-option input[type="radio"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: var(--bio-green);
}

.grade-incorrect input[type="radio"] {
    accent-color: var(--red);
}

/* Estado vacío */
.empty-state {
    text-align: center;
    padding: 4rem;
    color: var(--text-muted);
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 1rem;
    display: block;
    opacity: 0.6;
}

.empty-state-title {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 0.3rem;
}

/* Botón principal */
.btn-primary {
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    border: none;
    border-radius: 12px;
    padding: 0.7rem 1.5rem;
    font-weight: 600;
    color: white;
    transition: all 0.3s ease;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 0.5rem;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(46,125,50,0.3);
    filter: brightness(1.05);
}

/* Estilo para el estudiante y quiz info */
.student-info {
    font-weight: 700;
    color: var(--bio-green);
}

.quiz-info {
    color: var(--text-muted);
    font-size: 0.82rem;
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

/* Pregunta styling */
.question-title {
    font-weight: 700;
    font-size: 1rem;
    margin-bottom: 0.8rem;
    color: var(--text-primary);
    line-height: 1.4;
}

/* ── Botón y panel de IA ── */
.btn-ia {
    background: linear-gradient(135deg, #7b1fa2, #ab47bc);
    border: none;
    border-radius: 10px;
    padding: .45rem 1rem;
    color: #fff;
    font-size: .78rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all .2s;
    flex-shrink: 0;
}
.btn-ia:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(123,31,162,.4);
    filter: brightness(1.08);
}
.btn-ia:disabled { opacity: .5; cursor: not-allowed; }

.ia-result {
    margin-top: .9rem;
    padding: .85rem 1.1rem;
    border-radius: 12px;
    font-size: .85rem;
    display: none;
    animation: fadeIAIn .3s ease;
    border-left: 3px solid;
}
@keyframes fadeIAIn {
    from { opacity:0; transform:translateY(6px); }
    to   { opacity:1; transform:translateY(0); }
}
.ia-result.correcto {
    background: var(--bio-green-dim);
    border-color: var(--bio-green);
    color: var(--bio-green);
}
.ia-result.incorrecto {
    background: rgba(231,76,60,.1);
    border-color: var(--red);
    color: var(--red);
}
.ia-result.ambiguo {
    background: rgba(243,156,18,.1);
    border-color: var(--orange);
    color: var(--orange);
}
.ia-badge-conf {
    display: inline-block;
    font-size: .65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .4px;
    padding: 2px 8px;
    border-radius: 20px;
    margin-left: 6px;
    opacity: .85;
    background: currentColor;
    filter: opacity(.15);
}
.ia-badge-conf span { filter: opacity(6.67); position:relative; }
.ia-apply-btn {
    margin-top: .6rem;
    background: transparent;
    border: 1.5px solid currentColor;
    color: inherit;
    border-radius: 8px;
    padding: .3rem .8rem;
    font-size: .75rem;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.ia-apply-btn:hover { opacity: .75; }

/* Responsive */
@media (max-width: 640px) {
    .panel-header { flex-direction: column; align-items: flex-start; }
    .grade-option  { padding: 0.4rem 0.8rem; font-size: 0.75rem; }
    .answer-card   { padding: 0.8rem; }
}
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php include('../includes/topbar.php'); ?>

<?php if($ok):?>
<div class="alert-flash alert-ok anim-fade">
    <i class="fa-solid fa-check fa-sm"></i> <?=htmlspecialchars($ok)?>
</div>
<?php endif;?>

<?php if($pendientes->num_rows === 0):?>
<div class="empty-state anim-fade">
    <i class="fa-regular fa-circle-check"></i>
    <div class="empty-state-title">✨ Todo al día</div>
    <div style="font-size:.88rem; margin-top: 0.3rem;">No hay preguntas abiertas pendientes de calificación.</div>
    <div style="font-size:.8rem; color: var(--text-muted); margin-top: 0.8rem;">
        <i class="fa-regular fa-face-smile"></i> ¡Excelente trabajo!
    </div>
</div>
<?php else:?>
<form method="POST">
<?php while($r = $pendientes->fetch_assoc()):?>
<div class="panel anim-fade">
    <div class="panel-header">
        <div>
            <span class="student-info">
                <i class="fa-regular fa-user"></i> <?=htmlspecialchars($r['est'])?>
            </span>
            <span class="quiz-info">
                <i class="fa-regular fa-file-lines"></i> en "<?=htmlspecialchars($r['quiz'])?>"
            </span>
        </div>
        <span class="badge-open">
            <i class="fa-regular fa-message"></i> Pregunta Abierta
        </span>
    </div>
    <div style="padding: 1.2rem 1.5rem">
        <div class="question-title">
            <i class="fa-regular fa-question-circle" style="color: var(--bio-green); margin-right: 6px;"></i>
            <?=htmlspecialchars($r['pregunta'])?>
        </div>
        <div class="answer-card">
            <div style="font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 6px;">
                <i class="fa-regular fa-pen-to-square"></i> Respuesta del estudiante
            </div>
            <div class="answer-text">
                <?=htmlspecialchars($r['respuesta_texto'] ?? '(Sin respuesta)')?>
            </div>
        </div>
        <input type="hidden" name="intento_id[<?=$r['id']?>]" value="<?=$r['intento_id']?>">
        <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
            <span class="field-label" style="margin: 0; font-size: 0.75rem;">
                <i class="fa-regular fa-star"></i> Calificación:
            </span>
            <label class="grade-option grade-correct" id="lbl-correct-<?=$r['id']?>" onclick="selectGrade(this, 'correct')">
                <input type="radio" name="correcto[<?=$r['id']?>]" value="1" id="radio-correct-<?=$r['id']?>" required>
                <i class="fa-solid fa-circle-check fa-sm"></i> Correcto (5.0)
            </label>
            <label class="grade-option grade-incorrect" id="lbl-incorrect-<?=$r['id']?>" onclick="selectGrade(this, 'incorrect')">
                <input type="radio" name="correcto[<?=$r['id']?>]" value="0" id="radio-incorrect-<?=$r['id']?>" required>
                <i class="fa-solid fa-circle-xmark fa-sm"></i> Incorrecto (0.0)
            </label>

            <!-- Botón IA -->
            <button type="button" class="btn-ia"
                    id="btn-ia-<?=$r['id']?>"
                    onclick="calificarConIA(<?=$r['id']?>, <?=json_encode($r['pregunta'])?>, <?=json_encode($r['respuesta_texto']??'')?>, <?=json_encode($r['explicacion']??'')?>)">
                <i class="fa-solid fa-wand-magic-sparkles fa-xs"></i> Calificar con IA
            </button>
        </div>

        <!-- Panel de resultado IA -->
        <div class="ia-result" id="ia-result-<?=$r['id']?>">
            <div id="ia-text-<?=$r['id']?>"></div>
            <div style="margin-top:.5rem">
                <button type="button" class="ia-apply-btn" id="ia-apply-<?=$r['id']?>">
                    <i class="fa-solid fa-check fa-xs"></i> Aplicar sugerencia
                </button>
            </div>
        </div>
    </div>
</div>
<?php endwhile;?>
<div style="display: flex; justify-content: flex-end; margin-top: 0.5rem;">
    <button type="submit" name="guardar" class="btn-primary">
        <i class="fa-solid fa-floppy-disk fa-xs"></i> Guardar Calificaciones
    </button>
</div>
</form>
<?php endif;?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Función para manejar la selección de calificación con estilo visual
function selectGrade(element, type) {
    const container = element.closest('div[style*="display: flex; gap"]');
    if(container) {
        const correctLabel = container.querySelector('.grade-correct');
        const incorrectLabel = container.querySelector('.grade-incorrect');
        
        if(type === 'correct') {
            if(correctLabel) correctLabel.style.transform = 'scale(1.02)';
            if(incorrectLabel) incorrectLabel.style.transform = 'scale(1)';
        } else {
            if(incorrectLabel) incorrectLabel.style.transform = 'scale(1.02)';
            if(correctLabel) correctLabel.style.transform = 'scale(1)';
        }
    }
    
    // Resetear transform después de un tiempo
    setTimeout(() => {
        if(element) element.style.transform = 'scale(1)';
    }, 200);
}

// ── Calificar con IA ──────────────────────────────────────────────
async function calificarConIA(rid, pregunta, respuesta, explicacion){
    const btn    = document.getElementById('btn-ia-'+rid);
    const panel  = document.getElementById('ia-result-'+rid);
    const text   = document.getElementById('ia-text-'+rid);
    const apply  = document.getElementById('ia-apply-'+rid);

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin fa-xs"></i> Consultando IA…';
    panel.style.display = 'none';

    try {
        const res  = await fetch('../ajax/bio_ia_calificar.php', {
            method:  'POST',
            headers: {'Content-Type':'application/json'},
            body:    JSON.stringify({rid, pregunta, respuesta, explicacion})
        });
        const data = await res.json();

        if(!data.ok){
            panel.className = 'ia-result ambiguo';
            text.innerHTML  = '<i class="fa-solid fa-triangle-exclamation fa-xs"></i> ' + (data.err||'Error');
            panel.style.display = 'block';
        } else {
            const iconos = {alta:'fa-shield-check', media:'fa-circle-question', baja:'fa-triangle-exclamation'};
            const conf   = data.confianza || 'media';
            const tipo   = data.correcto ? 'correcto' : 'incorrecto';
            const emoji  = data.correcto ? '✅' : '❌';
            const confLabel = {alta:'Confianza alta', media:'Confianza media', baja:'Confianza baja'}[conf];

            panel.className    = 'ia-result ' + tipo;
            text.innerHTML     =
                `<strong>${emoji} Sugerencia de BioIA:</strong> ${escHtml(data.justificacion)}
                 <br><small style="opacity:.7"><i class="fa-solid fa-${iconos[conf]} fa-xs"></i> ${confLabel}</small>`;
            panel.style.display = 'block';

            // Configurar botón "Aplicar"
            apply.onclick = function(){
                const radioId = data.correcto ? 'radio-correct-'+rid : 'radio-incorrect-'+rid;
                const radio   = document.getElementById(radioId);
                if(radio){
                    radio.checked = true;
                    const tipo2 = data.correcto ? 'correct' : 'incorrect';
                    const lbl   = document.getElementById('lbl-'+(data.correcto?'correct':'incorrect')+'-'+rid);
                    selectGrade(lbl, tipo2);
                }
                apply.innerHTML = '<i class="fa-solid fa-check fa-xs"></i> Aplicada ✓';
                apply.disabled  = true;
            };
        }
    } catch(e){
        panel.className    = 'ia-result ambiguo';
        text.innerHTML     = '<i class="fa-solid fa-wifi-slash fa-xs"></i> Error de conexión';
        panel.style.display = 'block';
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles fa-xs"></i> Calificar con IA';
}

function escHtml(t){ return String(t).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

// ── Tema ───────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.querySelector('.theme-toggle');
    if(toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            const newTema = document.documentElement.getAttribute('data-tema') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-tema', newTema);
            fetch('../ajax/cambiar_tema.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'tema=' + newTema
            }).catch(err => console.log('Error guardando tema:', err));
        });
    }
});
</script>
</body>
</html>