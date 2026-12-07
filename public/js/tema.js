/* SmartCampus AI · aplica el tema guardado antes del primer pintado (evita parpadeo). */
(function () {
  'use strict';
  var tema = 'dark';
  try {
    var guardado = window.localStorage.getItem('smartcampus_tema');
    if (guardado === 'light' || guardado === 'dark') {
      tema = guardado;
    }
  } catch (e) { /* modo privado o storage bloqueado */ }

  document.documentElement.setAttribute('data-theme', tema);

  var meta = document.querySelector('meta[name="theme-color"]');
  if (meta) {
    meta.setAttribute('content', tema === 'light' ? '#f3f6fb' : '#000000');
  }
})();
