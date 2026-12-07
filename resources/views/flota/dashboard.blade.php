@extends('layouts.flota')
@section('titulo', 'Dashboard')

@push('estilos')
@verbatim
<style>
  .en-vivo { display: flex; align-items: center; gap: 8px; height: 38px; padding: 0 12px; border-radius: 9px; background: var(--surface); border: 1px solid var(--border); color: var(--text-2); font-size: 13px; }
  .en-vivo b { color: var(--text); font-weight: 600; }

  /* KPIs */
  .kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
  .kpi { display: flex; gap: 14px; align-items: flex-start; padding: 16px 18px; }
  .kpi .etq { color: var(--text-2); font-size: 13px; font-weight: 500; }
  .kpi .val { font-size: 26px; font-weight: 700; letter-spacing: -0.02em; line-height: 1.15; font-variant-numeric: tabular-nums; }
  .kpi .val small { font-size: 14px; font-weight: 500; color: var(--text-2); margin-left: 3px; }
  .kpi .nota { font-size: 12px; color: var(--text-2); margin-top: 2px; display: flex; align-items: center; gap: 6px; }

  /* Flotilla + detalle */
  .fila-flota { display: grid; grid-template-columns: minmax(340px, 5fr) 8fr; gap: 14px; margin-bottom: 18px; }
  .lista-flota { padding: 10px; display: grid; gap: 6px; }
  .vehiculo-fila {
    display: grid; grid-template-columns: auto 1fr auto; gap: 12px; align-items: center; width: 100%; text-align: left;
    padding: 11px 12px; border-radius: 11px; border: 1px solid transparent; background: none; cursor: pointer;
  }
  .vehiculo-fila:hover { background: var(--wash); }
  .vehiculo-fila[aria-selected="true"] { background: var(--primary-soft); border-color: color-mix(in srgb, var(--primary) 35%, transparent); }
  .vehiculo-fila .nombre { font-weight: 600; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
  .vehiculo-fila .meta { color: var(--text-2); font-size: 12px; }
  .vehiculo-fila .derecha { text-align: right; font-size: 12px; color: var(--text-2); display: grid; gap: 4px; justify-items: end; }
  .vehiculo-fila .derecha b { font-size: 14px; color: var(--text); font-variant-numeric: tabular-nums; }
  .etiqueta-fuente { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; padding: 2px 7px; border-radius: 6px; border: 1px solid var(--border); color: var(--text-2); }
  .etiqueta-fuente.esp32 { color: var(--primary); border-color: color-mix(in srgb, var(--primary) 40%, transparent); }
  .barra { height: 6px; border-radius: 3px; background: var(--grid); overflow: hidden; width: 72px; }
  .barra > span { display: block; height: 100%; border-radius: 3px; background: var(--c, var(--primary)); }

  .detalle-cab { display: flex; gap: 14px; align-items: center; padding: 18px 20px; border-bottom: 1px solid var(--border); flex-wrap: wrap; }
  .detalle-cab h2 { margin: 0; font-size: 18px; font-weight: 700; }
  .detalle-cab p { margin: 2px 0 0; color: var(--text-2); font-size: 13px; }
  .detalle-cab .der { margin-left: auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
  .detalle-info { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; padding: 14px 20px; border-bottom: 1px solid var(--border); }
  .dato { display: flex; gap: 10px; align-items: flex-start; min-width: 0; }
  .dato .ic { color: var(--text-2); margin-top: 2px; }
  .dato small { display: block; color: var(--text-2); font-size: 12px; }
  .dato b { font-weight: 600; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .trayecto { margin-top: 6px; height: 6px; border-radius: 3px; background: var(--grid); position: relative; }
  .trayecto span { position: absolute; inset: 0 auto 0 0; border-radius: 3px; background: var(--primary); }

  .mosaico { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; padding: 16px 20px 20px; }
  .metrica { border: 1px solid var(--border); border-radius: 12px; padding: 12px 14px; background: var(--surface-2); min-width: 0; }
  .metrica .arriba { display: flex; align-items: center; gap: 8px; color: var(--text-2); font-size: 12px; font-weight: 500; }
  .metrica .chip-icono { width: 30px; height: 30px; border-radius: 8px; }
  .metrica .valor { font-size: 22px; font-weight: 700; margin-top: 8px; font-variant-numeric: tabular-nums; letter-spacing: -0.01em; }
  .metrica .valor small { font-size: 13px; font-weight: 500; color: var(--text-2); margin-left: 2px; }
  .metrica .estado { display: flex; align-items: center; gap: 5px; font-size: 12px; color: var(--text-2); margin-top: 4px; }
  .metrica .origen { font-size: 11px; color: var(--text-2); margin-top: 6px; padding-top: 6px; border-top: 1px dashed var(--border); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

  /* Graficas */
  .graficas { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
  .tarjeta-grafica { padding: 16px 18px 10px; position: relative; }
  .tarjeta-grafica .cab { display: flex; align-items: center; gap: 10px; }
  .tarjeta-grafica .cab .chip-icono { width: 32px; height: 32px; border-radius: 9px; }
  .tarjeta-grafica h3 { margin: 0; font-size: 14px; font-weight: 600; }
  .tarjeta-grafica .sub { color: var(--text-2); font-size: 12px; margin: 1px 0 0; }
  .tarjeta-grafica .ahora { margin-left: auto; text-align: right; font-size: 20px; font-weight: 700; font-variant-numeric: tabular-nums; }
  .tarjeta-grafica .ahora small { font-size: 12px; font-weight: 500; color: var(--text-2); margin-left: 2px; }
  .grafica { position: relative; margin-top: 8px; }
  .grafica svg { display: block; width: 100%; overflow: visible; }
  .grafica svg:focus { outline: 2px solid var(--primary); outline-offset: 2px; border-radius: 4px; }
  .grafica text { font-size: 11px; fill: var(--text-2); font-variant-numeric: tabular-nums; }
  .grafica .valor-final { fill: var(--text); font-weight: 600; font-size: 12px; }
  .grafica .sin-datos { height: 190px; display: grid; place-items: center; color: var(--text-2); text-align: center; }
  .tooltip { position: absolute; pointer-events: none; z-index: 5; min-width: 150px; background: var(--surface); border: 1px solid var(--border); border-radius: 9px; box-shadow: 0 6px 20px rgba(0,0,0,0.14); padding: 8px 10px; font-size: 12px; }
  .tooltip .hora { color: var(--text-2); margin-bottom: 4px; }
  .tooltip .fila { display: flex; align-items: center; gap: 8px; }
  .tooltip .clave { width: 12px; height: 3px; border-radius: 2px; }
  .tooltip strong { font-size: 14px; }
  .tooltip .extra { display: flex; gap: 6px; align-items: center; margin-top: 4px; color: var(--text-2); }

  /* Tablas inferiores */
  .fila-tablas { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
  .fila-tablas .tabla-env { margin-top: 12px; }
  tr.atendida td { color: var(--text-2); }
  .simulada { font-size: 11px; color: var(--text-2); border: 1px dashed var(--axis); border-radius: 6px; padding: 1px 6px; }

  @media (max-width: 1280px) {
    .kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .fila-flota, .fila-tablas { grid-template-columns: 1fr; }
    .graficas { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }
  @media (max-width: 720px) {
    .kpis, .graficas { grid-template-columns: 1fr; }
    .mosaico { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .detalle-info { grid-template-columns: 1fr; }
  }
</style>
@endverbatim
@endpush

@section('contenido')
<div class="encabezado">
  <div>
    <h1>Dashboard de flotilla</h1>
    <p>Telemetría en tiempo real de cada unidad. ECO-101 usa los sensores del ESP32; las demás unidades son simuladas.</p>
  </div>
  <div class="acciones">
    <div class="en-vivo" id="enVivo" aria-live="polite">Conectando…</div>
    <div class="segmento" role="group" aria-label="Periodo" id="rangos">
      <button type="button" data-min="15">15 min</button>
      <button type="button" data-min="60">1 h</button>
      <button type="button" data-min="1440">24 h</button>
      <button type="button" data-min="10080">7 días</button>
    </div>
    <button type="button" class="boton" id="btnVivo" aria-pressed="true"></button>
  </div>
</div>

<div class="error-carga" id="error" hidden></div>

<section class="kpis" id="kpis"></section>

<section class="fila-flota">
  <div class="tarjeta">
    <div class="tarjeta-titulo"><div><h2>Estado de la flotilla</h2><p>Selecciona una unidad para ver su telemetría</p></div></div>
    <div class="lista-flota" id="listaFlota" role="listbox" aria-label="Vehículos"></div>
  </div>
  <div class="tarjeta" id="detalle"></div>
</section>

<section class="graficas" id="graficas"></section>

<section class="fila-tablas">
  <div class="tarjeta">
    <div class="tarjeta-titulo">
      <div><h2>Alertas de la flotilla</h2><p>Eventos recientes de todas las unidades</p></div>
      <button type="button" class="boton chico" id="atenderTodas" hidden></button>
    </div>
    <div class="tabla-env">
      <table>
        <thead><tr><th>Hora</th><th>Unidad</th><th>Evento</th><th>Severidad</th><th>Estado</th></tr></thead>
        <tbody id="tablaAlertas"></tbody>
      </table>
    </div>
  </div>
  <div class="tarjeta">
    <div class="tarjeta-titulo"><div><h2 id="tituloBitacora">Bitácora de telemetría</h2><p id="subBitacora"></p></div></div>
    <div class="tabla-env">
      <table>
        <thead id="cabBitacora"></thead>
        <tbody id="tablaBitacora"></tbody>
      </table>
    </div>
  </div>
</section>
@endsection

@push('scripts')
@verbatim
<script>
(() => {
  'use strict';
  const { ic, estado, h, fmt, conUnidad, api, aviso, pastillaVehiculo } = window.UI;
  const SVGNS = 'http://www.w3.org/2000/svg';
  const INTERVALO_MS = 3000;

  // Metricas del vehiculo: color fijo, icono y de que sensor sale
  const METRICAS = {
    velocidad_kmh:   { nombre: 'Velocidad',          unidad: 'km/h', dec: 0, color: 'm-velocidad', icono: 'gauge',     origen: 'Simulada · frena con el ultrasónico', grafica: true },
    temp_motor_c:    { nombre: 'Temperatura de motor', unidad: '°C', dec: 1, color: 'm-temp',      icono: 'thermo',    origen: 'DHT11 · temperatura', grafica: true },
    combustible_pct: { nombre: 'Combustible',        unidad: '%',    dec: 0, color: 'm-comb',      icono: 'fuel',      origen: 'Simulado', grafica: true, max: 100 },
    distancia_m:     { nombre: 'Distancia frontal',  unidad: 'm',    dec: 1, color: 'm-dist',      icono: 'distancia', origen: 'HC-SR04 · ultrasónico', grafica: true },
    gases_ppm:       { nombre: 'Gases en cabina',    unidad: 'ppm',  dec: 0, color: 'm-gases',     icono: 'wind',      origen: 'MQ · sensor de gas', grafica: true },
    humedad_pct:     { nombre: 'Humedad en cabina',  unidad: '%',    dec: 0, color: 'm-hum',       icono: 'drop',      origen: 'DHT11 · humedad', grafica: true, max: 100 },
    bateria_v:       { nombre: 'Batería',            unidad: 'V',    dec: 1, color: 'm-bat',       icono: 'battery',   origen: 'Simulada' },
  };
  const SEVERIDAD = { 1: 'aviso', 2: 'serio', 3: 'critico' };

  const app = {
    minutos: Number(localStorage.getItem('flota.minutos')) || 60,
    vehiculo: Number(new URLSearchParams(location.search).get('vehiculo')) || Number(localStorage.getItem('flota.vehiculo')) || 0,
    vivo: true,
    datos: null,
    desfase: 0,
    pidiendo: false,
  };
  const $ = (id) => document.getElementById(id);
  const horaCorta = (t) => new Date(t).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
  const fechaHora = (t) => new Date(t).toLocaleString('es-MX', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit', hour12: false });
  const ahora = () => Date.now() + app.desfase;

  function fuera(clave, v) {
    const l = app.datos && app.datos.limites[clave];
    if (!l || v == null) return false;
    return l.tipo === 'max' ? v > l.valor : v < l.valor;
  }
  function textoLimite(clave) {
    const l = app.datos.limites[clave];
    return l ? `${l.tipo === 'max' ? 'Máx.' : 'Mín.'} ${fmt(l.valor, 0)} ${METRICAS[clave].unidad}` : '';
  }

  // ---------------- CARGA ----------------
  async function cargar() {
    if (app.pidiendo) return;
    app.pidiendo = true;
    try {
      const q = new URLSearchParams({ minutos: app.minutos });
      if (app.vehiculo) q.set('vehiculo', app.vehiculo);
      const d = await api('/api/flota?' + q);
      app.datos = d;
      app.desfase = d.ahora - Date.now();
      app.vehiculo = d.seleccionado.id;
      $('error').hidden = true;
      dibujar();
    } catch (e) {
      $('error').replaceChildren(estado('critico'), 'No se pudieron cargar los datos (' + e.message + '). Revisa que "php artisan serve" siga corriendo.');
      $('error').hidden = false;
    } finally {
      app.pidiendo = false;
    }
  }

  function seleccionado() {
    return app.datos.flota.find(v => v.id === app.datos.seleccionado.id);
  }

  function dibujar() {
    const d = app.datos;
    if (!d) return;
    for (const b of $('rangos').querySelectorAll('button')) b.setAttribute('aria-pressed', String(Number(b.dataset.min) === d.minutos));
    dibujarKpis(d);
    dibujarFlota(d);
    dibujarDetalle(d);
    dibujarGraficas(d);
    dibujarAlertas(d);
    dibujarBitacora(d);
    actualizarEnVivo();
  }

  // ---------------- KPIs ----------------
  function kpi(icono, color, etiqueta, valor, unidad, nota) {
    return h('div', { class: 'tarjeta kpi' },
      h('span', { class: 'chip-icono', style: `--c: var(--${color})` }, ic(icono, 20)),
      h('div', {},
        h('div', { class: 'etq' }, etiqueta),
        h('div', { class: 'val' }, valor, unidad ? h('small', {}, unidad) : null),
        h('div', { class: 'nota' }, nota)));
  }
  function dibujarKpis(d) {
    const k = d.kpis;
    $('kpis').replaceChildren(
      kpi('truck', 'info', 'Unidades en ruta', `${k.en_ruta}/${k.total}`, null,
        `${k.disponibles} disponible${k.disponibles === 1 ? '' : 's'} · ${k.mantenimiento} en taller`),
      kpi('ruta', 'm-dist', 'Km recorridos hoy', fmt(k.km_hoy, 0), 'km', 'Jornada desde las 6:00'),
      kpi('gauge', 'm-velocidad', 'Velocidad promedio', fmt(k.velocidad_prom, 0), 'km/h', 'Unidades en ruta'),
      kpi('fuel', 'm-comb', 'Combustible promedio', fmt(k.combustible_prom, 0), '%', 'Unidades con telemetría'),
      kpi('alerta', k.alertas_abiertas ? 'critical' : 'good', 'Alertas abiertas', fmt(k.alertas_abiertas, 0), null,
        k.alertas_abiertas ? [estado('aviso', 14), 'Requieren atención'] : [estado('ok', 14), 'Todo en orden']),
    );
  }

  // ---------------- LISTA DE FLOTA ----------------
  function etiquetaFuente(v) {
    return v.fuente === 'esp32'
      ? h('span', { class: 'etiqueta-fuente esp32', title: 'Datos de los sensores del ' + v.dispositivo }, ic('cpu', 12), 'ESP32')
      : h('span', { class: 'etiqueta-fuente', title: 'Datos simulados' }, 'Simulado');
  }
  function dibujarFlota(d) {
    $('listaFlota').replaceChildren(...d.flota.map(v => {
      const u = v.ultima;
      const sel = v.id === d.seleccionado.id;
      let derecha;
      if (!u) {
        derecha = h('div', { class: 'derecha' }, h('b', {}, '—'), 'Sin telemetría');
      } else {
        derecha = h('div', { class: 'derecha' },
          h('b', {}, `${fmt(u.velocidad_kmh, 0)} km/h`),
          h('span', { style: 'display:flex;gap:6px;align-items:center' }, ic('fuel', 12),
            h('span', { class: 'barra', style: '--c: var(--m-comb)' }, h('span', { style: `width:${Math.max(0, Math.min(100, u.combustible_pct))}%` })),
            `${fmt(u.combustible_pct, 0)} %`));
      }
      return h('button', { type: 'button', class: 'vehiculo-fila', role: 'option', 'aria-selected': String(sel),
          onclick: () => { app.vehiculo = v.id; localStorage.setItem('flota.vehiculo', v.id); history.replaceState(null, '', '?vehiculo=' + v.id); cargar(); } },
        h('span', { class: 'chip-icono', style: `--c: var(--${v.en_alerta ? 'critical' : v.estatus === 'En ruta' ? 'info' : v.estatus === 'Disponible' ? 'good' : 'warning'})` }, ic('truck', 20)),
        h('div', {},
          h('div', { class: 'nombre' }, v.eco, pastillaVehiculo(v.estatus), etiquetaFuente(v),
            v.en_alerta ? h('span', { class: 'insignia', title: 'Valores fuera de límite' }, estado('serio', 14)) : null),
          h('div', { class: 'meta' }, `${v.vehiculo} · ${v.conductor || 'Sin conductor asignado'}`)),
        derecha);
    }));
  }

  // ---------------- DETALLE ----------------
  function dibujarDetalle(d) {
    const v = seleccionado();
    const u = v.ultima;
    const cab = h('div', { class: 'detalle-cab' },
      h('span', { class: 'chip-icono', style: '--c: var(--primary)' }, ic('truck', 22)),
      h('div', {}, h('h2', {}, `${v.eco} · ${v.vehiculo}`), h('p', {}, `Placas ${v.placas} · ${v.tipo}`)),
      h('div', { class: 'der' }, pastillaVehiculo(v.estatus), etiquetaFuente(v)));

    const trayecto = u && u.progreso != null && v.ruta
      ? [h('b', {}, v.ruta), h('div', { class: 'trayecto', title: `${u.progreso} % del trayecto` }, h('span', { style: `width:${u.progreso}%` })),
         h('small', {}, `${u.progreso} % del trayecto · ${u.sentido === 'ida' ? 'de ida' : 'de regreso'}`)]
      : [h('b', {}, v.ruta || 'En base'), h('small', {}, v.estatus === 'En ruta' ? '' : 'Sin viaje activo')];

    const info = h('div', { class: 'detalle-info' },
      h('div', { class: 'dato' }, ic('user', 16), h('div', {}, h('small', {}, 'Conductor'), h('b', {}, v.conductor || 'Sin asignar'))),
      h('div', { class: 'dato' }, ic('ruta', 16), h('div', { style: 'flex:1;min-width:0' }, h('small', {}, 'Ruta'), trayecto)),
      h('div', { class: 'dato' }, ic('pin', 16), h('div', {}, h('small', {}, 'Ubicación GPS (simulada)'),
        h('b', { class: 'num' }, u ? `${fmt(u.lat, 4)}, ${fmt(u.lon, 4)}` : '—'))));

    let mosaico;
    if (!u) {
      mosaico = h('div', { class: 'vacio' }, ic('llave', 22), h('div', {}, 'Esta unidad está en el taller y no envía telemetría.'));
    } else {
      const s = u.sensores || null;
      const crudo = {
        temp_motor_c: s && s.temperatura_c != null ? `DHT11: ${fmt(s.temperatura_c, 1)} °C` : null,
        humedad_pct:  s && s.humedad_pct != null ? `DHT11: ${fmt(s.humedad_pct, 0)} %` : null,
        distancia_m:  s && s.distancia_cm != null ? `HC-SR04: ${fmt(s.distancia_cm, 1)} cm` : null,
        gases_ppm:    s && s.gas_adc != null ? `MQ: ${fmt(s.gas_adc, 0)} ADC` : null,
      };
      const tiles = Object.entries(METRICAS).map(([k, m]) => {
        const val = u[k];
        const mal = fuera(k, val);
        const origen = v.fuente === 'esp32' ? (crudo[k] || m.origen) : 'Simulado';
        return h('div', { class: 'metrica' },
          h('div', { class: 'arriba' }, h('span', { class: 'chip-icono', style: `--c: var(--${m.color})` }, ic(m.icono, 16)), m.nombre),
          h('div', { class: 'valor' }, fmt(val, m.dec), h('small', {}, m.unidad)),
          h('div', { class: 'estado' }, val == null ? [estado('aviso', 13), 'Sin dato'] : mal ? [estado('serio', 13), 'Fuera de límite'] : [estado('ok', 13), 'Normal']),
          h('div', { class: 'origen', title: origen }, origen));
      });
      tiles.push(h('div', { class: 'metrica' },
        h('div', { class: 'arriba' }, h('span', { class: 'chip-icono', style: '--c: var(--m-velocidad)' }, ic('user', 16)), 'Conductor en cabina'),
        h('div', { class: 'valor' }, u.conductor ? 'Presente' : 'No detectado'),
        h('div', { class: 'estado' }, u.motor ? [estado('info', 13), 'Motor encendido'] : [estado('text-2', 13), 'Motor apagado']),
        h('div', { class: 'origen' }, v.fuente === 'esp32' ? 'PIR · sensor de movimiento' : 'Simulado')));
      mosaico = h('div', { class: 'mosaico' }, tiles);
    }
    $('detalle').replaceChildren(cab, info, mosaico);
  }

  // ---------------- GRAFICAS ----------------
  function dibujarGraficas(d) {
    const v = seleccionado();
    const cont = $('graficas');
    const tarjetas = Object.entries(METRICAS).filter(([, m]) => m.grafica).map(([k, m]) => {
      const u = v.ultima;
      const g = h('div', { class: 'grafica' });
      const card = h('div', { class: 'tarjeta tarjeta-grafica' },
        h('div', { class: 'cab' },
          h('span', { class: 'chip-icono', style: `--c: var(--${m.color})` }, ic(m.icono, 17)),
          h('div', {}, h('h3', {}, m.nombre), h('p', { class: 'sub' }, `${textoLimite(k)} · ${v.fuente === 'esp32' ? m.origen : 'Simulado'}`)),
          h('div', { class: 'ahora' }, u ? fmt(u[k], m.dec) : '—', h('small', {}, m.unidad))),
        g);
      return [card, g, k];
    });
    cont.replaceChildren(...tarjetas.map(t => t[0]));
    for (const [, g, k] of tarjetas) graficaLinea(g, k, d);
  }

  function ticksBonitos(min, max, cuantos = 4) {
    const rango = max - min || 1;
    const paso0 = rango / cuantos;
    const mag = Math.pow(10, Math.floor(Math.log10(paso0)));
    const paso = [1, 2, 2.5, 5, 10].map(f => f * mag).find(p => p >= paso0) || 10 * mag;
    const ini = Math.floor(min / paso) * paso, fin = Math.ceil(max / paso) * paso;
    const t = [];
    for (let x = ini; x <= fin + paso / 2; x += paso) t.push(+x.toFixed(10));
    return t;
  }
  const PASOS_X = [60e3, 2*60e3, 5*60e3, 10*60e3, 15*60e3, 30*60e3, 3600e3, 2*3600e3, 3*3600e3, 6*3600e3, 12*3600e3, 86400e3];
  function ticksTiempo(t0, t1, maxTicks) {
    const paso = PASOS_X.find(p => (t1 - t0) / p <= maxTicks) || 86400e3;
    const off = new Date().getTimezoneOffset() * 60e3;
    const t = [];
    for (let x = Math.ceil((t0 - off) / paso) * paso + off; x <= t1; x += paso) t.push(x);
    return { t, paso };
  }
  const etiquetaTiempo = (x, paso) => paso >= 86400e3
    ? new Date(x).toLocaleDateString('es-MX', { weekday: 'short', day: 'numeric' })
    : new Date(x).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', hour12: false });
  function s(tag, attrs) {
    const el = document.createElementNS(SVGNS, tag);
    for (const [k, v] of Object.entries(attrs || {})) el.setAttribute(k, v);
    return el;
  }

  function graficaLinea(cont, clave, d) {
    const m = METRICAS[clave];
    const color = `var(--${m.color})`;
    const lim = d.limites[clave];
    const puntos = d.seleccionado.serie.filter(p => p[clave] != null);
    cont.replaceChildren();
    if (!puntos.length) {
      const v = seleccionado();
      cont.append(h('div', { class: 'sin-datos' }, v.ultima || v.fuente === 'esp32' ? 'Sin lecturas en este periodo' : 'Unidad sin telemetría'));
      return;
    }

    const W = Math.max(cont.clientWidth, 260), H = 190;
    const M = { t: 12, r: 44, b: 24, l: 40 };
    const iw = W - M.l - M.r, ih = H - M.t - M.b;
    const t1 = ahora(), t0 = t1 - d.minutos * 60e3;
    const x = (t) => M.l + (t - t0) / (t1 - t0) * iw;

    const valores = puntos.map(p => p[clave]);
    if (lim) valores.push(lim.valor);
    const vmin = Math.min(...valores), vmax = Math.max(...valores);
    const pad = (vmax - vmin) * 0.1 || Math.abs(vmax) * 0.1 || 1;
    let ty = ticksBonitos(Math.max(0, vmin - pad), m.max ? Math.min(m.max, vmax + pad) : vmax + pad).filter(v => v >= 0 && (!m.max || v <= m.max));
    if (ty.length < 2) ty = [0, m.max || 1];
    const y0 = ty[0], y1 = ty[ty.length - 1];
    const decT = (ty[1] - ty[0]) % 1 ? 1 : 0;
    const y = (v) => M.t + ih - (v - y0) / (y1 - y0) * ih;
    const base = M.t + ih;

    const svg = s('svg', { viewBox: `0 0 ${W} ${H}`, height: H, tabindex: 0, role: 'img',
      'aria-label': `${m.nombre}: gráfica del periodo. Usa las flechas para recorrer los valores.` });

    for (const v of ty) {
      svg.append(s('line', { x1: M.l, x2: M.l + iw, y1: y(v), y2: y(v), stroke: v === y0 ? 'var(--axis)' : 'var(--grid)', 'shape-rendering': 'crispEdges' }));
      const tx = s('text', { x: M.l - 8, y: y(v) + 4, 'text-anchor': 'end' }); tx.textContent = fmt(v, decT); svg.append(tx);
    }
    const { t: xt, paso } = ticksTiempo(t0, t1, Math.max(2, Math.floor(iw / 80)));
    for (const v of xt) {
      const tx = s('text', { x: x(v), y: H - 5, 'text-anchor': 'middle' }); tx.textContent = etiquetaTiempo(v, paso); svg.append(tx);
    }
    if (lim && lim.valor >= y0 && lim.valor <= y1) {
      svg.append(s('line', { x1: M.l, x2: M.l + iw, y1: y(lim.valor), y2: y(lim.valor), stroke: 'var(--critical)', 'stroke-opacity': 0.7, 'stroke-dasharray': '4 3' }));
      const tx = s('text', { x: M.l + 4, y: y(lim.valor) - 5 }); tx.textContent = (lim.tipo === 'max' ? 'máx ' : 'mín ') + fmt(lim.valor, 0); svg.append(tx);
    }

    // Se corta la linea si dejaron de llegar datos
    const hueco = d.agrupado_seg ? d.agrupado_seg * 2500 : d.paso_seg ? d.paso_seg * 3000 : 20e3;
    const segs = []; let act = [];
    for (const p of puntos) {
      if (act.length && p.t - act[act.length - 1].t > hueco) { segs.push(act); act = []; }
      act.push(p);
    }
    if (act.length) segs.push(act);
    for (const seg of segs) {
      const linea = seg.map((p, i) => `${i ? 'L' : 'M'}${x(p.t).toFixed(1)},${y(p[clave]).toFixed(1)}`).join('');
      if (seg.length > 1) {
        svg.append(s('path', { d: `${linea}L${x(seg[seg.length - 1].t).toFixed(1)},${base}L${x(seg[0].t).toFixed(1)},${base}Z`, fill: color, 'fill-opacity': 0.1 }));
        svg.append(s('path', { d: linea, fill: 'none', stroke: color, 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
      } else {
        svg.append(s('circle', { cx: x(seg[0].t), cy: y(seg[0][clave]), r: 3, fill: color }));
      }
    }
    for (const p of puntos) {
      if (fuera(clave, p[clave])) svg.append(s('circle', { cx: x(p.t), cy: y(p[clave]), r: 3.5, fill: 'var(--critical)', stroke: 'var(--surface)', 'stroke-width': 1.5 }));
    }
    const ult = puntos[puntos.length - 1];
    svg.append(s('circle', { cx: x(ult.t), cy: y(ult[clave]), r: 4.5, fill: color, stroke: 'var(--surface)', 'stroke-width': 2 }));
    const et = s('text', { x: x(ult.t) + 8, y: y(ult[clave]) + 4, class: 'valor-final' }); et.textContent = fmt(ult[clave], m.dec); svg.append(et);

    const cruz = s('line', { y1: M.t, y2: base, stroke: 'var(--axis)', visibility: 'hidden' });
    const foco = s('circle', { r: 5, fill: color, stroke: 'var(--surface)', 'stroke-width': 2, visibility: 'hidden' });
    svg.append(cruz, foco, s('rect', { x: M.l, y: M.t, width: iw, height: ih, fill: 'transparent' }));
    cont.append(svg);

    const tip = h('div', { class: 'tooltip', hidden: 'hidden' });
    cont.append(tip);
    let idx = puntos.length - 1;
    function mostrar(i) {
      idx = Math.max(0, Math.min(puntos.length - 1, i));
      const p = puntos[idx], px = x(p.t), py = y(p[clave]);
      cruz.setAttribute('x1', px); cruz.setAttribute('x2', px); cruz.setAttribute('visibility', 'visible');
      foco.setAttribute('cx', px); foco.setAttribute('cy', py); foco.setAttribute('visibility', 'visible');
      tip.replaceChildren(
        h('div', { class: 'hora' }, new Date(p.t).toLocaleString('es-MX', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false })),
        h('div', { class: 'fila' }, h('span', { class: 'clave', style: `background:${color}` }), h('strong', {}, `${fmt(p[clave], m.dec)} ${m.unidad}`)),
        p.n > 1 ? h('div', { class: 'extra' }, `Promedio de ${p.n} lecturas`) : null,
        fuera(clave, p[clave]) ? h('div', { class: 'extra' }, estado('serio', 13), 'Fuera de límite') : null);
      tip.hidden = false;
      const esc = cont.clientWidth / W;
      const izq = px * esc + 12;
      tip.style.left = (izq + tip.offsetWidth > cont.clientWidth ? px * esc - tip.offsetWidth - 12 : izq) + 'px';
      tip.style.top = Math.max(0, py * esc - tip.offsetHeight / 2) + 'px';
    }
    function ocultar() { tip.hidden = true; cruz.setAttribute('visibility', 'hidden'); foco.setAttribute('visibility', 'hidden'); }
    function cercano(tt) {
      let lo = 0, hi = puntos.length - 1;
      while (lo < hi) { const mid = (lo + hi) >> 1; if (puntos[mid].t < tt) lo = mid + 1; else hi = mid; }
      if (lo > 0 && Math.abs(puntos[lo - 1].t - tt) < Math.abs(puntos[lo].t - tt)) lo--;
      return lo;
    }
    svg.addEventListener('pointermove', (e) => {
      const caja = svg.getBoundingClientRect();
      const vx = (e.clientX - caja.left) / caja.width * W;
      if (vx < M.l || vx > M.l + iw) return ocultar();
      mostrar(cercano(t0 + (vx - M.l) / iw * (t1 - t0)));
    });
    svg.addEventListener('pointerleave', ocultar);
    svg.addEventListener('focus', () => mostrar(idx));
    svg.addEventListener('blur', ocultar);
    svg.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') { mostrar(idx - 1); e.preventDefault(); }
      if (e.key === 'ArrowRight') { mostrar(idx + 1); e.preventDefault(); }
      if (e.key === 'Escape') ocultar();
    });
  }

  // ---------------- ALERTAS ----------------
  function dibujarAlertas(d) {
    const esp = d.flota.find(v => v.fuente === 'esp32');
    const pendReal = esp ? esp.alertas_abiertas : 0;
    const btn = $('atenderTodas');
    btn.hidden = !pendReal;
    btn.textContent = `Atender todas de ${esp ? esp.eco : ''} (${fmt(pendReal)})`;
    btn.onclick = async () => {
      if (!confirm(`¿Marcar como atendidas las ${pendReal} alertas de ${esp.eco}?`)) return;
      try {
        const r = await api('/api/alertas/atender-todas?' + new URLSearchParams({ codigo: esp.dispositivo }), { method: 'PATCH' });
        aviso(`${r.atendidas} alertas atendidas`);
      } catch (e) { aviso('No se pudieron atender: ' + e.message, 'critico'); }
      cargar();
    };

    if (!d.alertas.length) {
      $('tablaAlertas').replaceChildren(h('tr', {}, h('td', { colspan: 5 }, h('span', { class: 'insignia' }, estado('ok'), 'Sin alertas en las últimas 24 horas'))));
      return;
    }
    $('tablaAlertas').replaceChildren(...d.alertas.map(a => {
      let est;
      if (a.simulada) est = a.activa ? h('span', { class: 'insignia' }, estado('serio', 14), 'Activa', h('span', { class: 'simulada' }, 'simulada'))
                                     : h('span', { class: 'insignia' }, estado('ok', 14), 'Resuelta', h('span', { class: 'simulada' }, 'simulada'));
      else if (a.atendida) est = h('span', { class: 'insignia' }, estado('ok', 14), 'Atendida');
      else est = h('button', { type: 'button', class: 'boton chico', onclick: async () => {
          try { await api(`/api/alertas/${a.id}/atender`, { method: 'PATCH' }); aviso('Alerta atendida'); }
          catch (e) { aviso('No se pudo atender: ' + e.message, 'critico'); }
          cargar();
        } }, 'Atender');
      const m = METRICAS[a.metrica];
      return h('tr', { class: a.atendida ? 'atendida' : null },
        h('td', { class: 'tenue', style: 'white-space:nowrap' }, fechaHora(a.t)),
        h('td', {}, h('b', {}, a.vehiculo)),
        h('td', {}, a.evento, a.valor != null && m ? h('span', { class: 'sub-celda' }, `${fmt(a.valor, m.dec)} ${m.unidad} · ${textoLimite(a.metrica)}`) : null),
        h('td', {}, h('span', { class: 'insignia' }, estado(SEVERIDAD[a.id_severidad] || 'serio', 14), a.severidad)),
        h('td', {}, est));
    }));
  }

  // ---------------- BITACORA ----------------
  function dibujarBitacora(d) {
    const v = seleccionado();
    const real = v.fuente === 'esp32';
    $('tituloBitacora').textContent = `Bitácora de ${v.eco}`;
    $('subBitacora').textContent = real
      ? `Últimas lecturas del ${v.dispositivo} y cómo se traducen al vehículo`
      : 'Últimos registros simulados';
    $('cabBitacora').replaceChildren(h('tr', {},
      h('th', {}, 'Hora'), h('th', { class: 'num' }, 'Vel.'), h('th', { class: 'num' }, 'Motor'), h('th', { class: 'num' }, 'Dist.'),
      h('th', { class: 'num' }, 'Gases'), h('th', { class: 'num' }, 'Comb.'), h('th', {}, real ? 'Sensores ESP32' : 'Estado')));
    const filas = d.seleccionado.recientes;
    if (!filas.length) {
      $('tablaBitacora').replaceChildren(h('tr', {}, h('td', { colspan: 7, class: 'tenue' }, 'Sin registros')));
      return;
    }
    $('tablaBitacora').replaceChildren(...filas.map(r => {
      const s = r.sensores;
      const ultima = real
        ? h('td', { class: 'tenue', style: 'white-space:nowrap' },
            s ? `${conUnidad(s.temperatura_c, 1, '°C')} · ${conUnidad(s.humedad_pct, 0, '%')} · ${conUnidad(s.distancia_cm, 0, 'cm')} · ${fmt(s.gas_adc)} ADC` : '—')
        : h('td', {}, ['velocidad_kmh', 'temp_motor_c', 'combustible_pct', 'distancia_m', 'gases_ppm'].some(k => fuera(k, r[k]))
            ? h('span', { class: 'insignia' }, estado('serio', 14), 'Alerta') : h('span', { class: 'insignia' }, estado('ok', 14), 'Normal'));
      const celda = (k, dec, u) => h('td', { class: 'num', style: fuera(k, r[k]) ? 'font-weight:700' : null }, conUnidad(r[k], dec, u));
      return h('tr', {},
        h('td', { class: 'tenue num' }, horaCorta(r.t)),
        celda('velocidad_kmh', 0, 'km/h'), celda('temp_motor_c', 1, '°C'), celda('distancia_m', 1, 'm'),
        celda('gases_ppm', 0, 'ppm'), celda('combustible_pct', 0, '%'), ultima);
    }));
  }

  // ---------------- EN VIVO ----------------
  function actualizarEnVivo() {
    const d = app.datos, el = $('enVivo');
    if (!d) return;
    const v = seleccionado();
    if (!app.vivo) { el.replaceChildren(estado('text-2', 14), h('b', {}, 'En pausa')); return; }
    if (v.fuente !== 'esp32') {
      el.replaceChildren(estado('info', 14), h('b', {}, 'Simulación en vivo'), v.ultima ? '' : '· sin telemetría');
      return;
    }
    if (!v.ultima) { el.replaceChildren(estado('aviso', 14), h('b', {}, 'Esperando al ESP32')); return; }
    const edad = Math.max(0, Math.round((ahora() - v.ultima.t) / 1000));
    const hace = edad < 60 ? `hace ${edad} s` : edad < 3600 ? `hace ${Math.round(edad / 60)} min` : fechaHora(v.ultima.t);
    if (edad <= 15) el.replaceChildren(estado('good', 14), h('b', {}, 'ESP32 en línea'), `· ${hace}`);
    else if (edad <= 60) el.replaceChildren(estado('aviso', 14), h('b', {}, 'Señal con retraso'), `· ${hace}`);
    else el.replaceChildren(estado('critico', 14), h('b', {}, 'ESP32 sin señal'), `· última ${hace}`);
  }

  // ---------------- EVENTOS ----------------
  $('rangos').addEventListener('click', (e) => {
    const b = e.target.closest('button'); if (!b) return;
    app.minutos = Number(b.dataset.min);
    localStorage.setItem('flota.minutos', app.minutos);
    cargar();
  });
  let temporizador = null;
  function programar() {
    clearInterval(temporizador);
    if (app.vivo) temporizador = setInterval(cargar, INTERVALO_MS);
    const b = $('btnVivo');
    b.setAttribute('aria-pressed', String(app.vivo));
    b.replaceChildren(ic(app.vivo ? 'actividad' : 'reloj', 16), app.vivo ? 'Pausar' : 'Reanudar');
    actualizarEnVivo();
  }
  $('btnVivo').addEventListener('click', () => { app.vivo = !app.vivo; programar(); if (app.vivo) cargar(); });
  let rz = null;
  window.addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(dibujar, 150); });
  window.addEventListener('cambio-tema', dibujar);
  setInterval(actualizarEnVivo, 1000);

  cargar();
  programar();
})();
</script>
@endverbatim
@endpush
