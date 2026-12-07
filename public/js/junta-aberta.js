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
 * hidden latitude, longitude and accuracy fields of the same form. No map is
 * loaded (no third-party resources); the junta gets a link to the point. The
 * button only shows when the browser has geolocation.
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
            }, function (error) {
                status.textContent = error.code === 1
                    ? 'Sem autorização para usar a localização. Pode escrever o local no campo acima.'
                    : 'Não foi possível obter a localização. Escreva o local no campo acima.';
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
 * <details> and work without JavaScript; here: only one group open at a time,
 * Escape closes the open group (focus back on its summary) or the menu of the
 * small screens (focus back on the "Menu" button), and a click or the focus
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
        var groups = Array.prototype.slice.call(nav.querySelectorAll('details[data-menu-group]'));

        function closeGroups(except) {
            groups.forEach(function (group) {
                if (group !== except) {
                    group.open = false;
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

        groups.forEach(function (group) {
            group.addEventListener('toggle', function () {
                if (group.open) {
                    closeGroups(group);
                }
            });
            group.addEventListener('focusout', function (event) {
                if (event.relatedTarget && !group.contains(event.relatedTarget) && window.matchMedia('(min-width: 768px)').matches) {
                    group.open = false;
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
            var openGroup = groups.filter(function (group) { return group.open; })[0];
            if (openGroup) {
                openGroup.open = false;
                openGroup.querySelector('summary').focus();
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

    function setUp(fieldset) {
        var input = fieldset.querySelector('input[type="file"]');
        var warning = fieldset.querySelector('[data-image-size-warning]');
        var minWidth = parseInt(fieldset.getAttribute('data-large-min-width'), 10);
        var minHeight = parseInt(fieldset.getAttribute('data-large-min-height'), 10);
        if (input && warning && window.URL && URL.createObjectURL) {
            input.addEventListener('change', function () {
                warning.hidden = true;
                warning.textContent = '';
                var file = input.files && input.files[0];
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
 * Editor of a news item (Domain/News/templates/http/Admin/News/edit.tpl):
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
        var input = box.querySelector('input[type="file"]');
        var hasImage = box.hasAttribute('data-has-image');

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
        if (input && preview && window.URL && URL.createObjectURL) {
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                if (!file) {
                    return;
                }
                if (preview.getAttribute('data-object-url')) {
                    URL.revokeObjectURL(preview.getAttribute('data-object-url'));
                }
                var url = URL.createObjectURL(file);
                preview.setAttribute('data-object-url', url);
                preview.src = url;
                preview.hidden = false;
                if (grid) {
                    grid.removeAttribute('data-empty');
                }
                if (help) {
                    help.hidden = false;
                }
                if (details) {
                    details.hidden = false;
                }
                var chooser = box.querySelector('[data-image-chooser] .text-m-semibold');
                if (chooser) {
                    chooser.textContent = 'Escolher outra imagem';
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
