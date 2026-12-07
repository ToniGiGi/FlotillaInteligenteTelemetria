@extends('layouts.flota')
@section('titulo', 'Empleados')

@push('estilos')
@verbatim
<style>
  .resumen { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
  .resumen .tarjeta { display: flex; align-items: center; gap: 14px; padding: 16px 18px; }
  .resumen .etq { color: var(--text-2); font-size: 13px; font-weight: 500; }
  .resumen .val { font-size: 26px; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
  .barra-filtros { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 16px 20px; border-bottom: 1px solid var(--border); }
  .barra-filtros .total { margin-left: auto; color: var(--text-2); font-size: 13px; }
  .persona { display: flex; align-items: center; gap: 12px; }
  .persona .avatar { width: 38px; height: 38px; font-size: 13px; }
  .acciones-fila { display: flex; gap: 6px; justify-content: flex-end; }
  @media (max-width: 900px) { .resumen { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
@endverbatim
@endpush

@section('contenido')
<div class="encabezado">
  <div>
    <h1>Empleados</h1>
    <p>Conductores y personal de la flotilla, con la vigencia de su licencia y la unidad asignada.</p>
  </div>
  <div class="acciones">
    <button type="button" class="boton primario" id="btnNuevo"></button>
  </div>
</div>

<div class="error-carga" id="error" hidden></div>
<section class="resumen" id="resumen"></section>

<div class="tarjeta">
  <div class="barra-filtros">
    <label class="campo"><span id="icoBuscar"></span><input type="search" id="buscar" placeholder="Buscar por nombre, correo o teléfono" aria-label="Buscar empleado"></label>
    <select class="campo" id="filtroPuesto" aria-label="Filtrar por puesto"><option value="">Todos los puestos</option></select>
    <select class="campo" id="filtroEstatus" aria-label="Filtrar por estatus">
      <option value="">Todos los estatus</option><option>Activo</option><option>Vacaciones</option><option>Incapacidad</option><option>Baja</option>
    </select>
    <span class="total" id="total"></span>
  </div>
  <div class="tabla-env">
    <table>
      <thead><tr>
        <th>Empleado</th><th>Puesto</th><th>Contacto</th><th>Licencia</th><th>Unidad asignada</th>
        <th>Ingreso</th><th>Estatus</th><th></th>
      </tr></thead>
      <tbody id="tabla"></tbody>
    </table>
  </div>
</div>

<dialog id="dlg">
  <form id="formulario" method="dialog" novalidate>
    <div class="dlg-cab"><h2 id="dlgTitulo">Nuevo empleado</h2><button type="button" class="boton-icono" id="dlgCerrar" aria-label="Cerrar"></button></div>
    <div class="dlg-cuerpo">
      <label>Nombre<input name="nombre" required maxlength="60"></label>
      <label>Apellidos<input name="apellidos" required maxlength="80"></label>
      <label>Puesto
        <select name="puesto" required>
          <option>Conductor</option><option>Conductora</option><option>Supervisor de flota</option><option>Supervisora de flota</option>
          <option>Mecánico</option><option>Coordinador de logística</option><option>Administrativo</option>
        </select>
      </label>
      <label>Estatus
        <select name="estatus" required><option>Activo</option><option>Vacaciones</option><option>Incapacidad</option><option>Baja</option></select>
      </label>
      <label>Teléfono<input name="telefono" maxlength="15" inputmode="tel"></label>
      <label>Correo<input name="correo" type="email" maxlength="100"></label>
      <label>Tipo de licencia
        <select name="licencia"><option value="">Sin licencia</option><option>A</option><option>B</option><option>C</option><option>D</option><option>E</option></select>
      </label>
      <label>Vencimiento de licencia<input name="licencia_vence" type="date"></label>
      <label>Fecha de ingreso<input name="fecha_ingreso" type="date" required></label>
    </div>
    <div class="dlg-pie">
      <button type="button" class="boton" id="dlgCancelar">Cancelar</button>
      <button type="submit" class="boton primario" id="dlgGuardar">Guardar</button>
    </div>
  </form>
</dialog>
@endsection

@push('scripts')
@verbatim
<script>
(() => {
  'use strict';
  const { ic, estado, h, api, aviso } = window.UI;
  const $ = (id) => document.getElementById(id);
  const app = { empleados: [], hoy: null, editando: null };

  // Color del avatar: fijo por empleado (no cambia al filtrar)
  const COLORES = ['m-velocidad', 'm-temp', 'm-comb', 'm-dist', 'm-gases', 'm-hum'];
  const fechaCorta = (f) => f ? new Date(f + 'T12:00:00').toLocaleDateString('es-MX', { day: '2-digit', month: 'short', year: 'numeric' }) : '—';
  const diasHasta = (f) => Math.round((new Date(f + 'T12:00:00') - new Date(app.hoy + 'T12:00:00')) / 86400e3);

  $('btnNuevo').append(ic('plus', 16), 'Nuevo empleado');
  $('icoBuscar').replaceWith(ic('buscar', 16));
  $('dlgCerrar').append(ic('x', 18));

  async function cargar() {
    try {
      const d = await api('/api/empleados');
      Object.assign(app, d);
      $('error').hidden = true;
      const puestos = [...new Set(d.empleados.map(e => e.puesto))].sort();
      const actual = $('filtroPuesto').value;
      $('filtroPuesto').replaceChildren(h('option', { value: '' }, 'Todos los puestos'), ...puestos.map(p => h('option', { selected: p === actual ? 'selected' : null }, p)));
      dibujar();
    } catch (e) {
      $('error').replaceChildren(estado('critico'), 'No se pudieron cargar los empleados: ' + e.message);
      $('error').hidden = false;
    }
  }

  function licencia(e) {
    if (!e.licencia) return h('span', { class: 'tenue' }, 'No aplica');
    const dias = e.licencia_vence ? diasHasta(e.licencia_vence) : null;
    let ins;
    if (dias == null) ins = h('span', { class: 'insignia' }, estado('aviso', 14), 'Sin fecha');
    else if (dias < 0) ins = h('span', { class: 'insignia' }, estado('critico', 14), `Vencida hace ${-dias} días`);
    else if (dias <= 60) ins = h('span', { class: 'insignia' }, estado('aviso', 14), `Vence en ${dias} días`);
    else ins = h('span', { class: 'insignia' }, estado('ok', 14), 'Vigente');
    return [h('b', {}, `Tipo ${e.licencia}`), h('span', { class: 'sub-celda' }, ins, ' · ', fechaCorta(e.licencia_vence))];
  }

  function pastillaEstatus(est) {
    const cls = { Activo: 'p-ok', Vacaciones: 'p-ruta', Incapacidad: 'p-aviso', Baja: 'p-critico' }[est] || 'p-neutro';
    return h('span', { class: 'pastilla ' + cls }, h('span', { class: 'punto' }), est);
  }

  function dibujar() {
    const E = app.empleados;
    const porVencer = E.filter(e => e.licencia && e.licencia_vence && diasHasta(e.licencia_vence) <= 60).length;
    const tarjeta = (icono, color, etq, val) => h('div', { class: 'tarjeta' },
      h('span', { class: 'chip-icono', style: `--c: var(--${color})` }, ic(icono, 20)),
      h('div', {}, h('div', { class: 'etq' }, etq), h('div', { class: 'val' }, val)));
    $('resumen').replaceChildren(
      tarjeta('users', 'primary', 'Total de empleados', E.length),
      tarjeta('user', 'good', 'Activos', E.filter(e => e.estatus === 'Activo').length),
      tarjeta('truck', 'info', 'Conductores con unidad', E.filter(e => e.vehiculo).length),
      tarjeta('tarjeta', porVencer ? 'warning' : 'good', 'Licencias vencidas o por vencer', porVencer));

    const q = $('buscar').value.trim().toLowerCase();
    const puesto = $('filtroPuesto').value, est = $('filtroEstatus').value;
    const lista = E.filter(e => (!puesto || e.puesto === puesto) && (!est || e.estatus === est) &&
      (!q || [e.nombre, e.apellidos, e.correo, e.telefono].join(' ').toLowerCase().includes(q)));
    $('total').textContent = `${lista.length} de ${E.length} empleados`;

    if (!lista.length) {
      $('tabla').replaceChildren(h('tr', {}, h('td', { colspan: 8, class: 'vacio' }, 'No hay empleados que coincidan con la búsqueda')));
      return;
    }
    $('tabla').replaceChildren(...lista.map(e => {
      const iniciales = (e.nombre[0] + (e.apellidos[0] || '')).toUpperCase();
      return h('tr', {},
        h('td', {}, h('div', { class: 'persona' },
          h('span', { class: 'avatar', style: `background: var(--${COLORES[e.id % COLORES.length]})` }, iniciales),
          h('div', {}, h('b', {}, `${e.nombre} ${e.apellidos}`), h('span', { class: 'sub-celda' }, `No. ${String(e.id).padStart(4, '0')}`)))),
        h('td', {}, e.puesto),
        h('td', {}, e.telefono || '—', e.correo ? h('span', { class: 'sub-celda' }, e.correo) : null),
        h('td', {}, licencia(e)),
        h('td', {}, e.vehiculo
          ? h('a', { href: '/dashboard?vehiculo=' + e.id_vehiculo, class: 'insignia', style: 'color:var(--primary);font-weight:600' }, ic('truck', 14), e.vehiculo)
          : h('span', { class: 'tenue' }, '—')),
        h('td', { class: 'tenue num' }, fechaCorta(e.fecha_ingreso)),
        h('td', {}, pastillaEstatus(e.estatus)),
        h('td', {}, h('div', { class: 'acciones-fila' },
          h('button', { type: 'button', class: 'boton-icono', title: 'Editar', 'aria-label': 'Editar a ' + e.nombre, onclick: () => abrir(e) }, ic('lapiz', 16)),
          h('button', { type: 'button', class: 'boton-icono', title: 'Eliminar', 'aria-label': 'Eliminar a ' + e.nombre, style: 'color:var(--critical)', onclick: () => eliminar(e) }, ic('basura', 16)))));
    }));
  }

  // ---------- FORMULARIO ----------
  const form = $('formulario');
  function abrir(e) {
    app.editando = e ? e.id : null;
    $('dlgTitulo').textContent = e ? `Editar a ${e.nombre} ${e.apellidos}` : 'Nuevo empleado';
    const val = e || { puesto: 'Conductor', estatus: 'Activo', fecha_ingreso: app.hoy };
    for (const el of form.elements) if (el.name) el.value = val[el.name] ?? '';
    for (const x of form.querySelectorAll('.error-campo')) x.remove();
    $('dlg').showModal();
  }
  const cerrar = () => $('dlg').close();

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    for (const x of form.querySelectorAll('.error-campo')) x.remove();
    const datos = {};
    for (const el of form.elements) if (el.name) datos[el.name] = el.value.trim() === '' ? null : el.value.trim();
    $('dlgGuardar').disabled = true;
    try {
      await api(app.editando ? `/api/empleados/${app.editando}` : '/api/empleados',
        { method: app.editando ? 'PUT' : 'POST', body: JSON.stringify(datos) });
      aviso(app.editando ? 'Empleado actualizado' : 'Empleado registrado');
      cerrar();
      cargar();
    } catch (err) {
      if (err.errores) {
        for (const [campo, msgs] of Object.entries(err.errores)) {
          const el = form.elements[campo];
          if (el) el.closest('label').append(h('span', { class: 'error-campo' }, msgs[0]));
        }
      } else aviso('No se pudo guardar: ' + err.message, 'critico');
    } finally {
      $('dlgGuardar').disabled = false;
    }
  });

  async function eliminar(e) {
    const extra = e.vehiculo ? ` Se quitará como conductor de ${e.vehiculo}.` : '';
    if (!confirm(`¿Eliminar a ${e.nombre} ${e.apellidos}?${extra}`)) return;
    try {
      await api('/api/empleados/' + e.id, { method: 'DELETE' });
      aviso('Empleado eliminado');
      cargar();
    } catch (err) { aviso('No se pudo eliminar: ' + err.message, 'critico'); }
  }

  $('btnNuevo').addEventListener('click', () => abrir(null));
  $('dlgCerrar').addEventListener('click', cerrar);
  $('dlgCancelar').addEventListener('click', cerrar);
  for (const id of ['buscar', 'filtroPuesto', 'filtroEstatus']) $(id).addEventListener('input', dibujar);
  cargar();
})();
</script>
@endverbatim
@endpush
