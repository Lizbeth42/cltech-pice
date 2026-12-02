// Actualización en vivo del dashboard: consulta api/metricas.php cada 3 segundos
(function () {
  const PUNTOS = 60;                 // 60 x 3 s = 3 minutos de historial
  const hist = { cpu: [], ram: [] };
  let ciclo = 0;
  const etiqueta = { activo: 'Operativo', caido: 'Detenido', sin_configurar: 'Por configurar' };
  const $ = (id) => document.getElementById(id);

  function clase(p) { return p >= 85 ? 'bad' : p >= 60 ? 'warn' : 'ok'; }
  function esc(t) { const d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

  function barra(id, pct) {
    const b = $(id + '-b');
    b.style.width = Math.min(pct, 100) + '%';
    b.className = clase(pct);
    $(id + '-v').textContent = pct + ' %';
  }

  function dibujar() {
    const svg = $('grafico');
    const W = 600, H = 220, P = 24;
    let g = '';
    for (let y = 0; y <= 100; y += 25) {
      const yy = H - P - (H - 2 * P) * y / 100;
      g += `<line x1="${P}" x2="${W}" y1="${yy}" y2="${yy}" class="grid"/><text x="0" y="${yy + 4}" class="eje">${y}</text>`;
    }
    const linea = (datos, cls) => {
      if (datos.length < 2) return '';
      const pasos = (W - P) / (PUNTOS - 1);
      const inicio = 0;
      const pts = datos.map((v, i) => `${P + (inicio + i) * pasos},${H - P - (H - 2 * P) * Math.min(v, 100) / 100}`);
      return `<polyline points="${pts.join(' ')}" class="${cls}"/>`;
    };
    svg.innerHTML = g + linea(hist.ram, 'ln-ram') + linea(hist.cpu, 'ln-cpu');
  }

  function lista(id, items, conIp) {
    $(id).innerHTML = items.map((s) => {
      const sub = conIp
        ? `${s.ip ? esc(s.ip) : 'IP sin definir'} · Ext. ${esc(s.rango)}`
        : `Puerto ${s.puerto}${s.critico ? ' · crítico' : ''}${s.ms !== null ? ' · ' + s.ms + ' ms' : ''}`;
      return `<li><span>${esc(s.nombre)}<small>${sub}</small></span><em class="pill ${s.estado}">${etiqueta[s.estado]}</em></li>`;
    }).join('');
  }

  async function actualizar() {
    const pedirServicios = ciclo % 3 === 0;           // servicios cada 9 s
    try {
      const r = await fetch('api/metricas.php' + (pedirServicios ? '?servicios=1' : ''), { cache: 'no-store' });
      if (r.status === 401) { location.href = 'login.php'; return; }
      const d = await r.json();

      barra('cpu', d.cpu);
      barra('ram', d.ram.pct);
      barra('dsk', d.disco.pct);
      $('ram-s').textContent = `${d.ram.usada_mb} MB de ${d.ram.total_mb} MB`;
      $('dsk-s').textContent = `${d.disco.usado_gb} GB de ${d.disco.total_gb} GB`;
      $('cpu-s').textContent = `${d.sistema.nucleos} núcleo(s) · carga ${d.sistema.carga.join(' / ')}`;
      $('uptime').textContent = d.uptime.texto;
      $('hora').textContent = d.hora;

      hist.cpu.push(d.cpu); hist.ram.push(d.ram.pct);
      if (hist.cpu.length > PUNTOS) { hist.cpu.shift(); hist.ram.shift(); }
      dibujar();

      if (d.servicios) {
        lista('servicios', d.servicios, false);
        lista('centrales', d.centrales, true);
        const activos = d.servicios.filter((s) => s.estado === 'activo').length;
        $('srv-total').textContent = `${activos} de ${d.servicios.length}`;
        const caidos = d.servicios.filter((s) => s.estado === 'caido');
        const alerta = $('alerta');
        if (caidos.length) {
          const critico = caidos.some((s) => s.critico);
          alerta.className = 'alerta ' + (critico ? 'bad' : 'warn');
          alerta.innerHTML = `⚠ Servicio detenido: <b>${caidos.map((s) => esc(s.nombre)).join(', ')}</b>. ` +
            (critico ? 'Es un servicio crítico, restáurelo de inmediato.' : 'Revise y restaure el servicio.');
          alerta.hidden = false;
        } else {
          alerta.hidden = true;
        }
        if (d.incidencias) {
          $('inc-abiertas').textContent = d.incidencias['Abierta'] || 0;
          $('inc-proceso').textContent = d.incidencias['En proceso'] || 0;
        }
      }
    } catch (e) {
      const alerta = $('alerta');
      alerta.className = 'alerta bad';
      alerta.textContent = '⚠ No hay respuesta del servidor. Verifique Apache y la red.';
      alerta.hidden = false;
    }
    ciclo++;
  }

  actualizar();
  setInterval(actualizar, 3000);
})();
