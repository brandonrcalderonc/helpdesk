<?php
require '../config/app.php';
$m = $_SERVER['REQUEST_METHOD'];
$u = usuario($m==='GET' ? null : 'tecnico');
$col = db()->activos;
$codigo = is_string($_GET['codigo'] ?? null) ? $_GET['codigo'] : '';
$datos = function(array $d) {
  $r = [];
  foreach (['codigo','tipo','marca','ubicacion'] as $k) $r[$k] = campo($d,$k);
  return $r;
};
if ($m==='GET') {
  if ($codigo!=='') {
    $a = $col->findOne(['codigo'=>$codigo]) ?? fail('Activo no encontrado', 404);
    unset($a['_id']);
    $filtro = ['activo.codigo'=>$codigo] + ($u['rol']==='tecnico' ? [] : ['creado_por'=>$u['email']]);
    $h = [];
    foreach (db()->tickets->find($filtro, ['sort'=>['creado_en'=>-1]]) as $t) $h[] = ver($t);
    json($a + ['qr'=>qr($codigo), 'historial'=>$h]);
  }
  $l = [];
  foreach ($col->find([], ['sort'=>['codigo'=>1], 'projection'=>['_id'=>0]]) as $a) $l[] = $a + ['qr'=>qr($a['codigo'])];
  json($l);
}
if ($m==='POST') {
  $a = $datos(body());
  if ($col->findOne(['codigo'=>$a['codigo']])) fail('El código ya existe', 409);
  $col->insertOne($a);
  unset($a['_id']);
  json($a, 201);
}
if ($m==='PUT') {
  $a = $datos(['codigo'=>$codigo] + body());
  if (!$col->updateOne(['codigo'=>$codigo], ['$set'=>$a])->getMatchedCount()) fail('Activo no encontrado', 404);
  json($a);
}
if ($m==='DELETE') {
  if (db()->tickets->countDocuments(['activo.codigo'=>$codigo])) fail('El activo tiene tickets y no se puede eliminar', 409);
  if (!$col->deleteOne(['codigo'=>$codigo])->getDeletedCount()) fail('Activo no encontrado', 404);
  json(['ok'=>true]);
}
fail('Método no permitido', 405);
