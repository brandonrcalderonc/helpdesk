const $ = s => document.querySelector(s);
const app = $('#app');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => `&#${c.charCodeAt(0)};`);
let yo, escaneado = new URLSearchParams(location.search).get('codigo');

async function api(url, method = 'GET', data) {
  const r = await fetch('api/' + url, { method, headers: data ? {'Content-Type': 'application/json'} : {}, body: data && JSON.stringify(data) });
  const j = await r.json();
  if (!r.ok) { if (r.status === 401) login(); throw new Error(j.error); }
  return j;
}
window.addEventListener('unhandledrejection', e => alert(e.reason.message));
const input = (n, l, t = 'text') => `<input class="form-control mb-2" name="${n}" type="${t}" placeholder="${l}" aria-label="${l}" required>`;
const select = (n, ops, sel) => `<select class="form-select mb-2" name="${n}">${ops.map(o => `<option ${o === sel ? 'selected' : ''}>${esc(o)}</option>`).join('')}</select>`;
const enviar = (f, fn) => f.onsubmit = async e => { e.preventDefault(); await fn(Object.fromEntries(new FormData(f))); };

function login() {
  $('#nav').innerHTML = '';
  app.innerHTML = `<form id="f" class="card card-body mx-auto" style="max-width:360px"><h2 class="h5">Iniciar sesión</h2>${input('email', 'Correo', 'email')}${input('password', 'Contraseña', 'password')}<button class="btn btn-success">Entrar</button></form>`;
  enviar($('#f'), async d => { await api('auth.php', 'POST', d); iniciar(); });
}
async function iniciar() {
  yo = await api('auth.php');
  const tec = yo.rol === 'tecnico';
  $('#nav').innerHTML = [['tickets', 'Tickets'], ...(tec ? [['activos', 'Activos'], ['dashboard', 'Dashboard']] : []), ['salir', 'Salir']]
    .map(([v, t]) => `<button class="btn btn-sm btn-outline-light me-1" data-v="${v}">${t}</button>`).join('');
  $('#nav').onclick = async e => {
    const v = e.target.dataset.v;
    if (v === 'salir') { await api('auth.php', 'DELETE'); login(); } else if (v) ({tickets, activos, dashboard})[v]();
  };
  if (escaneado) { const c = escaneado; escaneado = null; equipo(c); } else tickets();
}
const buscador = () => `<form id="b" class="input-group mb-3"><input id="cod" class="form-control" placeholder="Escanee o escriba el código del equipo" autofocus><button class="btn btn-dark">Buscar</button></form>`;
function activarBuscador() {
  $('#b').onsubmit = e => {
    e.preventDefault();
    const v = $('#cod').value.trim();
    // El lector USB puede escribir la URL completa del QR
    if (v) equipo(v.includes('codigo=') ? decodeURIComponent(v.split('codigo=')[1]) : v);
  };
  $('#cod').focus();
}
async function tickets() {
  const l = await api('tickets.php');
  app.innerHTML = buscador() + (l.map(t => `<button class="card card-body w-100 text-start mb-2" data-id="${t._id}"><div><span class="luz ${t.semaforo}" title="SLA ${t.semaforo}"></span> <b>${esc(t.titulo)}</b></div><small>${esc(t.activo.codigo)}, ${t.prioridad}, ${t.estado}, vence ${t.limite_sla}</small></button>`).join('') || '<p>No hay tickets. Busque un equipo para crear uno.</p>');
  activarBuscador();
  app.querySelectorAll('[data-id]').forEach(b => b.onclick = () => detalle(l.find(t => t._id === b.dataset.id)));
}
async function equipo(codigo) {
  const a = await api('activos.php?codigo=' + encodeURIComponent(codigo));
  app.innerHTML = buscador() + `<button class="btn btn-sm btn-outline-dark mb-3" onclick="tickets()">← Volver a tickets</button><h2 class="h5">${esc(a.codigo)}: ${esc(a.tipo)} ${esc(a.marca)}</h2><p>${esc(a.ubicacion)}</p>
  <form id="f" class="card card-body mb-3"><h3 class="h6">Nuevo ticket</h3>${input('titulo', 'Título')}<textarea class="form-control mb-2" name="descripcion" placeholder="Describa la falla" required></textarea>${select('prioridad', ['Crítica', 'Alta', 'Media', 'Baja'], 'Media')}<button class="btn btn-success">Crear ticket</button></form>
  <h3 class="h6">Historial de fallas</h3><ul>${a.historial.map((t, i) => `<li><a href="#" data-h="${i}">${t.creado_en}: ${esc(t.titulo)} (${t.estado})</a></li>`).join('') || '<li>Sin fallas previas</li>'}</ul>`;
  activarBuscador();
  app.querySelectorAll('[data-h]').forEach(x => x.onclick = e => { e.preventDefault(); detalle(a.historial[x.dataset.h]); });
  enviar($('#f'), async d => { await api('tickets.php', 'POST', {...d, codigo: a.codigo}); tickets(); });
}
function detalle(t) {
  const tec = yo.rol === 'tecnico';
  app.innerHTML = `<button class="btn btn-sm btn-outline-dark mb-3" onclick="tickets()">← Volver a tickets</button><h2 class="h5"><span class="luz ${t.semaforo}"></span> ${esc(t.titulo)}</h2><p>${esc(t.descripcion)}<br>${esc(t.activo.codigo)}, ${t.prioridad}, ${t.estado}<br>Técnico: ${esc(t.tecnico || 'sin asignar')}. Vence: ${t.limite_sla}</p>
  <ul>${t.comentarios.map(c => `<li><b>${esc(c.autor)}</b> (${c.fecha}): ${esc(c.texto)}</li>`).join('')}</ul>
  ${t.estado === 'Cerrado' ? '' : `<form id="f" class="card card-body mb-2">${tec ? select('estado', ['Abierto', 'En Proceso', 'Resuelto', 'Cerrado'], t.estado) + select('tecnico', yo.tecnicos, t.tecnico || yo.nombre) : ''}<textarea class="form-control mb-2" name="comentario" placeholder="Comentario"></textarea><button class="btn btn-success">Guardar cambios</button></form>`}
  ${['Resuelto', 'Cerrado'].includes(t.estado) ? `<a class="btn btn-outline-dark" href="api/pdf.php?id=${t._id}">Descargar acta PDF</a>` : ''}`;
  if ($('#f')) enviar($('#f'), async d => { await api('tickets.php?id=' + t._id, 'PATCH', d); tickets(); });
}
async function activos(editar) {
  const l = await api('activos.php');
  app.innerHTML = `<form id="f" class="card card-body mb-3">${input('codigo', 'Código, ej. ACT-LAB01-045')}${input('tipo', 'Tipo')}${input('marca', 'Marca')}${input('ubicacion', 'Ubicación')}<button class="btn btn-success">Guardar activo</button>${editar ? '<button type="button" class="btn btn-outline-secondary mt-2" onclick="activos()">Cancelar edición</button>' : ''}</form>
  <button class="btn btn-dark mb-2" onclick="print()">Imprimir etiquetas</button><div class="row g-2">${l.map((a, i) => `<div class="col-6 col-md-3"><div class="card card-body text-center"><div class="etq"><img class="img-fluid" src="${a.qr}" alt="QR"><b>${esc(a.codigo)}</b></div><small>${esc(a.tipo)} ${esc(a.marca)}</small><button class="btn btn-sm btn-link" data-e="${i}">Editar</button><button class="btn btn-sm btn-link text-danger" data-x="${i}">Eliminar</button></div></div>`).join('')}</div>`;
  const f = $('#f');
  if (editar) { for (const k of ['codigo', 'tipo', 'marca', 'ubicacion']) f[k].value = editar[k]; f.codigo.readOnly = true; }
  enviar(f, async d => { await api('activos.php' + (editar ? '?codigo=' + encodeURIComponent(editar.codigo) : ''), editar ? 'PUT' : 'POST', d); activos(); });
  app.querySelectorAll('[data-e]').forEach(b => b.onclick = () => { activos(l[b.dataset.e]); scrollTo(0, 0); });
  app.querySelectorAll('[data-x]').forEach(b => b.onclick = async () => { if (confirm('¿Eliminar este activo?')) { await api('activos.php?codigo=' + encodeURIComponent(l[b.dataset.x].codigo), 'DELETE'); activos(); } });
}
async function dashboard() {
  const s = await api('stats.php');
  app.innerHTML = [1, 2, 3].map(i => `<div class="card card-body mb-3 mx-auto" style="max-width:${i === 1 ? 420 : 800}px"><canvas id="g${i}"></canvas></div>`).join('');
  const g = (id, type, labels, datasets, text) => new Chart($(id), { type, data: { labels, datasets }, options: { plugins: { title: { display: true, text } } } });
  g('#g1', 'doughnut', s.estados.map(x => x._id), [{ data: s.estados.map(x => x.total) }], 'Tickets por estado');
  g('#g2', 'bar', s.tecnicos.map(x => x._id), [{ label: 'Tickets', data: s.tecnicos.map(x => x.total) }], 'Carga por técnico');
  const pct = x => Math.round(100 * x.cumplidos / x.total);
  g('#g3', 'bar', s.sla.map(x => x._id), [{ label: '% cumplido', data: s.sla.map(pct), backgroundColor: '#198754' }, { label: '% incumplido', data: s.sla.map(x => 100 - pct(x)), backgroundColor: '#dc3545' }], 'Cumplimiento de SLA por mes');
}
api('auth.php').then(iniciar).catch(() => login());