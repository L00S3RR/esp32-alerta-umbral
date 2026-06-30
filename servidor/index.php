<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sistema de Alarma - Tiempo Real</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #0b0e17;
    color: #e0e0e0;
    display: flex; justify-content: center; align-items: center;
    min-height: 100vh; margin: 0; padding: 20px;
  }
  .card {
    background: #131827;
    border-radius: 20px;
    padding: 40px;
    max-width: 850px; width: 100%;
    box-shadow: 0 0 60px rgba(255,0,0,0.08);
    text-align: center;
    transition: box-shadow 0.3s ease;
  }
  .card.alarm {
    box-shadow: 0 0 80px rgba(255,23,68,0.4);
  }
  h1 {
    font-size: 1.6rem; font-weight: 300; letter-spacing: 2px;
    color: #64b5f6; margin-bottom: 4px;
  }
  .subtitle {
    font-size: 0.85rem; color: #546e7a; margin-bottom: 25px;
  }

  /* --- Indicador de alarma --- */
  .alarm-indicator {
    display: flex; align-items: center; justify-content: center;
    gap: 14px; margin-bottom: 20px;
    font-size: 1.3rem; font-weight: 600;
    padding: 14px 20px; border-radius: 14px;
    transition: all 0.2s ease;
  }
  .alarm-indicator.safe {
    background: #1a2332; color: #00e676;
  }
  .alarm-indicator.danger {
    background: #2a0a0f; color: #ff1744;
    animation: pulse 0.8s infinite alternate;
  }
  @keyframes pulse {
    0% { opacity: 1; transform: scale(1); }
    100% { opacity: 0.7; transform: scale(1.02); }
  }
  @keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.2; }
  }
  .alarm-icon {
    font-size: 2rem;
    animation: blink 0.6s infinite;
  }

  /* --- Gauge --- */
  .gauge-wrap {
    position: relative; width: 240px; height: 240px;
    margin: 0 auto 20px;
  }
  .gauge-wrap svg { transform: rotate(-90deg); width: 100%; height: 100%; }
  .gauge-bg { fill: none; stroke: #1a2332; stroke-width: 14; }
  .gauge-fill {
    fill: none; stroke: #64b5f6; stroke-width: 14; stroke-linecap: round;
    transition: stroke-dashoffset 0.4s ease, stroke 0.4s ease;
  }
  .gauge-center {
    position: absolute; top: 50%; left: 50%;
    transform: translate(-50%, -50%); text-align: center;
  }
  .gauge-value {
    font-size: 3.2rem; font-weight: 700; color: #fff; line-height: 1;
  }
  .gauge-label {
    font-size: 0.75rem; color: #78909c; text-transform: uppercase;
    letter-spacing: 2px; margin-top: 2px;
  }

  /* --- Stats --- */
  .stats {
    display: flex; justify-content: center; gap: 16px;
    flex-wrap: wrap; margin-bottom: 20px;
  }
  .stat {
    background: #1a2332; border-radius: 12px; padding: 14px 20px;
    flex: 1; min-width: 100px;
  }
  .stat .val { font-size: 1.3rem; font-weight: 600; }
  .stat .lbl { font-size: 0.7rem; color: #546e7a; margin-top: 2px; }

  /* --- Barra umbral --- */
  .bar-section { margin-bottom: 20px; }
  .bar-label {
    display: flex; justify-content: space-between;
    font-size: 0.8rem; color: #78909c; margin-bottom: 6px;
  }
  .bar-wrap {
    background: #1a2332; border-radius: 10px;
    height: 14px; overflow: hidden; position: relative;
  }
  .bar-fill {
    height: 100%; width: 0%; border-radius: 10px;
    background: linear-gradient(90deg, #64b5f6, #ffeb3b, #ff1744);
    transition: width 0.4s ease;
  }
  .bar-threshold {
    position: absolute; top: -2px; bottom: -2px; width: 3px;
    background: #fff; border-radius: 2px;
    transition: left 0.4s ease;
  }
  .bar-threshold-label {
    position: absolute; top: -18px; transform: translateX(-50%);
    font-size: 0.7rem; color: #fff;
  }

  /* --- Boton reset --- */
  .btn-reset {
    background: transparent; border: 2px solid #ff1744;
    color: #ff1744; padding: 10px 32px;
    border-radius: 30px; font-size: 1rem; font-weight: 600;
    cursor: pointer; transition: all 0.2s;
    display: none; margin: 0 auto 16px;
  }
  .btn-reset:hover {
    background: #ff1744; color: #fff;
  }
  .btn-reset.show { display: inline-block; }

  /* --- Log de alarmas --- */
  .log-section {
    text-align: left; margin-top: 10px;
  }
  .log-section h3 {
    font-size: 0.9rem; color: #546e7a; margin-bottom: 8px;
    font-weight: 400; letter-spacing: 1px;
  }
  .log-box {
    background: #0b0e17; border-radius: 10px;
    padding: 12px 16px; max-height: 120px; overflow-y: auto;
    font-family: 'Consolas', monospace; font-size: 0.78rem;
    color: #78909c; line-height: 1.6;
  }
  .log-box .alarm-line { color: #ff1744; }
  .log-box .ok-line   { color: #00e676; }

  .status {
    margin-top: 16px; font-size: 0.8rem; color: #37474f;
  }
  .status.online { color: #00e676; }
  .color-safe { color: #00e676; }
  .color-warn { color: #ffeb3b; }
  .color-danger { color: #ff1744; }

  .siren {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    pointer-events: none; z-index: -1;
    background: radial-gradient(circle at 50% 50%, rgba(255,23,68,0.06), transparent 70%);
    transition: opacity 0.3s;
    opacity: 0;
  }
  .siren.active { opacity: 1; }
</style>
</head>
<body>

<div class="siren" id="siren"></div>

<div class="card" id="card">
  <h1>&#9888; SISTEMA DE ALARMA</h1>
  <div class="subtitle">Monitoreo de sensores &middot; Activación por umbral</div>

  <div class="alarm-indicator safe" id="alarmIndicator">
    <span id="alarmIcon">&#9711;</span>
    <span id="alarmText">SISTEMA NORMAL</span>
  </div>

  <div class="gauge-wrap">
    <svg viewBox="0 0 100 100">
      <circle class="gauge-bg" cx="50" cy="50" r="42"/>
      <circle class="gauge-fill" id="gaugeFill"
              cx="50" cy="50" r="42"
              stroke-dasharray="263.89" stroke-dashoffset="263.89"/>
    </svg>
    <div class="gauge-center">
      <div class="gauge-value" id="sensorValue">0</div>
      <div class="gauge-label">Valor Sensor</div>
    </div>
  </div>

  <div class="stats">
    <div class="stat">
      <div class="val" id="umbralValue">3000</div>
      <div class="lbl">Umbral</div>
    </div>
    <div class="stat">
      <div class="val" id="porcValue">0%</div>
      <div class="lbl">Del umbral</div>
    </div>
    <div class="stat">
      <div class="val" id="timeValue">--:--:--</div>
      <div class="lbl">Ultima lectura</div>
    </div>
  </div>

  <div class="bar-section">
    <div class="bar-label">
      <span>0</span>
      <span id="maxLabel">4095</span>
    </div>
    <div class="bar-wrap">
      <div class="bar-fill" id="barFill"></div>
      <div class="bar-threshold" id="barThreshold">
        <span class="bar-threshold-label">&#9650; Umbral</span>
      </div>
    </div>
  </div>

  <button class="btn-reset" id="btnReset" onclick="resetAlarma()">&#10003; RECONOCER ALARMA</button>

  <div class="log-section">
    <h3>&#128196; Historial de eventos</h3>
    <div class="log-box" id="logBox">
      <em>Esperando datos...</em>
    </div>
  </div>

  <div class="status" id="status">Esperando datos...</div>
</div>

<script>
const CIRCUMFERENCE = 263.89;
let alarmaActiva = false;
let logs = [];

function reproducirAlarma() {
  try {
    const ctx = new (window.AudioContext || window.webkitAudioContext)();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = 'sawtooth';
    osc.frequency.setValueAtTime(880, ctx.currentTime);
    osc.frequency.setValueAtTime(660, ctx.currentTime + 0.15);
    osc.frequency.setValueAtTime(880, ctx.currentTime + 0.3);
    gain.gain.setValueAtTime(0.15, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 1);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 1);
  } catch(e) {}
}

function actualizarLog(tipo, msg) {
  const cls = tipo === 'ALARMA' ? 'alarm-line' : 'ok-line';
  logs.unshift(`<div class="${cls}">[${new Date().toLocaleTimeString()}] ${msg}</div>`);
  if (logs.length > 20) logs.pop();
  document.getElementById('logBox').innerHTML = logs.join('\n');
}

function actualizarDisplay(data) {
  const v = parseInt(data.valor) || 0;
  const u = parseInt(data.umbral) || 3000;
  const a = parseInt(data.alarma) || 0;

  document.getElementById('sensorValue').textContent = v;
  document.getElementById('umbralValue').textContent = u;
  document.getElementById('timeValue').textContent = data.date || '--:--:--';

  const pct = Math.min((v / u) * 100, 100);
  const pctGlobal = Math.min((v / 4095) * 100, 100);
  document.getElementById('porcValue').textContent = pct.toFixed(0) + '%';

  // Barra
  document.getElementById('barFill').style.width = pctGlobal + '%';

  // Threshold en barra
  const thPct = (u / 4095) * 100;
  document.getElementById('barThreshold').style.left = `calc(${thPct}% - 1.5px)`;

  // Gauge
  const offset = CIRCUMFERENCE - (pctGlobal / 100 * CIRCUMFERENCE);
  const fill = document.getElementById('gaugeFill');
  fill.style.strokeDashoffset = offset;

  // Indicador de alarma
  const ind = document.getElementById('alarmIndicator');
  const icon = document.getElementById('alarmIcon');
  const txt = document.getElementById('alarmText');
  const card = document.getElementById('card');
  const siren = document.getElementById('siren');

  if (a) {
    ind.className = 'alarm-indicator danger';
    icon.innerHTML = '&#9888;';
    txt.textContent = '!!! ALARMA ACTIVA !!!';
    fill.style.stroke = '#ff1744';
    document.getElementById('sensorValue').className = 'gauge-value color-danger';
    card.classList.add('alarm');
    siren.classList.add('active');
    document.getElementById('btnReset').classList.add('show');

    if (!alarmaActiva) {
      actualizarLog('ALARMA', '&#9888; ALARMA DISPARADA  (valor: ' + v + ', umbral: ' + u + ')');
      reproducirAlarma();
    }
    alarmaActiva = true;
  } else {
    ind.className = 'alarm-indicator safe';
    icon.innerHTML = '&#9711;';
    txt.textContent = 'SISTEMA NORMAL';
    fill.style.stroke = '#64b5f6';
    document.getElementById('sensorValue').className = 'gauge-value';
    card.classList.remove('alarm');
    siren.classList.remove('active');
    document.getElementById('btnReset').classList.remove('show');

    if (alarmaActiva) {
      actualizarLog('OK', '&#10003; Alarma normalizada (valor: ' + v + ')');
    }
    alarmaActiva = false;
  }

  document.getElementById('status').textContent =
    new Date().toLocaleString() + ' — Recibiendo datos';
  document.getElementById('status').className = 'status online';
}

function resetAlarma() {
  fetch('ack_alarma.php')
    .then(r => r.text())
    .then(t => {
      if (t === 'OK') {
        actualizarLog('OK', '&#9888; Alarma reconocida manualmente');
        document.getElementById('btnReset').classList.remove('show');
      }
    });
}

if (!!window.EventSource) {
  const src = new EventSource('stream.php');
  src.onmessage = function(e) {
    try {
      const d = JSON.parse(e.data);
      if (d.keepalive) return;
      if (d.sensor) actualizarDisplay(d.sensor);
    } catch(_) {}
  };
  src.onerror = function() {
    document.getElementById('status').textContent = 'Desconectado, reconectando...';
    document.getElementById('status').className = 'status';
  };
} else {
  document.getElementById('status').textContent = 'Tu navegador no soporta SSE';
}
</script>
</body>
</html>
