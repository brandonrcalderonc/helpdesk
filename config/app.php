<?php
require __DIR__.'/../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__))->load();
date_default_timezone_set('America/Guayaquil');
use MongoDB\BSON\UTCDateTime;
use MongoDB\BSON\ObjectId;

const SLA = ['Crítica'=>2, 'Alta'=>4, 'Media'=>12, 'Baja'=>24];
const ESTADOS = ['Abierto','En Proceso','Resuelto','Cerrado'];

function db() {
  static $db;
  return $db ??= (new MongoDB\Client($_ENV['MONGO_URI'], [], ['typeMap'=>['root'=>'array','document'=>'array','array'=>'array']]))->selectDatabase($_ENV['MONGO_DB']);
}
function json($data, int $code=200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}
function fail(string $msg, int $code=400) { json(['error'=>$msg], $code); }
set_exception_handler(function($e){ error_log($e); fail('Error del servidor', 500); });

function body(): array {
  if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) fail('Se requiere application/json', 400);
  $d = json_decode(file_get_contents('php://input'), true);
  if (!is_array($d)) fail('JSON no válido');
  return $d;
}
function campo(array $d, string $k): string {
  $v = $d[$k] ?? '';
  if (!is_string($v) || trim($v)==='') fail("Falta el campo $k");
  return trim($v);
}
function usuario(?string $rol=null): array {
  if (session_status()!==PHP_SESSION_ACTIVE) { session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']); session_start(); }
  $u = $_SESSION['u'] ?? null;
  if (!$u) fail('Inicie sesión', 401);
  if ($rol && $u['rol']!==$rol) fail('No autorizado', 403);
  return $u;
}
function oid(string $id): ObjectId {
  if (!preg_match('/^[a-f0-9]{24}$/i', $id)) fail('Identificador no válido');
  return new ObjectId($id);
}
function ahora(): UTCDateTime { return new UTCDateTime(); }
function fecha($d): ?string {
  return $d ? $d->toDateTime()->setTimezone(new DateTimeZone('America/Guayaquil'))->format('Y-m-d H:i') : null;
}
function semaforo(array $t): string {
  $limite = (int)(string)$t['limite_sla'];
  if (!empty($t['resuelto_en'])) return (int)(string)$t['resuelto_en'] <= $limite ? 'verde' : 'rojo';
  $resta = $limite - (int)(string)ahora();
  if ($resta < 0) return 'rojo';
  return $resta < SLA[$t['prioridad']]*3600000*0.25 ? 'amarillo' : 'verde';
}
function ver(array $t): array {
  $t['_id'] = (string)$t['_id'];
  $t['semaforo'] = semaforo($t);
  foreach (['creado_en','limite_sla','resuelto_en'] as $k) $t[$k] = fecha($t[$k] ?? null);
  foreach (['comentarios','historial'] as $k)
    foreach ($t[$k] as &$x) $x['fecha'] = fecha($x['fecha']);
  return $t;
}
function qr(string $codigo): string {
  return (new chillerlan\QRCode\QRCode)->render($_ENV['APP_URL'].'/index.html?codigo='.urlencode($codigo));
}
