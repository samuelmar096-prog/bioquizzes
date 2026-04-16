<?php
session_start();
include('../config/database.php');
include('../includes/helpers.php');

if($_SESSION['usuario']['rol'] != "admin"){
    header("Location: ../login.php");
    exit();
}

$id = (int)$_GET['id'];
$cuestionario = $conn->query("SELECT * FROM cuestionarios WHERE id=$id")->fetch_assoc();
$grupos_edit = $conn->query("SELECT id,nombre FROM grupos ORDER BY nombre");
$preguntas    = $conn->query("SELECT * FROM preguntas WHERE cuestionario_id=$id");

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $titulo      = $conn->real_escape_string($_POST['titulo']);
    $descripcion = $conn->real_escape_string($_POST['descripcion']);
    $instrucciones = $conn->real_escape_string($_POST['instrucciones'] ?? '');
    $grupo_id      = (int)($_POST['grupo_id'] ?? 0);
    $tiempo_limite = (int)($_POST['tiempo_limite'] ?? 0);
    $intentos_max  = max(1,(int)($_POST['intentos_max'] ?? 1));
    $gid_val       = $grupo_id > 0 ? $grupo_id : 'NULL';
    $tl_val        = $tiempo_limite > 0 ? $tiempo_limite : 'NULL';
    $conn->query("UPDATE cuestionarios SET titulo='$titulo', descripcion='$descripcion', instrucciones='$instrucciones', grupo_id=$gid_val, tiempo_limite=$tl_val, intentos_max=$intentos_max, nota_minima=3.50 WHERE id=$id");

    foreach($_POST['pregunta'] as $pid => $texto){
        $op1         = $conn->real_escape_string($_POST['opcion1'][$pid]);
        $op2         = $conn->real_escape_string($_POST['opcion2'][$pid]);
        $op3         = $conn->real_escape_string($_POST['opcion3'][$pid]);
        $op4         = $conn->real_escape_string($_POST['opcion4'][$pid]);
        $correcta    = (int)$_POST['correcta'][$pid];
        $explicacion = $conn->real_escape_string($_POST['explicacion'][$pid] ?? '');
        $texto_esc   = $conn->real_escape_string($texto);

        $conn->query("UPDATE preguntas SET
            pregunta='$texto_esc', opcion1='$op1', opcion2='$op2',
            opcion3='$op3', opcion4='$op4', correcta=$correcta, explicacion='$explicacion'
            WHERE id=$pid");
    }

    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Editar Cuestionario | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
</head>
<body>
<?php include('../includes/sidebar_admin.php'); ?>
<main class="main">
<?php
$page_active='crear'; $page_title='Editar <span>Cuestionario</span>'; $page_subtitle='Admin &rsaquo; Editar';
?>
<?php include('../includes/topbar.php'); ?>

    <form method="POST">
        <div class="form-panel">
            <div class="form-panel-title"><i class="fa-solid fa-circle-info"></i> Información General</div>
            <div class="row-gap">
                <div>
                    <label class="field-label">Título</label>
                    <input type="text" name="titulo" class="field-input" value="<?= htmlspecialchars($cuestionario['titulo']) ?>" required>
                </div>
                <div>
                    <label class="field-label">Descripción</label>
                    <input type="text" name="descripcion" class="field-input" value="<?= htmlspecialchars($cuestionario['descripcion']) ?>">
                </div>
            </div>
        </div>

        <?php $n = 0; while($p = $preguntas->fetch_assoc()): $n++; ?>
        <div class="question-card">
            <div class="q-header">
                <div class="q-num"><?= $n ?></div>
                <div class="q-title-text">Pregunta <?= $n ?></div>
            </div>
            <div style="margin-bottom:1rem;">
                <label class="field-label">Enunciado</label>
                <input type="text" name="pregunta[<?= $p['id'] ?>]" class="field-input" value="<?= htmlspecialchars($p['pregunta']) ?>" required>
            </div>
            <div class="options-row">
                <?php for($i=1; $i<=4; $i++): ?>
                <div>
                    <label class="field-label">Opción <?= $i ?></label>
                    <div class="input-with-prefix">
                        <div class="input-prefix"><?= $i ?></div>
                        <input type="text" name="opcion<?= $i ?>[<?= $p['id'] ?>]" class="field-input" value="<?= htmlspecialchars($p['opcion'.$i]) ?>" required>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
            <div class="row-gap">
                <div>
                    <label class="field-label">Opción correcta</label>
                    <select name="correcta[<?= $p['id'] ?>]" class="field-input">
                        <?php for($i=1; $i<=4; $i++): ?>
                        <option value="<?= $i ?>" <?= $p['correcta']==$i ? 'selected' : '' ?>>Opción <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="field-label">💡 Retroalimentación</label>
                    <textarea name="explicacion[<?= $p['id'] ?>]" class="field-input"><?= htmlspecialchars($p['explicacion'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
        <?php endwhile; ?>

        <button type="submit" class="btn-save"><i class="fa-solid fa-floppy-disk"></i> Actualizar Cuestionario</button>
    </form>
</main>
</body>
</html>
