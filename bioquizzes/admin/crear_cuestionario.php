<?php
session_start();
include('../config/database.php');
include('../includes/helpers.php');

if($_SESSION['usuario']['rol'] != 'admin'){
    header("Location: ../login.php");
    exit();
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $titulo      = $conn->real_escape_string($_POST['titulo']);
    $descripcion = $conn->real_escape_string($_POST['descripcion']);
    $profesor    = $_SESSION['usuario']['id'];

    $instrucciones = $conn->real_escape_string($_POST['instrucciones'] ?? '');
    $grupo_id      = (int)($_POST['grupo_id'] ?? 0);
    $nota_minima   = 3.50;
    $tiempo_limite = (int)($_POST['tiempo_limite'] ?? 0);
    $intentos_max  = max(1,(int)($_POST['intentos_max'] ?? 1));
    $gid_val       = $grupo_id > 0 ? $grupo_id : 'NULL';

    $conn->query("INSERT INTO cuestionarios (titulo, descripcion, instrucciones, creado_por, grupo_id, nota_minima, tiempo_limite, intentos_max)
                  VALUES ('$titulo','$descripcion','$instrucciones',$profesor,$gid_val,$nota_minima,".($tiempo_limite>0?$tiempo_limite:'NULL').",$intentos_max)");
    $cuestionario_id = $conn->insert_id;

    foreach($_POST['pregunta'] as $i => $texto){
        $tipo        = $conn->real_escape_string($_POST['tipo'][$i] ?? 'multiple');
        $texto_esc   = $conn->real_escape_string($texto);
        $explicacion = $conn->real_escape_string($_POST['explicacion'][$i] ?? '');
        $config_json = null;

        $op1 = $op2 = $op3 = $op4 = '';
        $correcta = 0;

        switch($tipo){
            case 'multiple':
                $op1      = $conn->real_escape_string($_POST['opcion1'][$i] ?? '');
                $op2      = $conn->real_escape_string($_POST['opcion2'][$i] ?? '');
                $op3      = $conn->real_escape_string($_POST['opcion3'][$i] ?? '');
                $op4      = $conn->real_escape_string($_POST['opcion4'][$i] ?? '');
                $correcta = (int)($_POST['correcta'][$i] ?? 1);
                break;

            case 'multiple_var':
                $opts     = $_POST['mv_opciones'][$i] ?? [];
                $correctas= $_POST['mv_correctas'][$i] ?? [];
                $config_json = $conn->real_escape_string(json_encode([
                    'opciones'  => array_values($opts),
                    'correctas' => array_values(array_map('intval', $correctas))
                ]));
                break;

            case 'vf':
                $op1      = 'Verdadero';
                $op2      = 'Falso';
                $correcta = ($_POST['vf_correcta'][$i] ?? 'V') === 'V' ? 1 : 2;
                break;

            case 'corta':
                $resp = $conn->real_escape_string($_POST['corta_respuesta'][$i] ?? '');
                $config_json = $conn->real_escape_string(json_encode(['respuesta_correcta' => $resp]));
                break;

            case 'abierta':
                break;

            case 'emparejamiento':
                $izq  = $_POST['emp_izq'][$i]  ?? [];
                $der  = $_POST['emp_der'][$i]   ?? [];
                $pares = [];
                foreach($izq as $k => $v){
                    $pares[] = ['izq' => $v, 'der' => $der[$k] ?? ''];
                }
                $config_json = $conn->real_escape_string(json_encode(['pares' => $pares]));
                break;

            case 'completar':
                $frase   = $_POST['comp_frase'][$i]   ?? '';
                $blancos_raw = $_POST['comp_blancos'][$i] ?? '';
                $blancos = array_map('trim', explode(',', $blancos_raw));
                $config_json = $conn->real_escape_string(json_encode([
                    'frase'   => $frase,
                    'blancos' => $blancos
                ]));
                break;

            case 'ordenamiento':
                $items_raw = $_POST['ord_items'][$i] ?? [];
                $config_json = $conn->real_escape_string(json_encode([
                    'items'          => array_values($items_raw),
                    'orden_correcto' => range(0, count($items_raw)-1)
                ]));
                break;

            case 'escala':
                $config_json = $conn->real_escape_string(json_encode([
                    'min'          => (int)($_POST['esc_min'][$i]   ?? 1),
                    'max'          => (int)($_POST['esc_max'][$i]   ?? 5),
                    'etiqueta_min' => $_POST['esc_emin'][$i]        ?? '',
                    'etiqueta_max' => $_POST['esc_emax'][$i]        ?? ''
                ]));
                break;
        }

        $cj = $config_json ? "'$config_json'" : 'NULL';

        // Imagen adjunta a la pregunta
        $img_raw    = trim($_POST['imagen'][$i] ?? '');
        $img_nombre = basename($img_raw);
        $img_val    = ($img_nombre && file_exists("../uploads/preguntas/$img_nombre"))
                      ? "'".$conn->real_escape_string($img_nombre)."'"
                      : 'NULL';

        $conn->query("INSERT INTO preguntas
            (cuestionario_id, tipo, pregunta, opcion1, opcion2, opcion3, opcion4, correcta, explicacion, config_json, imagen)
            VALUES
            ($cuestionario_id,'$tipo','$texto_esc','$op1','$op2','$op3','$op4',$correcta,'$explicacion',$cj,$img_val)");
    }

    log_actividad($conn, $profesor, 'crear_cuestionario', "Cuestionario: $titulo (ID: $cuestionario_id)");
    
    $notif_where = $grupo_id > 0 ? "rol='estudiante' AND grupo_id=$grupo_id" : "rol='estudiante'";
    $students = $conn->query("SELECT id FROM usuarios WHERE $notif_where");
    while($s = $students->fetch_assoc()){
        crear_notificacion($conn, $s['id'], 'nuevo_quiz', "Nuevo cuestionario disponible: $titulo", "../estudiante/briefing.php?id=$cuestionario_id");
    }
    header("Location: dashboard.php");
    exit();
}

$tema = $_SESSION['usuario']['tema'] ?? 'dark';
$grupos_list = $conn->query("SELECT id,nombre FROM grupos ORDER BY nombre");
$page_active='crear';
$page_title='Crear <span>Cuestionario</span>';
$page_subtitle='Admin &rsaquo; Nuevo Quiz';
?>
<!DOCTYPE html>
<html lang="es" data-tema="<?=$tema?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Crear Cuestionario | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
<style>
/* ===== BIOLOGY THEME - PROFESSIONAL STYLES ===== */
/* Variables para tema claro (por defecto) */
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

/* Variables para tema oscuro - se activa cuando data-tema="dark" */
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

/* Form Panels */
.form-panel {
    background: var(--bg-card);
    border-radius: 20px;
    box-shadow: var(--shadow);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
}

.form-panel-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 1.2rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid var(--bio-green-dim);
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-panel-title i {
    color: var(--bio-green);
    font-size: 1.2rem;
}

/* Inputs */
.field-label {
    display: block;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    margin-bottom: 0.5rem;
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

.field-input:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

textarea.field-input {
    resize: vertical;
    min-height: 60px;
}

/* Row gap */
.row-gap {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

/* Question Card */
.question-card {
    background: var(--bg-card);
    border-radius: 20px;
    box-shadow: var(--shadow);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
    border-left: 4px solid var(--bio-green);
}

.q-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.2rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--border);
}

.q-label {
    display: flex;
    align-items: center;
    gap: 12px;
}

.q-num {
    width: 32px;
    height: 32px;
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 1rem;
}

.q-title-text {
    font-weight: 700;
    font-size: 1rem;
    color: var(--text-primary);
}

.btn-remove {
    background: rgba(231, 76, 60, 0.1);
    border: 1px solid var(--red);
    color: var(--red);
    padding: 0.4rem 0.8rem;
    border-radius: 8px;
    font-size: 0.75rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-remove:hover {
    background: var(--red);
    color: white;
}

/* Tipo Grid */
.tipo-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 1.2rem;
}

.tipo-btn {
    background: var(--bg-input);
    border: 2px solid var(--border);
    border-radius: 12px;
    padding: 8px 12px;
    cursor: pointer;
    transition: all 0.2s ease;
    text-align: center;
    min-width: 70px;
}

.tipo-btn i {
    font-size: 1.2rem;
    color: var(--text-muted);
    margin-bottom: 4px;
    display: block;
}

.tipo-btn span {
    font-size: 0.7rem;
    color: var(--text-muted);
}

.tipo-btn.active {
    border-color: var(--bio-green);
    background: var(--bio-green-dim);
}

.tipo-btn.active i,
.tipo-btn.active span {
    color: var(--bio-green);
}

.tipo-btn:hover:not(.active) {
    border-color: var(--bio-green-light);
    transform: translateY(-2px);
}

/* Tipo Fields */
.tipo-fields {
    display: none;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}

.tipo-fields.active {
    display: block;
}

/* Options Row */
.options-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.input-with-prefix {
    display: flex;
    align-items: center;
    gap: 8px;
}

.input-prefix {
    width: 32px;
    height: 32px;
    background: var(--bio-green-dim);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: var(--bio-green);
}

/* V/F Options */
.vf-options {
    display: flex;
    gap: 1rem;
    margin-top: 0.5rem;
}

.vf-card {
    flex: 1;
    padding: 1rem;
    background: var(--bg-input);
    border: 2px solid var(--border);
    border-radius: 12px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

.vf-card i {
    font-size: 1.5rem;
    margin-bottom: 8px;
    display: block;
}

.vf-card.selected-v {
    border-color: var(--bio-green);
    background: var(--bio-green-dim);
    color: var(--bio-green);
}

.vf-card.selected-f {
    border-color: var(--red);
    background: rgba(231, 76, 60, 0.1);
    color: var(--red);
}

/* MV Options */
.mv-opcion-row,
.ord-item-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.mv-opcion-row input[type="checkbox"] {
    width: 20px;
    height: 20px;
    cursor: pointer;
    accent-color: var(--bio-green);
}

.ord-handle {
    cursor: move;
    color: var(--text-muted);
    padding: 0 4px;
}

.ord-badge {
    width: 28px;
    height: 28px;
    background: var(--bio-green-dim);
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: var(--bio-green);
}

/* Buttons */
.btn-add {
    background: var(--bio-green);
    color: white;
    border: none;
    border-radius: 12px;
    padding: 0.7rem 1.2rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-add:hover {
    background: var(--bio-green-dark);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(46,125,50,0.3);
}

.btn-save {
    background: linear-gradient(135deg, var(--bio-green) 0%, var(--bio-moss) 100%);
    color: white;
    border: none;
    border-radius: 12px;
    padding: 0.7rem 1.5rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-save:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(46,125,50,0.3);
    filter: brightness(1.05);
}

.btn-add-sub {
    background: var(--bio-green-dim);
    border: 1px solid var(--bio-green);
    color: var(--bio-green);
    padding: 0.4rem 0.8rem;
    border-radius: 8px;
    font-size: 0.75rem;
    cursor: pointer;
    transition: all 0.2s ease;
    margin-top: 8px;
}

.btn-add-sub:hover {
    background: var(--bio-green);
    color: white;
}

.btn-del-sub {
    background: rgba(231, 76, 60, 0.1);
    border: 1px solid var(--red);
    color: var(--red);
    padding: 0.3rem 0.6rem;
    border-radius: 6px;
    cursor: pointer;
    font-size: 0.7rem;
}

.btn-del-sub:hover {
    background: var(--red);
    color: white;
}

/* Retroalimentación */
.retro-section {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border);
}

.retro-label {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text-muted);
    margin-bottom: 0.5rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Escala Preview */
.escala-preview {
    margin-top: 8px;
    padding: 12px;
    background: var(--surface2);
    border-radius: 12px;
}

.escala-dots {
    display: flex;
    gap: 12px;
    margin-top: 8px;
    flex-wrap: wrap;
}

.escala-dot {
    width: 36px;
    height: 36px;
    background: var(--bg-card);
    border: 2px solid var(--border);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: var(--text-primary);
}

/* Completar hint */
.completar-hint {
    font-size: 0.7rem;
    color: var(--text-muted);
    margin-top: 4px;
}

.completar-hint code {
    background: var(--bio-green-dim);
    padding: 2px 6px;
    border-radius: 4px;
    color: var(--bio-green);
}

/* Imagen upload */
.img-upload-zone {
    border: 2px dashed var(--border);
    border-radius: 14px;
    padding: 1.2rem;
    text-align: center;
    cursor: pointer;
    transition: all .25s ease;
    background: var(--surface2);
    position: relative;
}
.img-upload-zone:hover,
.img-upload-zone.drag-over {
    border-color: var(--bio-green);
    background: var(--bio-green-dim);
}
.img-upload-zone .upload-icon {
    font-size: 1.8rem;
    color: var(--text-muted);
    margin-bottom: .4rem;
    display: block;
    transition: color .2s;
}
.img-upload-zone:hover .upload-icon { color: var(--bio-green); }
.img-upload-zone .upload-label {
    font-size: .8rem;
    color: var(--text-muted);
    font-weight: 600;
}
.img-upload-zone .upload-hint {
    font-size: .7rem;
    color: var(--text-muted);
    margin-top: 2px;
}

.img-preview-wrap {
    position: relative;
    display: inline-block;
    margin-top: .6rem;
}
.img-preview {
    max-width: 100%;
    max-height: 220px;
    border-radius: 12px;
    object-fit: contain;
    border: 2px solid var(--bio-green);
    display: block;
}
.img-remove-btn {
    position: absolute;
    top: -10px;
    right: -10px;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--red);
    border: none;
    color: white;
    font-size: .75rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,.3);
    transition: transform .15s;
}
.img-remove-btn:hover { transform: scale(1.1); }

.img-uploading {
    font-size: .78rem;
    color: var(--bio-green);
    display: none;
    align-items: center;
    gap: 6px;
    margin-top: .4rem;
}
.img-uploading.show { display: flex; justify-content: center; }
@keyframes spin { to { transform: rotate(360deg); } }
.spin-icon { animation: spin .8s linear infinite; }

/* Animations */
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

.question-card {
    animation: fadeIn 0.4s ease;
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
</style>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>

<main class="main">
    <?php include('../includes/topbar.php'); ?>

    <form method="POST" id="formCuestionario">
        <div class="form-panel">
            <div class="form-panel-title"><i class="fa-solid fa-dna"></i> Información General</div>
            <div class="row-gap">
                <div>
                    <label class="field-label">Título</label>
                    <input type="text" name="titulo" class="field-input" placeholder="Ej: Biología Celular - Unidad 1" required>
                </div>
                <div>
                    <label class="field-label">Descripción</label>
                    <input type="text" name="descripcion" class="field-input" placeholder="Breve descripción del cuestionario">
                </div>
            </div>
            <div style="margin-top:1rem">
                <label class="field-label">Instrucciones para el estudiante</label>
                <textarea name="instrucciones" class="field-input" rows="2" placeholder="Instrucciones que verá el estudiante antes de comenzar (opcional)"></textarea>
            </div>
        </div>
        
        <div class="form-panel">
            <div class="form-panel-title"><i class="fa-solid fa-leaf"></i> Configuración</div>
            <div class="row-gap">
                <div>
                    <label class="field-label">Grupo <span style="color:var(--red)">*</span></label>
                    <select name="grupo_id" class="field-input" required>
                        <option value="">— Selecciona un grupo —</option>
                        <?php while($g=$grupos_list->fetch_assoc()): ?>
                        <option value="<?=$g['id']?>"><?=htmlspecialchars($g['nombre'])?></option>
                        <?php endwhile; ?>
                    </select>
                    <div style="font-size:.7rem;color:var(--text-muted);margin-top:3px">🌱 Solo los estudiantes de este grupo verán el cuestionario.</div>
                </div>
                <div>
                    <label class="field-label">⏱️ Tiempo límite (minutos, 0 = sin límite)</label>
                    <input type="number" name="tiempo_limite" class="field-input" value="0" min="0">
                </div>
                <div>
                    <label class="field-label">🔄 Intentos máximos</label>
                    <input type="number" name="intentos_max" class="field-input" value="1" min="1">
                </div>
                <div>
                    <label class="field-label">⭐ Nota mínima para aprobar</label>
                    <input type="text" class="field-input" value="3.5 (fijo)" disabled>
                </div>
            </div>
        </div>

        <div id="preguntas"></div>

        <div style="display:flex;gap:12px;margin-top:.5rem;flex-wrap:wrap">
            <button type="button" class="btn-add" onclick="agregarPregunta()">
                <i class="fa-solid fa-plus"></i> Agregar Pregunta
            </button>
            <button type="submit" class="btn-save">
                <i class="fa-solid fa-floppy-disk"></i> Guardar Cuestionario
            </button>
        </div>
    </form>
</main>

<script>
let contador = 0;

const TIPOS = [
    { id:'multiple',       icon:'fa-circle-dot',        label:'Opción\nMúltiple' },
    { id:'multiple_var',   icon:'fa-square-check',      label:'Varias\nRespuestas' },
    { id:'vf',             icon:'fa-circle-half-stroke',label:'Verdadero\n/ Falso' },
    { id:'corta',          icon:'fa-pen-line',          label:'Respuesta\nCorta' },
    { id:'emparejamiento', icon:'fa-arrows-left-right', label:'Empare-\njamiento' },
    { id:'completar',      icon:'fa-fill-drip',         label:'Completar\nFrase' },
    { id:'ordenamiento',   icon:'fa-list-ol',           label:'Ordena-\nmiento' },
    { id:'escala',         icon:'fa-sliders',           label:'Escala de\nValoración' },
    { id:'abierta',        icon:'fa-comment-dots',      label:'Pregunta\nAbierta' },
];

function tipoHTML(c, tipoActivo){
    return TIPOS.map(t => `
        <div class="tipo-btn ${t.id===tipoActivo?'active':''}" onclick="setTipo(${c},'${t.id}',this)" title="${t.label.replace('\n',' ')}">
            <i class="fa-solid ${t.icon}"></i>
            <span>${t.label.replace('\n','<br>')}</span>
        </div>`).join('');
}

function setTipo(c, tipo, btn){
    btn.closest('.tipo-grid').querySelectorAll('.tipo-btn').forEach(b=>b.classList.remove('active'));
    btn.classList.add('active');
    const card = document.getElementById('pregunta-'+c);
    card.querySelectorAll('.tipo-fields').forEach(f=>f.classList.remove('active'));
    card.querySelector('.tipo-fields[data-tipo="'+tipo+'"]').classList.add('active');
    card.querySelector('input[name="tipo['+c+']"]').value = tipo;
}

function fieldsMultiple(c){ return `
    <div class="tipo-fields active" data-tipo="multiple">
        <div class="options-row">
            ${[1,2,3,4].map(i=>`
            <div>
                <label class="field-label">Opción ${i}</label>
                <div class="input-with-prefix">
                    <div class="input-prefix">${i}</div>
                    <input type="text" name="opcion${i}[${c}]" class="field-input" placeholder="Opción ${i}">
                </div>
            </div>`).join('')}
        </div>
        <div>
            <label class="field-label">Opción correcta</label>
            <select name="correcta[${c}]" class="field-input" style="max-width:200px">
                <option value="1">Opción 1</option>
                <option value="2">Opción 2</option>
                <option value="3">Opción 3</option>
                <option value="4">Opción 4</option>
            </select>
        </div>
    </div>`; }

function fieldsMultipleVar(c){ return `
    <div class="tipo-fields" data-tipo="multiple_var">
        <label class="field-label">Opciones <span style="font-weight:400;opacity:.6">(marca las correctas)</span></label>
        <div class="mv-opciones-list" id="mv-list-${c}">
            ${[0,1,2,3].map(i=>`
            <div class="mv-opcion-row">
                <input type="checkbox" name="mv_correctas[${c}][]" value="${i}">
                <input type="text" name="mv_opciones[${c}][]" class="field-input" placeholder="Opción ${i+1}">
                <button type="button" class="btn-del-sub" onclick="delSubRow(this)">✕</button>
            </div>`).join('')}
        </div>
        <button type="button" class="btn-add-sub" onclick="addMvOpcion(${c})"><i class="fa-solid fa-plus fa-xs"></i> Añadir opción</button>
        <p style="font-size:.72rem;color:var(--text-muted);margin-top:6px">✅ Marca todas las opciones que sean correctas.</p>
    </div>`; }

function fieldsVF(c){ return `
    <div class="tipo-fields" data-tipo="vf">
        <label class="field-label">Respuesta correcta</label>
        <div class="vf-options">
            <div class="vf-card selected-v" id="vf-v-${c}" onclick="selectVF(${c},'V')">
                <i class="fa-solid fa-circle-check"></i>
                <div style="font-weight:700">Verdadero</div>
            </div>
            <div class="vf-card" id="vf-f-${c}" onclick="selectVF(${c},'F')">
                <i class="fa-solid fa-circle-xmark"></i>
                <div style="font-weight:700">Falso</div>
            </div>
        </div>
        <input type="hidden" name="vf_correcta[${c}]" id="vf-val-${c}" value="V">
    </div>`; }

function fieldsCorta(c){ return `
    <div class="tipo-fields" data-tipo="corta">
        <label class="field-label">Respuesta correcta esperada</label>
        <input type="text" name="corta_respuesta[${c}]" class="field-input" placeholder="Ej: mitocondria">
        <p style="font-size:.72rem;color:var(--text-muted);margin-top:5px">📝 La comparación será sin distinción de mayúsculas/minúsculas.</p>
    </div>`; }

function fieldsAbierta(c){ return `
    <div class="tipo-fields" data-tipo="abierta">
        <div style="padding:.9rem;background:var(--surface2);border-radius:8px;border:1px solid var(--border-dim);font-size:.85rem;color:var(--text-muted)">
            <i class="fa-solid fa-info-circle" style="color:var(--bio-green)"></i>
            El estudiante escribirá una respuesta libre. No tiene corrección automática.
        </div>
    </div>`; }

function fieldsEmparejamiento(c){ return `
    <div class="tipo-fields" data-tipo="emparejamiento">
        <div style="display:grid;grid-template-columns:1fr 32px 1fr 36px;gap:8px;align-items:center;margin-bottom:6px">
            <label class="field-label" style="margin:0">Columna A</label>
            <div></div>
            <label class="field-label" style="margin:0">Columna B (par correcto)</label>
            <div></div>
        </div>
        <div id="emp-list-${c}">
            ${[0,1,2,3].map(i=>`
            <div class="emp-row" style="display:grid;grid-template-columns:1fr 32px 1fr 36px;gap:8px;align-items:center;margin-bottom:7px">
                <input type="text" name="emp_izq[${c}][]" class="field-input" placeholder="Ítem ${i+1}">
                <div class="emp-arrow"><i class="fa-solid fa-arrows-left-right fa-xs"></i></div>
                <input type="text" name="emp_der[${c}][]" class="field-input" placeholder="Par ${i+1}">
                <button type="button" class="btn-del-sub" onclick="delSubRow(this)">✕</button>
            </div>`).join('')}
        </div>
        <button type="button" class="btn-add-sub" onclick="addEmpRow(${c})"><i class="fa-solid fa-plus fa-xs"></i> Añadir par</button>
    </div>`; }

function fieldsCompletar(c){ return `
    <div class="tipo-fields" data-tipo="completar">
        <label class="field-label">Frase con blancos</label>
        <textarea name="comp_frase[${c}]" class="field-input" placeholder="Ej: La ___ es la unidad básica de la ___" style="min-height:60px"></textarea>
        <p class="completar-hint">📝 Usa <code>___</code> (tres guiones bajos) para marcar cada blanco.</p>
        <label class="field-label" style="margin-top:.8rem">Palabras correctas (en orden, separadas por coma)</label>
        <input type="text" name="comp_blancos[${c}]" class="field-input" placeholder="Ej: célula, vida">
    </div>`; }

function fieldsOrdenamiento(c){ return `
    <div class="tipo-fields" data-tipo="ordenamiento">
        <label class="field-label">Ítems en el orden correcto</label>
        <div id="ord-list-${c}">
            ${[0,1,2,3].map(i=>`
            <div class="ord-item-row">
                <span class="ord-handle"><i class="fa-solid fa-grip-vertical fa-xs"></i></span>
                <div class="ord-badge">${i+1}</div>
                <input type="text" name="ord_items[${c}][]" class="field-input" placeholder="Ítem ${i+1}">
                <button type="button" class="btn-del-sub" onclick="delSubRow(this)">✕</button>
            </div>`).join('')}
        </div>
        <button type="button" class="btn-add-sub" onclick="addOrdItem(${c})"><i class="fa-solid fa-plus fa-xs"></i> Añadir ítem</button>
        <p style="font-size:.72rem;color:var(--text-muted);margin-top:6px">🔄 El estudiante deberá ordenar estos ítems exactamente así.</p>
    </div>`; }

function fieldsEscala(c){ return `
    <div class="tipo-fields" data-tipo="escala">
        <div style="display:grid;grid-template-columns:80px 80px 1fr 1fr;gap:10px;align-items:end;margin-bottom:10px">
            <div>
                <label class="field-label">Mínimo</label>
                <input type="number" name="esc_min[${c}]" class="field-input" value="1" min="1" max="3" oninput="updateEscala(${c})">
            </div>
            <div>
                <label class="field-label">Máximo</label>
                <input type="number" name="esc_max[${c}]" class="field-input" value="5" min="3" max="10" oninput="updateEscala(${c})">
            </div>
            <div>
                <label class="field-label">Etiqueta mínimo</label>
                <input type="text" name="esc_emin[${c}]" class="field-input" placeholder="Ej: Muy en desacuerdo">
            </div>
            <div>
                <label class="field-label">Etiqueta máximo</label>
                <input type="text" name="esc_emax[${c}]" class="field-input" placeholder="Ej: Muy de acuerdo">
            </div>
        </div>
        <div class="escala-preview">
            <span style="font-size:.72rem;color:var(--text-muted)">Vista previa:</span>
            <div class="escala-dots" id="esc-dots-${c}"></div>
        </div>
        <p style="font-size:.72rem;color:var(--text-muted);margin-top:8px">📊 Sin corrección automática — se registra el valor elegido.</p>
    </div>`; }

function agregarPregunta(){
    contador++;
    const c = contador;
    const html = `
    <div class="question-card" id="pregunta-${c}">
        <div class="q-header">
            <div class="q-label">
                <div class="q-num">${c}</div>
                <div class="q-title-text">Pregunta ${c}</div>
            </div>
            <button type="button" class="btn-remove" onclick="eliminarPregunta(${c})">✕ Eliminar</button>
        </div>

        <label class="field-label" style="margin-bottom:.5rem">Tipo de pregunta</label>
        <div class="tipo-grid">${tipoHTML(c,'multiple')}</div>
        <input type="hidden" name="tipo[${c}]" value="multiple">

        <div style="margin-bottom:1.2rem">
            <label class="field-label">Enunciado</label>
            <input type="text" name="pregunta[${c}]" class="field-input" placeholder="Escribe la pregunta aquí…" required>
        </div>

        ${fieldsMultiple(c)}
        ${fieldsMultipleVar(c)}
        ${fieldsVF(c)}
        ${fieldsCorta(c)}
        ${fieldsEmparejamiento(c)}
        ${fieldsCompletar(c)}
        ${fieldsOrdenamiento(c)}
        ${fieldsEscala(c)}
        ${fieldsAbierta(c)}

        <div class="retro-section" style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border)">
            <div class="retro-label" style="margin-bottom:.7rem">
                <i class="fa-regular fa-image" style="color:var(--bio-green)"></i> Imagen de la pregunta <span style="font-weight:400;opacity:.6">(opcional)</span>
            </div>
            <input type="hidden" name="imagen[${c}]" id="img-val-${c}" value="">
            <div class="img-upload-zone" id="img-zone-${c}"
                 onclick="document.getElementById('img-file-${c}').click()"
                 ondragover="imgDragOver(event,${c})"
                 ondragleave="imgDragLeave(${c})"
                 ondrop="imgDrop(event,${c})">
                <i class="fa-solid fa-image upload-icon"></i>
                <div class="upload-label">Haz clic o arrastra una imagen aquí</div>
                <div class="upload-hint">JPG, PNG, GIF, WEBP · máx 4 MB</div>
            </div>
            <input type="file" id="img-file-${c}" accept="image/*" style="display:none"
                   onchange="imgSelected(this,${c})">
            <div class="img-uploading" id="img-loading-${c}">
                <i class="fa-solid fa-circle-notch spin-icon"></i> Subiendo imagen…
            </div>
            <div id="img-preview-${c}" style="display:none;text-align:center;margin-top:.5rem">
                <div class="img-preview-wrap">
                    <img class="img-preview" id="img-thumb-${c}" src="" alt="Vista previa">
                    <button type="button" class="img-remove-btn" onclick="imgRemove(${c})" title="Eliminar imagen">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="retro-section">
            <div class="retro-label"><i class="fa-solid fa-lightbulb"></i> Retroalimentación</div>
            <textarea name="explicacion[${c}]" class="field-input" placeholder="¿Por qué es correcta la respuesta? (Opcional)"></textarea>
        </div>
    </div>`;
    document.getElementById("preguntas").insertAdjacentHTML("beforeend", html);
    updateEscala(c);
}

function eliminarPregunta(n){
    const el = document.getElementById("pregunta-"+n);
    if(el) el.remove();
}

function selectVF(c, val){
    document.getElementById('vf-v-'+c).classList.remove('selected-v');
    document.getElementById('vf-f-'+c).classList.remove('selected-f');
    if(val==='V') document.getElementById('vf-v-'+c).classList.add('selected-v');
    else          document.getElementById('vf-f-'+c).classList.add('selected-f');
    document.getElementById('vf-val-'+c).value = val;
}

function addMvOpcion(c){
    const list = document.getElementById('mv-list-'+c);
    const idx  = list.querySelectorAll('.mv-opcion-row').length;
    const row  = document.createElement('div');
    row.className = 'mv-opcion-row';
    row.innerHTML = `
        <input type="checkbox" name="mv_correctas[${c}][]" value="${idx}">
        <input type="text" name="mv_opciones[${c}][]" class="field-input" placeholder="Opción ${idx+1}">
        <button type="button" class="btn-del-sub" onclick="delSubRow(this)">✕</button>`;
    list.appendChild(row);
}

function addEmpRow(c){
    const list = document.getElementById('emp-list-'+c);
    const row  = document.createElement('div');
    row.style.cssText = 'display:grid;grid-template-columns:1fr 32px 1fr 36px;gap:8px;align-items:center;margin-bottom:7px';
    row.innerHTML = `
        <input type="text" name="emp_izq[${c}][]" class="field-input" placeholder="Ítem">
        <div class="emp-arrow"><i class="fa-solid fa-arrows-left-right fa-xs"></i></div>
        <input type="text" name="emp_der[${c}][]" class="field-input" placeholder="Par correcto">
        <button type="button" class="btn-del-sub" onclick="delSubRow(this)">✕</button>`;
    list.appendChild(row);
}

function addOrdItem(c){
    const list = document.getElementById('ord-list-'+c);
    const n    = list.querySelectorAll('.ord-item-row').length + 1;
    const row  = document.createElement('div');
    row.className = 'ord-item-row';
    row.innerHTML = `
        <span class="ord-handle"><i class="fa-solid fa-grip-vertical fa-xs"></i></span>
        <div class="ord-badge">${n}</div>
        <input type="text" name="ord_items[${c}][]" class="field-input" placeholder="Ítem ${n}">
        <button type="button" class="btn-del-sub" onclick="delSubRow(this)">✕</button>`;
    list.appendChild(row);
}

function updateEscala(c){
    const card = document.getElementById('pregunta-'+c);
    if(!card) return;
    const minEl = card.querySelector('[name="esc_min['+c+']"]');
    const maxEl = card.querySelector('[name="esc_max['+c+']"]');
    if(!minEl||!maxEl) return;
    const min = parseInt(minEl.value)||1;
    const max = parseInt(maxEl.value)||5;
    const dots = document.getElementById('esc-dots-'+c);
    if(!dots) return;
    let html='';
    for(let i=min;i<=max;i++){
        html+=`<div class="escala-dot">${i}</div>`;
    }
    dots.innerHTML=html;
}

function delSubRow(btn){
    const row = btn.closest('.mv-opcion-row') || btn.closest('.ord-item-row') || btn.parentElement;
    if(row) row.remove();
}

// Subida de imagen
function imgSelected(input, c){
    const file = input.files[0];
    if(!file) return;
    imgUpload(file, c);
}

function imgDragOver(e, c){
    e.preventDefault();
    document.getElementById('img-zone-'+c).classList.add('drag-over');
}
function imgDragLeave(c){
    document.getElementById('img-zone-'+c).classList.remove('drag-over');
}
function imgDrop(e, c){
    e.preventDefault();
    imgDragLeave(c);
    const file = e.dataTransfer.files[0];
    if(file && file.type.startsWith('image/')) imgUpload(file, c);
}

function imgUpload(file, c){
    if(file.size > 4 * 1024 * 1024){
        alert('La imagen no debe superar los 4 MB.');
        return;
    }
    const reader = new FileReader();
    reader.onload = function(ev){
        document.getElementById('img-thumb-'+c).src = ev.target.result;
        document.getElementById('img-zone-'+c).style.display  = 'none';
        document.getElementById('img-preview-'+c).style.display = 'block';
    };
    reader.readAsDataURL(file);

    document.getElementById('img-loading-'+c).classList.add('show');
    const fd = new FormData();
    fd.append('imagen', file);

    fetch('../ajax/subir_imagen_pregunta.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(res => {
            document.getElementById('img-loading-'+c).classList.remove('show');
            if(res.ok){
                document.getElementById('img-val-'+c).value = res.nombre;
            } else {
                alert('Error al subir la imagen: ' + (res.err || 'desconocido'));
                imgRemove(c);
            }
        })
        .catch(() => {
            document.getElementById('img-loading-'+c).classList.remove('show');
            alert('Error de conexión al subir la imagen.');
            imgRemove(c);
        });
}

function imgRemove(c){
    document.getElementById('img-val-'+c).value   = '';
    document.getElementById('img-thumb-'+c).src   = '';
    document.getElementById('img-preview-'+c).style.display = 'none';
    document.getElementById('img-zone-'+c).style.display    = '';
    document.getElementById('img-file-'+c).value  = '';
}

agregarPregunta();

// ========== SCRIPT PARA CAMBIO DE TEMA (CORREGIDO) ==========
document.addEventListener('DOMContentLoaded', function() {
    // Buscar el botón de cambio de tema en el topbar
    // El botón tiene la clase 'theme-toggle' dentro del topbar
    const toggleBtn = document.querySelector('.theme-toggle') || document.querySelector('#themeToggle') || document.querySelector('[data-theme-toggle]');
    
    if(toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-tema');
            // Alternar entre 'light' y 'dark'
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            console.log('Cambiando tema de', currentTheme, 'a', newTheme);
            
            // Cambiar el atributo data-tema
            html.setAttribute('data-tema', newTheme);
            
            // Guardar en localStorage para persistencia
            localStorage.setItem('theme', newTheme);
            
            // Enviar al servidor para guardar en sesión
            fetch('../ajax/cambiar_tema.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'tema=' + newTheme
            }).catch(err => console.log('Error guardando tema:', err));
        });
    } else {
        console.log('Botón de tema no encontrado, esperando...');
        // Si no encuentra el botón, usar MutationObserver para detectarlo
        const observer = new MutationObserver(function(mutations) {
            const btn = document.querySelector('.theme-toggle') || document.querySelector('#themeToggle');
            if(btn) {
                console.log('Botón de tema encontrado por observer');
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
                observer.disconnect();
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }
    
    // Recuperar tema guardado en localStorage si existe
    const savedTheme = localStorage.getItem('theme');
    if(savedTheme && savedTheme !== document.documentElement.getAttribute('data-tema')) {
        console.log('Restaurando tema guardado:', savedTheme);
        document.documentElement.setAttribute('data-tema', savedTheme);
    }
});
</script>
</body>
</html>