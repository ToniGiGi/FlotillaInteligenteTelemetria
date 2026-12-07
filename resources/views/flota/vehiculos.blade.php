@extends('layouts.flota')
@section('titulo', 'Vehículos')

@push('estilos')
@verbatim
<style>
  .resumen { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
  .resumen .tarjeta { display: flex; align-items: center; gap: 14px; padding: 16px 18px; }
  .resumen .etq { color: var(--text-2); font-size: 13px; font-weight: 500; }
  .resumen .val { font-size: 26px; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
  .barra-filtros { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 16px 20px; border-bottom: 1px solid var(--border); }
  .barra-filtros .total { margin-left: auto; color: var(--text-2); font-size: 13px; }
  .unidad { display: flex; align-items: center; gap: 12px; }
  .unidad .chip-icono { width: 36px; height: 36px; border-radius: 10px; }
  .acciones-fila { display: flex; gap: 6px; justify-content: flex-end; }
  .esp { display: inline-flex; align-items: center; gap: 5px; color: var(--primary); font-weight: 600; }
  @media (max-width: 900px) { .resumen { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
@endverbatim
@endpush

@section('contenido')
<div class="encabezado">
  <div>
    <h1>Vehículos</h1>
    <p>Unidades de la flotilla, su conductor asignado y el dispositivo IoT instalado.</p>
  </div>
  <div class="acciones">
    <button type="button" class="boton primario" id="btnNuevo"></button>
  </div>
</div>

<div class="error-carga" id="error" hidden></div>
<section class="resumen" id="resumen"></section>

<div class="tarjeta">
  <div class="barra-filtros">
    <label class="campo"><span id="icoBuscar"></span><input type="search" id="buscar" placeholder="Buscar por número, placas, marca o conductor" aria-label="Buscar vehículo"></label>
    <select class="campo" id="filtroEstatus" aria-label="Filtrar por estatus">
      <option value="">Todos los estatus</option>
      <option>En ruta</option><option>Disponible</option><option>Mantenimiento</option><option>Fuera de servicio</option>
    </select>
    <select class="campo" id="filtroTipo" aria-label="Filtrar por tipo"><option value="">Todos los tipos</option></select>
    <span class="total" id="total"></span>
  </div>
  <div class="tabla-env">
    <table>
      <thead><tr>
        <th>Unidad</th><th>Placas</th><th>Tipo</th><th>Conductor</th><th>Dispositivo IoT</th>
        <th class="num">Kilometraje</th><th class="num">Tanque</th><th>Estatus</th><th></th>
      </tr></thead>
      <tbody id="tabla"></tbody>
    </table>
  </div>
</div>

<dialog id="dlg">
  <form id="formulario" method="dialog" novalidate>
    <div class="dlg-cab"><h2 id="dlgTitulo">Nuevo vehículo</h2><button type="button" class="boton-icono" id="dlgCerrar" aria-label="Cerrar"></button></div>
    <div class="dlg-cuerpo">
      <label>Número económico<input name="numero_economico" required maxlength="20" placeholder="ECO-106"></label>
      <label>Placas<input name="placas" required maxlength="15" placeholder="QRO-000-X"></label>
      <label>Marca<input name="marca" required maxlength="40"></label>
      <label>Modelo<input name="modelo" required maxlength="40"></label>
      <label>Año<input name="anio" type="number" required min="1990" max="2100"></label>
      <label>Tipo
        <select name="tipo" required><option>Automóvil</option><option>Camioneta</option><option>Van</option><option>Carga</option><option>Tractocamión</option></select>
      </label>
      <label>Color<input name="color" maxlength="30"></label>
      <label>Capacidad del tanque (L)<input name="capacidad_tanque_l" type="number" step="0.1" required min="1"></label>
      <label>Kilometraje<input name="kilometraje" type="number" required min="0"></label>
      <label>Estatus
        <select name="estatus" required><option>En ruta</option><option>Disponible</option><option>Mantenimiento</option><option>Fuera de servicio</option></select>
      </label>
      <label class="ancho2">Ruta actual<input name="ruta" maxlength="120" placeholder="Querétaro → Celaya"></label>
      <label>Conductor asignado<select name="id_empleado"></select></label>
      <label>Dispositivo IoT<select name="id_dispositivo"></select></label>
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
  const { ic, estado, h, fmt, api, aviso, pastillaVehiculo } = window.UI;
  const $ = (id) => document.getElementById(id);
  const app = { vehiculos: [], empleados: [], dispositivos: [], editando: null };

  $('btnNuevo').append(ic('plus', 16), 'Nuevo vehículo');
  $('icoBuscar').replaceWith(ic('buscar', 16));
  $('dlgCerrar').append(ic('x', 18));

  async function cargar() {
    try {
      const d = await api('/api/vehiculos');
      Object.assign(app, d);
      $('error').hidden = true;
      const tipos = [...new Set(d.vehiculos.map(v => v.tipo))].sort();
      const actual = $('filtroTipo').value;
      $('filtroTipo').replaceChildren(h('option', { value: '' }, 'Todos los tipos'), ...tipos.map(t => h('option', { selected: t === actual ? 'selected' : null }, t)));
      dibujar();
    } catch (e) {
      $('error').replaceChildren(estado('critico'), 'No se pudieron cargar los vehículos: ' + e.message);
      $('error').hidden = false;
    }
  }

  function resumen() {
    const n = (est) => app.vehiculos.filter(v => v.estatus === est).length;
    const tarjeta = (icono, color, etq, val) => h('div', { class: 'tarjeta' },
      h('span', { class: 'chip-icono', style: `--c: var(--${color})` }, ic(icono, 20)),
      h('div', {}, h('div', { class: 'etq' }, etq), h('div', { class: 'val' }, val)));
    $('resumen').replaceChildren(
      tarjeta('truck', 'primary', 'Total de unidades', app.vehiculos.length),
      tarjeta('ruta', 'info', 'En ruta', n('En ruta')),
      tarjeta('truck', 'good', 'Disponibles', n('Disponible')),
      tarjeta('llave', 'warning', 'En mantenimiento', n('Mantenimiento') + n('Fuera de servicio')));
  }

  function dibujar() {
    resumen();
    const q = $('buscar').value.trim().toLowerCase();
    const est = $('filtroEstatus').value, tipo = $('filtroTipo').value;
    const lista = app.vehiculos.filter(v =>
      (!est || v.estatus === est) && (!tipo || v.tipo === tipo) &&
      (!q || [v.numero_economico, v.placas, v.marca, v.modelo, v.conductor].join(' ').toLowerCase().includes(q)));
    $('total').textContent = `${lista.length} de ${app.vehiculos.length} unidades`;

    if (!lista.length) {
      $('tabla').replaceChildren(h('tr', {}, h('td', { colspan: 9, class: 'vacio' }, 'No hay vehículos que coincidan con la búsqueda')));
      return;
    }
    const color = { 'En ruta': 'info', 'Disponible': 'good', 'Mantenimiento': 'warning', 'Fuera de servicio': 'critical' };
    $('tabla').replaceChildren(...lista.map(v => h('tr', {},
      h('td', {}, h('div', { class: 'unidad' },
        h('span', { class: 'chip-icono', style: `--c: var(--${color[v.estatus] || 'primary'})` }, ic('truck', 18)),
        h('div', {}, h('b', {}, v.numero_economico), h('span', { class: 'sub-celda' }, `${v.marca} ${v.modelo} ${v.anio}${v.color ? ' · ' + v.color : ''}`)))),
      h('td', { class: 'num' }, v.placas),
      h('td', {}, v.tipo),
      h('td', {}, v.conductor || h('span', { class: 'tenue' }, 'Sin asignar'),
        v.ruta ? h('span', { class: 'sub-celda' }, v.ruta) : null),
      h('td', {}, v.dispositivo ? h('span', { class: 'esp' }, ic('cpu', 14), v.dispositivo) : h('span', { class: 'sub-celda' }, 'Simulado')),
      h('td', { class: 'num' }, `${fmt(v.kilometraje)} km`),
      h('td', { class: 'num' }, `${fmt(v.capacidad_tanque_l)} L`),
      h('td', {}, pastillaVehiculo(v.estatus)),
      h('td', {}, h('div', { class: 'acciones-fila' },
        h('a', { class: 'boton-icono', href: '/dashboard?vehiculo=' + v.id, title: 'Ver telemetría', 'aria-label': 'Ver telemetría de ' + v.numero_economico }, ic('ojo', 16)),
        h('button', { type: 'button', class: 'boton-icono', title: 'Editar', 'aria-label': 'Editar ' + v.numero_economico, onclick: () => abrir(v) }, ic('lapiz', 16)),
        h('button', { type: 'button', class: 'boton-icono', title: 'Eliminar', 'aria-label': 'Eliminar ' + v.numero_economico, style: 'color:var(--critical)', onclick: () => eliminar(v) }, ic('basura', 16)))))));
  }

  // ---------- FORMULARIO ----------
  const form = $('formulario');
  function abrir(v) {
    app.editando = v ? v.id : null;
    $('dlgTitulo').textContent = v ? `Editar ${v.numero_economico}` : 'Nuevo vehículo';
    const libresEmp = app.empleados.filter(e => !app.vehiculos.some(x => x.id_empleado === e.id && x.id !== app.editando));
    form.id_empleado.replaceChildren(h('option', { value: '' }, 'Sin conductor'),
      ...libresEmp.map(e => h('option', { value: e.id }, `${e.nombre} ${e.apellidos} · ${e.puesto}`)));
    const libresDisp = app.dispositivos.filter(d => !app.vehiculos.some(x => x.id_dispositivo === d.id && x.id !== app.editando));
    form.id_dispositivo.replaceChildren(h('option', { value: '' }, 'Ninguno (datos simulados)'),
      ...libresDisp.map(d => h('option', { value: d.id }, d.codigo)));

    const val = v || { anio: new Date().getFullYear(), tipo: 'Camioneta', capacidad_tanque_l: 80, kilometraje: 0, estatus: 'Disponible' };
    for (const el of form.elements) {
      if (!el.name) continue;
      el.value = val[el.name] ?? '';
    }
    limpiarErrores();
    $('dlg').showModal();
  }
  function limpiarErrores() { for (const e of form.querySelectorAll('.error-campo')) e.remove(); }
  function cerrar() { $('dlg').close(); }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    limpiarErrores();
    const datos = {};
    for (const el of form.elements) {
      if (!el.name) continue;
      const v = el.value.trim();
      datos[el.name] = v === '' ? null : (el.type === 'number' || el.name.startsWith('id_')) ? Number(v) : v;
    }
    $('dlgGuardar').disabled = true;
    try {
      await api(app.editando ? `/api/vehiculos/${app.editando}` : '/api/vehiculos',
        { method: app.editando ? 'PUT' : 'POST', body: JSON.stringify(datos) });
      aviso(app.editando ? 'Vehículo actualizado' : 'Vehículo registrado');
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

  async function eliminar(v) {
    if (!confirm(`¿Eliminar el vehículo ${v.numero_economico}? Esta acción no se puede deshacer.`)) return;
    try {
      await api('/api/vehiculos/' + v.id, { method: 'DELETE' });
      aviso('Vehículo eliminado');
      cargar();
    } catch (e) { aviso('No se pudo eliminar: ' + e.message, 'critico'); }
  }

  $('btnNuevo').addEventListener('click', () => abrir(null));
  $('dlgCerrar').addEventListener('click', cerrar);
  $('dlgCancelar').addEventListener('click', cerrar);
  for (const id of ['buscar', 'filtroEstatus', 'filtroTipo']) $(id).addEventListener('input', dibujar);
  cargar();
})();
</script>
@endverbatim
@endpush
