/**
 * Buscador en los <select> del admin (Select2 + Livewire).
 *
 * - Todo <select class="form-select"> con MIN_OPCIONES o más opciones recibe buscador automáticamente.
 * - select[data-buscar]      -> fuerza el buscador aunque tenga pocas opciones.
 * - select[data-sin-buscar]  -> nunca lo transforma.
 * - La búsqueda ignora tildes y mayúsculas: "jose" encuentra "José".
 * - Funciona con wire:model / wire:model.live y se vuelve a aplicar cuando Livewire repinta la pantalla.
 */
(function () {
    'use strict';

    var MIN_OPCIONES = 6;

    function normalizar(t) {
        return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    }

    // Todas las palabras escritas deben aparecer en el texto de la opción (en cualquier orden)
    function comparar(params, data) {
        if (!params.term || params.term.trim() === '') return data;

        // Grupos (<optgroup>): se filtran sus opciones una a una. Si el grupo se comparara por su
        // propio nombre ("Materias primas" contiene "ma"), mostraría todas sus opciones sin filtrar.
        if (data.children && data.children.length) {
            var hijos = [];
            for (var k = 0; k < data.children.length; k++) {
                var h = comparar(params, data.children[k]);
                if (h) hijos.push(h);
            }
            if (!hijos.length) return null;
            var copia = $.extend({}, data);
            copia.children = hijos;
            return copia;
        }

        if (typeof data.text === 'undefined') return null;
        var texto = normalizar(data.text);
        var palabras = normalizar(params.term).split(/\s+/).filter(Boolean);
        for (var i = 0; i < palabras.length; i++) {
            if (texto.indexOf(palabras[i]) === -1) return null;
        }
        return data;
    }

    function debeTransformar(el) {
        if (el.multiple || el.hasAttribute('data-sin-buscar')) return false;
        if (!el.classList.contains('form-select')) return false;
        if (el.hasAttribute('data-buscar')) return true;
        return el.options.length >= MIN_OPCIONES;
    }

    function contenedor(el) {
        return el.parentNode && el.parentNode.querySelector(':scope > .select2-container');
    }

    function iniciar(el) {
        var $el = $(el);
        var vacia = Array.prototype.find.call(el.options, function (o) { return o.value === ''; });
        var enModal = $el.closest('.modal');

        $el.select2({
            width: '100%',
            dropdownParent: enModal.length ? enModal : $(document.body),
            matcher: comparar,
            placeholder: vacia ? vacia.text : undefined,
            allowClear: false,
            language: {
                noResults: function () { return 'Sin resultados'; },
                searching: function () { return 'Buscando…'; },
                inputTooShort: function () { return ''; }
            }
        });

        var c = contenedor(el);
        if (c) {
            if (el.style.maxWidth) c.style.maxWidth = el.style.maxWidth;      // respeta max-width de los filtros
            if (el.classList.contains('is-invalid')) c.classList.add('select2-invalido');
        }

        // Select2 solo emite eventos de jQuery: se avisa a Livewire con un "change" nativo
        $el.off('select2:select.sb select2:clear.sb')
           .on('select2:select.sb select2:clear.sb', function () {
               el.dispatchEvent(new Event('change', { bubbles: true }));
           });

        // Al abrir, enfoca el cuadro de búsqueda (comportamiento esperado, también dentro de modales)
        $el.off('select2:open.sb').on('select2:open.sb', function () {
            var campo = document.querySelector('.select2-container--open .select2-search__field');
            if (campo) campo.focus();
        });
    }

    function aplicar(raiz) {
        if (!window.jQuery || !$.fn.select2) return;

        (raiz || document).querySelectorAll('select.form-select').forEach(function (el) {
            var inicializado = $(el).hasClass('select2-hidden-accessible');

            if (!debeTransformar(el)) {
                if (inicializado) $(el).select2('destroy');
                return;
            }

            // Livewire puede haber repintado el <select> sin su contenedor: se rehace
            if (inicializado && !contenedor(el)) {
                $(el).select2('destroy');
                inicializado = false;
            }

            if (!inicializado) {
                iniciar(el);
            } else {
                $(el).trigger('change.select2');        // refleja valor/opciones nuevos que mandó el servidor
                var c = contenedor(el);
                if (c) {
                    c.classList.toggle('select2-invalido', el.classList.contains('is-invalid'));
                    c.classList.toggle('select2-deshabilitado', el.disabled);
                }
            }
        });
    }

    // Los modales de Bootstrap abiertos por primera vez
    document.addEventListener('shown.bs.modal', function (e) { aplicar(e.target); });
    document.addEventListener('DOMContentLoaded', function () { aplicar(); });
    document.addEventListener('livewire:navigated', function () { aplicar(); });

    function enganchar() {
        Livewire.hook('commit', function (ctx) {
            ctx.succeed(function () { requestAnimationFrame(function () { aplicar(); }); });
        });
    }
    if (window.Livewire && typeof Livewire.hook === 'function') enganchar();
    else document.addEventListener('livewire:init', enganchar);

    // Por si las opciones cambian por JS fuera de Livewire
    window.SelectBuscable = { aplicar: aplicar };
})();
