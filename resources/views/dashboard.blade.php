<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Monitoreo ambiental del aula</title>
@verbatim
<style>
  .viz-root {
    color-scheme: light;
    --page:           #f9f9f9;
    --surface-1:      #ffffff;
    --text-primary:   #191919;
    --text-secondary: #666666;
    --grid:           #e7e7e7;
    --axis:           #c2c2c2;
    --border:         rgba(11,11,11,0.10);
    --wash:           rgba(11,11,11,0.04);
    --series-1:       #257de0;
    --good:           #0aac23;
    --warning:        #fbb315;
    --serious:        #f18a59;
    --critical:       #dc3c3d;
    --good-text:      #006c10;
  }
  @media (prefers-color-scheme: dark) {
    :root:where(:not([data-theme="light"])) .viz-root {
      color-scheme: dark;
      --page:           #0b0b0b;
      --surface-1:      #191919;
      --text-primary:   #efefef;
      --text-secondary: #9c9c9c;
      --grid:           #303030;
      --axis:           #474747;
      --border:         rgba(255,255,255,0.10);
      --wash:           rgba(255,255,255,0.05);
      --series-1:       #338ced;
      --good-text:      #53c556;
    }
  }

  * { box-sizing: border-box; }
  body { margin: 0; }
  .viz-root {
    min-height: 100vh;
    background: var(--page);
    color: var(--text-primary);
    font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
    font-size: 14px;
    line-height: 1.4;
  }
  .contenedor { max-width: 1280px; margin: 0 auto; padding: 24px; }

  /* ENCABEZADO */
  header { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; justify-content: space-between; margin-bottom: 20px; }
  h1 { font-size: 22px; font-weight: 600; margin: 0 0 4px; }
  .subtitulo { color: var(--text-secondary); margin: 0; }
  .en-vivo { display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 8px; background: var(--surface-1); border: 1px solid var(--border); }
  .en-vivo .detalle { color: var(--text-secondary); }

  /* FILTROS */
  .filtros { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-bottom: 20px; }
  select, .segmento button, .boton {
    font: inherit; color: var(--text-primary); background: var(--surface-1);
    border: 1px solid var(--border); border-radius: 8px; padding: 7px 12px; cursor: pointer;
  }
  .segmento { display: inline-flex; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; background: var(--surface-1); }
  .segmento button { border: 0; border-radius: 0; border-right: 1px solid var(--border); }
  .segmento button:last-child { border-right: 0; }
  .segmento button:hover, .boton:hover, select:hover { background: var(--wash); }
  .segmento button[aria-pressed="true"] { font-weight: 600; box-shadow: inset 0 -2px 0 var(--text-primary); }
  .interruptor { display: inline-flex; gap: 6px; align-items: center; color: var(--text-secondary); cursor: pointer; }
  .periodo { margin-left: auto; color: var(--text-secondary); }

  /* ESTADO */
  .estado { display: flex; gap: 14px; align-items: flex-start; padding: 16px 18px; border-radius: 12px; background: var(--surface-1); border: 1px solid var(--border); margin-bottom: 20px; }
  .estado .titulo { font-size: 18px; font-weight: 600; }
  .estado ul { margin: 6px 0 0; padding: 0; list-style: none; display: grid; gap: 4px; }
  .estado li { display: flex; gap: 8px; align-items: center; }
  .icono { flex: none; display: inline-block; vertical-align: middle; }

  /* TARJETAS */
  .tarjetas { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin-bottom: 20px; }
  .tarjeta { background: var(--surface-1); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; }
  .tarjeta .etiqueta { color: var(--text-secondary); margin-bottom: 6px; }
  .tarjeta .valor { font-size: 28px; font-weight: 600; line-height: 1.1; }
  .tarjeta .valor small { font-size: 15px; font-weight: 400; color: var(--text-secondary); margin-left: 2px; }
  .tarjeta .nota { display: flex; gap: 6px; align-items: center; margin-top: 8px; color: var(--text-secondary); font-size: 13px; }

  /* GRAFICAS */
  .graficas { display: grid; grid-template-columns: repeat(auto-fit, minmax(440px, 1fr)); gap: 12px; margin-bottom: 20px; }
  .tarjeta-grafica { background: var(--surface-1); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px 8px; position: relative; }
  .tarjeta-grafica h2, .panel h2 { font-size: 15px; font-weight: 600; margin: 0; }
  .tarjeta-grafica .sub { color: var(--text-secondary); font-size: 13px; margin: 2px 0 6px; }
  .grafica { position: relative; }
  .grafica svg { display: block; width: 100%; overflow: visible; }
  .grafica svg:focus { outline: 2px solid var(--series-1); outline-offset: 2px; border-radius: 4px; }
  .grafica text { font-size: 11px; fill: var(--text-secondary); font-variant-numeric: tabular-nums; }
  .grafica .valor-final { fill: var(--text-primary); font-weight: 600; font-size: 12px; }
  .vacio { height: 220px; display: grid; place-items: center; color: var(--text-secondary); }
  .tooltip {
    position: absolute; pointer-events: none; z-index: 5; min-width: 150px;
    background: var(--surface-1); border: 1px solid var(--border); border-radius: 8px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.12); padding: 8px 10px; font-size: 12px;
  }
  .tooltip .hora { color: var(--text-secondary); margin-bottom: 4px; }
  .tooltip .fila { display: flex; align-items: center; gap: 8px; }
  .tooltip .clave { width: 12px; height: 2px; border-radius: 1px; background: var(--series-1); }
  .tooltip strong { font-size: 14px; }
  .tooltip .nombre { color: var(--text-secondary); }
  .tooltip .extra { display: flex; gap: 6px; align-items: center; margin-top: 4px; color: var(--text-secondary); }

  /* TABLAS */
  .paneles { display: grid; grid-template-columns: repeat(auto-fit, minmax(440px, 1fr)); gap: 12px; }
  .panel { background: var(--surface-1); border: 1px solid var(--border); border-radius: 12px; padding: 14px 16px; overflow-x: auto; }
  .panel .sub { color: var(--text-secondary); font-size: 13px; margin: 2px 0 10px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th { text-align: left; font-weight: 500; color: var(--text-secondary); padding: 6px 8px; border-bottom: 1px solid var(--axis); white-space: nowrap; }
  td { padding: 7px 8px; border-bottom: 1px solid var(--grid); vertical-align: middle; }
  td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
  td.hora { font-variant-numeric: tabular-nums; white-space: nowrap; color: var(--text-secondary); }
  .insignia { display: inline-flex; gap: 6px; align-items: center; white-space: nowrap; }
  tr.atendida td { color: var(--text-secondary); }
  .encabezado-panel { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
  .boton { padding: 4px 10px; font-size: 13px; }

  main { transition: opacity 0.2s; }
  main.cargando { opacity: 0.6; }
  .error { padding: 12px 16px; border-radius: 8px; border: 1px solid var(--critical); margin-bottom: 16px; display: flex; gap: 8px; align-items: center; }
  [hidden] { display: none !important; }

  @media (max-width: 560px) {
    .graficas, .paneles { grid-template-columns: 1fr; }
    .periodo { margin-left: 0; width: 100%; }
  }
</style>
@endverbatim
</head>
<body>
<div class="viz-root">
<div class="contenedor">

  <header>
    <div>
      <h1>Monitoreo ambiental del aula</h1>
      <p class="subtitulo" id="subtitulo">Cargando…</p>
    </div>
    <div class="en-vivo" id="enVivo" aria-live="polite"></div>
  </header>

  <div class="filtros">
    <div class="segmento" role="group" aria-label="Periodo" id="rangos">
      <button type="button" data-min="15">15 min</button>
      <button type="button" data-min="60">1 hora</button>
      <button type="button" data-min="1440">24 horas</button>
      <button type="button" data-min="10080">7 días</button>
    </div>
    <label>
      <span class="sr-only" hidden>Dispositivo</span>
      <select id="dispositivo" aria-label="Dispositivo"></select>
    </label>
    <label class="interruptor"><input type="checkbox" id="vivo" checked> Actualizar en vivo</label>
    <span class="periodo" id="periodo"></span>
  </div>

  <div class="error" id="error" hidden></div>

  <main id="main">
    <section class="estado" id="estado" aria-live="polite"></section>

    <section class="tarjetas" id="tarjetas"></section>

    <section class="graficas">
      <div class="tarjeta-grafica"><h2>Temperatura</h2><p class="sub" id="sub-temperatura_c"></p><div class="grafica" id="g-temperatura_c"></div></div>
      <div class="tarjeta-grafica"><h2>Humedad</h2><p class="sub" id="sub-humedad_pct"></p><div class="grafica" id="g-humedad_pct"></div></div>
      <div class="tarjeta-grafica"><h2>Distancia (ultrasónico)</h2><p class="sub" id="sub-distancia_cm"></p><div class="grafica" id="g-distancia_cm"></div></div>
      <div class="tarjeta-grafica"><h2>Nivel de gas (ADC)</h2><p class="sub" id="sub-gas_adc"></p><div class="grafica" id="g-gas_adc"></div></div>
    </section>

    <section class="paneles">
      <div class="panel">
        <div class="encabezado-panel">
          <div>
            <h2>Alertas</h2>
            <p class="sub">Las 10 más recientes, primero las que no se han atendido</p>
          </div>
          <button type="button" class="boton" id="atenderTodas" hidden>Atender todas</button>
        </div>
        <table>
          <thead><tr><th>Hora</th><th>Severidad</th><th>Descripción</th><th></th></tr></thead>
          <tbody id="tablaAlertas"></tbody>
        </table>
      </div>
      <div class="panel">
        <h2>Últimas lecturas recibidas</h2>
        <p class="sub">Las 15 más recientes, tal como llegan del ESP32</p>
        <table>
          <thead><tr><th>Hora</th><th class="num">Temp.</th><th class="num">Hum.</th><th class="num">Dist.</th><th class="num">Gas</th><th>Mov.</th><th>Estado</th></tr></thead>
          <tbody id="tablaLecturas"></tbody>
        </table>
      </div>
    </section>
  </main>

</div>
</div>

@verbatim
<script>
(() => {
  'use strict';

  // ---------- CONFIGURACION ----------
  const INTERVALO_MS = 3000;

  const METRICAS = {
    temperatura_c: { nombre: 'Temperatura', unidad: '°C', dec: 1 },
    humedad_pct:   { nombre: 'Humedad',     unidad: '%',  dec: 0 },
    distancia_cm:  { nombre: 'Distancia',   unidad: 'cm', dec: 1 },
    gas_adc:       { nombre: 'Gas',         unidad: 'ADC', dec: 0 },
  };

  const SEVERIDAD = {
    1: { estado: 'warning',  icono: 'aviso' },   // Baja
    2: { estado: 'serious',  icono: 'aviso' },   // Media
    3: { estado: 'critical', icono: 'critico' }, // Alta
  };

  const estadoApp = {
    minutos: Number(localStorage.getItem('aula.minutos')) || 60,
    codigo: localStorage.getItem('aula.codigo') || '',
    datos: null,
    desfase: 0,       // diferencia reloj servidor - navegador
    pidiendo: false,
  };

  const $ = (id) => document.getElementById(id);
  const fmt = (v, dec) => v == null ? '—'
    : Number(v).toLocaleString('es-MX', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  const conUnidad = (v, dec, u) => v == null ? '—' : `${fmt(v, dec)} ${u}`;
  const horaCorta =(t) => new Date(t).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  const fechaHora = (t) => new Date(t).toLocaleString('es-MX', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit' });

  // Crea elementos sin usar innerHTML (los textos vienen de la base de datos)
  function h(tag, attrs, ...hijos) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v == null || v === false) continue;
      if (k === 'class') el.className = v;
      else if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else el.setAttribute(k, v);
    }
    for (const c of hijos.flat()) {
      if (c == null || c === false) continue;
      el.append(c instanceof Node ? c : document.createTextNode(String(c)));
    }
    return el;
  }

  // ---------- ICONOS DE ESTADO (siempre junto a una etiqueta) ----------
  const SVG = 'http://www.w3.org/2000/svg';
  function s(tag, attrs) {
    const el = document.createElementNS(SVG, tag);
    for (const [k, v] of Object.entries(attrs || {})) el.setAttribute(k, v);
    return el;
  }
  function icono(tipo, color, tam = 16) {
    const svg = s('svg', { width: tam, height: tam, viewBox: '0 0 16 16', class: 'icono', 'aria-hidden': 'true' });
    const c = `var(--${color})`;
    if (tipo === 'ok') {
      svg.append(s('circle', { cx: 8, cy: 8, r: 7, fill: c }),
                 s('path', { d: 'M4.8 8.2l2.1 2.1 4.3-4.6', fill: 'none', stroke: '#fff', 'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
    } else if (tipo === 'aviso') {
      svg.append(s('path', { d: 'M8 1.5l7 12.5H1z', fill: c, 'stroke-linejoin': 'round' }),
                 s('path', { d: 'M8 6v3.6', stroke: '#0b0b0b', 'stroke-width': 1.6, 'stroke-linecap': 'round' }),
                 s('circle', { cx: 8, cy: 11.7, r: 0.95, fill: '#0b0b0b' }));
    } else if (tipo === 'critico') {
      svg.append(s('circle', { cx: 8, cy: 8, r: 7, fill: c }),
                 s('path', { d: 'M5.5 5.5l5 5M10.5 5.5l-5 5', stroke: '#fff', 'stroke-width': 1.8, 'stroke-linecap': 'round' }));
    } else if (tipo === 'punto') {
      svg.append(s('circle', { cx: 8, cy: 8, r: 4, fill: c }));
    }
    return svg;
  }
  const insignia = (tipo, color, texto) => h('span', { class: 'insignia' }, icono(tipo, color), texto);

  // ---------- LIMITES ----------
  function fueraDeLimite(clave, valor, limites) {
    const l = limites[clave];
    if (!l || valor == null) return false;
    return l.tipo === 'max' ? valor > l.valor : valor < l.valor;
  }
  function textoLimite(clave, limites) {
    const l = limites[clave], m = METRICAS[clave];
    if (!l) return '';
    return (l.tipo === 'max' ? 'Alerta arriba de ' : 'Alerta debajo de ') + fmt(l.valor, 0) + ' ' + m.unidad;
  }

  // ---------- PETICION DE DATOS ----------
  async function cargar() {
    if (estadoApp.pidiendo) return;
    estadoApp.pidiendo = true;
    const lento = setTimeout(() => $('main').classList.add('cargando'), 400);
    try {
      const params = new URLSearchParams({ minutos: estadoApp.minutos });
      if (estadoApp.codigo) params.set('codigo', estadoApp.codigo);
      const r = await fetch('/api/dashboard?' + params, { headers: { Accept: 'application/json' } });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      const d = await r.json();
      estadoApp.datos = d;
      estadoApp.desfase = d.ahora - Date.now();
      estadoApp.codigo = d.dispositivo.codigo;
      $('error').hidden = true;
      dibujar();
    } catch (e) {
      const err = $('error');
      err.replaceChildren(icono('critico', 'critical'), 'No se pudieron cargar los datos del servidor (' + e.message + '). Revisa que "php artisan serve" siga corriendo.');
      err.hidden = false;
    } finally {
      clearTimeout(lento);
      $('main').classList.remove('cargando');
      estadoApp.pidiendo = false;
    }
  }

  // ---------- DIBUJAR TODO ----------
  function dibujar() {
    const d = estadoApp.datos;
    if (!d) return;

    // Selector de dispositivos
    const sel = $('dispositivo');
    sel.replaceChildren(...d.dispositivos.map(x =>
      h('option', { value: x.codigo, selected: x.codigo === d.dispositivo.codigo ? 'selected' : null },
        `${x.codigo} · ${x.ubicacion}${x.estatus === 'Inactivo' ? ' (inactivo)' : ''}`)));

    $('subtitulo').textContent = `${d.dispositivo.ubicacion} · ${d.dispositivo.codigo}`;

    for (const b of $('rangos').querySelectorAll('button')) {
      b.setAttribute('aria-pressed', String(Number(b.dataset.min) === d.minutos));
    }

    const r = d.resumen;
    const pct = r.lecturas ? Math.round(r.en_alerta / r.lecturas * 100) : 0;
    $('periodo').textContent = `${r.lecturas.toLocaleString('es-MX')} lecturas en el periodo · ${r.en_alerta.toLocaleString('es-MX')} en alerta (${pct} %)`
      + (d.agrupado_seg ? ` · promedios cada ${d.agrupado_seg / 60} min` : '');

    dibujarEstado(d);
    dibujarTarjetas(d);
    for (const clave of Object.keys(METRICAS)) {
      $('sub-' + clave).textContent = textoLimite(clave, d.limites);
      graficaLinea($('g-' + clave), clave, d);
    }
    dibujarAlertas(d);
    dibujarLecturas(d);
    actualizarEnVivo();
  }

  function dibujarEstado(d) {
    const el = $('estado');
    const u = d.ultima;
    if (!u) {
      el.replaceChildren(icono('aviso', 'warning', 24), h('div', {}, h('div', { class: 'titulo' }, 'Sin lecturas todavía'),
        h('div', { class: 'subtitulo' }, 'Este dispositivo aún no ha enviado datos.')));
      return;
    }
    if (u.estatus === 'Alerta') {
      const lista = h('ul', {}, u.alertas.map(a => {
        const sev = SEVERIDAD[{ Baja: 1, Media: 2, Alta: 3 }[a.severidad]] || SEVERIDAD[2];
        return h('li', {}, icono(sev.icono, sev.estado), `${a.descripcion} — severidad ${a.severidad.toLowerCase()}`);
      }));
      el.replaceChildren(icono('aviso', 'serious', 24), h('div', {},
        h('div', { class: 'titulo' }, 'Aula en alerta'),
        h('div', { class: 'subtitulo' }, `Última lectura: ${fechaHora(u.t)}`), lista));
    } else {
      el.replaceChildren(icono('ok', 'good', 24), h('div', {},
        h('div', { class: 'titulo' }, u.estatus === 'Normal' ? 'Aula en condiciones normales' : 'Lectura ' + u.estatus.toLowerCase()),
        h('div', { class: 'subtitulo' }, `Última lectura: ${fechaHora(u.t)}`)));
    }
  }

  function dibujarTarjetas(d) {
    const u = d.ultima ? d.ultima.datos : {};
    const tarjetas = Object.entries(METRICAS).map(([clave, m]) => {
      const v = u[clave];
      const fuera = fueraDeLimite(clave, v, d.limites);
      const nota = v == null
        ? insignia('aviso', 'warning', 'Sin dato del sensor')
        : fuera ? insignia('aviso', 'serious', 'Fuera de límite') : insignia('ok', 'good', 'Dentro del límite');
      return h('div', { class: 'tarjeta' },
        h('div', { class: 'etiqueta' }, m.nombre),
        h('div', { class: 'valor' }, fmt(v, m.dec), h('small', {}, m.unidad)),
        h('div', { class: 'nota' }, nota));
    });

    tarjetas.push(h('div', { class: 'tarjeta' },
      h('div', { class: 'etiqueta' }, 'Movimiento'),
      h('div', { class: 'valor' }, u.movimiento == null ? '—' : u.movimiento ? 'Detectado' : 'Sin movimiento'),
      h('div', { class: 'nota' }, 'Sensor PIR, solo informativo')));

    const p = d.resumen.alertas_pendientes;
    tarjetas.push(h('div', { class: 'tarjeta' },
      h('div', { class: 'etiqueta' }, 'Alertas sin atender'),
      h('div', { class: 'valor' }, p.toLocaleString('es-MX')),
      h('div', { class: 'nota' }, p ? insignia('aviso', 'warning', 'Revisa la tabla de alertas') : insignia('ok', 'good', 'Todo atendido'))));

    $('tarjetas').replaceChildren(...tarjetas);
  }

  // ---------- GRAFICA DE LINEA ----------
  function ticksBonitos(min, max, cuantos = 4) {
    const rango = max - min || 1;
    const paso0 = rango / cuantos;
    const mag = Math.pow(10, Math.floor(Math.log10(paso0)));
    const paso = [1, 2, 2.5, 5, 10].map(f => f * mag).find(p => p >= paso0) || 10 * mag;
    const ini = Math.floor(min / paso) * paso, fin = Math.ceil(max / paso) * paso;
    const t = [];
    for (let v = ini; v <= fin + paso / 2; v += paso) t.push(+v.toFixed(10));
    return t;
  }

  const PASOS_X = [60e3, 2*60e3, 5*60e3, 10*60e3, 15*60e3, 30*60e3, 3600e3, 2*3600e3, 3*3600e3, 6*3600e3, 12*3600e3, 86400e3];
  function ticksTiempo(t0, t1, maxTicks) {
    const paso = PASOS_X.find(p => (t1 - t0) / p <= maxTicks) || 86400e3;
    const offset = new Date().getTimezoneOffset() * 60e3; // alinear a la hora local
    const t = [];
    for (let v = Math.ceil((t0 - offset) / paso) * paso + offset; v <= t1; v += paso) t.push(v);
    return { t, paso };
  }
  function etiquetaTiempo(v, paso) {
    const f = new Date(v);
    if (paso >= 86400e3) return f.toLocaleDateString('es-MX', { weekday: 'short', day: 'numeric' });
    return f.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
  }

  function graficaLinea(cont, clave, d) {
    const m = METRICAS[clave];
    const lim = d.limites[clave];
    const puntos = d.serie.filter(p => p[clave] != null);

    cont.replaceChildren();
    if (!puntos.length) {
      cont.append(h('div', { class: 'vacio' }, 'Sin lecturas en este periodo'));
      return;
    }

    const W = Math.max(cont.clientWidth, 280), H = 230;
    const M = { t: 14, r: 58, b: 26, l: 46 };
    const iw = W - M.l - M.r, ih = H - M.t - M.b;

    // Ventana de tiempo fija: muestra como van llegando los datos
    const ahora = Date.now() + estadoApp.desfase;
    const t0 = ahora - d.minutos * 60e3, t1 = ahora;
    const x = (t) => M.l + (t - t0) / (t1 - t0) * iw;

    const valores = puntos.map(p => p[clave]);
    if (lim) valores.push(lim.valor);
    let vmin = Math.min(...valores), vmax = Math.max(...valores);
    const pad = (vmax - vmin) * 0.1 || Math.abs(vmax) * 0.1 || 1;
    // Humedad, distancia y gas nunca son negativos; humedad maximo 100
    let bajo = vmin - pad, alto = vmax + pad;
    if (clave !== 'temperatura_c') bajo = Math.max(0, bajo);
    if (clave === 'humedad_pct') alto = Math.min(100, alto);
    let ty = ticksBonitos(bajo, alto);
    if (clave !== 'temperatura_c') ty = ty.filter(v => v >= 0);
    if (clave === 'humedad_pct') ty = ty.filter(v => v <= 100);
    const y0 = ty[0], y1 = ty[ty.length - 1];
    const decTicks = (ty[1] - ty[0]) % 1 ? 1 : 0;
    const y = (v) => M.t + ih - (v - y0) / (y1 - y0) * ih;

    const svg = s('svg', { viewBox: `0 0 ${W} ${H}`, height: H, tabindex: 0, role: 'img',
      'aria-label': `${m.nombre}: gráfica de las lecturas del periodo. Usa las flechas para recorrer los valores.` });

    // Rejilla y eje Y
    for (const v of ty) {
      svg.append(s('line', { x1: M.l, x2: M.l + iw, y1: y(v), y2: y(v), stroke: v === y0 ? 'var(--axis)' : 'var(--grid)', 'stroke-width': 1, 'shape-rendering': 'crispEdges' }));
      const txt = s('text', { x: M.l - 8, y: y(v) + 4, 'text-anchor': 'end' });
      txt.textContent = fmt(v, decTicks);
      svg.append(txt);
    }

    // Eje X
    const { t: tx, paso } = ticksTiempo(t0, t1, Math.max(2, Math.floor(iw / 90)));
    for (const v of tx) {
      const txt = s('text', { x: x(v), y: H - 6, 'text-anchor': 'middle' });
      txt.textContent = etiquetaTiempo(v, paso);
      svg.append(txt);
    }

    // Limite (linea punteada = umbral)
    if (lim && lim.valor >= y0 && lim.valor <= y1) {
      svg.append(s('line', { x1: M.l, x2: M.l + iw, y1: y(lim.valor), y2: y(lim.valor), stroke: 'var(--text-secondary)', 'stroke-width': 1, 'stroke-dasharray': '4 3' }));
      // Etiqueta a la izquierda: los datos nuevos llegan por la derecha
      const txt = s('text', { x: M.l + 4, y: y(lim.valor) - 5, 'text-anchor': 'start' });
      txt.textContent = (lim.tipo === 'max' ? 'máx ' : 'mín ') + fmt(lim.valor, 0) + ' ' + m.unidad;
      svg.append(txt);
    }

    // Segmentos: se corta la linea si dejaron de llegar datos
    const hueco = d.agrupado_seg ? d.agrupado_seg * 2500 : 20e3;
    const segmentos = [];
    let actual = [];
    for (const p of puntos) {
      if (actual.length && p.t - actual[actual.length - 1].t > hueco) { segmentos.push(actual); actual = []; }
      actual.push(p);
    }
    if (actual.length) segmentos.push(actual);

    const base = M.t + ih;
    for (const seg of segmentos) {
      const linea = seg.map((p, i) => `${i ? 'L' : 'M'}${x(p.t).toFixed(1)},${y(p[clave]).toFixed(1)}`).join('');
      if (seg.length > 1) {
        svg.append(s('path', { d: `${linea}L${x(seg[seg.length - 1].t).toFixed(1)},${base}L${x(seg[0].t).toFixed(1)},${base}Z`, fill: 'var(--series-1)', 'fill-opacity': 0.1 }));
        svg.append(s('path', { d: linea, fill: 'none', stroke: 'var(--series-1)', 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }));
      } else {
        svg.append(s('circle', { cx: x(seg[0].t), cy: y(seg[0][clave]), r: 3, fill: 'var(--series-1)' }));
      }
    }

    // Puntos fuera de limite
    for (const p of puntos) {
      if (fueraDeLimite(clave, p[clave], d.limites)) {
        svg.append(s('circle', { cx: x(p.t), cy: y(p[clave]), r: 4, fill: 'var(--critical)', stroke: 'var(--surface-1)', 'stroke-width': 2 }));
      }
    }

    // Ultimo valor
    const ult = puntos[puntos.length - 1];
    svg.append(s('circle', { cx: x(ult.t), cy: y(ult[clave]), r: 4.5, fill: 'var(--series-1)', stroke: 'var(--surface-1)', 'stroke-width': 2 }));
    const etq = s('text', { x: x(ult.t) + 9, y: y(ult[clave]) + 4, class: 'valor-final' });
    etq.textContent = fmt(ult[clave], m.dec);
    svg.append(etq);

    // Capa interactiva: linea vertical + tooltip
    const cruz = s('line', { y1: M.t, y2: base, stroke: 'var(--axis)', 'stroke-width': 1, visibility: 'hidden' });
    const foco = s('circle', { r: 5, fill: 'var(--series-1)', stroke: 'var(--surface-1)', 'stroke-width': 2, visibility: 'hidden' });
    const capa = s('rect', { x: M.l, y: M.t, width: iw, height: ih, fill: 'transparent' });
    svg.append(cruz, foco, capa);
    cont.append(svg);

    const tip = h('div', { class: 'tooltip', hidden: 'hidden' });
    cont.append(tip);
    let indice = puntos.length - 1;

    function mostrar(i) {
      indice = Math.max(0, Math.min(puntos.length - 1, i));
      const p = puntos[indice];
      const px = x(p.t), py = y(p[clave]);
      cruz.setAttribute('x1', px); cruz.setAttribute('x2', px); cruz.setAttribute('visibility', 'visible');
      foco.setAttribute('cx', px); foco.setAttribute('cy', py); foco.setAttribute('visibility', 'visible');

      const fuera = fueraDeLimite(clave, p[clave], d.limites);
      tip.replaceChildren(
        h('div', { class: 'hora' }, fechaHora(p.t)),
        h('div', { class: 'fila' }, h('span', { class: 'clave' }), h('strong', {}, `${fmt(p[clave], m.dec)} ${m.unidad}`), h('span', { class: 'nombre' }, m.nombre)),
        p.n > 1 ? h('div', { class: 'extra' }, `Promedio de ${p.n} lecturas`) : null,
        fuera ? h('div', { class: 'extra' }, icono('aviso', 'serious', 14), 'Fuera de límite') : null,
      );
      tip.hidden = false;
      const escala = cont.clientWidth / W;
      const izq = px * escala + 12;
      tip.style.left = (izq + tip.offsetWidth > cont.clientWidth ? px * escala - tip.offsetWidth - 12 : izq) + 'px';
      tip.style.top = Math.max(0, py * escala - tip.offsetHeight / 2) + 'px';
    }
    function ocultar() {
      tip.hidden = true;
      cruz.setAttribute('visibility', 'hidden');
      foco.setAttribute('visibility', 'hidden');
    }
    function masCercano(tObjetivo) {
      let lo = 0, hi = puntos.length - 1;
      while (lo < hi) { const mid = (lo + hi) >> 1; if (puntos[mid].t < tObjetivo) lo = mid + 1; else hi = mid; }
      if (lo > 0 && Math.abs(puntos[lo - 1].t - tObjetivo) < Math.abs(puntos[lo].t - tObjetivo)) lo--;
      return lo;
    }

    svg.addEventListener('pointermove', (e) => {
      const caja = svg.getBoundingClientRect();
      const vx = (e.clientX - caja.left) / caja.width * W;
      if (vx < M.l || vx > M.l + iw) return ocultar();
      mostrar(masCercano(t0 + (vx - M.l) / iw * (t1 - t0)));
    });
    svg.addEventListener('pointerleave', ocultar);
    svg.addEventListener('focus', () => mostrar(indice));
    svg.addEventListener('blur', ocultar);
    svg.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') { mostrar(indice - 1); e.preventDefault(); }
      if (e.key === 'ArrowRight') { mostrar(indice + 1); e.preventDefault(); }
      if (e.key === 'Escape') ocultar();
    });
  }

  // ---------- TABLAS ----------
  function dibujarAlertas(d) {
    const cuerpo = $('tablaAlertas');
    const pendientes = d.resumen.alertas_pendientes;
    const botonTodas = $('atenderTodas');
    botonTodas.hidden = pendientes === 0;
    botonTodas.textContent = `Atender todas (${pendientes.toLocaleString('es-MX')})`;
    if (!d.alertas.length) {
      cuerpo.replaceChildren(h('tr', {}, h('td', { colspan: 4 }, insignia('ok', 'good', 'No hay alertas registradas'))));
      return;
    }
    cuerpo.replaceChildren(...d.alertas.map(a => {
      const sev = SEVERIDAD[a.id_severidad] || SEVERIDAD[2];
      const accion = a.atendida
        ? insignia('ok', 'good', 'Atendida')
        : h('button', { class: 'boton', type: 'button', onclick: () => atender(a.id) }, 'Atender');
      return h('tr', { class: a.atendida ? 'atendida' : null },
        h('td', { class: 'hora' }, fechaHora(a.t)),
        h('td', {}, insignia(sev.icono, sev.estado, a.severidad)),
        h('td', {}, a.descripcion),
        h('td', {}, accion));
    }));
  }

  function dibujarLecturas(d) {
    const cuerpo = $('tablaLecturas');
    if (!d.recientes.length) {
      cuerpo.replaceChildren(h('tr', {}, h('td', { colspan: 7 }, 'Sin lecturas')));
      return;
    }
    cuerpo.replaceChildren(...d.recientes.map(r => {
      const x = r.datos || {};
      const est = r.estatus === 'Alerta' ? insignia('aviso', 'serious', 'Alerta')
        : r.estatus === 'Normal' ? insignia('ok', 'good', 'Normal')
        : insignia('aviso', 'warning', r.estatus);
      return h('tr', {},
        h('td', { class: 'hora' }, horaCorta(r.t)),
        h('td', { class: 'num' }, conUnidad(x.temperatura_c, 1, '°C')),
        h('td', { class: 'num' }, conUnidad(x.humedad_pct, 0, '%')),
        h('td', { class: 'num' }, conUnidad(x.distancia_cm, 1, 'cm')),
        h('td', { class: 'num' }, fmt(x.gas_adc, 0)),
        h('td', {}, x.movimiento ? 'Sí' : 'No'),
        h('td', {}, est));
    }));
  }

  async function atender(id) {
    try {
      const r = await fetch(`/api/alertas/${id}/atender`, { method: 'PATCH', headers: { Accept: 'application/json' } });
      if (!r.ok) throw new Error('HTTP ' + r.status);
    } catch (e) {
      alert('No se pudo marcar la alerta como atendida: ' + e.message);
    }
    cargar();
  }

  $('atenderTodas').addEventListener('click', async () => {
    const codigo = estadoApp.codigo;
    if (!confirm(`¿Marcar como atendidas todas las alertas de ${codigo}?`)) return;
    try {
      const r = await fetch('/api/alertas/atender-todas?' + new URLSearchParams({ codigo }),
        { method: 'PATCH', headers: { Accept: 'application/json' } });
      if (!r.ok) throw new Error('HTTP ' + r.status);
    } catch (e) {
      alert('No se pudieron marcar las alertas: ' + e.message);
    }
    cargar();
  });

  // ---------- INDICADOR "EN VIVO" ----------
  function actualizarEnVivo() {
    const d = estadoApp.datos, el = $('enVivo');
    if (!d) return;
    if (!d.ultima) {
      el.replaceChildren(insignia('aviso', 'warning', 'Esperando datos'));
      return;
    }
    const edad = Math.max(0, Math.round((Date.now() + estadoApp.desfase - d.ultima.t) / 1000));
    const hace = edad < 60 ? `hace ${edad} s` : edad < 3600 ? `hace ${Math.round(edad / 60)} min` : `el ${fechaHora(d.ultima.t)}`;

    // Lecturas por minuto segun las ultimas recibidas
    let ritmo = '';
    const rec = d.recientes;
    if (rec.length > 1) {
      const lapso = rec[0].t - rec[rec.length - 1].t;
      if (lapso > 0) ritmo = ` · ${(((rec.length - 1) / lapso) * 60e3).toLocaleString('es-MX', { maximumFractionDigits: 0 })} lecturas/min`;
    }

    let estado;
    if (edad <= 15) estado = insignia('punto', 'good', 'Recibiendo datos');
    else if (edad <= 60) estado = insignia('aviso', 'warning', 'Datos con retraso');
    else estado = insignia('critico', 'critical', 'Sin datos del ESP32');

    el.replaceChildren(estado, h('span', { class: 'detalle' }, `Última lectura ${hace}${edad <= 60 ? ritmo : ''}`));
  }

  // ---------- EVENTOS ----------
  $('rangos').addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    estadoApp.minutos = Number(b.dataset.min);
    localStorage.setItem('aula.minutos', estadoApp.minutos);
    cargar();
  });
  $('dispositivo').addEventListener('change', (e) => {
    estadoApp.codigo = e.target.value;
    localStorage.setItem('aula.codigo', estadoApp.codigo);
    cargar();
  });

  let temporizador = null;
  function programar() {
    clearInterval(temporizador);
    if ($('vivo').checked) temporizador = setInterval(cargar, INTERVALO_MS);
  }
  $('vivo').addEventListener('change', programar);

  let redimension = null;
  window.addEventListener('resize', () => {
    clearTimeout(redimension);
    redimension = setTimeout(dibujar, 150);
  });
  setInterval(actualizarEnVivo, 1000);

  cargar();
  programar();
})();
</script>
@endverbatim
</body>
</html>
