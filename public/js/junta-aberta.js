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
