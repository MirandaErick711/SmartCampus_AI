/* SmartCampus AI · gráficos del panel (Chart.js). Los datos vienen del servidor en #datos-panel. */
(function () {
  'use strict';

  var nodo = document.getElementById('datos-panel');
  if (!nodo) { return; }
  var datos;
  try { datos = JSON.parse(nodo.textContent); } catch (e) { return; }

  var cajas = Array.prototype.slice.call(document.querySelectorAll('.chart-box'));
  function mensaje(texto) {
    cajas.forEach(function (c) { c.innerHTML = ''; var d = document.createElement('div'); d.className = 'empty'; d.textContent = texto; c.appendChild(d); });
  }
  if (!window.Chart) { mensaje('Los gráficos no pudieron cargarse (sin conexión a internet).'); return; }
  if (!datos.total) { mensaje('Aún no hay incidencias para graficar.'); return; }

  function esTemaClaro() {
    return document.documentElement.getAttribute('data-theme') === 'light';
  }
  function temaGraficos(claro) {
    if (claro) {
      return {
        texto: '#475569',
        rejilla: 'rgba(15,23,42,.08)',
        paleta: ['#d97706', '#0284c7', '#059669', '#7c3aed', '#dc2626', '#64748b', '#ea580c', '#2563eb'],
        coloresEstado: ['#64748b', '#d97706', '#0284c7', '#0284c7', '#059669', '#94a3b8'],
        pabellonBg: 'rgba(5,150,105,.22)',
        pabellonBorder: '#059669',
        alfa: '40'
      };
    }
    return {
      texto: '#9aa3b2',
      rejilla: 'rgba(255,255,255,.06)',
      paleta: ['#FFB800', '#00E5FF', '#00FF66', '#B026FF', '#FF2A5F', '#8c94a3', '#ff7a00', '#4d7cff'],
      coloresEstado: ['#cfd5e0', '#FFB800', '#00E5FF', '#00E5FF', '#00FF66', '#5b6372'],
      pabellonBg: 'rgba(0,255,102,.25)',
      pabellonBorder: '#00FF66',
      alfa: '33'
    };
  }

  var t = temaGraficos(esTemaClaro());
  Chart.defaults.color = t.texto;
  Chart.defaults.font.family = "'Inter',sans-serif";
  var etiquetas = function (serie) { return serie.map(function (s) { return s.etiqueta; }); };
  var valores = function (serie) { return serie.map(function (s) { return s.valor; }); };
  var traslucido = function (colores, alfa) { return colores.map(function (c) { return c + alfa; }); };

  var cat = datos.categorias;
  var colCat = cat.map(function (_, i) { return t.paleta[i % t.paleta.length]; });
  var grCategoria = new Chart(document.getElementById('gr-categoria'), {
    type: 'doughnut',
    data: { labels: etiquetas(cat), datasets: [{ data: valores(cat), backgroundColor: traslucido(colCat, t.alfa), borderColor: colCat, borderWidth: 2, hoverOffset: 8 }] },
    options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true, color: t.texto } } } }
  });

  var pab = datos.pabellones;
  var grPabellon = new Chart(document.getElementById('gr-pabellon'), {
    type: 'bar',
    data: { labels: etiquetas(pab).map(function (p) { return p.replace('Pabellón de ', 'Pab. ').replace('Pabellón ', 'Pab. '); }),
      datasets: [{ data: valores(pab), backgroundColor: t.pabellonBg, borderColor: t.pabellonBorder, borderWidth: 2, borderRadius: 8 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0, color: t.texto }, grid: { color: t.rejilla } }, x: { ticks: { color: t.texto }, grid: { display: false } } } }
  });

  var est = datos.estados;
  var grEstado = new Chart(document.getElementById('gr-estado'), {
    type: 'bar',
    data: { labels: etiquetas(est), datasets: [{ data: valores(est), backgroundColor: traslucido(t.coloresEstado, t.alfa), borderColor: t.coloresEstado, borderWidth: 2, borderRadius: 8 }] },
    options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } },
      scales: { x: { beginAtZero: true, ticks: { precision: 0, color: t.texto }, grid: { color: t.rejilla } }, y: { ticks: { color: t.texto }, grid: { display: false } } } }
  });

  function actualizarTema(claro) {
    var nt = temaGraficos(claro);
    Chart.defaults.color = nt.texto;

    var nuevosColCat = cat.map(function (_, i) { return nt.paleta[i % nt.paleta.length]; });
    grCategoria.data.datasets[0].backgroundColor = traslucido(nuevosColCat, nt.alfa);
    grCategoria.data.datasets[0].borderColor = nuevosColCat;
    grCategoria.options.plugins.legend.labels.color = nt.texto;
    grCategoria.update();

    grPabellon.data.datasets[0].backgroundColor = nt.pabellonBg;
    grPabellon.data.datasets[0].borderColor = nt.pabellonBorder;
    grPabellon.options.scales.y.ticks.color = nt.texto;
    grPabellon.options.scales.y.grid.color = nt.rejilla;
    grPabellon.options.scales.x.ticks.color = nt.texto;
    grPabellon.update();

    grEstado.data.datasets[0].backgroundColor = traslucido(nt.coloresEstado, nt.alfa);
    grEstado.data.datasets[0].borderColor = nt.coloresEstado;
    grEstado.options.scales.x.ticks.color = nt.texto;
    grEstado.options.scales.x.grid.color = nt.rejilla;
    grEstado.options.scales.y.ticks.color = nt.texto;
    grEstado.update();
  }

  window.addEventListener('smartcampus:tema', function (e) {
    actualizarTema(e.detail && e.detail.tema === 'light');
  });
})();
