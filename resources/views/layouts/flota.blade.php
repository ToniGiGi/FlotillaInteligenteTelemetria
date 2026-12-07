<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('titulo') · Flotilla Inteligente</title>
@verbatim
<script>
  // Tema antes de pintar (claro por defecto)
  const temaUrl = new URLSearchParams(location.search).get('tema');
  if (temaUrl === 'dark' || temaUrl === 'light') localStorage.setItem('flota.tema', temaUrl);
  document.documentElement.dataset.theme = localStorage.getItem('flota.tema') || 'light';
  if (localStorage.getItem('flota.sidebar') === 'colapsado') document.documentElement.classList.add('sb-colapsado');
</script>
<style>
  /* ============ TOKENS ============ */
  :root {
    color-scheme: light;
    --page:        #f4f6fa;
    --surface:     #ffffff;
    --surface-2:   #f7f9fc;
    --text:        #0f1b2d;
    --text-2:      #5b6b82;
    --border:      #e3e8ef;
    --grid:        #edf0f5;
    --axis:        #c5cdd8;
    --wash:        rgba(15, 27, 45, 0.04);
    --primary:     #0047AB;
    --primary-txt: #ffffff;
    --primary-soft:rgba(0, 71, 171, 0.08);
    --sidebar:     #00173A;
    --sombra:      0 1px 2px rgba(16, 24, 40, 0.04), 0 1px 3px rgba(16, 24, 40, 0.06);

    /* Un color fijo por metrica (paleta categorica validada) */
    --m-velocidad: #257de0;
    --m-temp:      #f47230;
    --m-comb:      #00b894;
    --m-dist:      #6a4ce2;
    --m-gases:     #ee7fac;
    --m-hum:       #f2a600;
    --m-bat:       #0047AB;

    /* Estados (reservados, siempre con icono y texto) */
    --good:     #0aac23;
    --warning:  #fbb315;
    --serious:  #f18a59;
    --critical: #dc3c3d;
    --info:     #257de0;
  }
  :root[data-theme="dark"] {
    color-scheme: dark;
    --page:        #0b1220;
    --surface:     #111a2b;
    --surface-2:   #16213a;
    --text:        #e7edf6;
    --text-2:      #93a1b8;
    --border:      rgba(255, 255, 255, 0.09);
    --grid:        #1e2a40;
    --axis:        #34435e;
    --wash:        rgba(255, 255, 255, 0.05);
    --primary:     #4D94FF;
    --primary-txt: #00173A;
    --primary-soft:rgba(77, 148, 255, 0.14);
    --sidebar:     #061128;
    --sombra:      0 1px 2px rgba(0, 0, 0, 0.3);

    --m-velocidad: #338ced;
    --m-temp:      #e76624;
    --m-comb:      #00a888;
    --m-dist:      #9887ef;
    --m-gases:     #e24d8b;
    --m-hum:       #d28e05;
    --m-bat:       #4D94FF;
    --info:        #338ced;
  }

  /* ============ BASE ============ */
  * { box-sizing: border-box; }
  html, body { margin: 0; height: 100%; }
  body {
    background: var(--page); color: var(--text);
    font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
    font-size: 14px; line-height: 1.45;
    -webkit-font-smoothing: antialiased;
  }
  a { color: inherit; text-decoration: none; }
  button, input, select { font: inherit; color: inherit; }
  [hidden] { display: none !important; }
  .ic { flex: none; display: inline-block; vertical-align: middle; }
  .num { font-variant-numeric: tabular-nums; }

  /* ============ ESTRUCTURA ============ */
  .app { display: flex; height: 100vh; overflow: hidden; }
  .sidebar {
    width: 248px; flex: none; display: flex; flex-direction: column;
    background: var(--sidebar); color: #e6f0ff;
    transition: width 0.25s ease; overflow: hidden;
  }
  .sb-colapsado .sidebar { width: 72px; }
  .marca { display: flex; align-items: center; gap: 10px; padding: 20px 18px 14px; white-space: nowrap; }
  .marca .logo {
    width: 36px; height: 36px; flex: none; border-radius: 10px; display: grid; place-items: center;
    background: linear-gradient(135deg, #0047AB, #338ced); color: #fff;
  }
  .marca b { display: block; font-size: 15px; letter-spacing: -0.01em; }
  .marca small { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: 0.12em; color: rgba(230, 240, 255, 0.55); }
  .sb-colapsado .marca { padding-left: 18px; }
  .sb-colapsado .marca div, .sb-colapsado .grupo-titulo, .sb-colapsado .nav-texto, .sb-colapsado .sb-pie-texto { opacity: 0; width: 0; }

  .nav { flex: 1; overflow-y: auto; padding: 8px 12px; }
  .grupo-titulo {
    padding: 16px 12px 6px; font-size: 11px; font-weight: 600; text-transform: uppercase;
    letter-spacing: 0.08em; color: rgba(230, 240, 255, 0.4); white-space: nowrap; transition: opacity 0.2s;
  }
  .nav a {
    display: flex; align-items: center; gap: 12px; padding: 9px 12px; margin: 2px 0;
    border-radius: 9px; color: rgba(230, 240, 255, 0.78); font-weight: 500; white-space: nowrap;
    transition: background 0.15s, color 0.15s;
  }
  .nav a:hover { background: rgba(255, 255, 255, 0.08); color: #fff; }
  .nav a[aria-current="page"] { background: rgba(255, 255, 255, 0.14); color: #fff; box-shadow: inset 3px 0 0 #4D94FF; }
  .nav-texto { transition: opacity 0.2s; overflow: hidden; }
  .sb-colapsado .nav a { justify-content: center; padding: 10px 0; gap: 0; }

  .sb-pie { border-top: 1px solid rgba(255, 255, 255, 0.08); padding: 14px 18px; display: flex; align-items: center; gap: 10px; white-space: nowrap; }
  .sb-pie .chip { width: 36px; height: 36px; flex: none; border-radius: 10px; display: grid; place-items: center; background: rgba(255, 255, 255, 0.08); }
  .sb-pie-texto { font-size: 12px; color: rgba(230, 240, 255, 0.6); transition: opacity 0.2s; overflow: hidden; }
  .sb-pie-texto b { display: block; color: #fff; font-size: 13px; }

  .principal { flex: 1; display: flex; flex-direction: column; min-width: 0; }
  .topbar {
    height: 60px; flex: none; display: flex; align-items: center; gap: 12px; padding: 0 24px;
    background: var(--surface); border-bottom: 1px solid var(--border);
  }
  .topbar .migas { display: flex; align-items: center; gap: 8px; color: var(--text-2); }
  .topbar .migas b { color: var(--text); font-weight: 600; }
  .topbar .espacio { flex: 1; }
  .boton-icono {
    width: 36px; height: 36px; display: grid; place-items: center; border-radius: 9px;
    border: 1px solid var(--border); background: var(--surface); cursor: pointer; color: var(--text-2);
  }
  .boton-icono:hover { background: var(--wash); color: var(--text); }
  .usuario { display: flex; align-items: center; gap: 10px; padding-left: 12px; border-left: 1px solid var(--border); }
  .avatar {
    width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; flex: none;
    font-size: 12px; font-weight: 700; color: #fff; background: var(--primary);
  }
  .usuario small { display: block; color: var(--text-2); font-size: 12px; }
  .contenido { flex: 1; overflow-y: auto; padding: 24px; }
  .ancho { max-width: 1440px; margin: 0 auto; }

  /* ============ COMPONENTES ============ */
  .encabezado { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
  .encabezado h1 { margin: 0; font-size: 24px; font-weight: 700; letter-spacing: -0.02em; }
  .encabezado p { margin: 4px 0 0; color: var(--text-2); }
  .acciones { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

  .tarjeta { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; box-shadow: var(--sombra); }
  .tarjeta-cuerpo { padding: 18px 20px; }
  .tarjeta-titulo { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 16px 20px 0; }
  .tarjeta-titulo h2 { margin: 0; font-size: 15px; font-weight: 600; }
  .tarjeta-titulo p { margin: 2px 0 0; color: var(--text-2); font-size: 13px; }

  .boton {
    display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 9px; cursor: pointer;
    border: 1px solid var(--border); background: var(--surface); font-weight: 500; white-space: nowrap;
  }
  .boton:hover { background: var(--wash); }
  .boton.primario { background: var(--primary); border-color: var(--primary); color: var(--primary-txt); }
  .boton.primario:hover { filter: brightness(1.08); }
  .boton.peligro { color: var(--critical); }
  .boton.chico { padding: 5px 10px; font-size: 13px; }
  .boton:disabled { opacity: 0.5; cursor: not-allowed; }

  .segmento { display: inline-flex; padding: 3px; gap: 2px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border); }
  .segmento button { border: 0; background: none; padding: 6px 12px; border-radius: 7px; cursor: pointer; color: var(--text-2); font-weight: 500; }
  .segmento button:hover { color: var(--text); }
  .segmento button[aria-pressed="true"] { background: var(--primary); color: var(--primary-txt); }

  .campo { display: flex; align-items: center; gap: 8px; padding: 0 12px; height: 38px; border-radius: 9px; border: 1px solid var(--border); background: var(--surface); color: var(--text-2); }
  .campo input { border: 0; outline: 0; background: none; height: 100%; min-width: 300px; color: var(--text); }
  select.campo { padding: 0 10px; color: var(--text); cursor: pointer; }
  .campo:focus-within, select.campo:focus { outline: 2px solid var(--primary-soft); border-color: var(--primary); }

  .pastilla { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; background: var(--wash); color: var(--text); }
  .pastilla .punto { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
  .p-ruta     { background: color-mix(in srgb, var(--info) 14%, transparent); }
  .p-ruta .punto { color: var(--info); }
  .p-ok       { background: color-mix(in srgb, var(--good) 14%, transparent); }
  .p-ok .punto { color: var(--good); }
  .p-aviso    { background: color-mix(in srgb, var(--warning) 20%, transparent); }
  .p-aviso .punto { color: var(--warning); }
  .p-serio    { background: color-mix(in srgb, var(--serious) 18%, transparent); }
  .p-serio .punto { color: var(--serious); }
  .p-critico  { background: color-mix(in srgb, var(--critical) 14%, transparent); }
  .p-critico .punto { color: var(--critical); }
  .p-neutro .punto { color: var(--text-2); }

  .insignia { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }

  .chip-icono { width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; flex: none;
    color: var(--c, var(--primary)); background: color-mix(in srgb, var(--c, var(--primary)) 13%, transparent); }

  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th { text-align: left; font-weight: 600; font-size: 12px; color: var(--text-2); padding: 10px 14px; background: var(--surface-2); border-bottom: 1px solid var(--border); white-space: nowrap; }
  td { padding: 11px 14px; border-bottom: 1px solid var(--border); vertical-align: middle; }
  tbody tr:last-child td { border-bottom: 0; }
  tbody tr:hover td { background: var(--wash); }
  td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  td b { white-space: nowrap; }
  td.tenue { color: var(--text-2); }
  .tabla-env { overflow-x: auto; }
  .sub-celda { display: block; color: var(--text-2); font-size: 12px; }
  .vacio { padding: 36px; text-align: center; color: var(--text-2); }

  /* Dialogo (formularios) */
  dialog { border: 0; padding: 0; border-radius: 16px; width: min(640px, calc(100vw - 32px)); background: var(--surface); color: var(--text); box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); }
  dialog::backdrop { background: rgba(2, 10, 25, 0.55); }
  .dlg-cab { display: flex; justify-content: space-between; align-items: center; padding: 18px 22px; border-bottom: 1px solid var(--border); }
  .dlg-cab h2 { margin: 0; font-size: 17px; }
  .dlg-cuerpo { padding: 18px 22px; display: grid; grid-template-columns: 1fr 1fr; gap: 14px; max-height: 65vh; overflow-y: auto; }
  .dlg-cuerpo label { display: grid; gap: 5px; font-size: 13px; font-weight: 500; }
  .dlg-cuerpo label.ancho2 { grid-column: 1 / -1; }
  .dlg-cuerpo input, .dlg-cuerpo select { height: 38px; padding: 0 10px; border-radius: 9px; border: 1px solid var(--border); background: var(--surface); }
  .dlg-cuerpo input:focus, .dlg-cuerpo select:focus { outline: 2px solid var(--primary-soft); border-color: var(--primary); }
  .dlg-cuerpo .error-campo { color: var(--critical); font-size: 12px; font-weight: 400; }
  .dlg-pie { display: flex; justify-content: flex-end; gap: 10px; padding: 14px 22px; border-top: 1px solid var(--border); background: var(--surface-2); border-radius: 0 0 16px 16px; }

  /* Avisos flotantes */
  .avisos { position: fixed; right: 20px; bottom: 20px; display: grid; gap: 8px; z-index: 50; }
  .aviso { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 10px; background: var(--surface); border: 1px solid var(--border); box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15); animation: entra 0.2s ease; }
  @keyframes entra { from { transform: translateY(8px); opacity: 0; } }

  .error-carga { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; border: 1px solid var(--critical); background: color-mix(in srgb, var(--critical) 6%, var(--surface)); }

  @media (max-width: 900px) {
    .sidebar { width: 72px; }
    .marca div, .grupo-titulo, .nav-texto, .sb-pie-texto { opacity: 0; width: 0; }
    .nav a { justify-content: center; padding: 10px 0; gap: 0; }
    .usuario div { display: none; }
    .contenido { padding: 16px; }
    .dlg-cuerpo { grid-template-columns: 1fr; }
  }
</style>
@endverbatim
@stack('estilos')
</head>
<body>
<div class="app">
  <aside class="sidebar" aria-label="Menú principal">
    <div class="marca">
      <span class="logo"><span data-ic="truck" data-tam="20"></span></span>
      <div><b>Flotilla Inteligente</b><small>Telemetría IoT</small></div>
    </div>

    <nav class="nav">
      <div class="grupo-titulo">Principal</div>
      <a href="/dashboard" title="Dashboard" @if(request()->is('dashboard')) aria-current="page" @endif>
        <span data-ic="dashboard"></span><span class="nav-texto">Dashboard</span>
      </a>
      <div class="grupo-titulo">Operación</div>
      <a href="/vehiculos" title="Vehículos" @if(request()->is('vehiculos')) aria-current="page" @endif>
        <span data-ic="truck"></span><span class="nav-texto">Vehículos</span>
      </a>
      <div class="grupo-titulo">Personas</div>
      <a href="/empleados" title="Empleados" @if(request()->is('empleados')) aria-current="page" @endif>
        <span data-ic="users"></span><span class="nav-texto">Empleados</span>
      </a>
    </nav>

    <div class="sb-pie">
      <span class="chip"><span data-ic="cpu"></span></span>
      <div class="sb-pie-texto"><b>ESP32 conectado</b>Sensores en ECO-101</div>
    </div>
  </aside>

  <div class="principal">
    <header class="topbar">
      <button class="boton-icono" id="btnSidebar" type="button" title="Contraer / expandir menú" aria-label="Contraer o expandir menú"><span data-ic="panel"></span></button>
      <div class="migas"><span>Flotilla</span><span aria-hidden="true">/</span><b>@yield('titulo')</b></div>
      <div class="espacio"></div>
      @yield('topbar')
      <button class="boton-icono" id="btnTema" type="button" title="Cambiar tema" aria-label="Cambiar entre tema claro y oscuro"><span data-ic="moon" id="icoTema"></span></button>
      <div class="usuario">
        <span class="avatar">AD</span>
        <div><b>Administrador</b><small>Coordinación de flota</small></div>
      </div>
    </header>

    <main class="contenido"><div class="ancho">
      @yield('contenido')
    </div></main>
  </div>
</div>
<div class="avisos" id="avisos" aria-live="polite"></div>

@verbatim
<script>
(() => {
  'use strict';
  const SVGNS = 'http://www.w3.org/2000/svg';

  // Iconos (trazos estilo lucide). "c:x,y,r" = circulo, "r:x,y,w,h,rx" = rectangulo
  const ICONOS = {
    dashboard: ['r:3,3,7,9,1', 'r:14,3,7,5,1', 'r:14,12,7,9,1', 'r:3,16,7,5,1'],
    truck: ['M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2', 'M15 18H9', 'M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14', 'c:17,18,2', 'c:7,18,2'],
    users: ['M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2', 'c:9,7,4', 'M22 21v-2a4 4 0 0 0-3-3.87', 'M16 3.13a4 4 0 0 1 0 7.75'],
    user: ['M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2', 'c:12,7,4'],
    panel: ['r:3,3,18,18,2', 'M9 3v18'],
    sun: ['c:12,12,4', 'M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41'],
    moon: ['M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z'],
    cpu: ['r:4,4,16,16,2', 'r:9,9,6,6,1', 'M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2'],
    gauge: ['m12 14 4-4', 'M3.34 19a10 10 0 1 1 17.32 0'],
    thermo: ['M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z'],
    fuel: ['M3 22h12', 'M4 9h10', 'M14 22V4a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v18', 'M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 4 0V9.83a2 2 0 0 0-.59-1.42L18 5'],
    battery: ['r:2,7,16,10,2', 'M22 11v2', 'M6 11v2M10 11v2'],
    distancia: ['M8 3 4 7l4 4', 'M4 7h16', 'm16 21 4-4-4-4', 'M20 17H4'],
    wind: ['M12.8 19.6A2 2 0 1 0 14 16H2', 'M17.5 8a2.5 2.5 0 1 1 2 4H2', 'M9.8 4.4A2 2 0 1 1 11 8H2'],
    drop: ['M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z'],
    alerta: ['m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3', 'M12 9v4', 'M12 17h.01'],
    pin: ['M20 10c0 5-5.5 10.2-7.4 11.8a1 1 0 0 1-1.2 0C9.5 20.2 4 15 4 10a8 8 0 0 1 16 0', 'c:12,10,3'],
    ruta: ['c:6,19,3', 'M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15', 'c:18,5,3'],
    plus: ['M5 12h14', 'M12 5v14'],
    lapiz: ['M21.17 6.81a1 1 0 0 0-3.99-3.99L3.84 16.17a2 2 0 0 0-.5.83l-1.32 4.35a.5.5 0 0 0 .62.62l4.35-1.32a2 2 0 0 0 .83-.5z'],
    basura: ['M3 6h18', 'M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6', 'M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2'],
    buscar: ['c:11,11,8', 'm21 21-4.3-4.3'],
    x: ['M18 6 6 18', 'm6 6 12 12'],
    actividad: ['M22 12h-4l-3 9L9 3l-3 9H2'],
    reloj: ['c:12,12,10', 'M12 6v6l4 2'],
    ojo: ['M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0', 'c:12,12,3'],
    tarjeta: ['r:2,5,20,14,2', 'M2 10h20'],
    llave: ['M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z'],
    senal: ['M2 20h.01', 'M7 20v-4', 'M12 20v-8', 'M17 20V8', 'M22 4v16'],
  };

  function ic(nombre, tam = 18, grosor = 2) {
    const svg = document.createElementNS(SVGNS, 'svg');
    for (const [k, v] of Object.entries({ width: tam, height: tam, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
      'stroke-width': grosor, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', class: 'ic', 'aria-hidden': 'true' })) svg.setAttribute(k, v);
    for (const def of ICONOS[nombre] || []) {
      let el;
      if (def.startsWith('c:')) {
        const [cx, cy, r] = def.slice(2).split(',');
        el = document.createElementNS(SVGNS, 'circle'); el.setAttribute('cx', cx); el.setAttribute('cy', cy); el.setAttribute('r', r);
      } else if (def.startsWith('r:')) {
        const [x, y, w, hh, rx] = def.slice(2).split(',');
        el = document.createElementNS(SVGNS, 'rect');
        for (const [k, v] of Object.entries({ x, y, width: w, height: hh, rx })) el.setAttribute(k, v);
      } else {
        el = document.createElementNS(SVGNS, 'path'); el.setAttribute('d', def);
      }
      svg.append(el);
    }
    return svg;
  }

  // Iconos de estado rellenos (siempre junto a un texto)
  function estado(tipo, tam = 16) {
    const svg = document.createElementNS(SVGNS, 'svg');
    svg.setAttribute('width', tam); svg.setAttribute('height', tam); svg.setAttribute('viewBox', '0 0 16 16');
    svg.setAttribute('class', 'ic'); svg.setAttribute('aria-hidden', 'true');
    const add = (tag, at) => { const e = document.createElementNS(SVGNS, tag); for (const [k, v] of Object.entries(at)) e.setAttribute(k, v); svg.append(e); };
    if (tipo === 'ok') {
      add('circle', { cx: 8, cy: 8, r: 7, fill: 'var(--good)' });
      add('path', { d: 'M4.8 8.2l2.1 2.1 4.3-4.6', fill: 'none', stroke: '#fff', 'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });
    } else if (tipo === 'aviso' || tipo === 'serio') {
      add('path', { d: 'M8 1.5l7 12.5H1z', fill: tipo === 'aviso' ? 'var(--warning)' : 'var(--serious)', 'stroke-linejoin': 'round' });
      add('path', { d: 'M8 6v3.6', stroke: '#0b0b0b', 'stroke-width': 1.6, 'stroke-linecap': 'round' });
      add('circle', { cx: 8, cy: 11.7, r: 0.95, fill: '#0b0b0b' });
    } else if (tipo === 'critico') {
      add('circle', { cx: 8, cy: 8, r: 7, fill: 'var(--critical)' });
      add('path', { d: 'M5.5 5.5l5 5M10.5 5.5l-5 5', stroke: '#fff', 'stroke-width': 1.8, 'stroke-linecap': 'round' });
    } else {
      add('circle', { cx: 8, cy: 8, r: 4, fill: `var(--${tipo})` });
    }
    return svg;
  }

  // Crea elementos sin innerHTML (los textos vienen de la base de datos)
  function h(tag, attrs, ...hijos) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v == null || v === false) continue;
      if (k === 'class') el.className = v;
      else if (k === 'style') el.style.cssText = v;
      else if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else el.setAttribute(k, v);
    }
    for (const c of hijos.flat()) {
      if (c == null || c === false) continue;
      el.append(c instanceof Node ? c : document.createTextNode(String(c)));
    }
    return el;
  }

  const fmt = (v, dec = 0) => v == null || Number.isNaN(v) ? '—'
    : Number(v).toLocaleString('es-MX', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  const conUnidad = (v, dec, u) => v == null ? '—' : `${fmt(v, dec)} ${u}`;

  function aviso(texto, tipo = 'ok') {
    const el = h('div', { class: 'aviso' }, estado(tipo), texto);
    document.getElementById('avisos').append(el);
    setTimeout(() => el.remove(), 3500);
  }

  async function api(url, opciones = {}) {
    const r = await fetch(url, {
      ...opciones,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(opciones.headers || {}) },
    });
    const datos = await r.json().catch(() => ({}));
    if (!r.ok) {
      const e = new Error(datos.message || datos.mensaje || 'HTTP ' + r.status);
      e.errores = datos.errors || null;
      throw e;
    }
    return datos;
  }

  // Pastilla de estatus de vehiculo
  function pastillaVehiculo(est) {
    const cls = { 'En ruta': 'p-ruta', 'Disponible': 'p-ok', 'Mantenimiento': 'p-aviso', 'Fuera de servicio': 'p-critico' }[est] || 'p-neutro';
    return h('span', { class: 'pastilla ' + cls }, h('span', { class: 'punto' }), est);
  }

  window.UI = { ic, estado, h, fmt, conUnidad, aviso, api, pastillaVehiculo };

  // Llenar iconos estaticos
  for (const el of document.querySelectorAll('[data-ic]')) el.replaceWith(ic(el.dataset.ic, Number(el.dataset.tam) || 18));

  // Tema
  const raiz = document.documentElement;
  function pintarBotonTema() {
    const btn = document.getElementById('btnTema');
    btn.replaceChildren(ic(raiz.dataset.theme === 'dark' ? 'sun' : 'moon'));
  }
  document.getElementById('btnTema').addEventListener('click', () => {
    raiz.dataset.theme = raiz.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('flota.tema', raiz.dataset.theme);
    pintarBotonTema();
    window.dispatchEvent(new Event('cambio-tema'));
  });
  pintarBotonTema();

  // Sidebar
  document.getElementById('btnSidebar').addEventListener('click', () => {
    raiz.classList.toggle('sb-colapsado');
    localStorage.setItem('flota.sidebar', raiz.classList.contains('sb-colapsado') ? 'colapsado' : 'abierto');
    setTimeout(() => window.dispatchEvent(new Event('resize')), 260);
  });
})();
</script>
@endverbatim
@stack('scripts')
</body>
</html>
