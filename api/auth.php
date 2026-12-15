<?php
require '../config/app.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);
session_start();
switch ($_SERVER['REQUEST_METHOD']) {
  case 'GET':
    $u = usuario();
    $tec = [];
    if ($u['rol']==='tecnico') foreach (db()->usuarios->find(['rol'=>'tecnico']) as $t) $tec[] = $t['nombre'];
    json($u + ['tecnicos'=>$tec]);
  case 'POST':
    $d = body();
    $u = db()->usuarios->findOne(['email'=>campo($d,'email')]);
    if (!$u || !password_verify(campo($d,'password'), $u['password'])) fail('Correo o contraseña incorrectos', 401);
    session_regenerate_id(true);
    $_SESSION['u'] = ['email'=>$u['email'],'nombre'=>$u['nombre'],'rol'=>$u['rol']];
    json($_SESSION['u']);
  case 'DELETE':
    session_destroy();
    json(['ok'=>true]);
  default: fail('Método no permitido', 405);
}
