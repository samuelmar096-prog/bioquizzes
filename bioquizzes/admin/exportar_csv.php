<?php
session_start(); include('../config/database.php'); include('../includes/helpers.php');
if(!isset($_SESSION['usuario'])||$_SESSION['usuario']['rol']!=='admin'){header('Location: ../login.php');exit();}
$fq=$_GET['quiz']??''; $fe=$_GET['est']??'';
$where="WHERE i.es_practica=0";
if($fq) $where.=" AND i.cuestionario_id=".(int)$fq;
if($fe) $where.=" AND i.estudiante_id=".(int)$fe;
$res=$conn->query("SELECT u.nombre,u.email,c.titulo,i.nota,c.nota_minima,i.fecha_entrega FROM intentos i JOIN usuarios u ON u.id=i.estudiante_id JOIN cuestionarios c ON c.id=i.cuestionario_id $where ORDER BY i.fecha_entrega DESC");
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="resultados_'.date('Ymd').'.csv"');
$f=fopen('php://output','w');
fputcsv($f,['Estudiante','Email','Cuestionario','Nota','Nota Minima','Aprobado','Fecha']);
while($r=$res->fetch_assoc()) fputcsv($f,[$r['nombre'],$r['email'],$r['titulo'],number_format($r['nota'],2),number_format($r['nota_minima'],2),$r['nota']>=$r['nota_minima']?'SI':'NO',$r['fecha_entrega']]);
fclose($f);
log_actividad($conn,$_SESSION['usuario']['id'],'exportar_csv','Resultados exportados a CSV');
