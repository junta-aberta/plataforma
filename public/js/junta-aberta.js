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
