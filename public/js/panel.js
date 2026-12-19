/* SmartCampus AI · gráficos del panel (Chart.js).
   Los datos iniciales vienen del servidor en #datos-panel y se refrescan solos cada 30 segundos. */
(function () {
  'use strict';

  var nodo = document.getElementById('datos-panel');
  if (!nodo) { return; }
  var datos;
  try { datos = JSON.parse(nodo.textContent); } catch (e) { return; }

  var contenedor = document.querySelector('[data-panel-vivo]');
  var cajas = Array.prototype.slice.call(document.querySelectorAll('.graficos .chart-box'));
  var leyenda = document.getElementById('leyenda-categoria');

  function mensaje(texto) {
    cajas.forEach(function (c) {
      c.innerHTML = '';
      var d = document.createElement('div');
      d.className = 'empty';
      d.textContent = texto;
      c.appendChild(d);
    });
    if (leyenda) { leyenda.innerHTML = ''; }
  }
  if (!window.Chart) { mensaje('Los gráficos no pudieron cargarse (sin conexión a internet).'); return; }

  /* ---------- Colores fuertes por tema ---------- */
  function esClaro() { return document.documentElement.getAttribute('data-theme') === 'light'; }
  function paleta(claro) {
    return claro ? {
      texto: '#1e293b', suave: '#475569', rejilla: 'rgba(15,23,42,.08)', borde: '#ffffff', etiqueta: '#0f172a',
      categorias: ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#7c3aed', '#0891b2', '#ea580c', '#4f46e5'],
      estados: { 'Registrada': '#64748b', 'En evaluación': '#d97706', 'Asignada': '#0891b2', 'En atención': '#2563eb', 'Resuelta': '#16a34a', 'Cerrada': '#334155' },
      pabellon: ['#1d4ed8', '#2563eb', '#3b82f6', '#0891b2', '#06b6d4', '#0e7490']
    } : {
      texto: '#e5e7eb', suave: '#a3acba', rejilla: 'rgba(255,255,255,.07)', borde: '#0c0c10', etiqueta: '#ffffff',
      categorias: ['#3b82f6', '#22c55e', '#f59e0b', '#ef4444', '#a855f7', '#06b6d4', '#f97316', '#6366f1'],
      estados: { 'Registrada': '#94a3b8', 'En evaluación': '#f59e0b', 'Asignada': '#06b6d4', 'En atención': '#3b82f6', 'Resuelta': '#22c55e', 'Cerrada': '#64748b' },
      pabellon: ['#3b82f6', '#2563eb', '#0ea5e9', '#06b6d4', '#22d3ee', '#38bdf8']
    };
  }

  /* ---------- Números sobre cada parte del gráfico ---------- */
  var numeros = {
    id: 'numeros',
    afterDatasetsDraw: function (chart) {
      var c = chart.ctx, t = paleta(esClaro());
      var tipo = chart.config.type;
      chart.data.datasets.forEach(function (ds, di) {
        var meta = chart.getDatasetMeta(di);
        if (meta.hidden) { return; }
        var total = ds.data.reduce(function (a, b) { return a + b; }, 0);
        meta.data.forEach(function (el, i) {
          var v = ds.data[i];
          if (!v) { return; }
          c.save();
          c.font = '700 13px Inter, sans-serif';
          c.textAlign = 'center';
          c.textBaseline = 'middle';
          if (tipo === 'doughnut') {
            var ang = (el.startAngle + el.endAngle) / 2;
            var r = (el.innerRadius + el.outerRadius) / 2;
            var x = el.x + Math.cos(ang) * r, y = el.y + Math.sin(ang) * r;
            var pct = Math.round(v / total * 100);
            c.fillStyle = '#ffffff';
            c.shadowColor = 'rgba(0,0,0,.45)';
            c.shadowBlur = 4;
            c.fillText(String(v), x, y - (pct >= 8 ? 7 : 0));
            if (pct >= 8) { c.font = '600 11px Inter, sans-serif'; c.fillText(pct + '%', x, y + 8); }
          } else {
            var horizontal = chart.options.indexAxis === 'y';
            c.fillStyle = t.etiqueta;
            if (horizontal) { c.textAlign = 'left'; c.fillText(String(v), el.x + 8, el.y); }
            else { c.fillText(String(v), el.x, el.y - 12); }
          }
          c.restore();
        });
      });
      if (tipo === 'doughnut' && chart.$total !== undefined) {
        var a = chart.chartArea, cx = (a.left + a.right) / 2, cy = (a.top + a.bottom) / 2;
        c.save();
        c.textAlign = 'center'; c.textBaseline = 'middle';
        c.fillStyle = t.texto; c.font = '800 34px "Space Grotesk", Inter, sans-serif';
        c.fillText(String(chart.$total), cx, cy - 8);
        c.fillStyle = t.suave; c.font = '600 12px Inter, sans-serif';
        c.fillText('incidencias', cx, cy + 18);
        c.restore();
      }
    }
  };

  Chart.defaults.font.family = "'Inter',sans-serif";
  var graficos = {};

  function topPabellones(serie) {
    return serie.filter(function (s) { return s.valor > 0; })
      .sort(function (a, b) { return b.valor - a.valor; })
      .slice(0, 6);
  }
  // Nombre del pabellón abreviado y partido en líneas (el nombre completo sale al pasar el cursor).
  function corto(nombre) {
    var t = nombre.replace('Facultad de ', 'Fac. ').replace('Ingeniería', 'Ing.').replace(/ – .*$/, '');
    var ancho = window.innerWidth < 700 ? 16 : 26;
    var lineas = [], actual = '';
    t.split(' ').forEach(function (p) {
      if ((actual + ' ' + p).trim().length > ancho && actual) { lineas.push(actual); actual = p; }
      else { actual = (actual + ' ' + p).trim(); }
    });
    if (actual) { lineas.push(actual); }
    if (lineas.length > 2) { lineas = [lineas[0], lineas[1].replace(/.{0,1}$/, '') + '…']; }
    return lineas.length === 1 ? lineas[0] : lineas;
  }

  function pintarLeyenda(cat, colores) {
    if (!leyenda) { return; }
    leyenda.innerHTML = '';
    cat.forEach(function (s, i) {
      var li = document.createElement('li');
      li.style.setProperty('--c', colores[i]);
      var punto = document.createElement('span'); punto.className = 'ley-punto';
      var nom = document.createElement('span'); nom.className = 'ley-nom'; nom.textContent = s.etiqueta;
      var val = document.createElement('b'); val.textContent = s.valor;
      li.appendChild(punto); li.appendChild(nom); li.appendChild(val);
      if (!s.valor) { li.className = 'cero'; }
      leyenda.appendChild(li);
    });
  }

  function construir(d) {
    var t = paleta(esClaro());
    Chart.defaults.color = t.suave;

    // Categoría: anillo grande con números y total en el centro.
    var cat = d.categorias;
    var colCat = cat.map(function (_, i) { return t.categorias[i % t.categorias.length]; });
    graficos.cat = new Chart(document.getElementById('gr-categoria'), {
      type: 'doughnut',
      data: { labels: cat.map(function (s) { return s.etiqueta; }), datasets: [{ data: cat.map(function (s) { return s.valor; }), backgroundColor: colCat, borderColor: t.borde, borderWidth: 3, hoverOffset: 10 }] },
      options: { maintainAspectRatio: false, cutout: '58%', layout: { padding: 10 }, plugins: { legend: { display: false } } },
      plugins: [numeros]
    });
    graficos.cat.$total = d.total;
    pintarLeyenda(cat, colCat);

    // Pabellones: barras horizontales con los que más incidencias tienen.
    var pab = topPabellones(d.pabellones);
    graficos.pab = new Chart(document.getElementById('gr-pabellon'), {
      type: 'bar',
      data: { labels: pab.map(function (s) { return corto(s.etiqueta); }), datasets: [{ data: pab.map(function (s) { return s.valor; }), backgroundColor: t.pabellon, borderRadius: 8, maxBarThickness: 26 }] },
      options: { indexAxis: 'y', maintainAspectRatio: false, layout: { padding: { right: 28 } }, plugins: { legend: { display: false }, tooltip: { callbacks: { title: function (it) { return pab[it[0].dataIndex].etiqueta; } } } },
        scales: { x: { beginAtZero: true, ticks: { precision: 0, color: t.suave }, grid: { color: t.rejilla } }, y: { ticks: { color: t.texto, font: { weight: 600 } }, grid: { display: false } } } },
      plugins: [numeros]
    });

    // Estado: columnas, cada una con el color de su estado.
    var est = d.estados;
    graficos.est = new Chart(document.getElementById('gr-estado'), {
      type: 'bar',
      data: { labels: est.map(function (s) { return s.etiqueta; }), datasets: [{ data: est.map(function (s) { return s.valor; }), backgroundColor: est.map(function (s) { return t.estados[s.etiqueta] || t.categorias[0]; }), borderRadius: 8, maxBarThickness: 46 }] },
      options: { maintainAspectRatio: false, layout: { padding: { top: 22 } }, plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0, color: t.suave }, grid: { color: t.rejilla } }, x: { ticks: { color: t.texto, font: { weight: 600 }, maxRotation: 0, autoSkip: false, callback: function (v) { var l = this.getLabelForValue(v); return l.indexOf(' ') > 0 ? l.split(' ') : l; } }, grid: { display: false } } } },
      plugins: [numeros]
    });
  }

  function actualizar(d) {
    var t = paleta(esClaro());
    Chart.defaults.color = t.suave;
    if (!graficos.cat) { return; }

    var cat = d.categorias, colCat = cat.map(function (_, i) { return t.categorias[i % t.categorias.length]; });
    var dc = graficos.cat.data;
    dc.labels = cat.map(function (s) { return s.etiqueta; });
    dc.datasets[0].data = cat.map(function (s) { return s.valor; });
    dc.datasets[0].backgroundColor = colCat;
    dc.datasets[0].borderColor = t.borde;
    graficos.cat.$total = d.total;
    graficos.cat.update();
    pintarLeyenda(cat, colCat);

    var pab = topPabellones(d.pabellones);
    var dp = graficos.pab.data;
    dp.labels = pab.map(function (s) { return corto(s.etiqueta); });
    dp.datasets[0].data = pab.map(function (s) { return s.valor; });
    dp.datasets[0].backgroundColor = t.pabellon;
    graficos.pab.options.plugins.tooltip.callbacks.title = function (it) { return pab[it[0].dataIndex].etiqueta; };
    graficos.pab.options.scales.x.ticks.color = t.suave;
    graficos.pab.options.scales.x.grid.color = t.rejilla;
    graficos.pab.options.scales.y.ticks.color = t.texto;
    graficos.pab.update();

    var est = d.estados, de = graficos.est.data;
    de.datasets[0].data = est.map(function (s) { return s.valor; });
    de.datasets[0].backgroundColor = est.map(function (s) { return t.estados[s.etiqueta] || t.categorias[0]; });
    graficos.est.options.scales.y.ticks.color = t.suave;
    graficos.est.options.scales.y.grid.color = t.rejilla;
    graficos.est.options.scales.x.ticks.color = t.texto;
    graficos.est.update();
  }

  if (!datos.total) { mensaje('Aún no hay incidencias para graficar.'); } else { construir(datos); }

  window.addEventListener('smartcampus:tema', function () { actualizar(datos); });

  /* ---------- Tiempo real: consulta cada 30 s mientras la pestaña está visible ---------- */
  function animarNumero(elem, nuevo) {
    var viejo = parseInt(elem.textContent, 10) || 0;
    if (viejo === nuevo) { return; }
    var inicio = null, dur = 700;
    elem.closest('.card') && elem.closest('.card').classList.add('cambio');
    function paso(ts) {
      if (!inicio) { inicio = ts; }
      var p = Math.min((ts - inicio) / dur, 1);
      elem.textContent = Math.round(viejo + (nuevo - viejo) * (1 - Math.pow(1 - p, 3)));
      if (p < 1) { requestAnimationFrame(paso); }
      else { setTimeout(function () { elem.closest('.card') && elem.closest('.card').classList.remove('cambio'); }, 900); }
    }
    requestAnimationFrame(paso);
  }

  var url = contenedor && contenedor.getAttribute('data-panel-vivo');
  var huella = JSON.stringify(datos);
  var reloj = null;

  function consultar() {
    if (!url || document.hidden) { return; }
    fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (nuevos) {
        if (!nuevos) { return; }
        Object.keys(nuevos.kpis || {}).forEach(function (k) {
          var el = document.querySelector('[data-kpi="' + k + '"]');
          if (el) { animarNumero(el, nuevos.kpis[k]); }
        });
        if (nuevos.cuentas) {
          Object.keys(nuevos.cuentas).forEach(function (k) {
            var el = document.querySelector('[data-cuenta="' + k + '"]');
            if (el) { animarNumero(el, nuevos.cuentas[k]); }
          });
        }
        var nuevaHuella = JSON.stringify({ total: nuevos.total, estados: nuevos.estados, categorias: nuevos.categorias, pabellones: nuevos.pabellones });
        if (nuevaHuella === huella) { return; }
        huella = nuevaHuella;
        var teniaDatos = !!datos.total;
        datos = { total: nuevos.total, estados: nuevos.estados, categorias: nuevos.categorias, pabellones: nuevos.pabellones };
        if (!datos.total) { return; }
        if (!teniaDatos || !graficos.cat) { window.location.reload(); return; }
        actualizar(datos);
      })
      .catch(function () { /* sin conexión: se intenta en la siguiente vuelta */ });
  }

  function iniciarReloj() { if (!reloj) { reloj = setInterval(consultar, 30000); } }
  function pararReloj() { if (reloj) { clearInterval(reloj); reloj = null; } }
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) { pararReloj(); } else { consultar(); iniciarReloj(); }
  });
  iniciarReloj();
})();
