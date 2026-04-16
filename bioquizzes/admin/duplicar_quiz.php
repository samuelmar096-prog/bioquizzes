<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$uid=(int)$_SESSION['usuario']['id'];
$qid=(int)($_GET['id']??0);
$q=$conn->query("SELECT * FROM cuestionarios WHERE id=$qid")->fetch_assoc();
if(!$q){header('Location: dashboard.php');exit();}
$titulo=$conn->real_escape_string($q['titulo'].' (Copia)');
$desc=$conn->real_escape_string($q['descripcion']??'');
$conn->query("INSERT INTO cuestionarios (titulo,descripcion,instrucciones,creado_por,tiempo_limite,intentos_max,nota_minima,modo_practica) SELECT '$titulo','$desc',instrucciones,$uid,tiempo_limite,intentos_max,nota_minima,modo_practica FROM cuestionarios WHERE id=$qid");
$new_id=$conn->insert_id;
$pregs=$conn->query("SELECT * FROM preguntas WHERE cuestionario_id=$qid");
while($p=$pregs->fetch_assoc()){
  $t=$conn->real_escape_string($p['tipo']); $pq=$conn->real_escape_string($p['pregunta']);
  $o1=$conn->real_escape_string($p['opcion1']??''); $o2=$conn->real_escape_string($p['opcion2']??'');
  $o3=$conn->real_escape_string($p['opcion3']??''); $o4=$conn->real_escape_string($p['opcion4']??'');
  $c=(int)$p['correcta']; $ex=$conn->real_escape_string($p['explicacion']??'');
  $cj=$p['config_json']?("'".$conn->real_escape_string($p['config_json'])."'"):'NULL';
  $conn->query("INSERT INTO preguntas (cuestionario_id,tipo,pregunta,opcion1,opcion2,opcion3,opcion4,correcta,explicacion,config_json) VALUES ($new_id,'$t','$pq','$o1','$o2','$o3','$o4',$c,'$ex',$cj)");
}
log_actividad($conn,$uid,'duplicar_quiz',"Quiz $qid duplicado como $new_id");
header("Location: editar_cuestionario.php?id=$new_id&msg=duplicado");
exit();