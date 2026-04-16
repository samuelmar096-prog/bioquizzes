<?php
session_start(); include('config/database.php'); include('includes/helpers.php');
if(isset($_SESSION['usuario'])){header('Location: '.$_SESSION['usuario']['rol'].'/dashboard.php');exit();}
$err=''; $inv_code=$_GET['code']??'';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $nombre=trim($_POST['nombre']??''); $email=trim($_POST['email']??'');
  $pass=$_POST['password']??''; $code=trim(strtoupper($_POST['codigo']??''));
  if(!$nombre||!$email||!$pass||!$code) $err='Todos los campos son obligatorios, incluyendo el código de invitación.';
  elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)) $err='Email inválido.';
  elseif(strlen($pass)<6) $err='La contraseña debe tener al menos 6 caracteres.';
  else{
    $em=$conn->real_escape_string($email);
    if($conn->query("SELECT id FROM usuarios WHERE email='$em'")->num_rows>0) $err='El email ya está registrado.';
    else{
      $inv=$conn->query("SELECT * FROM invitaciones WHERE codigo='$code' AND activo=1")->fetch_assoc();
      if(!$inv) $err='Código de invitación inválido o inactivo.';
      elseif($inv['usos_max']>0&&$inv['usos_actuales']>=$inv['usos_max']) $err='El código ha alcanzado su límite de usos.';
      else{
        $grupo_id=$inv['grupo_id']?$inv['grupo_id']:'NULL';
        $hash=password_hash($pass,PASSWORD_DEFAULT);
        $nom=$conn->real_escape_string($nombre);
        $conn->query("INSERT INTO usuarios (nombre,email,password,rol,grupo_id,codigo_invitacion) VALUES ('$nom','$em','$hash','estudiante',$grupo_id,'$code')");
        $new_uid=$conn->insert_id;
        $conn->query("UPDATE invitaciones SET usos_actuales=usos_actuales+1 WHERE id={$inv['id']}");
        log_actividad($conn,$new_uid,'registro','Nuevo usuario registrado con código: '.$code);
        $_SESSION['usuario']=['id'=>$new_uid,'nombre'=>$nombre,'email'=>$email,'rol'=>'estudiante','tema'=>'dark','grupo_id'=>$inv['grupo_id']];
        header('Location: estudiante/dashboard.php'); exit();
      }
    }
  }
}
?><!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Registro | BIOQUIZZES</title>
<link rel="stylesheet" href="css/app.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:2rem}.login-card{background:var(--surface);border:1px solid var(--border-dim);border-radius:20px;padding:2.5rem;width:100%;max-width:420px;box-shadow:var(--shadow)}</style>
</head><body>
<div class="login-card">
  <div style="text-align:center;margin-bottom:2rem">
    <div style="font-family:'Rajdhani',sans-serif;font-size:2rem;font-weight:700;color:var(--text)">BIO<span style="color:var(--green)">QUIZZES</span></div>
    <div style="font-size:.78rem;color:var(--text-muted);margin-top:.3rem">Crear cuenta</div>
  </div>
  <?php if($err):?><div class="alert-flash alert-err" style="margin-bottom:1rem"><i class="fa-solid fa-xmark fa-xs"></i> <?=$err?></div><?php endif;?>
  <form method="POST">
    <div style="margin-bottom:.9rem"><label class="field-label">Nombre completo</label><input type="text" name="nombre" class="field-input" required placeholder="Tu nombre"></div>
    <div style="margin-bottom:.9rem"><label class="field-label">Correo electrónico</label><input type="email" name="email" class="field-input" required placeholder="correo@ejemplo.com"></div>
    <div style="margin-bottom:.9rem"><label class="field-label">Contraseña</label><input type="password" name="password" class="field-input" required minlength="6" placeholder="Mínimo 6 caracteres"></div>
    <div style="margin-bottom:1.2rem">
      <label class="field-label">Código de invitación <span style="color:var(--red);font-size:.8rem">* obligatorio</span></label>
      <input type="text" name="codigo" class="field-input" value="<?=htmlspecialchars($inv_code)?>" placeholder="Ej: AB12CD34" required style="text-transform:uppercase;letter-spacing:2px">
      <div style="font-size:.72rem;color:var(--text-muted);margin-top:4px"><i class="fa-solid fa-info-circle fa-xs"></i> Solicita tu código al docente para registrarte.</div>
    </div>
    <button type="submit" class="btn-primary" style="width:100%;padding:.85rem;justify-content:center;font-size:.95rem">Crear cuenta</button>
  </form>
  <div style="text-align:center;margin-top:1.2rem;font-size:.82rem;color:var(--text-muted)">¿Ya tienes cuenta? <a href="login.php" style="color:var(--green);font-weight:700;text-decoration:none">Inicia sesión</a></div>
</div>
</body></html>
