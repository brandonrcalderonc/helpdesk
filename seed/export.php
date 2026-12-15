<?php
if (PHP_SAPI!=='cli') exit;
require __DIR__.'/../config/app.php';
foreach (['usuarios','activos','tickets'] as $c) {
  $docs = [];
  foreach (db()->$c->find([], ['typeMap'=>['root'=>'object','document'=>'object','array'=>'array']]) as $x)
    $docs[] = MongoDB\BSON\Document::fromPHP($x)->toRelaxedExtendedJSON();
  file_put_contents(__DIR__."/$c.json", "[\n".implode(",\n",$docs)."\n]\n");
  echo "Exportado $c.json\n";
}
