/* SmartCampus AI · comportamiento del navegador (sin dependencias).
   Todo el HTML lo genera Laravel (Blade); aquí solo hay interacción:
   cuadros (modales), menú móvil, avisos y confirmaciones. */
(function () {
  document.documentElement.classList.add('js');
  'use strict';

  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  /* ---------- Íconos (Lucide) ---------- */
  function iconos() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      try { window.lucide.createIcons(); } catch (e) { /* sin íconos no pasa nada */ }
    }
  }

  /* ---------- Cuadros (modales) ---------- */
  function cerrarCuadros() {
    $$('.modal-back').forEach(function (m) { m.hidden = true; });
    document.body.style.overflow = '';
  }
  function abrirCuadro(nombre) {
    var cuadro = document.getElementById('modal-' + nombre);
    if (!cuadro) { return; }
    cerrarCuadros();
    cuadro.hidden = false;
    document.body.style.overflow = 'hidden';
    var primero = $('input:not([type=hidden]):not([type=checkbox]), select', cuadro);
    if (primero) { setTimeout(function () { primero.focus(); }, 60); }
  }

  document.addEventListener('click', function (e) {
    var abrir = e.target.closest('[data-abrir]');
    if (abrir) { e.preventDefault(); abrirCuadro(abrir.getAttribute('data-abrir')); return; }

    if (e.target.closest('[data-cerrar]')) { e.preventDefault(); cerrarCuadros(); return; }

    // Clic en el fondo oscuro (fuera del cuadro)
    if (e.target.classList && e.target.classList.contains('modal-back')) { cerrarCuadros(); }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { cerrarCuadros(); cerrarMenu(); }
  });

  /* ---------- Menú lateral en móvil ---------- */
  function cerrarMenu() {
    var lateral = document.getElementById('sidebar');
    var fondo = document.getElementById('overlay');
    if (lateral) { lateral.classList.remove('open'); }
    if (fondo) { fondo.classList.remove('show'); }
  }
  var burger = document.getElementById('burger');
  if (burger) {
    burger.addEventListener('click', function () {
      var lateral = document.getElementById('sidebar');
      var fondo = document.getElementById('overlay');
      if (lateral) { lateral.classList.add('open'); }
      if (fondo) { fondo.classList.add('show'); }
    });
  }
  var fondoMenu = document.getElementById('overlay');
  if (fondoMenu) { fondoMenu.addEventListener('click', cerrarMenu); }

  /* ---------- Formularios ---------- */
  // Selectores e interruptores que envían su formulario al cambiar
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (el.matches && el.matches('[data-autosubmit]') && el.form) {
      if (typeof el.form.requestSubmit === 'function') { el.form.requestSubmit(); } else { el.form.submit(); }
    }
  });

  document.addEventListener('submit', function (e) {
    var form = e.target;

    // Confirmación antes de acciones delicadas
    var pregunta = form.getAttribute('data-confirmar');
    if (pregunta && !window.confirm(pregunta)) { e.preventDefault(); return; }

    // Evita enviar dos veces el mismo formulario
    setTimeout(function () {
      $$('button[type=submit]', form).forEach(function (b) {
        b.disabled = true;
        var texto = b.getAttribute('data-cargando');
        if (texto) {
          b.setAttribute('data-original', b.innerHTML);
          b.classList.add('cargando');
          b.innerHTML = '<span class="giro" aria-hidden="true"></span>';
          b.appendChild(document.createTextNode(texto));
        }
      });
    }, 0);
  });

  // Si el usuario vuelve con el botón "Atrás", los botones deben estar activos otra vez
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) {
      $$('button[type=submit]').forEach(function (b) {
        b.disabled = false;
        if (b.hasAttribute('data-original')) { b.innerHTML = b.getAttribute('data-original'); b.classList.remove('cargando'); }
      });
    }
  });

  /* ---------- Avisos (toasts) ---------- */
  $$('#toasts .toast').forEach(function (t) {
    setTimeout(function () { t.style.transition = 'opacity .4s'; t.style.opacity = '0'; }, 7000);
    setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 7500);
  });

  /* ---------- Utilidades de DOM (todo con textContent: nada de HTML armado con datos) ---------- */
  function leerJson(id) {
    var nodo = document.getElementById(id);
    if (!nodo) { return null; }
    try { return JSON.parse(nodo.textContent); } catch (e) { return null; }
  }
  function el(etiqueta, clase, texto) {
    var n = document.createElement(etiqueta);
    if (clase) { n.className = clase; }
    if (texto !== undefined && texto !== null) { n.textContent = texto; }
    return n;
  }
  function icono(nombre) {
    var i = document.createElement('i');
    i.setAttribute('data-lucide', nombre);
    return i;
  }
  function llenar(select, items, vacio, valorDe, textoDe) {
    select.innerHTML = '';
    select.appendChild(new Option(vacio, ''));
    items.forEach(function (it, n) { select.appendChild(new Option(textoDe(it, n), valorDe(it, n))); });
  }

  /* ---------- Categoría → subcategorías (reportar y evaluar) ---------- */
  function selectoresCategoria() {
    var cats = leerJson('datos-categorias');
    if (!cats) { return; }
    function subs(selCat, conservar) {
      var destino = document.getElementById(selCat.getAttribute('data-cat'));
      if (!destino) { return; }
      var elegida = conservar !== undefined ? conservar : '';
      var cat = cats.filter(function (c) { return String(c.id) === selCat.value; })[0];
      llenar(destino, cat ? cat.subs : [], '—', function (s) { return s.id; }, function (s) { return s.nombre; });
      destino.value = elegida;
    }
    $$('select[data-cat]').forEach(function (sel) {
      var destino = document.getElementById(sel.getAttribute('data-cat'));
      subs(sel, destino ? destino.getAttribute('data-elegida') || '' : '');
      sel.addEventListener('change', function () { subs(sel, ''); });
    });
  }

  /* ---------- Formulario "Reportar incidencia" ---------- */
  function formularioReporte() {
    var form = document.getElementById('form-reporte');
    if (!form) { return; }
    var arbol = leerJson('datos-ubicaciones') || [];
    var campus = $('#f-campus'), pab = $('#f-pab'), piso = $('#f-piso'), aula = $('#f-aula');

    function reiniciar(sel, vacio) { llenar(sel, [], vacio, function () { return ''; }, function () { return ''; }); sel.disabled = true; }
    function pabellones() { var c = arbol[campus.value]; return c ? c.pabellones : []; }
    function pisos() { var p = pabellones()[pab.value]; return p ? p.pisos : []; }

    llenar(campus, arbol, 'Seleccionar…', function (c, n) { return n; }, function (c) { return c.nombre; });
    campus.addEventListener('change', function () {
      reiniciar(piso, 'Seleccionar…'); reiniciar(aula, 'Seleccionar…');
      var lista = pabellones();
      llenar(pab, lista, 'Seleccionar…', function (p, n) { return n; }, function (p) { return p.nombre; });
      pab.disabled = lista.length === 0;
    });
    pab.addEventListener('change', function () {
      reiniciar(aula, 'Seleccionar…');
      var lista = pisos();
      llenar(piso, lista, 'Seleccionar…', function (p, n) { return n; }, function (p) { return 'Piso ' + p.piso; });
      piso.disabled = lista.length === 0;
    });
    piso.addEventListener('change', function () {
      var p = pisos()[piso.value];
      var lista = p ? p.lugares : [];
      llenar(aula, lista, 'Seleccionar…', function (l) { return l.id; }, function (l) { return l.nombre; });
      aula.disabled = lista.length === 0;
    });

    // Si el servidor devolvió el formulario con errores, se vuelve a elegir la ubicación
    var viejo = form.getAttribute('data-viejo-ubicacion');
    if (viejo) {
      arbol.forEach(function (c, ci) {
        c.pabellones.forEach(function (p, pi) {
          p.pisos.forEach(function (f, fi) {
            if (f.lugares.some(function (l) { return String(l.id) === viejo; })) {
              campus.value = ci; campus.dispatchEvent(new Event('change'));
              pab.value = pi; pab.dispatchEvent(new Event('change'));
              piso.value = fi; piso.dispatchEvent(new Event('change'));
              aula.value = viejo;
            }
          });
        });
      });
    }

    /* --- Foto: tomar con la cámara, elegir de la galería o arrastrar; se optimiza en el navegador --- */
    var archivo = $('#f-foto'), camara = $('#f-camara'), caja = $('#foto-caja'), dz = $('#dz');
    var cajaInicial = caja.innerHTML;
    var LADO_MAX = 1920, CALIDAD = 0.85;
    function quitarFoto() {
      archivo.value = ''; if (camara) { camara.value = ''; }
      caja.innerHTML = cajaInicial;
      dz = $('#dz'); enlazarDz(); iconos();
    }
    /* Reduce la foto (lado mayor 1920 px, JPEG) respetando la orientación; si no se puede, usa la original. */
    function optimizar(f) {
      if (!window.createImageBitmap || !window.HTMLCanvasElement || f.type === 'image/gif') { return Promise.resolve(f); }
      return createImageBitmap(f, { imageOrientation: 'from-image' }).then(function (bmp) {
        var escala = Math.min(1, LADO_MAX / Math.max(bmp.width, bmp.height));
        if (escala === 1 && f.size <= 2 * 1024 * 1024 && f.type !== 'image/png') { return f; }
        var lienzo = document.createElement('canvas');
        lienzo.width = Math.round(bmp.width * escala); lienzo.height = Math.round(bmp.height * escala);
        lienzo.getContext('2d').drawImage(bmp, 0, 0, lienzo.width, lienzo.height);
        return new Promise(function (ok) {
          lienzo.toBlob(function (b) {
            if (!b || b.size >= f.size) { ok(f); return; }
            var nombre = (f.name || 'foto').replace(/\.[^.]+$/, '') + '.jpg';
            ok(new File([b], nombre, { type: 'image/jpeg', lastModified: Date.now() }));
          }, 'image/jpeg', CALIDAD);
        });
      }).catch(function () { return f; });
    }
    function usarArchivo(f) {
      if (!f) { return; }
      if (!/^image\//.test(f.type)) { avisar('El archivo debe ser una imagen.'); archivo.value = ''; return; }
      optimizar(f).then(function (lista) {
        if (['image/jpeg', 'image/png', 'image/webp'].indexOf(lista.type) === -1) { avisar('La imagen debe ser JPG, PNG o WEBP.'); archivo.value = ''; return; }
        if (lista.size > 8 * 1024 * 1024) { avisar('La imagen supera los 8 MB.'); archivo.value = ''; return; }
        try { var dt = new DataTransfer(); dt.items.add(lista); archivo.files = dt.files; } catch (e) { if (f !== lista) { avisar('No se pudo preparar la foto.'); return; } }
        mostrarFoto();
      });
    }
    function mostrarFoto() {
      var f = archivo.files && archivo.files[0];
      if (!f) { return; }
      caja.innerHTML = '';
      var envoltorio = el('div', 'scan-wrap'); envoltorio.id = 'scan-wrap';
      var img = document.createElement('img'); img.alt = 'Evidencia de la incidencia'; img.src = URL.createObjectURL(f);
      var esquinas = el('div', 'scan-corners'); for (var k = 0; k < 4; k++) { esquinas.appendChild(document.createElement('i')); }
      var quitar = el('button', 'btn btn-sm btn-danger rm-img'); quitar.type = 'button';
      quitar.appendChild(icono('trash-2')); quitar.appendChild(document.createTextNode('Quitar'));
      quitar.addEventListener('click', quitarFoto);
      envoltorio.appendChild(img); envoltorio.appendChild(el('div', 'scan-line')); envoltorio.appendChild(esquinas); envoltorio.appendChild(quitar);
      caja.appendChild(envoltorio); iconos();
    }
    function enlazarDz() {
      if (!dz) { return; }
      var bc = $('#btn-camara'), bg = $('#btn-galeria');
      if (bc) { bc.addEventListener('click', function (e) { e.stopPropagation(); camara.click(); }); }
      if (bg) { bg.addEventListener('click', function (e) { e.stopPropagation(); archivo.click(); }); }
      dz.addEventListener('click', function () { archivo.click(); });
      dz.addEventListener('keydown', function (e) { if (e.target === dz && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); archivo.click(); } });
      dz.addEventListener('dragover', function (e) { e.preventDefault(); dz.classList.add('over'); });
      dz.addEventListener('dragleave', function () { dz.classList.remove('over'); });
      dz.addEventListener('drop', function (e) {
        e.preventDefault(); dz.classList.remove('over');
        if (e.dataTransfer && e.dataTransfer.files.length) { usarArchivo(e.dataTransfer.files[0]); }
      });
    }
    archivo.addEventListener('change', function () {
      var f = archivo.files && archivo.files[0];
      if (f) { usarArchivo(f); }
    });
    if (camara) { camara.addEventListener('change', function () { usarArchivo(camara.files && camara.files[0]); camara.value = ''; }); }
    enlazarDz();

    /* --- Análisis con IA (vista previa; no guarda nada) --- */
    var boton = $('#btn-analizar'), salida = $('#ia-resultado');
    function tarjetaIA(r) {
      var cont = el('div');
      var cab = el('div', 'conf-wrap');
      var anillo = el('div', 'conf-ring'); anillo.style.setProperty('--v', String(parseInt(r.confianza, 10) || 0));
      anillo.appendChild(el('span', '', (parseInt(r.confianza, 10) || 0) + '%'));
      var info = el('div'); info.style.minWidth = '0';
      var etiqueta = el('div', 'lbl ai-lbl', 'Nivel de confianza');
      var cat = el('div', '', r.categoria); cat.style.cssText = 'font-size:16px;font-weight:700;margin:2px 0';
      var sub = el('div', 'muted', r.subcategoria); sub.style.fontSize = '12.5px';
      var marcas = el('div'); marcas.style.cssText = 'margin-top:6px;display:flex;gap:6px;flex-wrap:wrap';
      marcas.appendChild(el('span', 'badge b-' + r.prioridad, r.prioridad));
      if (r.modo === 'imagen') { marcas.appendChild(el('span', 'badge e-En-evaluación', 'Solo imagen')); }
      var ia = el('span', 'badge b-ai'); ia.appendChild(icono('brain-circuit')); ia.appendChild(document.createTextNode('Predicción IA')); marcas.appendChild(ia);
      [etiqueta, cat, sub, marcas].forEach(function (n) { info.appendChild(n); });
      cab.appendChild(anillo); cab.appendChild(info); cont.appendChild(cab);

      if ((r.hits || []).length || (r.objetos || []).length) {
        var chips = el('div'); chips.style.cssText = 'display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px';
        (r.hits || []).forEach(function (h) { var c = el('span', 'chip chip-p'); c.appendChild(icono('text-cursor')); c.appendChild(document.createTextNode(h)); chips.appendChild(c); });
        (r.objetos || []).forEach(function (o) { var c = el('span', 'chip chip-p'); c.appendChild(icono('scan-eye')); c.appendChild(document.createTextNode(o)); chips.appendChild(c); });
        cont.appendChild(chips);
      }
      if (r.titulo_sugerido || r.descripcion_sugerida) {
        var gen = el('div'); gen.style.marginBottom = '10px';
        gen.appendChild(el('div', 'lbl', 'Texto generado por la IA'));
        if (r.titulo_sugerido) { var tt = el('div', '', r.titulo_sugerido); tt.style.cssText = 'font-weight:700;font-size:13.5px;margin-top:4px'; gen.appendChild(tt); }
        if (r.descripcion_sugerida) { var dd = el('div', 'muted', r.descripcion_sugerida); dd.style.fontSize = '12.5px'; gen.appendChild(dd); }
        cont.appendChild(gen);
      }
      if (r.justificacion) {
        var porque = el('div', 'ai-porque');
        var ph = el('div', 'ai-porque-h'); ph.appendChild(icono('brain-circuit')); ph.appendChild(document.createTextNode('¿Por qué esta clasificación?'));
        porque.appendChild(ph); porque.appendChild(el('p', '', r.justificacion));
        cont.appendChild(porque);
      }
      var expl = el('div', 'expl');
      (r.explicacion || []).filter(function (t) { return !(r.justificacion && t.indexOf('Razonamiento de la IA') === 0); }).forEach(function (t) {
        var ic = /^Evidencia/.test(t) ? 'image' : (/^Prioridad|^Características/.test(t) ? 'gauge' : (/^Aviso/.test(t) ? 'triangle-alert' : 'file-text'));
        var f = el('div'); f.appendChild(icono(ic)); f.appendChild(el('span', '', t)); expl.appendChild(f);
      });
      cont.appendChild(expl);
      return cont;
    }
    function estadoBoton(analizando) {
      boton.disabled = analizando;
      boton.innerHTML = '';
      boton.appendChild(icono(analizando ? 'loader' : 'scan-search'));
      boton.appendChild(document.createTextNode(analizando ? 'Analizando…' : 'Analizar con SmartCampus AI'));
      iconos();
    }
    boton.addEventListener('click', function () {
      var titulo = $('#f-titulo').value.trim(), desc = $('#f-desc').value.trim();
      var tieneFoto = !!(archivo.files && archivo.files.length);
      if (!titulo && !desc && !tieneFoto) { avisar('Escribe un título o descripción, o adjunta una foto, para analizar.'); $('#f-titulo').focus(); return; }
      estadoBoton(true);
      var marco = $('#scan-wrap'); if (marco) { marco.classList.add('scanning'); }
      salida.innerHTML = '';
      var carga = el('div', 'ai-loading'); carga.appendChild(el('div', 'spinner'));
      var t1 = el('div', '', 'Procesando texto, imagen y contexto…'); t1.style.cssText = 'font-size:13px;font-weight:600'; carga.appendChild(t1);
      salida.appendChild(carga);

      var token = document.querySelector('meta[name="csrf-token"]');
      var datos = new FormData(); // multipart: permite enviar la foto (no se pone Content-Type a mano)
      datos.append('titulo', titulo); datos.append('descripcion', desc);
      if (aula.value) { datos.append('ubicacion_id', aula.value); }
      if ($('#f-area').value) { datos.append('area_id', $('#f-area').value); }
      if (tieneFoto) { datos.append('foto', archivo.files[0]); }
      var pedido = fetch(form.getAttribute('data-analizar'), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : '' },
        body: datos
      }).then(function (r) { return r.json().then(function (d) { if (!r.ok) { throw new Error(d.message || 'No se pudo analizar.'); } return d; }); });
      var minimo = new Promise(function (ok) { setTimeout(ok, 1200); }); // que se aprecie el escaneo

      Promise.all([pedido, minimo]).then(function (res) {
        var r = res[0];
        $('#f-cat').value = r.categoria_id || '';
        $('#f-cat').dispatchEvent(new Event('change'));
        $('#f-sub').value = r.subcategoria_id || '';
        $('#f-prio').value = r.prioridad;
        salida.innerHTML = ''; salida.appendChild(tarjetaIA(r));
      }).catch(function (e) {
        salida.innerHTML = ''; salida.appendChild(el('div', 'muted', e.message || 'No se pudo analizar.'));
      }).then(function () {
        if (marco) { marco.classList.remove('scanning'); }
        estadoBoton(false); iconos();
      });
    });
  }

  /* ---------- Aviso rápido (toast) hecho en el navegador ---------- */
  function avisar(texto) {
    var cont = document.getElementById('toasts');
    if (!cont) { window.alert(texto); return; }
    var t = el('div', 'toast error'); t.setAttribute('role', 'status');
    t.appendChild(icono('alert-triangle')); t.appendChild(el('span', '', texto));
    cont.appendChild(t); iconos();
    setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 6000);
  }

  /* ---------- Campana de notificaciones ---------- */
  function campana() {
    var cont = document.getElementById('campana');
    if (!cont) { return; }
    var boton = $('#campana-btn'), cuenta = $('#campana-cuenta'), panel = $('#campana-panel');
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var iconos_ = { critica: ['siren', 'var(--r)'], asignacion: ['user-check', 'var(--c)'], estado: ['activity', 'var(--g)'], info: ['info', 'var(--muted)'] };

    function pintarCuenta(n) { cuenta.textContent = n > 99 ? '99+' : String(n); cuenta.hidden = !(n > 0); }
    function pedir(url, metodo) {
      return fetch(url, { method: metodo || 'GET', credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': tokenMeta ? tokenMeta.content : '' } })
        .then(function (r) { if (!r.ok) { throw new Error('http'); } return r.json(); });
    }
    function cargar() {
      return pedir(cont.getAttribute('data-url')).then(function (d) { pintarCuenta(d.no_leidas); return d; });
    }
    function pintarLista(d) {
      panel.innerHTML = '';
      var cab = el('div', 'notif-h'); cab.appendChild(el('b', '', 'Notificaciones'));
      var todas = el('button', 'btn btn-sm'); todas.type = 'button';
      todas.appendChild(icono('check-check')); todas.appendChild(document.createTextNode('Marcar leídas'));
      todas.addEventListener('click', function () {
        pedir(cont.getAttribute('data-base') + '/leer-todas', 'POST').then(cargar).then(pintarLista).catch(function () {});
      });
      cab.appendChild(todas); panel.appendChild(cab);

      if (!d.items.length) {
        var vacio = el('div', 'empty'); vacio.appendChild(icono('bell-off')); vacio.appendChild(el('div', '', 'Sin notificaciones')); panel.appendChild(vacio);
      }
      d.items.forEach(function (n) {
        var fila = el('button', 'notif-i' + (n.leida ? '' : ' unread')); fila.type = 'button';
        fila.style.cssText = 'width:100%;text-align:left;background:none;border-left:0;border-right:0;border-top:0;color:inherit;font:inherit';
        var par = iconos_[n.tipo] || iconos_.info;
        var ic = el('div', 'ic'); ic.style.color = par[1]; ic.appendChild(icono(par[0]));
        var txt = el('div'); txt.appendChild(el('div', 't', n.texto)); txt.appendChild(el('div', 'd', n.fecha));
        fila.appendChild(ic); fila.appendChild(txt);
        fila.addEventListener('click', function () {
          pedir(cont.getAttribute('data-base') + '/' + encodeURIComponent(n.id) + '/leer', 'POST').catch(function () {}).then(function () {
            if (n.url) { window.location.href = n.url; } else { cargar().then(pintarLista); }
          });
        });
        panel.appendChild(fila);
      });
      iconos();
    }
    function cerrar() { panel.hidden = true; boton.setAttribute('aria-expanded', 'false'); }

    pintarCuenta(parseInt(cont.getAttribute('data-inicial'), 10) || 0);
    boton.addEventListener('click', function () {
      if (!panel.hidden) { cerrar(); return; }
      cerrarConfigTema();
      panel.hidden = false; boton.setAttribute('aria-expanded', 'true');
      cargar().then(pintarLista).catch(function () { panel.innerHTML = ''; panel.appendChild(el('div', 'empty', 'No se pudieron cargar las notificaciones.')); });
    });
    document.addEventListener('click', function (e) { if (!panel.hidden && !e.target.closest('#campana')) { cerrar(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cerrar(); } });
    setInterval(function () { cargar().then(function (d) { if (!panel.hidden) { pintarLista(d); } }).catch(function () {}); }, 45000);
  }

  /* ---------- Contadores animados y botón Imprimir ---------- */
  function contadores() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
    $$('[data-count]').forEach(function (nodo) {
      var hasta = parseInt(nodo.getAttribute('data-count'), 10) || 0, t0 = performance.now(), dur = 800;
      function paso(t) {
        var k = Math.min(1, (t - t0) / dur);
        nodo.textContent = String(Math.round(hasta * (1 - Math.pow(1 - k, 3))));
        if (k < 1) { requestAnimationFrame(paso); }
      }
      nodo.textContent = '0';
      requestAnimationFrame(paso);
    });
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-imprimir]')) { e.preventDefault(); window.print(); }
  });

  /* ---------- Tema (oscuro / claro): un solo botón con sol y luna ---------- */
  function cerrarConfigTema() { /* compatibilidad: ya no hay menú de configuración */ }
  function configurarTema() {
    var root = document.documentElement;
    var botones = $$('[data-tema-toggle]');

    function normalizar(valor) { return valor === 'light' ? 'light' : 'dark'; }
    function leerGuardado() {
      try { return normalizar(window.localStorage.getItem('smartcampus_tema')); } catch (e) { return 'dark'; }
    }
    function aplicarTema(tema, guardar) {
      var valido = normalizar(tema);
      root.setAttribute('data-theme', valido);
      if (guardar !== false) {
        try { window.localStorage.setItem('smartcampus_tema', valido); } catch (e) { /* sin storage */ }
      }
      var meta = $('meta[name="theme-color"]');
      if (meta) { meta.setAttribute('content', valido === 'light' ? '#eef3fb' : '#000000'); }
      var texto = valido === 'light' ? 'Cambiar a modo oscuro' : 'Cambiar a modo claro';
      botones.forEach(function (b) { b.setAttribute('aria-label', texto); b.setAttribute('title', texto); });
      try {
        window.dispatchEvent(new CustomEvent('smartcampus:tema', { detail: { tema: valido } }));
      } catch (e) { /* navegadores sin CustomEvent */ }
    }

    aplicarTema(leerGuardado(), false);
    window.addEventListener('storage', function (e) {
      if (e.key === 'smartcampus_tema') { aplicarTema(e.newValue, false); }
    });
    botones.forEach(function (b) {
      b.addEventListener('click', function () {
        root.classList.add('tema-cambiando');
        aplicarTema(root.getAttribute('data-theme') === 'light' ? 'dark' : 'light', true);
        b.classList.remove('giro'); void b.offsetWidth; b.classList.add('giro');
        setTimeout(function () { root.classList.remove('tema-cambiando'); }, 450);
      });
    });
  }

  /* ---------- Filtros plegables de la bandeja (celular) ---------- */
  function filtrosPlegables() {
    $$('[data-filtros]').forEach(function (caja) {
      if (caja.hasAttribute('data-activos')) { caja.classList.add('abiertos'); }
      var b = caja.querySelector('[data-toggle-filtros]');
      if (!b) { return; }
      b.setAttribute('aria-expanded', caja.classList.contains('abiertos') ? 'true' : 'false');
      b.addEventListener('click', function () {
        var abierto = caja.classList.toggle('abiertos');
        b.setAttribute('aria-expanded', abierto ? 'true' : 'false');
      });
    });
  }

  /* ---------- Landing cinematográfica ---------- */
  function landingCine() {
    var land = document.querySelector('.land');
    if (!land) { return; }
    var quieto = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var tactil = window.matchMedia('(hover: none), (pointer: coarse)').matches;

    // Párrafo: cada palabra entra como un subtítulo.
    $$('[data-cine-palabras]').forEach(function (p) {
      if (quieto) { return; }
      var partes = p.textContent.split(/(\s+)/);
      p.textContent = '';
      var n = 0;
      partes.forEach(function (t) {
        if (!t) { return; }
        if (/^\s+$/.test(t)) { p.appendChild(document.createTextNode(' ')); return; }
        var w = document.createElement('span');
        w.className = 'w';
        w.textContent = t;
        w.style.setProperty('--i', n++);
        p.appendChild(w);
      });
      p.classList.add('cine-listo');
    });

    if (quieto) { return; }

    // Fondo con parallax del mouse (solo PC).
    if (!tactil) {
      land.addEventListener('mousemove', function (e) {
        land.style.setProperty('--mx', ((e.clientX / window.innerWidth) - 0.5).toFixed(3));
        land.style.setProperty('--my', ((e.clientY / window.innerHeight) - 0.5).toFixed(3));
      });
    }

    // Efecto cámara: el hero se aleja al bajar; la línea de pasos avanza con el scroll.
    var hero = document.querySelector('[data-hero-cine] .hero-in');
    var foto = document.querySelector('.hero-foto span');
    var linea = document.querySelector('[data-linea-pasos]');
    var pasos = $$('[data-pasos] .step');
    var nodos = linea ? $$('.tl-nodo', linea) : [];
    var pedido = false;
    function alDesplazar() {
      pedido = false;
      var vh = window.innerHeight;
      if (hero) {
        var h = hero.parentNode.offsetHeight || vh;
        var p = Math.min(Math.max(window.scrollY / (h * 0.9), 0), 1);
        hero.style.transform = 'translateY(' + (p * 70).toFixed(1) + 'px) scale(' + (1 - p * 0.08).toFixed(3) + ')';
        hero.style.opacity = (1 - p * 0.85).toFixed(3);
        if (foto) {
          foto.style.setProperty('--fy', (window.scrollY * 0.35).toFixed(1) + 'px');
          foto.style.setProperty('--fs', (1 + p * 0.06).toFixed(3));
        }
      }
      if (linea && pasos.length) {
        var caja = pasos[0].parentNode.getBoundingClientRect();
        // 0 cuando los pasos asoman por abajo; 1 cuando el último paso ya está a la vista.
        var avance = (vh * 0.85 - caja.top) / Math.max(caja.height - vh * 0.05, 1);
        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) { avance = 1; }
        avance = Math.min(Math.max(avance, 0), 1);
        linea.style.setProperty('--prog', avance.toFixed(3));
        var encendidos = avance <= 0 ? 0 : Math.min(pasos.length, Math.floor(avance * (pasos.length - 1) + 1.0001));
        pasos.forEach(function (st, i) { st.classList.toggle('on', i < encendidos); });
        nodos.forEach(function (nd, i) { nd.classList.toggle('on', i < encendidos); });
      }
    }
    window.addEventListener('scroll', function () { if (!pedido) { pedido = true; requestAnimationFrame(alDesplazar); } }, { passive: true });
    window.addEventListener('resize', alDesplazar);
    alDesplazar();

    // Footer: aparece suave al llegar al final de la página.
    var pie = document.querySelector('.foot-cine');
    if (pie && 'IntersectionObserver' in window) {
      pie.classList.add('oculto');
      new IntersectionObserver(function (en, obs) {
        if (en[0].isIntersecting) { pie.classList.remove('oculto'); obs.disconnect(); }
      }, { threshold: 0.2 }).observe(pie);
    }

    // Tarjetas: giro 3D y brillo que sigue al cursor (solo PC).
    if (!tactil) {
      $$('[data-tilt] .land-feat').forEach(function (c) {
        c.addEventListener('mousemove', function (e) {
          var r = c.getBoundingClientRect();
          var x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
          c.classList.add('tilt-on');
          c.style.setProperty('--ry', ((x - 0.5) * 10).toFixed(2) + 'deg');
          c.style.setProperty('--rx', ((0.5 - y) * 8).toFixed(2) + 'deg');
          c.style.setProperty('--ty', '-6px');
          c.style.setProperty('--gx', (x * 100).toFixed(1) + '%');
          c.style.setProperty('--gy', (y * 100).toFixed(1) + '%');
        });
        c.addEventListener('mouseleave', function () {
          c.classList.remove('tilt-on');
          ['--rx', '--ry', '--ty'].forEach(function (v) { c.style.removeProperty(v); });
        });
      });
    }
  }

  /* ---------- Landing: aparecer al hacer scroll ---------- */
  function revelarAlScroll() {
    var els = $$('.revelar');
    if (!els.length) { return; }
    if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('visible'); }); return; }
    var obs = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('visible'); obs.unobserve(en.target); }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    els.forEach(function (e) { obs.observe(e); });
  }

  /* ---------- Tablas: deslizar de lado en el celular ---------- */
  function tablasDeslizables() {
    $$('.tbl-wrap').forEach(function (caja) {
      if (caja.parentNode.classList.contains('tbl-marco')) { return; }
      var marco = document.createElement('div');
      marco.className = 'tbl-marco';
      caja.parentNode.insertBefore(marco, caja);
      var pista = document.createElement('p');
      pista.className = 'tbl-pista';
      pista.innerHTML = '<i data-lucide="move-horizontal"></i>Desliza para ver más columnas';
      marco.appendChild(pista);
      marco.appendChild(caja);
      function revisar() {
        var sobra = caja.scrollWidth - caja.clientWidth;
        marco.classList.toggle('desplazable', sobra > 4);
        marco.classList.toggle('hay-mas', sobra > 4 && caja.scrollLeft < sobra - 4);
      }
      caja.addEventListener('scroll', revisar, { passive: true });
      window.addEventListener('resize', revisar);
      revisar();
    });
  }

  /* ---------- Entrada escalonada de bloques, tarjetas y barras ---------- */
  function entradaEscalonada() {
    var vista = document.getElementById('view');
    if (!vista) { return; }
    Array.prototype.forEach.call(vista.children, function (el, i) { el.style.setProperty('--d', Math.min(i * 0.07, 0.5) + 's'); });
    $$('#view .stats, #view .graficos').forEach(function (g) {
      Array.prototype.forEach.call(g.children, function (el, i) { el.style.setProperty('--d', Math.min(i * 0.06, 0.6) + 's'); });
    });
    $$('#view .bar-row').forEach(function (fila, i) { fila.style.setProperty('--d', Math.min((i % 8) * 0.05, 0.4) + 's'); });
  }

  /* ---------- Inicio ---------- */
  function iniciar() {
    landingCine();
    revelarAlScroll();
    entradaEscalonada();
    tablasDeslizables();
    configurarTema();
    filtrosPlegables();
    selectoresCategoria();
    formularioReporte();
    campana();
    contadores();
    iconos();
    var inicial = document.getElementById('estado-inicial');
    if (inicial && inicial.getAttribute('data-modal')) { abrirCuadro(inicial.getAttribute('data-modal')); }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', iniciar); } else { iniciar(); }
})();
