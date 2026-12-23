/*
 * Evaluation form behaviour. Everything here is a convenience: without it every
 * field is still shown and saves correctly.
 *
 *  - A method dropdown with data-units sets the $ / % sign of its amount box
 *    (data-unit-target = the box's id, or boxes with data-unit-follows = the dropdown's id).
 *  - A year-row method dropdown (data-year-units) sets each year cell's sign:
 *    Year 1 gets the first unit, later years the second.
 *  - Elements with data-show-when="field[name]=a,b" show only while that
 *    dropdown has one of those values.
 *  - Leaving the page with unsaved changes asks first.
 */
(function () {
    'use strict';

    var form = document.querySelector('.step-form');
    if (!form) { return; }

    function setUnit(box, unit) {
        var wrap = box && box.closest('.unit-input');
        if (wrap && unit) { wrap.setAttribute('data-unit', unit); }
    }

    // Method + amount pairs.
    form.querySelectorAll('select[data-units]').forEach(function (sel) {
        var units = JSON.parse(sel.getAttribute('data-units'));
        function apply() {
            var unit = units[sel.value];
            var target = sel.getAttribute('data-unit-target');
            if (target) { setUnit(document.getElementById(target), unit); }
            form.querySelectorAll('[data-unit-follows="' + sel.id + '"]').forEach(function (box) { setUnit(box, unit); });
        }
        sel.addEventListener('change', apply);
        apply();
    });

    // Year rows.
    form.querySelectorAll('select[data-year-units]').forEach(function (sel) {
        var units = JSON.parse(sel.getAttribute('data-year-units'));
        function apply() {
            var u = units[sel.value];
            if (!u) { return; }
            form.querySelectorAll('[data-method-source="' + sel.id + '"]').forEach(function (cell) {
                setUnit(cell, cell.getAttribute('data-year') === '0' ? u[0] : u[1]);
            });
        }
        sel.addEventListener('change', apply);
        apply();
    });

    // Show / hide by a dropdown's value.
    var conditional = form.querySelectorAll('[data-show-when]');
    function applyConditions() {
        conditional.forEach(function (el) {
            var rule = el.getAttribute('data-show-when');
            var eq = rule.indexOf('=');
            var field = form.querySelector('[name="' + rule.slice(0, eq) + '"]');
            var allowed = rule.slice(eq + 1).split(',');
            el.hidden = !!field && allowed.indexOf(field.value) === -1;
        });
    }
    form.addEventListener('change', applyConditions);
    applyConditions();

    // Unsaved changes.
    var dirty = false;
    form.addEventListener('input', function () { dirty = true; });
    form.addEventListener('change', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
})();
