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
