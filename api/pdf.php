<?php
require '../config/app.php';
$u = usuario();
$f = ['_id'=>oid((string)($_GET['id'] ?? ''))] + ($u['rol']==='tecnico' ? [] : ['creado_por'=>$u['email']]);
$t = db()->tickets->findOne($f) ?? fail('Ticket no encontrado', 404);
if (!in_array($t['estado'], ['Resuelto','Cerrado'])) fail('El acta se genera al resolver el ticket', 409);
$t = ver($t);
$e = fn($s)=>htmlspecialchars((string)$s);
$filas = function(array $l, array $k) use ($e) {
  $h = '';
  foreach ($l as $x) { $h .= '<tr>'; foreach ($k as $c) $h .= '<td>'.$e($x[$c]).'</td>'; $h .= '</tr>'; }
  return $h ?: '<tr><td colspan="3">Sin registros</td></tr>';
};
$a = $t['activo'];
$html = '<style>body{font-family:DejaVu Sans;font-size:11px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #555;padding:5px;text-align:left}h1{font-size:17px}</style>'
 .'<h1>Acta de cierre de ticket</h1><p>ESPEU, Soporte Técnico. Ticket '.$e($t['_id']).'</p>'
 .'<img src="'.qr($a['codigo']).'" width="110">'
 .'<p><b>Equipo:</b> '.$e("{$a['codigo']}, {$a['tipo']} {$a['marca']}, {$a['ubicacion']}").'<br><b>Incidencia:</b> '.$e($t['titulo']).'<br>'.$e($t['descripcion'])
 .'<br><b>Prioridad:</b> '.$e($t['prioridad']).' <b>Técnico:</b> '.$e($t['tecnico']).'<br><b>Creado:</b> '.$t['creado_en'].' <b>Límite:</b> '.$t['limite_sla'].' <b>Resuelto:</b> '.$t['resuelto_en']
 .'<br><b>SLA:</b> '.($t['semaforo']==='verde'?'Cumplido':'Incumplido').'</p>'
 .'<h3>Historial de estados</h3><table>'.$filas($t['historial'],['fecha','estado','por']).'</table>'
 .'<h3>Comentarios</h3><table>'.$filas($t['comentarios'],['fecha','autor','texto']).'</table>'
 .'<br><br><br><p>_______________________ &nbsp; &nbsp; _______________________<br>Firma del técnico &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; Conformidad del usuario</p>';
$pdf = new Dompdf\Dompdf();
$pdf->loadHtml($html);
$pdf->render();
$pdf->stream('acta-'.$t['_id'].'.pdf');
