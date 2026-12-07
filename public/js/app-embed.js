/* Modo app movil: ajustes que el CSS solo no puede hacer. */
(function () {
  function fix() {
    var vw = document.documentElement.clientWidth;

    // 0) Tablas de usuarios/credenciales: cada fila como tarjeta (etiqueta de la columna + valor)
    document.querySelectorAll('table.usr-table:not(.em-cards)').forEach(function (t) {
      var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
      t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
          if (heads[i] && !td.hasAttribute('data-label')) td.setAttribute('data-label', heads[i]);
        });
      });
      t.classList.add('em-cards');
    });

    // 1) Tablas: envolverlas en un contenedor con scroll horizontal
    document.querySelectorAll('table').forEach(function (t) {
      if (t.classList.contains('em-cards') || t.closest('.table-responsive, .em-scroll')) return;
      var w = document.createElement('div');
      w.className = 'em-scroll';
      t.parentNode.insertBefore(w, t);
      w.appendChild(t);
    });

    // 1b) Botones de buscar que solo tienen icono: agregarles el texto (una sola vez)
    document.querySelectorAll(".pc-content button[class*='search-btn'], .pc-content button[aria-label='Buscar']").forEach(function (b) {
      if (b.textContent.trim() !== '' || b.querySelector('.em-btn-txt')) return;
      var s = document.createElement('span');
      s.className = 'em-btn-txt';
      s.textContent = 'Buscar';
      b.appendChild(s);
    });

    // 2) Cualquier contenedor que se desborda: permitir salto de linea
    document.querySelectorAll('.pc-content *').forEach(function (el) {
      if (el.closest('.em-scroll') || el.closest('.table-responsive') || el.closest('table') || el.closest('.modal')) return;
      var cs = getComputedStyle(el);
      var noPartir = el.matches("[class*='search-wrap'], [class*='search-box'], [class*='search-field'], [class*='search-input-wrap']");
      if (!noPartir && el.clientWidth > 0 && el.scrollWidth > el.clientWidth + 2 && cs.overflowX === 'visible') {
        if (cs.display.indexOf('flex') > -1) {
          el.style.flexWrap = 'wrap';
          Array.prototype.forEach.call(el.children, function (c) {
            c.style.minWidth = '0';
            c.style.maxWidth = '100%';
          });
        } else if (cs.display.indexOf('grid') > -1) {
          el.style.gridTemplateColumns = 'minmax(0, 1fr)';
        }
      }
      var r = el.getBoundingClientRect();
      if (r.width > 0 && r.right > vw + 2 && cs.position !== 'fixed' && cs.position !== 'absolute') {
        el.style.maxWidth = '100%';
        el.style.boxSizing = 'border-box';
      }
    });
  }

  var timer;
  function later() {
    clearTimeout(timer);
    timer = setTimeout(fix, 250);
  }

  document.addEventListener('DOMContentLoaded', function () {
    fix();
    setTimeout(fix, 500);
    setTimeout(fix, 1500);
    new MutationObserver(later).observe(document.body, { childList: true, subtree: true });
  });
  window.addEventListener('load', fix);
  window.addEventListener('resize', later);
})();
