/*
 * Custom fields of a module (admin/modules/default/views/custom_fields.php): order of the list by drag and drop,
 * copy of the code for the theme, and the form of a field (choices and unit by type, identifier from the label).
 */
(function () {
    'use strict';

    const copyText = function (button) {
        const text = button.getAttribute('data-copy') || '';
        const done = function () {
            const copied = button.getAttribute('data-copied') || '';
            const title = button.getAttribute('title');
            button.classList.add('is-copied');
            if (copied !== '') button.setAttribute('title', copied);
            window.setTimeout(function () {
                button.classList.remove('is-copied');
                if (title !== null) button.setAttribute('title', title);
            }, 1600);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
            return;
        }
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        try {
            document.execCommand('copy');
            done();
        } finally {
            area.remove();
        }
    };

    // Same rule as CustomFields::identifier(): "Prix TTC (€)" gives "prix_ttc".
    const identifier = function (label) {
        let text = String(label || '').normalize('NFD').replace(/[̀-ͯ]/g, '');
        text = text.replace(/ß/g, 'ss').replace(/æ/gi, 'ae').replace(/œ/gi, 'oe').replace(/ø/gi, 'o').replace(/ł/gi, 'l');
        text = text.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        if (text === '') return '';
        if (!/^[a-z]/.test(text)) text = 'field_' + text;
        return text.slice(0, 64).replace(/_+$/, '');
    };

    document.addEventListener('click', function (event) {
        const copy = event.target.closest('.js-custom-field-copy');
        if (copy) {
            event.preventDefault();
            copyText(copy);
            return;
        }
        const confirmButton = event.target.closest('.custom-fields-screen .js-confirm');
        if (confirmButton && !window.confirm(confirmButton.getAttribute('data-confirm') || '')) {
            event.preventDefault();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const table = document.querySelector('.custom-fields-table');
        if (table && window.jQuery && window.jQuery.fn.sortable) {
            const body = window.jQuery(table).children('tbody');
            body.sortable({
                axis: 'y',
                // The handle is a button, which jQuery UI cancels by default.
                cancel: 'input, textarea, select, option',
                forcePlaceholderSize: true,
                handle: '.form-table-drag-handle',
                items: '> tr',
                placeholder: 'form-table-sortable-placeholder',
                helper: function (event, row) {
                    row.children().each(function () {
                        window.jQuery(this).width(window.jQuery(this).width());
                    });
                    return row;
                },
                update: function () {
                    const data = new FormData();
                    const token = document.querySelector('.custom-fields-screen input[name="csrf_token"]');
                    data.append('csrf_token', token ? token.value : '');
                    data.append('field_action', 'reorder');
                    body.children('tr').each(function () {
                        data.append('order[]', this.getAttribute('data-id') || '');
                    });
                    fetch(table.getAttribute('data-reorder-url'), {
                        method: 'POST',
                        mode: 'same-origin',
                        credentials: 'same-origin',
                        body: data
                    }).then(function (response) {
                        return response.ok ? response.json() : {success: false};
                    }).then(function (result) {
                        if (!result || !result.success) throw new Error('Order not saved');
                    }).catch(function () {
                        window.alert(table.getAttribute('data-error') || 'Error');
                        body.sortable('cancel');
                    });
                }
            });
        }

        const form = document.querySelector('.custom-field-form');
        if (!form) return;

        const isNew = form.getAttribute('data-new') === '1';
        const multi = form.querySelector('#custom-field-multi');
        const label = form.querySelector('#custom-field-label');
        const name = form.querySelector('#custom-field-name');
        const snippets = form.querySelectorAll('.js-custom-field-snippet');
        const snippetCopy = form.querySelector('.custom-field-code .js-custom-field-copy');
        const object = form.getAttribute('data-object') || '$item';
        let multiTouched = !isNew;
        let nameTouched = !isNew || (name && name.value !== '');

        const currentType = function () {
            const checked = form.querySelector('input[name="type"]:checked');
            return checked ? checked.value : 'text';
        };
        const refresh = function () {
            const type = currentType();
            form.querySelectorAll('.js-custom-field-for').forEach(function (row) {
                row.hidden = (row.getAttribute('data-types') || '').split(' ').indexOf(type) === -1;
            });
            const translated = !multi || multi.checked;
            form.querySelectorAll('.js-custom-field-translated').forEach(function (block) {
                block.hidden = !translated;
            });
            form.querySelectorAll('.custom-field-type-card').forEach(function (card) {
                card.classList.toggle('is-selected', card.querySelector('input').checked);
            });
        };
        const refreshSnippet = function () {
            const value = name && name.value.trim() !== '' ? name.value.trim() : 'field';
            const code = '<?php echo HtmlUtils::escape(' + object + "->field('" + value + "')); ?>";
            snippets.forEach(function (snippet) {
                snippet.textContent = code;
            });
            if (snippetCopy) snippetCopy.setAttribute('data-copy', code);
        };

        form.querySelectorAll('input[name="type"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (multi && !multiTouched) {
                    multi.checked = radio.getAttribute('data-translated') === '1';
                }
                refresh();
            });
        });
        if (multi) {
            multi.addEventListener('change', function () {
                multiTouched = true;
                refresh();
            });
        }
        if (isNew && label && name) {
            label.addEventListener('input', function () {
                if (!nameTouched) {
                    name.value = identifier(label.value);
                    refreshSnippet();
                }
            });
            name.addEventListener('input', function () {
                nameTouched = name.value !== '';
                name.value = name.value.toLowerCase().replace(/[^a-z0-9_]/g, '_');
                refreshSnippet();
            });
        }
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-untranslate-confirm') || '';
            if (!isNew && multi && form.getAttribute('data-multi') === '1' && !multi.checked
                && message !== '' && !window.confirm(message)) {
                event.preventDefault();
            }
        });

        refresh();
        refreshSnippet();
    });
}());
