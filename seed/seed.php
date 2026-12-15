<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../config/app.php';
use MongoDB\BSON\UTCDateTime;
foreach (['usuarios','activos','tickets'] as $c) db()->$c->drop();
foreach ([['admin@espeu.local','Ana Admin','tecnico'],['tecnico@espeu.local','Luis Técnico','tecnico'],['usuario@espeu.local','María Usuario','usuario']] as [$e,$n,$r])
  db()->usuarios->insertOne(['email'=>$e,'nombre'=>$n,'rol'=>$r,'password'=>password_hash('Espeu2026*', PASSWORD_DEFAULT)]);
$tipos = ['Laptop','Proyector','Impresora','Switch','Laptop'];
$marcas = ['Lenovo','Epson','HP','Cisco','Dell'];
$act = [];
for ($i=0;$i<10;$i++) {
  $a = ['codigo'=>sprintf('ACT-LAB01-%03d',$i+1),'tipo'=>$tipos[$i%5],'marca'=>$marcas[$i%5],'ubicacion'=>'Laboratorio '.($i%3+1)];
  db()->activos->insertOne($a); unset($a['_id']); $act[] = $a;
}
$fallas = ['No enciende','Sin conexión de red','Pantalla sin imagen','Atasco de papel','Equipo muy lento'];
$prios = array_keys(SLA);
$now = time();
$d = fn($s)=>new UTCDateTime($s*1000);
for ($i=0;$i<15;$i++) {
  $p = $prios[$i%4]; $est = ESTADOS[$i%4]; $fin = $i%4>1;
  $c = $now - ($fin ? ($i+1)*5*86400 : ($i%6)*3600);
  $tec = $est==='Abierto' ? null : ($i%3 ? 'Luis Técnico' : 'Ana Admin');
  $res = $fin ? $d($c + (int)(SLA[$p]*3600*($i%5==2 ? 1.5 : 0.6))) : null;
  db()->tickets->insertOne(['titulo'=>$fallas[$i%5],'descripcion'=>'Reporte de prueba: '.$fallas[$i%5],'prioridad'=>$p,'estado'=>$est,
    'activo'=>$act[$i%10],'creado_por'=>'usuario@espeu.local','tecnico'=>$tec,'creado_en'=>$d($c),'limite_sla'=>$d($c+SLA[$p]*3600),'resuelto_en'=>$res,
    'comentarios'=>$tec ? [['autor'=>$tec,'texto'=>'Se revisa el equipo','fecha'=>$d($c+600)]] : [],
    'historial'=>[['estado'=>$est,'por'=>$tec ?? 'María Usuario','fecha'=>$res ?? $d($c)]]]);
}
echo "Datos cargados: 3 usuarios, 10 activos, 15 tickets\n";
