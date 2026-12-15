<?php
require '../config/app.php';
if ($_SERVER['REQUEST_METHOD']!=='GET') fail('Método no permitido', 405);
usuario('tecnico');
function agg(array $p): array { return iterator_to_array(db()->tickets->aggregate($p), false); }
$now = ahora();
$cumple = ['$lte'=>[['$ifNull'=>['$resuelto_en',$now]], '$limite_sla']];
json([
  'estados'=>agg([['$group'=>['_id'=>'$estado','total'=>['$sum'=>1]]]]),
  'tecnicos'=>agg([['$match'=>['tecnico'=>['$ne'=>null]]], ['$group'=>['_id'=>'$tecnico','total'=>['$sum'=>1]]]]),
  'sla'=>agg([
    ['$match'=>['$or'=>[['resuelto_en'=>['$ne'=>null]], ['limite_sla'=>['$lt'=>$now]]]]],
    ['$group'=>['_id'=>['$dateToString'=>['format'=>'%Y-%m','date'=>'$creado_en','timezone'=>'America/Guayaquil']],
      'total'=>['$sum'=>1], 'cumplidos'=>['$sum'=>['$cond'=>[$cumple,1,0]]]]],
    ['$sort'=>['_id'=>1]]
  ])
]);
