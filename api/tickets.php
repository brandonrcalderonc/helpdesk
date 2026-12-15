<?php
require '../config/app.php';
use MongoDB\BSON\UTCDateTime;
$m = $_SERVER['REQUEST_METHOD'];
$u = usuario();
$col = db()->tickets;
$tec = $u['rol']==='tecnico';
$propio = $tec ? [] : ['creado_por'=>$u['email']];
if ($m==='GET') {
  $l = [];
  foreach ($col->find($propio, ['sort'=>['creado_en'=>-1]]) as $t) $l[] = ver($t);
  json($l);
}
if ($m==='POST') {
  $d = body();
  $a = db()->activos->findOne(['codigo'=>campo($d,'codigo')]) ?? fail('Activo no encontrado', 404);
  $p = campo($d,'prioridad');
  if (!isset(SLA[$p])) fail('Prioridad no válida');
  $now = ahora();
  $r = $col->insertOne([
    'titulo'=>campo($d,'titulo'), 'descripcion'=>campo($d,'descripcion'), 'prioridad'=>$p, 'estado'=>'Abierto',
    'activo'=>['codigo'=>$a['codigo'],'tipo'=>$a['tipo'],'marca'=>$a['marca'],'ubicacion'=>$a['ubicacion']],
    'creado_por'=>$u['email'], 'tecnico'=>null, 'creado_en'=>$now,
    'limite_sla'=>new UTCDateTime((int)(string)$now + SLA[$p]*3600000), 'resuelto_en'=>null,
    'comentarios'=>[], 'historial'=>[['estado'=>'Abierto','por'=>$u['nombre'],'fecha'=>$now]]
  ]);
  json(['_id'=>(string)$r->getInsertedId()], 201);
}
$id = oid(is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
$t = $col->findOne(['_id'=>$id] + $propio) ?? fail('Ticket no encontrado', 404);
if ($m==='PATCH') {
  if ($t['estado']==='Cerrado') fail('El ticket está cerrado', 409);
  $d = body(); $set = []; $push = [];
  if (!empty($d['comentario'])) $push['comentarios'] = ['autor'=>$u['nombre'],'texto'=>campo($d,'comentario'),'fecha'=>ahora()];
  if (!empty($d['tecnico'])) {
    if (!$tec) fail('No autorizado', 403);
    $set['tecnico'] = campo($d,'tecnico');
  }
  if (!empty($d['estado']) && $d['estado']!==$t['estado']) {
    if (!$tec) fail('No autorizado', 403);
    if (!in_array($d['estado'], ESTADOS, true)) fail('Estado no válido');
    $set['estado'] = $d['estado'];
    $fin = in_array($d['estado'], ['Resuelto','Cerrado']);
    $set['resuelto_en'] = $fin ? ($t['resuelto_en'] ?? ahora()) : null;
    if (!$t['tecnico'] && empty($set['tecnico'])) $set['tecnico'] = $u['nombre'];
    $push['historial'] = ['estado'=>$d['estado'],'por'=>$u['nombre'],'fecha'=>ahora()];
  }
  if (!$set && !$push) fail('No hay cambios');
  $col->updateOne(['_id'=>$id], array_filter(['$set'=>$set, '$push'=>$push]));
  json(['ok'=>true]);
}
if ($m==='DELETE') {
  if (!$tec) fail('No autorizado', 403);
  $col->deleteOne(['_id'=>$id]);
  json(['ok'=>true]);
}
fail('Método no permitido', 405);
