/*
 * Junta Aberta: behaviour shared by every page (served by the installation).
 *
 * Forms of the Nata form builder (nata.form.min.js): after an AJAX submission,
 * nata.form.js marks an invalid control with the .is-invalid class and fills
 * its "<id>-error" element; here the control also gets aria-invalid, as the
 * page rendered by the server does without JavaScript.
 */
(function () {
    'use strict';

    document.addEventListener('nata:form:element:after:validation', function (event) {
        var element = event.detail && event.detail.element;
        var control = event.target;
        if (!element || !control || !control.setAttribute) {
            return;
        }
        if (element.error) {
            control.setAttribute('aria-invalid', 'true');
        } else {
            control.removeAttribute('aria-invalid');
        }
    });
}());

/*
 * "Usar a minha localização" (issue form): the browser's geolocation fills the
 * hidden latitude, longitude and accuracy fields of the same form, and tells
 * the freguesia's map, when there is one (event junta:location on the form,
 * heard by public/js/street-map.js, which puts the pin there). The junta gets
 * a link to the point. The button only shows when the browser has geolocation.
 */
(function () {
    'use strict';

    function field(form, name) {
        return form.querySelector('input[name$="[' + name + ']"]');
    }

    function describe(accuracy) {
        var text = 'Localização registada';
        if (accuracy > 0) {
            text += ' (precisão de cerca de ' + Math.round(accuracy) + ' m)';
        }
        return text + '. A junta recebe um link para este ponto.';
    }

    function setUp(box) {
        var form = box.closest('form');
        var button = box.querySelector('[data-geolocation-button]');
        var status = box.querySelector('[data-geolocation-status]');
        if (!form || !button || !status || !('geolocation' in navigator)) {
            return;
        }
        var latitude = field(form, 'latitude');
        var longitude = field(form, 'longitude');
        var accuracy = field(form, 'location_accuracy');
        if (!latitude || !longitude || !accuracy) {
            return;
        }
        box.hidden = false;
        if (latitude.value && longitude.value) {
            status.textContent = describe(parseFloat(accuracy.value));
        }

        button.addEventListener('click', function () {
            button.disabled = true;
            status.textContent = 'A obter a localização…';
            navigator.geolocation.getCurrentPosition(function (position) {
                latitude.value = position.coords.latitude.toFixed(6);
                longitude.value = position.coords.longitude.toFixed(6);
                accuracy.value = Math.round(position.coords.accuracy);
                status.textContent = describe(position.coords.accuracy);
                button.disabled = false;
                form.dispatchEvent(new CustomEvent('junta:location', {
                    detail: { latitude: position.coords.latitude, longitude: position.coords.longitude, accuracy: position.coords.accuracy },
                }));
            }, function (error) {
                status.textContent = error.code === 1
                    ? 'Sem autorização para usar a localização. Pode escrever o local no campo «Onde é?».'
                    : 'Não foi possível obter a localização. Escreva o local no campo «Onde é?».';
                button.disabled = false;
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
        });
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-geolocation]'), setUp);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Main menu of the public site (templates/http/layout.tpl). The groups are
 * links to the page of their section without JavaScript; here each becomes
 * a disclosure button (aria-expanded) for its submenu, opened on click: only
 * one group open at a time, Escape closes the open group (focus back on its
 * button) or the menu of the small screens (focus back on the "Menu"
 * button), and a click or the focus
 * outside closes the open group. Below md, the "Menu" button shows and hides
 * the menu (aria-expanded); the layout adds the "js" class to <html>.
 */
(function () {
    'use strict';

    function init() {
        var nav = document.getElementById('main-menu');
        var toggle = document.querySelector('.menu-toggle[aria-controls="main-menu"]');
        if (!nav) {
            return;
        }
        // Each group: the link to the page of its section becomes a disclosure
        // button for its submenu (without JavaScript the link stays).
        var groups = Array.prototype.slice.call(nav.querySelectorAll('[data-menu-group]')).map(function (group) {
            var link = group.querySelector('a[data-submenu]');
            var list = document.getElementById(link.getAttribute('data-submenu'));
            var button = document.createElement('button');
            button.type = 'button';
            button.className = link.className;
            button.setAttribute('aria-expanded', 'false');
            button.setAttribute('aria-controls', list.id);
            button.textContent = link.textContent;
            var arrow = document.createElement('span');
            arrow.className = 'site-menu-arrow';
            arrow.setAttribute('aria-hidden', 'true');
            // The chevron-down of the Ágora icons (shared/_icon.tpl, chevron).
            arrow.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" focusable="false"><path fill-rule="evenodd" clip-rule="evenodd" d="M5.29289 8.29289C5.68342 7.90237 6.31658 7.90237 6.70711 8.29289L12 13.5858L17.2929 8.29289C17.6834 7.90237 18.3166 7.90237 18.7071 8.29289C19.0976 8.68342 19.0976 9.31658 18.7071 9.70711L12.7071 15.7071C12.3166 16.0976 11.6834 16.0976 11.2929 15.7071L5.29289 9.70711C4.90237 9.31658 4.90237 8.68342 5.29289 8.29289Z"/></svg>';
            button.appendChild(arrow);
            link.parentNode.replaceChild(button, link);
            list.hidden = true;

            return {element: group, button: button, list: list};
        });

        function setGroupOpen(group, open) {
            group.button.setAttribute('aria-expanded', open ? 'true' : 'false');
            group.list.hidden = !open;
            group.element.classList.toggle('is-open', open);
        }

        function closeGroups(except) {
            groups.forEach(function (group) {
                if (group !== except) {
                    setGroupOpen(group, false);
                }
            });
        }

        function setMenuOpen(open) {
            if (!toggle) {
                return;
            }
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            nav.classList.toggle('is-open', open);
        }

        // A press on another section button moves the focus before the click: closing the open group on that
        // focusout would shift the accordion on a phone and the click would miss the button. The click closes it.
        var pressing = false;
        nav.addEventListener('pointerdown', function (event) {
            pressing = !!event.target.closest('button.site-menu-link');
        });
        document.addEventListener('pointerup', function () {
            setTimeout(function () { pressing = false; }, 0);
        });

        groups.forEach(function (group) {
            group.button.addEventListener('click', function () {
                var open = group.button.getAttribute('aria-expanded') !== 'true';
                closeGroups(group);
                setGroupOpen(group, open);
            });
            group.element.addEventListener('focusout', function (event) {
                if (!pressing && event.relatedTarget && !group.element.contains(event.relatedTarget)) {
                    setGroupOpen(group, false);
                }
            });
        });
        if (toggle) {
            toggle.addEventListener('click', function () {
                setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }
            var openGroup = groups.filter(function (group) { return !group.list.hidden; })[0];
            if (openGroup) {
                setGroupOpen(openGroup, false);
                openGroup.button.focus();
                return;
            }
            if (toggle && nav.classList.contains('is-open') && nav.contains(document.activeElement)) {
                setMenuOpen(false);
                toggle.focus();
            }
        });

        document.addEventListener('click', function (event) {
            if (!nav.contains(event.target)) {
                closeGroups(null);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Image of a content form (management, templates/http/Admin/shared/_image_field.tpl):
 * as soon as a file is chosen, a warning when it is too small or too narrow for
 * the large use (the same rule as App\Core\Files\ResponsiveImages); and the
 * marker of the point of interest over the current image follows the choice.
 * Without JavaScript, the server shows the same warning after saving.
 */
(function () {
    'use strict';

    function largeUseWarning(width, height, minWidth, minHeight) {
        var ratio = width / height;
        if (width < minWidth || height < minHeight) {
            return 'A imagem tem ' + width + ' × ' + height + ' píxeis: para aparecer em grande são precisos pelo menos '
                + minWidth + ' × ' + minHeight + '. Assim aparece só em tamanho pequeno.';
        }
        if (ratio < 1.3 || ratio > 2.1) {
            return 'A imagem tem ' + width + ' × ' + height + ' píxeis: é demasiado ' + (ratio < 1.3 ? 'alta' : 'estreita')
                + ' para aparecer em grande (use uma imagem na horizontal, entre 4:3 e 2:1). Assim aparece só em tamanho pequeno.';
        }
        return '';
    }

    /**
     * The cover is the photo marked 'Capa' in the photos field (without one,
     * the first): the point of interest is chosen over it, also before saving,
     * when another photo is marked, one is removed or the order changes. The
     * point chosen goes with the cover when the form is saved.
     */
    function followCover(fieldset) {
        var preview = fieldset.querySelector('[data-focus-image]');
        if (!preview) {
            return;
        }
        var grid = fieldset.querySelector('[data-focus-grid]');
        var help = fieldset.querySelector('[data-focus-help]');
        var form = fieldset.closest('form') || fieldset;
        function showCover() {
            var button = form.querySelector('.btn-featured-file');
            var zone = button ? button.closest('.dropzone-previews') : null;
            if (!zone) {
                return;
            }
            var cover = zone.querySelector('.dz-preview.featured:not(.dz-error)') || zone.querySelector('.dz-preview:not(.dz-error)');
            var thumbnail = cover ? cover.querySelector('.dz-image img') : null;
            var source = thumbnail ? thumbnail.getAttribute('src') : null;
            if (!source || source === preview.getAttribute('src')) {
                return;
            }
            preview.src = source;
            preview.hidden = false;
            if (grid) {
                grid.removeAttribute('data-empty');
            }
            if (help) {
                help.hidden = false;
            }
        }
        form.addEventListener('click', function (event) {
            if (event.target.closest && event.target.closest('.btn-featured-file')) {
                // After the uploader has moved the mark.
                window.setTimeout(showCover, 0);
            }
        });
        form.addEventListener('nata:form:upload:change', function () {
            window.setTimeout(showCover, 0);
        });
    }

    function setUp(fieldset) {
        followCover(fieldset);
        var warning = fieldset.querySelector('[data-image-size-warning]');
        var minWidth = parseInt(fieldset.getAttribute('data-large-min-width'), 10);
        var minHeight = parseInt(fieldset.getAttribute('data-large-min-height'), 10);
        // The photos field may be outside the box (the news editor): the events come up to the form.
        // With a saved cover, a new photo is not the cover: no warning.
        var source = fieldset.closest('form') || fieldset;
        if (warning && window.URL && URL.createObjectURL && !fieldset.hasAttribute('data-has-image')) {
            source.addEventListener('nata:form:upload:change', function (event) {
                var type = event.detail && event.detail.type;
                if (type !== 'added' && type !== 'removed' && type !== 'error') {
                    return;
                }
                warning.hidden = true;
                warning.textContent = '';
                var file = window.JuntaAberta.uploadedImage(event.target);
                if (!file) {
                    return;
                }
                var url = URL.createObjectURL(file);
                var image = new Image();
                image.onload = function () {
                    var text = largeUseWarning(image.naturalWidth, image.naturalHeight, minWidth, minHeight);
                    warning.textContent = text;
                    warning.hidden = text === '';
                    URL.revokeObjectURL(url);
                };
                image.onerror = function () {
                    URL.revokeObjectURL(url);
                };
                image.src = url;
            });
        }

        var preview = fieldset.querySelector('[data-focus-preview]');
        if (!preview) {
            return;
        }
        function showFocus() {
            var checked = fieldset.querySelector('.focus-picker input[type="radio"]:checked');
            var parts = (checked ? checked.value : '50-50').split('-');
            preview.style.setProperty('--focus-x', parts[0] + '%');
            preview.style.setProperty('--focus-y', parts[1] + '%');
        }
        Array.prototype.forEach.call(fieldset.querySelectorAll('.focus-picker input[type="radio"]'), function (radio) {
            radio.addEventListener('change', showFocus);
        });
        showFocus();
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-image-field]'), setUp);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Menu of the management area (Admin/layout.tpl). On a phone, the "Menu"
 * button opens and closes it (Escape closes it and returns to the button).
 * From md, "Recolher menu" leaves only the icons, remembered in the browser
 * (the layout's <head> sets html.admin-rail before the page is drawn); a group
 * opened while the menu is narrow widens it again. Without JavaScript the
 * buttons stay hidden and the whole menu is visible.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'junta-aberta.admin-rail';

    function setRail(on) {
        document.documentElement.classList.toggle('admin-rail', on);
        var button = document.querySelector('[data-admin-rail-button]');
        if (button) {
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            button.querySelector('.admin-nav-label').textContent = on ? 'Expandir menu' : 'Recolher menu';
        }
        try {
            localStorage.setItem(STORAGE_KEY, on ? '1' : '0');
        } catch (error) {
            // Private mode: the choice is not remembered.
        }
    }

    function init() {
        var nav = document.querySelector('[data-admin-nav]');
        if (!nav) {
            return;
        }

        var menuButton = document.querySelector('[data-admin-menu-button]');
        if (menuButton) {
            var showMenu = function (open) {
                nav.classList.toggle('is-open', open);
                menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
                menuButton.querySelector('[data-admin-menu-closed]').hidden = open;
                menuButton.querySelector('[data-admin-menu-open]').hidden = !open;
            };
            menuButton.hidden = false;
            menuButton.addEventListener('click', function () {
                showMenu(!nav.classList.contains('is-open'));
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && nav.classList.contains('is-open')) {
                    showMenu(false);
                    menuButton.focus();
                }
            });
        }

        var railButton = document.querySelector('[data-admin-rail-button]');
        if (railButton) {
            railButton.hidden = false;
            setRail(document.documentElement.classList.contains('admin-rail'));
            railButton.addEventListener('click', function () {
                setRail(!document.documentElement.classList.contains('admin-rail'));
            });
            Array.prototype.forEach.call(nav.querySelectorAll('.admin-nav-group > summary'), function (summary) {
                summary.addEventListener('click', function (event) {
                    if (document.documentElement.classList.contains('admin-rail')) {
                        event.preventDefault();
                        summary.parentNode.open = true;
                        setRail(false);
                    }
                });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Editor of a news item (plugins/News/templates/http/Admin/News/edit.tpl):
 * - the counter of a textarea with a maximum length ([data-char-counter]);
 * - the main button says "Agendar" while "Agendar" is chosen;
 * - the image: the file just chosen is previewed under the dots of the point
 *   of interest, the description and "decorativa" appear, "Agora: …" follows
 *   the chosen point; a decorative image needs no description (disabled);
 * - the automatic save of a draft ([data-autosave-url], every
 *   [data-autosave-seconds] while something changed), shown in
 *   [data-autosave-status] ("Rascunho guardado às 10:32").
 * Without JavaScript every part of the form still works.
 */
(function () {
    'use strict';

    function counters(root) {
        Array.prototype.forEach.call(root.querySelectorAll('[data-char-counter]'), function (field) {
            var output = document.getElementById(field.getAttribute('data-char-counter'));
            if (!output) {
                return;
            }
            var max = output.getAttribute('data-max');
            function update() {
                output.textContent = field.value.length + ' de ' + max + ' caracteres';
            }
            field.addEventListener('input', update);
            update();
        });
    }

    function publishButton(root) {
        var button = root.querySelector('[data-publish-button]');
        var when = root.querySelector('[data-publish-when]');
        if (!button || !when) {
            return;
        }
        function update() {
            var schedule = when.querySelector('input[value="schedule"]:checked');
            button.textContent = button.getAttribute(schedule ? 'data-label-schedule' : 'data-label-now');
        }
        when.addEventListener('change', update);
        update();
    }

    function image(root) {
        var box = root.querySelector('[data-image-field]');
        if (!box) {
            return;
        }
        var grid = box.querySelector('[data-focus-grid]');
        var preview = box.querySelector('[data-focus-image]');
        var help = box.querySelector('[data-focus-help]');
        var current = box.querySelector('[data-focus-current]');
        var details = box.querySelector('[data-image-details]');
        var hasImage = box.hasAttribute('data-has-image');
        var originalSource = preview ? preview.getAttribute('src') : null;

        if (details && !hasImage) {
            details.hidden = true;
        }
        if (grid && current) {
            grid.addEventListener('change', function (event) {
                if (event.target.getAttribute('data-focus-label')) {
                    current.textContent = event.target.getAttribute('data-focus-label').toLowerCase();
                }
            });
        }
        if (preview && window.URL && URL.createObjectURL) {
            // Without a saved cover, the photo sent by the uploader is previewed
            // under the dots (it becomes the cover); removing it brings back the
            // empty box. The field is in the main column: the events come up to the root.
            root.addEventListener('nata:form:upload:change', function (event) {
                if (hasImage) {
                    return;
                }
                var type = event.detail && event.detail.type;
                if (type !== 'added' && type !== 'removed' && type !== 'error') {
                    return;
                }
                if (preview.getAttribute('data-object-url')) {
                    URL.revokeObjectURL(preview.getAttribute('data-object-url'));
                    preview.removeAttribute('data-object-url');
                }
                var file = window.JuntaAberta.uploadedImage(event.target);
                var shown = file !== null || hasImage;
                if (file) {
                    var url = URL.createObjectURL(file);
                    preview.setAttribute('data-object-url', url);
                    preview.src = url;
                } else if (originalSource) {
                    preview.src = originalSource;
                }
                preview.hidden = !shown;
                if (grid) {
                    if (shown) {
                        grid.removeAttribute('data-empty');
                    } else {
                        grid.setAttribute('data-empty', '');
                    }
                }
                if (help) {
                    help.hidden = !shown;
                }
                if (details) {
                    details.hidden = !shown;
                }
            });
        }

        var decorative = box.querySelector('input[type="checkbox"][name$="[image_decorative]"]');
        var alt = box.querySelector('textarea[name$="[image_alt]"]');
        if (decorative && alt) {
            var label = alt.id ? box.querySelector('label[for="' + alt.id + '"]') : null;
            function update() {
                alt.disabled = decorative.checked;
                if (label) {
                    label.firstChild.textContent = decorative.checked ? 'Descrição da imagem (não é precisa)' : 'Descrição da imagem (obrigatória)';
                }
            }
            decorative.addEventListener('change', update);
            update();
            // A disabled field is not sent: enable it before the form goes.
            alt.form.addEventListener('submit', function () {
                alt.disabled = false;
            });
        }
    }

    function autosave(root) {
        var url = root.getAttribute('data-autosave-url');
        var form = root.querySelector('form.nata[enctype], form.nata');
        var status = root.querySelector('[data-autosave-status]');
        if (!url || !form || !window.fetch || !window.FormData) {
            return;
        }
        var seconds = parseInt(root.getAttribute('data-autosave-seconds'), 10) || 30;
        var changed = false;
        var saving = false;
        form.addEventListener('input', function () {
            changed = true;
        });
        // Quill writes into the hidden textarea without an input event.
        var observer = root.querySelector('.ql-editor');
        if (observer && window.MutationObserver) {
            new MutationObserver(function () {
                changed = true;
            }).observe(observer, { childList: true, subtree: true, characterData: true });
        }
        form.addEventListener('submit', function () {
            changed = false;
        });
        window.setInterval(function () {
            if (!changed || saving) {
                return;
            }
            var editor = root.querySelector('textarea.form-text-editor');
            if (editor && editor._quillInstance) {
                var html = editor._quillInstance.root.innerHTML;
                editor.value = html === '<p><br></p>' ? '' : html;
            }
            var data = new FormData(form);
            data.delete('image[]');
            // Images uploaded since the page was opened are still temporary: checking
            // them here would move them and the next "Guardar" would not find them.
            // The draft is saved without them; "Guardar" saves them.
            if (editor && editor.name && editor.value.indexOf('data-nata-path') !== -1) {
                var text = document.createElement('template');
                text.innerHTML = editor.value;
                Array.prototype.forEach.call(text.content.querySelectorAll('img[data-nata-path]'), function (image) {
                    image.remove();
                });
                data.set(editor.name, text.innerHTML);
            }
            saving = true;
            changed = false;
            fetch(url, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (response) {
                    return response.json();
                })
                .then(function (result) {
                    if (status && result.saved) {
                        status.textContent = 'Rascunho guardado às ' + result.saved;
                    } else if (status && result.error) {
                        status.textContent = result.error;
                        changed = true;
                    }
                })
                .catch(function () {
                    changed = true;
                })
                .then(function () {
                    saving = false;
                });
        }, seconds * 1000);
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-news-editor]'), function (root) {
            counters(root);
            publishButton(root);
            image(root);
            autosave(root);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Opening hours in the management (Admin/shared/_opening_hours.tpl, design
 * copied from aobalcao). Everything here only MOVES values between the week's
 * own time fields: «Mudar vários dias de uma vez» (phone), the «Aberto»
 * switch, «Copiar para…», the × of a period; and redraws the summary. The
 * server reads only the fields, so without this script the page is still the
 * whole form. Also: «Fechado todo o dia» of a special day greys its times out
 * (the server ignores them when it is checked).
 */
(function () {
    'use strict';

    var DEFAULT_RANGES = [['09:00', '12:30'], ['14:00', '17:30']];

    function slotInputs(row, slot) {
        var box = row.querySelector('[data-hours-slot="' + slot + '"]');
        return box ? Array.prototype.slice.call(box.querySelectorAll('input[type="time"]')) : [];
    }

    function readRow(row) {
        return [0, 1].map(function (slot) {
            var inputs = slotInputs(row, slot);
            var opens = inputs[0] ? inputs[0].value.slice(0, 5) : '';
            var closes = inputs[1] ? inputs[1].value.slice(0, 5) : '';
            // 00:00 to 00:00 is no period (HoursInput::ranges()).
            if (!opens || !closes || (opens === '00:00' && closes === '00:00')) {
                return null;
            }
            return [opens, closes];
        });
    }

    function writeRow(row, ranges) {
        [0, 1].forEach(function (slot) {
            var inputs = slotInputs(row, slot);
            var range = ranges[slot];
            if (inputs[0]) {
                inputs[0].value = range ? range[0] : '';
            }
            if (inputs[1]) {
                inputs[1].value = range ? range[1] : '';
            }
        });
    }

    function describe(ranges) {
        var parts = ranges.filter(function (range) {
            return range !== null;
        }).map(function (range) {
            return range[0] + '–' + range[1];
        });
        return parts.length ? parts.join(' e ') : null;
    }

    function initHours(page) {
        var grid = page.querySelector('[data-hours-grid]');
        var rows = Array.prototype.slice.call(page.querySelectorAll('.hours-row'));
        var summary = page.querySelector('#hours-summary');
        var editor = page.querySelector('#hours-editor');
        var wide = window.matchMedia ? window.matchMedia('(min-width: 48rem)') : null;

        Array.prototype.forEach.call(page.querySelectorAll('[data-hours-js]'), function (element) {
            element.hidden = false;
        });

        /* On a phone the days are folded under «Acertar dia a dia», unless one
           has an error: a refusal is never hidden. */
        if (grid && !(wide && wide.matches) && !grid.querySelector('[aria-invalid="true"]')) {
            grid.open = false;
        }
        if (wide && wide.addEventListener && grid) {
            wide.addEventListener('change', function () {
                if (wide.matches) {
                    grid.open = true;
                }
            });
        }

        function paintRow(row) {
            var ranges = readRow(row);
            var open = ranges[0] !== null || ranges[1] !== null;
            var toggle = row.querySelector('[data-hours-open]');
            var label = row.querySelector('[data-hours-open-label]');
            if (toggle) {
                toggle.checked = open;
            }
            if (label) {
                label.textContent = open ? 'Sim' : 'Não';
            }
            row.classList.toggle('is-closed', !open);
        }

        /* «Segunda a sexta 09:00–12:30 e 14:00–17:30»: consecutive equal days together. */
        function paintSummary() {
            if (!summary) {
                return;
            }
            var groups = [];
            rows.forEach(function (row) {
                var text = describe(readRow(row));
                var last = groups[groups.length - 1];
                if (last && last.text === text) {
                    last.rows.push(row);
                } else {
                    groups.push({ text: text, rows: [row] });
                }
            });
            summary.innerHTML = '';
            groups.forEach(function (group) {
                var first = group.rows[0];
                var last = group.rows[group.rows.length - 1];
                var name = first.getAttribute('data-day-name');
                if (groups.length === 1) {
                    name = 'Todos os dias';
                } else if (group.rows.length === 2) {
                    name += ' e ' + last.getAttribute('data-day-name').toLowerCase();
                } else if (group.rows.length > 2) {
                    name = first.getAttribute('data-day-name').replace('-feira', '') + ' a ' + last.getAttribute('data-day-name').replace('-feira', '').toLowerCase();
                }
                var item = document.createElement('li');
                var day = document.createElement('span');
                day.className = 'font-semibold';
                day.textContent = name;
                var value = document.createElement('span');
                value.textContent = group.text === null ? 'Fechado' : group.text;
                item.appendChild(day);
                item.appendChild(document.createTextNode(' '));
                item.appendChild(value);
                summary.appendChild(item);
            });
        }

        function paintAll() {
            rows.forEach(paintRow);
            paintSummary();
        }

        function editorRanges() {
            if (!editor) {
                return [null, null];
            }
            return [0, 1].map(function (slot) {
                var box = editor.querySelector('[data-editor-slot="' + slot + '"]');
                if (!box || box.querySelector('[data-editor-none]').checked) {
                    return null;
                }
                var opens = box.querySelector('[data-editor-opens]').value;
                var closes = box.querySelector('[data-editor-closes]').value;
                return opens && closes && opens < closes ? [opens, closes] : null;
            });
        }

        function chosenDays() {
            return Array.prototype.slice.call(editor.querySelectorAll('[data-editor-day][aria-pressed="true"]')).map(function (chip) {
                return chip.getAttribute('data-editor-day');
            });
        }

        var DAY_NAMES = { 1: 'segunda', 2: 'terça', 3: 'quarta', 4: 'quinta', 5: 'sexta', 6: 'sábado', 7: 'domingo' };

        function paintEditor() {
            var days = chosenDays();
            var apply = editor.querySelector('[data-editor-apply]');
            Array.prototype.forEach.call(editor.querySelectorAll('[data-editor-slot]'), function (box) {
                var none = box.querySelector('[data-editor-none]').checked;
                Array.prototype.forEach.call(box.querySelectorAll('input[type="time"]'), function (input) {
                    input.disabled = none;
                });
            });
            apply.disabled = days.length === 0;
            if (days.length === 0) {
                apply.textContent = 'Escolha os dias';
            } else if (days.length === 1) {
                apply.textContent = 'Aplicar a ' + DAY_NAMES[days[0]];
            } else {
                apply.textContent = 'Aplicar aos ' + days.length + ' dias';
            }
        }

        if (editor) {
            editor.addEventListener('click', function (event) {
                var chip = event.target.closest('[data-editor-day]');
                if (chip) {
                    chip.setAttribute('aria-pressed', chip.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
                    paintEditor();
                    return;
                }
                if (event.target.closest('[data-editor-apply]')) {
                    var ranges = editorRanges();
                    chosenDays().forEach(function (weekday) {
                        var row = page.querySelector('.hours-row[data-weekday="' + weekday + '"]');
                        if (row) {
                            writeRow(row, ranges);
                        }
                    });
                    paintAll();
                }
            });
            editor.addEventListener('change', paintEditor);
            paintEditor();
        }

        page.addEventListener('click', function (event) {
            var clear = event.target.closest('[data-hours-clear-slot]');
            if (clear) {
                Array.prototype.forEach.call(clear.closest('[data-hours-slot]').querySelectorAll('input[type="time"]'), function (input) {
                    input.value = '';
                });
                paintAll();
                return;
            }
            var copy = event.target.closest('[data-copy-apply]');
            if (copy) {
                var menu = copy.closest('[data-copy-menu]');
                var source = readRow(copy.closest('.hours-row'));
                Array.prototype.forEach.call(menu.querySelectorAll('[data-copy-target]:checked'), function (box) {
                    var row = page.querySelector('.hours-row[data-weekday="' + box.value + '"]');
                    if (row) {
                        writeRow(row, source);
                    }
                    box.checked = false;
                });
                menu.open = false;
                paintAll();
            }
        });

        page.addEventListener('change', function (event) {
            var toggle = event.target.closest('[data-hours-open]');
            if (toggle) {
                var row = toggle.closest('.hours-row');
                if (toggle.checked) {
                    var ranges = editorRanges();
                    writeRow(row, ranges[0] || ranges[1] ? ranges : DEFAULT_RANGES);
                } else {
                    writeRow(row, [null, null]);
                }
                paintAll();
                return;
            }
            if (event.target.closest('.hours-row') && event.target.matches('input[type="time"]')) {
                paintAll();
            }
            var closed = event.target.closest('[data-special-closed]');
            if (closed) {
                paintSpecial(closed.closest('[data-special-form]'));
            }
        });

        function paintSpecial(form) {
            var closed = form.querySelector('[data-special-closed]');
            var hours = form.querySelector('[data-special-hours]');
            if (closed && hours) {
                hours.classList.toggle('is-disabled', closed.checked);
                Array.prototype.forEach.call(hours.querySelectorAll('input'), function (input) {
                    input.disabled = closed.checked;
                });
            }
        }

        Array.prototype.forEach.call(page.querySelectorAll('[data-special-form]'), paintSpecial);
        paintAll();
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-hours-page]'), initHours);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Upload fields of the forms (templates/Form/junta/element/upload.tpl): the
 * NataPHP uploader makes the dashed box open the file dialog on a click and
 * take dropped files; here the box is also a button for the keyboard (Tab
 * reaches it, Enter or Space opens the dialog), named by the field's label and
 * described by the hint. Keys pressed on the buttons of a sent file
 * ("Remover") are theirs. The size of each file is written as on the rest of
 * the site ("1 KB", "1,2 MB"), not in Dropzone's "0.1 KiB".
 */
(function () {
    'use strict';

    function size(bytes) {
        if (bytes < 1000 * 1000) {
            return Math.max(1, Math.round(bytes / 1000)) + ' KB';
        }
        return (bytes / (1000 * 1000)).toFixed(1).replace('.', ',') + ' MB';
    }

    function writeSizes(zone) {
        var dropzone = zone._dropzone;
        if (!dropzone) {
            return;
        }
        dropzone.files.forEach(function (file) {
            var element = file.previewElement && file.previewElement.querySelector('[data-dz-size]');
            if (element) {
                element.textContent = size(file.size);
            }
        });
    }

    document.addEventListener('nata:form:upload:change', function (event) {
        var zone = event.target.closest ? event.target.closest('.upload-field') : null;
        if (zone) {
            writeSizes(zone);
        }
    });

    // The image of an upload field that was accepted (the first one; null when
    // there is none or it was refused), for the previews and the size warning.
    window.JuntaAberta = window.JuntaAberta || {};
    window.JuntaAberta.uploadedImage = function (element) {
        var zone = element && element.closest ? element.closest('.upload-field') : null;
        if (!zone || !zone._dropzone) {
            return null;
        }
        var files = zone._dropzone.files.filter(function (file) {
            return file.status !== 'error' && file.status !== 'canceled' && /^image\//.test(file.type || '');
        });
        return files.length > 0 ? files[0] : null;
    };

    function setUp(zone) {
        if (zone.hasAttribute('data-keyboard-ready')) {
            return;
        }
        zone.setAttribute('data-keyboard-ready', '');
        zone.setAttribute('role', 'button');
        zone.setAttribute('tabindex', '0');
        zone.addEventListener('keydown', function (event) {
            if (event.target !== zone || (event.key !== 'Enter' && event.key !== ' ')) {
                return;
            }
            event.preventDefault();
            zone.click();
        });
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('.upload-field'), setUp);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * «Criar» of the management area (Admin/_create_menu.tpl): a <details> that
 * works without JavaScript; here, Escape closes it (focus back on its button)
 * and a click or the focus outside closes it.
 */
(function () {
    var menus = Array.prototype.slice.call(document.querySelectorAll('[data-admin-create]'));
    if (menus.length === 0) {
        return;
    }
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }
        menus.forEach(function (menu) {
            if (menu.open) {
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        });
    });
    ['click', 'focusin'].forEach(function (type) {
        document.addEventListener(type, function (event) {
            menus.forEach(function (menu) {
                if (menu.open && !menu.contains(event.target)) {
                    menu.open = false;
                }
            });
        });
    });
})();

/*
 * Tabs of panels written one below the other ([data-tabs], e.g. the box to
 * write on the page of a request: "Responder ao freguês" and "Nota interna").
 * Each [data-tab-panel] becomes a tab named by its [data-tab-heading]; the
 * arrows, Home and End move between the tabs (WAI-ARIA tabs pattern). A panel
 * with an error is the one shown. Without JavaScript the panels stay one
 * below the other, each with its heading.
 */
(function () {
    'use strict';

    function setUp(box, boxIndex) {
        var panels = Array.prototype.slice.call(box.querySelectorAll('[data-tab-panel]'));
        if (panels.length < 2) {
            return;
        }
        var list = document.createElement('div');
        list.setAttribute('role', 'tablist');
        list.setAttribute('aria-label', box.getAttribute('data-tabs') || '');
        list.className = 'inbox-compose-tabs';
        var tabs = panels.map(function (panel, index) {
            var heading = panel.querySelector('[data-tab-heading]');
            var tab = document.createElement('button');
            var id = 'tabs-' + boxIndex + '-' + index;
            tab.type = 'button';
            tab.className = 'inbox-compose-tab';
            tab.id = id + '-tab';
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-controls', id + '-panel');
            tab.textContent = heading ? heading.textContent : String(index + 1);
            panel.id = id + '-panel';
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            list.appendChild(tab);
            return tab;
        });

        function select(index, focus) {
            tabs.forEach(function (tab, tabIndex) {
                var selected = tabIndex === index;
                tab.setAttribute('aria-selected', selected ? 'true' : 'false');
                tab.tabIndex = selected ? 0 : -1;
                panels[tabIndex].hidden = !selected;
            });
            if (focus) {
                tabs[index].focus();
            }
        }

        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () {
                select(index, false);
            });
            tab.addEventListener('keydown', function (event) {
                var next = null;
                if (event.key === 'ArrowRight') {
                    next = (index + 1) % tabs.length;
                } else if (event.key === 'ArrowLeft') {
                    next = (index - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'Home') {
                    next = 0;
                } else if (event.key === 'End') {
                    next = tabs.length - 1;
                }
                if (next !== null) {
                    event.preventDefault();
                    select(next, true);
                }
            });
        });

        box.insertBefore(list, box.firstChild);
        box.classList.add('is-tabbed');
        var withError = panels.findIndex(function (panel) {
            return panel.querySelector('.nata-field--invalid, [aria-invalid="true"]') !== null;
        });
        select(withError < 0 ? 0 : withError, false);
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-tabs]'), setUp);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Installable app (App\Controller\WebApp): on the pages of a freguesia's site
 * (the ones with the manifest), the service worker that shows the "no
 * connection" page. It keeps nothing else and asks for no permission.
 */
(function () {
    'use strict';

    if (!('serviceWorker' in navigator) || !document.querySelector('link[rel="manifest"]')) {
        return;
    }
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('/sw.js').catch(function () {
            // Without the service worker the site works as before.
        });
    });
}());

/*
 * Photo gallery of a content (shared/_gallery.tpl): each photo is a link to
 * a large copy, and here it opens in a lightbox (a native <dialog>) with the
 * description, "Anterior"/"Seguinte" (also the arrow keys), and "Fechar"
 * (also Escape, and a click outside the photo). Without JavaScript the link
 * opens the photo in the browser.
 */
(function () {
    'use strict';

    function setUp(gallery) {
        var links = Array.prototype.slice.call(gallery.querySelectorAll('[data-gallery-item]'));
        if (links.length === 0 || typeof HTMLDialogElement !== 'function') {
            return;
        }
        var dialog = document.createElement('dialog');
        dialog.className = 'lightbox';
        dialog.setAttribute('aria-label', gallery.getAttribute('data-gallery-label') || 'Fotografias');
        dialog.innerHTML = '<figure class="lightbox-figure"><img class="lightbox-image" alt=""><figcaption class="lightbox-caption text-s-regular"></figcaption></figure>'
            + '<p class="lightbox-count text-s-regular" aria-live="polite"></p>'
            + '<button type="button" class="lightbox-button lightbox-previous" data-lightbox-previous>Anterior</button>'
            + '<button type="button" class="lightbox-button lightbox-next" data-lightbox-next>Seguinte</button>'
            + '<button type="button" class="lightbox-button lightbox-close" data-lightbox-close>Fechar</button>';
        document.body.appendChild(dialog);
        var image = dialog.querySelector('.lightbox-image');
        var caption = dialog.querySelector('.lightbox-caption');
        var count = dialog.querySelector('.lightbox-count');
        var previous = dialog.querySelector('[data-lightbox-previous]');
        var next = dialog.querySelector('[data-lightbox-next]');
        var current = 0;
        var opener = null;

        function show(index) {
            current = (index + links.length) % links.length;
            var link = links[current];
            var thumbnail = link.querySelector('img');
            var text = link.getAttribute('data-caption') || (thumbnail ? thumbnail.alt : '');
            image.src = link.href;
            image.alt = text;
            caption.textContent = text;
            count.textContent = 'Fotografia ' + (current + 1) + ' de ' + links.length;
            previous.hidden = links.length < 2;
            next.hidden = links.length < 2;
        }

        links.forEach(function (link, index) {
            link.addEventListener('click', function (event) {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) {
                    return;
                }
                event.preventDefault();
                opener = link;
                show(index);
                dialog.showModal();
            });
        });
        previous.addEventListener('click', function () {
            show(current - 1);
        });
        next.addEventListener('click', function () {
            show(current + 1);
        });
        dialog.querySelector('[data-lightbox-close]').addEventListener('click', function () {
            dialog.close();
        });
        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                show(current - 1);
            } else if (event.key === 'ArrowRight') {
                show(current + 1);
            }
        });
        // A click on the backdrop (the dialog itself, outside the photo and the buttons).
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', function () {
            image.removeAttribute('src');
            if (opener) {
                opener.focus();
            }
        });
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-gallery]'), setUp);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Next buses and trains (/autocarros): every minute, the
 * time of a near departure says how long until it leaves («dentro de 4 min»,
 * «agora», up to the minutes of its data-relative) and a departure that left
 * more than a minute ago is hidden. Without JavaScript the page shows the
 * times as they were when it was loaded.
 */
(function () {
    function update() {
        var now = Date.now();
        Array.prototype.forEach.call(document.querySelectorAll('[data-departure]'), function (row) {
            var moment = Date.parse(row.getAttribute('data-departure'));
            if (!isNaN(moment) && now - moment > 60000) {
                row.hidden = true;
            }
        });
        Array.prototype.forEach.call(document.querySelectorAll('time[data-relative]'), function (time) {
            var moment = Date.parse(time.getAttribute('datetime'));
            var limit = parseInt(time.getAttribute('data-relative'), 10);
            if (isNaN(moment)) {
                return;
            }
            var seconds = (moment - now) / 1000;
            var minutes = Math.floor(Math.max(0, seconds) / 60);
            if (seconds < 60) {
                time.textContent = 'agora';
            } else if (!isNaN(limit) && minutes <= limit) {
                time.textContent = 'dentro de ' + minutes + ' min';
            } else {
                time.textContent = time.getAttribute('data-time');
            }
        });
    }

    function init() {
        if (document.querySelector('[data-departure]')) {
            update();
            window.setInterval(update, 30000);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Fields of one case only (the questions of one case of the services, who
 * reports a denúncia that is not anonymous): an element with data-shown-when,
 * the name of the field it depends on, and data-shown-value, the answer, is
 * shown only while that field has that answer (of a group of radio buttons,
 * the checked one); hidden, it is disabled, so its answer is not sent. The
 * element is a control (its field is hidden) or a fieldset (hidden with all
 * its fields). Without JavaScript everything is shown, and the description
 * or the legend says when to answer (the server keeps only the answers of
 * the case).
 */
(function () {
    function valueOf(form, name) {
        var controls = form.querySelectorAll('select, input, textarea');
        for (var index = 0; index < controls.length; index++) {
            var control = controls[index];
            var controlName = control.getAttribute('name') || '';
            if (controlName !== name && controlName.slice(-(name.length + 2)) !== '[' + name + ']') {
                continue;
            }
            if (control.type === 'radio' || control.type === 'checkbox') {
                if (control.checked) {
                    return control.value;
                }
                continue;
            }

            return control.value;
        }

        return null;
    }

    function update(form) {
        Array.prototype.forEach.call(form.querySelectorAll('[data-shown-when]'), function (element) {
            var shown = valueOf(form, element.getAttribute('data-shown-when')) === element.getAttribute('data-shown-value');
            var group = element.tagName === 'FIELDSET' ? element : (element.closest('.form-group') || element.parentNode);
            group.classList.toggle('request-question-hidden', !shown);
            element.disabled = !shown;
        });
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('form'), function (form) {
            if (!form.querySelector('[data-shown-when]')) {
                return;
            }
            update(form);
            form.addEventListener('change', function () {
                update(form);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * The bar «agora» on the phone (shared/_now_bar.tpl): «Mais» opens the panel
 * with the pharmacy over the content (class is-open on the bar,
 * aria-expanded on the button). The button, Escape and a tap outside the bar
 * close it; Escape and the button give the focus back to the button. Without
 * JavaScript the panel is a block under the bar and the button is hidden.
 * On the computer (the bar in the general bar of the header), when even the
 * shortened names do not fit on one line, the bar gets is-crowded and its
 * items go on two lines.
 */
(function () {
    'use strict';

    // Computer: shorten the texts of the items marked shrinks-first, then
    // shrinks-last (the pharmacy's name), each never below its --now-bar-floor
    // (in em); if it still does not fit, two lines.
    function watchWidth(bar) {
        var list = bar.querySelector('.now-bar-list');
        var texts = ['.shrinks-first .now-bar-text', '.shrinks-last .now-bar-text'].map(function (selector) {
            return list.querySelector(selector);
        }).filter(Boolean);
        var check = function () {
            bar.classList.remove('is-crowded');
            texts.forEach(function (text) {
                text.style.maxWidth = '';
            });
            if (!window.matchMedia('(min-width: 1280px)').matches) {
                return;
            }
            var excess = list.scrollWidth - list.clientWidth;
            texts.forEach(function (text) {
                if (excess <= 0) {
                    return;
                }
                var width = text.getBoundingClientRect().width;
                var style = window.getComputedStyle(text);
                var floor = Math.min(width, (parseFloat(style.getPropertyValue('--now-bar-floor')) || 0) * parseFloat(style.fontSize));
                var cut = Math.min(excess, Math.max(0, width - floor));
                if (cut > 0) {
                    text.style.maxWidth = Math.ceil(width - cut) + 'px';
                    excess -= cut;
                }
            });
            if (list.scrollWidth > list.clientWidth + 1) {
                // Two lines: room again for the whole names.
                bar.classList.add('is-crowded');
                texts.forEach(function (text) {
                    text.style.maxWidth = '';
                });
            }
        };
        check();
        window.addEventListener('resize', check);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(check);
        }
    }

    function init() {
        // Two places (the general bar of the header on the computer, its own
        // row below xl): the one hidden by the CSS has no width to check.
        Array.prototype.forEach.call(document.querySelectorAll('[data-now-bar]'), function (place) {
            if (place.querySelector('.now-bar-list')) {
                watchWidth(place);
            }
        });
        var button = document.querySelector('[data-now-bar-toggle]');
        var bar = button && button.closest('[data-now-bar]');
        if (!bar) {
            return;
        }

        function setOpen(open, focusButton) {
            bar.classList.toggle('is-open', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (!open && focusButton) {
                button.focus();
            }
        }

        button.addEventListener('click', function () {
            setOpen(button.getAttribute('aria-expanded') !== 'true', false);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && bar.classList.contains('is-open')) {
                setOpen(false, true);
            }
        });
        document.addEventListener('click', function (event) {
            if (bar.classList.contains('is-open') && !bar.contains(event.target)) {
                setOpen(false, false);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * «Voltar ao topo» (the back to top of the Ágora, [data-back-to-top] in the
 * footer): from the second screen on it is .is-visible (the CSS makes it the
 * round button only where there is room beside the content); it goes to the
 * top and moves the focus there, to the skip link, the first element of the
 * page. Without JavaScript it is the link to #topo at the end of the footer.
 */
(function () {
    function init() {
        var button = document.querySelector('[data-back-to-top]');
        if (!button) {
            return;
        }
        var pending = false;
        function update() {
            pending = false;
            button.classList.toggle('is-visible', window.scrollY > window.innerHeight);
        }
        window.addEventListener('scroll', function () {
            if (!pending) {
                pending = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });
        update();

        button.addEventListener('click', function (event) {
            event.preventDefault();
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
            var target = document.querySelector('.skip-link') || document.getElementById('content');
            if (target) {
                target.focus({ preventScroll: true });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());

/*
 * Accordion (the Ágora's, COMPONENTES.md): each <section class="accordion">
 * of a [data-accordion-group] gets a button in its heading (aria-expanded,
 * aria-controls, the chevron) and its panel closes with hidden="until-found":
 * the browser's find and a link to something inside (#servico-…) still open
 * it (the beforematch event keeps the button in step; where until-found does
 * not exist, the hash opens it). Before the group, one button opens or closes
 * all of them (its texts are the group's data-accordion-open-all and
 * data-accordion-close-all). data-accordion-open starts with all open.
 * A heading with [data-accordion-checked] keeps the number of the checked
 * boxes of its panel ("3 de 8 marcados", in the forms of the gestão).
 * Without JavaScript every section is open.
 */
(function () {
    'use strict';

    var CHEVRON = '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" focusable="false"><path fill-rule="evenodd" clip-rule="evenodd" d="M5.29289 8.29289C5.68342 7.90237 6.31658 7.90237 6.70711 8.29289L12 13.5858L17.2929 8.29289C17.6834 7.90237 18.3166 7.90237 18.7071 8.29289C19.0976 8.68342 19.0976 9.31658 18.7071 9.70711L12.7071 15.7071C12.3166 16.0976 11.6834 16.0976 11.2929 15.7071L5.29289 9.70711C4.90237 9.31658 4.90237 8.68342 5.29289 8.29289Z"/></svg>';

    function setOpen(item, open) {
        item.button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            item.panel.removeAttribute('hidden');
        } else {
            item.panel.setAttribute('hidden', 'until-found');
        }
    }

    function initGroup(group) {
        var items = Array.prototype.slice.call(group.querySelectorAll('.accordion')).map(function (section) {
            var heading = section.querySelector('.accordion-heading');
            var panel = section.querySelector('.accordion-panel');
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'accordion-button';
            button.setAttribute('aria-controls', panel.id);
            var title = document.createElement('span');
            title.className = 'accordion-title';
            while (heading.firstChild) {
                title.appendChild(heading.firstChild);
            }
            var icon = document.createElement('span');
            icon.className = 'accordion-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.innerHTML = CHEVRON;
            button.appendChild(title);
            button.appendChild(icon);
            heading.appendChild(button);
            // A section of checkboxes: "<span data-accordion-checked>N</span> de M marcados" follows them.
            var checked = heading.querySelector('[data-accordion-checked]');
            if (checked) {
                panel.addEventListener('change', function () {
                    checked.textContent = String(panel.querySelectorAll('input[type="checkbox"]:checked').length);
                });
            }
            return { button: button, panel: panel };
        });
        if (items.length === 0) {
            return;
        }

        var toolbar = document.createElement('div');
        toolbar.className = 'accordion-toolbar';
        var all = document.createElement('button');
        all.type = 'button';
        all.className = 'button button-secondary button-small';
        toolbar.appendChild(all);
        group.parentNode.insertBefore(toolbar, group);

        function allOpen() {
            return items.every(function (item) {
                return item.button.getAttribute('aria-expanded') === 'true';
            });
        }

        function refreshAll() {
            all.textContent = allOpen() ? group.getAttribute('data-accordion-close-all') : group.getAttribute('data-accordion-open-all');
        }

        var startOpen = group.hasAttribute('data-accordion-open');
        items.forEach(function (item) {
            setOpen(item, startOpen);
            item.button.addEventListener('click', function () {
                setOpen(item, item.button.getAttribute('aria-expanded') !== 'true');
                refreshAll();
            });
            item.panel.addEventListener('beforematch', function () {
                item.button.setAttribute('aria-expanded', 'true');
                item.panel.removeAttribute('hidden');
                refreshAll();
            });
        });
        all.addEventListener('click', function () {
            var open = !allOpen();
            items.forEach(function (item) {
                setOpen(item, open);
            });
            refreshAll();
        });

        // A link to something inside a closed section (#servico-…) opens it.
        function openTarget() {
            var id = window.location.hash.slice(1);
            var target = id ? document.getElementById(decodeURIComponent(id)) : null;
            if (!target) {
                return;
            }
            items.forEach(function (item) {
                if (item.panel.contains(target) && item.button.getAttribute('aria-expanded') !== 'true') {
                    setOpen(item, true);
                    refreshAll();
                    target.scrollIntoView();
                }
            });
        }
        window.addEventListener('hashchange', openTarget);
        openTarget();
        refreshAll();
    }

    function init() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-accordion-group]'), initGroup);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
}());
