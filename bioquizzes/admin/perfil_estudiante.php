<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$u=$conn->query("SELECT * FROM usuarios WHERE id=".(int)$_SESSION['usuario']['id'])->fetch_assoc();
$uid=$u['id']; $tema=$u['tema']??'dark';
$eid=(int)($_GET['id']??0);
$est=$conn->query("SELECT u.*,g.nombre gnom FROM usuarios u LEFT JOIN grupos g ON g.id=u.grupo_id WHERE u.id=$eid AND u.rol='estudiante'")->fetch_assoc();
if(!$est){header('Location: ver_estudiantes.php');exit();}
$intentos=$conn->query("SELECT i.*,c.titulo,c.nota_minima FROM intentos i JOIN cuestionarios c ON c.id=i.cuestionario_id WHERE i.estudiante_id=$eid AND i.es_practica=0 ORDER BY i.fecha_entrega DESC");
$stats=$conn->query("SELECT COUNT(*) tot,ROUND(AVG(nota),2) prom,MAX(nota) max,SUM(nota>=c.nota_minima) aprobados FROM intentos i JOIN cuestionarios c ON c.id=i.cuestionario_id WHERE i.estudiante_id=$eid AND i.es_practica=0")->fetch_assoc();
$page_active='estudiantes'; $page_title='Perfil de <span>Estudiante</span>'; $page_subtitle='Admin &rsaquo; Estudiantes &rsaquo; Perfil';
?><!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Perfil Estudiante | BIOQUIZZES</title>
<?php include('../includes/head_admin.php'); ?>
</head><body>
<?php include('../includes/sidebar_admin.php'); ?>

<main class="main">
<?php include('../includes/topbar.php'); ?>
<div style="margin-bottom:1.5rem"><a href="ver_estudiantes.php" class="btn-secondary"><i class="fa-solid fa-arrow-left fa-xs"></i> Volver</a></div>
<div style="display:grid;grid-template-columns:280px 1fr;gap:1.5rem">
  <div>
    <div class="panel" style="text-align:center;padding:2rem;margin-bottom:1rem">
      <div style="width:70px;height:70px;border-radius:50%;background:var(--green-dim);border:2px solid var(--green);display:flex;align-items:center;justify-content:center;font-family:'Rajdhani',sans-serif;font-size:2rem;font-weight:700;color:var(--green);margin:0 auto 1rem">
        <?php if(!empty($est['avatar'])):?><img src="/bioquizzes/uploads/avatares/<?=htmlspecialchars($est['avatar'])?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else: echo strtoupper(mb_substr($est['nombre'],0,1)); endif;?>
      </div>
      <div style="font-family:'Rajdhani',sans-serif;font-size:1.3rem;font-weight:700;color:var(--text)"><?=htmlspecialchars($est['nombre'])?></div>
      <div style="color:var(--text-muted);font-size:.82rem;margin-bottom:.8rem"><?=htmlspecialchars($est['email'])?></div>
      <?php if($est['gnom']):?><span style="background:var(--green-dim);color:var(--green);padding:3px 12px;border-radius:20px;font-size:.75rem;font-weight:700"><?=htmlspecialchars($est['gnom'])?></span><?php endif;?>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.8rem">
      <div class="stat-card" style="text-align:center;padding:1rem"><div class="stat-label">Entregas</div><div class="stat-value"><?=$stats['tot']?></div></div>
      <div class="stat-card" style="text-align:center;padding:1rem"><div class="stat-label">Promedio</div><div class="stat-value"><?=number_format($stats['prom']??0,2)?></div></div>
      <div class="stat-card" style="text-align:center;padding:1rem"><div class="stat-label">Mejor</div><div class="stat-value"><?=number_format($stats['max']??0,2)?></div></div>
      <div class="stat-card" style="text-align:center;padding:1rem"><div class="stat-label">Aprobados</div><div class="stat-value"><?=$stats['aprobados']?></div></div>
    </div>
  </div>
  <div class="panel">
    <div class="panel-header"><div class="panel-title"><span class="dot"></span>Historial de Intentos</div></div>
    <table class="data-table"><thead><tr><th>Cuestionario</th><th>Nota</th><th>Estado</th><th>Fecha</th><th></th></tr></thead><tbody>
    <?php while($i=$intentos->fetch_assoc()):$nc=nota_color($i['nota']);$ok=$i['nota']>=$i['nota_minima'];?>
    <tr>
      <td style="font-weight:600"><?=htmlspecialchars($i['titulo'])?></td>
      <td><span class="nota-badge <?=$nc['label']?>"><?=number_format($i['nota'],2)?></span></td>
      <td><span style="font-size:.75rem;font-weight:700;color:<?=$ok?'var(--green)':'var(--red)'?>"><?=$ok?'Aprobado':'Reprobado'?></span></td>
      <td style="color:var(--text-muted);font-size:.8rem"><?=date('d M Y',strtotime($i['fecha_entrega']))?></td>
      <td><a href="../estudiante/revisar_intento.php?id=<?=$i['id']?>&admin=1" class="btn-icon" title="Ver"><i class="fa-solid fa-eye fa-xs"></i></a></td>
    </tr>
    <?php endwhile;?>
    </tbody></table>
  </div>
</div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body></html>