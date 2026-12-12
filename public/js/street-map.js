/*
 * Map of the freguesia ([data-street-map], App\Core\Streets\StreetMap): MapLibre
 * GL JS with the freguesia's own tiles (PMTiles), the style, the fonts and the
 * icons all served by the installation (public/map/, `npm run build:map`): no
 * request to third parties.
 *
 * In a form (the issue form): the pin waits faded in the centre of the map,
 * with a hint over it, and fills in nothing until it is placed: dragged, a
 * click or a tap on the map, "Marcar este local" (keyboard: the arrows move
 * the map and the pin with it) or "Usar a minha localização" (junta-aberta.js,
 * event junta:location: where the phone is). The placed pin fills the hidden
 * latitude and longitude fields, and the street nearest to it (/mapa/rua,
 * computed by the server from the freguesia's streets) fills the address
 * field when it is empty or still holds the previous suggestion. Without
 * JavaScript, the box stays hidden and the form is as it was.
 *
 * With data-map-readonly (the issue in the management): only the pin; with
 * the `points` of the configuration (the places of interest), a pin for each,
 * with a popup that links to its page. data-address-label names the address
 * field in the messages (by default «Onde é?», the issue form).
 */
const LOCALE = {
    'AttributionControl.ToggleAttribution': 'Mostrar ou esconder a origem dos dados do mapa',
    'CooperativeGesturesHandler.MacHelpText': 'Use ⌘ e a roda do rato para aproximar ou afastar o mapa',
    'CooperativeGesturesHandler.MobileHelpText': 'Use dois dedos para mover o mapa',
    'CooperativeGesturesHandler.WindowsHelpText': 'Use Ctrl e a roda do rato para aproximar ou afastar o mapa',
    'FullscreenControl.Enter': 'Ver o mapa em ecrã inteiro',
    'FullscreenControl.Exit': 'Sair do ecrã inteiro',
    'Map.Title': 'Mapa da freguesia',
    'Marker.Title': 'Local marcado',
    'NavigationControl.ResetBearing': 'Pôr o norte para cima',
    'NavigationControl.ZoomIn': 'Aproximar',
    'NavigationControl.ZoomOut': 'Afastar',
};
const METRES_PER_DEGREE = 111320;
let protocol = null;

/*
 * CONTORNO-NATAPHP-27: the fetch of nata.js joins its X-CSRF-Token with
 * Object.assign, which drops the headers given as a Headers object, as the
 * FetchSource of PMTiles gives them: the Range was lost and the server sent
 * the whole file. This source gives the Range in a plain object. Remove it
 * (and use the URL in the style) when NataphpWorkaroundsTest fails.
 */
class RangeSource {
    constructor(url) {
        this.url = url;
        // As PMTiles does: Chrome on Windows mixes up cached ranges.
        this.cache = /Windows/.test(navigator.userAgent) && /Chrome|Chromium|Edg|OPR/.test(navigator.userAgent) ? 'no-store' : 'default';
    }

    getKey() {
        return this.url;
    }

    async getBytes(offset, length, signal) {
        const response = await fetch(this.url, {
            signal: signal,
            cache: this.cache,
            credentials: 'same-origin',
            headers: { Range: 'bytes=' + offset + '-' + (offset + length - 1) },
        });
        const size = parseInt(response.headers.get('Content-Length') || '', 10);
        if (response.status !== 206 && !(response.status === 200 && size <= length)) {
            throw new Error('The server did not answer the range of the map tiles (HTTP ' + response.status + ').');
        }
        return { data: await response.arrayBuffer() };
    }
}

function addTiles(maplibregl, url) {
    if (protocol === null) {
        protocol = new window.pmtiles.Protocol();
        maplibregl.addProtocol('pmtiles', protocol.tile);
    }
    if (!protocol.get(url)) {
        protocol.add(new window.pmtiles.PMTiles(new RangeSource(url)));
    }
}

function field(form, name) {
    return form.querySelector('[name$="[' + name + ']"]');
}

function tenantColour() {
    return getComputedStyle(document.documentElement).getPropertyValue('--tenant-primary-ui').trim() || '#1a6b5f';
}

// The bounds grown by some metres (the extract has a margin around the boundary).
function grow(bounds, metres) {
    const latitude = metres / METRES_PER_DEGREE;
    const longitude = metres / (Math.cos((bounds[1] + bounds[3]) / 2 * Math.PI / 180) * METRES_PER_DEGREE);
    return [[bounds[0] - longitude, bounds[1] - latitude], [bounds[2] + longitude, bounds[3] + latitude]];
}

async function createMap(maplibregl, box, config, interactive) {
    const origin = window.location.origin;
    addTiles(maplibregl, origin + config.tiles);
    const style = await (await fetch(config.assets.style)).json();
    style.sources.protomaps.url = 'pmtiles://' + origin + config.tiles;
    style.glyphs = origin + style.glyphs;
    style.sprite = origin + style.sprite;

    box.hidden = false;
    const map = new maplibregl.Map({
        container: box.querySelector('[data-map-canvas]'),
        style: style,
        bounds: config.bounds,
        fitBoundsOptions: { padding: 16 },
        maxBounds: grow(config.bounds, 1200),
        minZoom: config.minZoom,
        maxZoom: 19,
        attributionControl: false,
        cooperativeGestures: true,
        dragRotate: false,
        pitchWithRotate: false,
        touchPitch: false,
        locale: LOCALE,
    });
    map.touchZoomRotate.disableRotation();
    map.keyboard.disableRotation();
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
    if (interactive) {
        map.addControl(new maplibregl.FullscreenControl(), 'top-right');
    }
    map.addControl(new maplibregl.AttributionControl({ compact: true }), 'bottom-right');
    map.on('load', function () {
        map.addSource('freguesia', {
            type: 'geojson',
            data: { type: 'Feature', properties: {}, geometry: { type: 'MultiPolygon', coordinates: config.boundary.map(function (ring) { return [ring]; }) } },
        });
        map.addLayer({ id: 'freguesia-boundary', type: 'line', source: 'freguesia', paint: { 'line-color': tenantColour(), 'line-width': 3, 'line-opacity': 0.8 } });
    });
    return map;
}

// Several pins (the places of interest): each opens a popup with the link to
// its page; the map shows them all. The list of the page is the way to them
// without the map.
function setUpPoints(maplibregl, map, points) {
    const bounds = new maplibregl.LngLatBounds();
    points.forEach(function (item) {
        const content = document.createElement('div');
        content.className = 'street-map-popup';
        if (item.label) {
            const label = document.createElement('p');
            label.className = 'street-map-popup-label';
            label.textContent = item.label;
            content.appendChild(label);
        }
        const link = document.createElement('a');
        link.href = item.url;
        link.textContent = item.title;
        content.appendChild(link);
        const popup = new maplibregl.Popup({ offset: 28, closeButton: true, maxWidth: '260px' }).setDOMContent(content);
        const marker = new maplibregl.Marker({ color: tenantColour() }).setLngLat(item.point).setPopup(popup).addTo(map);
        marker.getElement().setAttribute('aria-label', item.title);
        marker.getElement().setAttribute('title', item.title);
        bounds.extend(item.point);
    });
    if (points.length === 1) {
        map.jumpTo({ center: points[0].point, zoom: 16 });
    } else {
        map.fitBounds(bounds, { padding: 48, maxZoom: 16, duration: 0 });
    }
}

function setUpReadonly(maplibregl, map, config) {
    if (Array.isArray(config.points) && config.points.length > 0) {
        setUpPoints(maplibregl, map, config.points);
        return;
    }
    const point = config.point;
    new maplibregl.Marker({ color: tenantColour() }).setLngLat(point).addTo(map);
    map.jumpTo({ center: point, zoom: 17 });
}

function setUpForm(maplibregl, box, map) {
    const form = box.closest('form');
    const latitude = form && field(form, 'latitude');
    const longitude = form && field(form, 'longitude');
    const accuracy = form && field(form, 'location_accuracy');
    const address = form && field(form, 'address');
    const status = box.querySelector('[data-map-status]');
    const centreButton = box.querySelector('[data-map-centre]');
    const clearButton = box.querySelector('[data-map-clear]');
    if (!latitude || !longitude || !accuracy || !address || !status) {
        return;
    }
    const hint = box.querySelector('[data-map-hint]');
    // Until the person places it, the pin waits faded in the centre of the
    // map (and follows it): it shows what to do, but fills in nothing, so a
    // report never carries a place nobody chose.
    let marker = null;
    let pending = true;
    let suggestion = '';
    let lookUps = 0;

    function showPending() {
        pending = true;
        marker.setLngLat(map.getCenter());
        marker.addClassName('street-map-marker-pending');
        if (hint) {
            hint.hidden = false;
        }
    }

    async function lookUp(lngLat, suggest) {
        const lookUp = ++lookUps;
        status.textContent = 'Local marcado no mapa.';
        try {
            const response = await fetch('/mapa/rua?lat=' + lngLat.lat.toFixed(6) + '&lng=' + lngLat.lng.toFixed(6), { credentials: 'same-origin' });
            const answer = await response.json();
            if (lookUp !== lookUps) {
                return;
            }
            let text = answer.street ? 'Local marcado no mapa, perto de ' + answer.street + '.' : 'Local marcado no mapa.';
            if (suggest && answer.street && (address.value.trim() === '' || address.value === suggestion)) {
                address.value = answer.street;
                suggestion = answer.street;
                address.dispatchEvent(new Event('input', { bubbles: true }));
                text += ' A rua ficou escrita no campo «' + (box.dataset.addressLabel || 'Onde é?') + '»: corrija-a ou acrescente o número, se souber.';
            }
            if (answer.inside === false) {
                text += ' Atenção: este ponto fica fora da freguesia.';
            }
            status.textContent = text;
        } catch (error) {
            // The pin and the coordinates stay; only the suggestion is missing.
        }
    }

    function place(lngLat, metres, move, suggest) {
        pending = false;
        marker.removeClassName('street-map-marker-pending');
        marker.setLngLat(lngLat);
        if (hint) {
            hint.hidden = true;
        }
        if (move) {
            map.easeTo({ center: lngLat, zoom: Math.max(map.getZoom(), 17) });
        }
        latitude.value = lngLat.lat.toFixed(6);
        longitude.value = lngLat.lng.toFixed(6);
        accuracy.value = metres > 0 ? String(Math.round(metres)) : '';
        if (clearButton) {
            clearButton.hidden = false;
        }
        lookUp(lngLat, suggest);
    }

    marker = new maplibregl.Marker({ draggable: true, color: tenantColour() }).setLngLat(map.getCenter()).addTo(map);
    marker.on('dragend', function () {
        place(marker.getLngLat(), null, false, true);
    });
    showPending();
    map.on('move', function () {
        if (pending) {
            marker.setLngLat(map.getCenter());
        }
    });
    map.on('click', function (event) {
        place(event.lngLat, null, false, true);
    });
    if (centreButton) {
        centreButton.addEventListener('click', function () {
            place(map.getCenter(), null, false, true);
        });
    }
    if (clearButton) {
        clearButton.addEventListener('click', function () {
            showPending();
            latitude.value = '';
            longitude.value = '';
            accuracy.value = '';
            if (address.value === suggestion) {
                address.value = '';
            }
            suggestion = '';
            lookUps++;
            clearButton.hidden = true;
            status.textContent = 'Local retirado do mapa.';
        });
    }
    // The phone's location (junta-aberta.js, "Usar a minha localização").
    form.addEventListener('junta:location', function (event) {
        place({ lng: event.detail.longitude, lat: event.detail.latitude }, event.detail.accuracy, true, true);
    });
    // A form shown again keeps its point.
    if (latitude.value !== '' && longitude.value !== '') {
        const lngLat = { lng: parseFloat(longitude.value), lat: parseFloat(latitude.value) };
        if (!Number.isNaN(lngLat.lng) && !Number.isNaN(lngLat.lat)) {
            place(lngLat, parseFloat(accuracy.value), true, false);
        }
    }
}

async function setUp(box) {
    let config;
    let maplibregl;
    try {
        config = JSON.parse(box.dataset.mapConfig);
        maplibregl = await import(config.assets.maplibre);
    } catch (error) {
        return;
    }
    if (!window.pmtiles) {
        return;
    }
    const readonly = box.hasAttribute('data-map-readonly');
    let map;
    try {
        map = await createMap(maplibregl, box, config, !readonly);
    } catch (error) {
        box.hidden = true;
        return;
    }
    if (readonly) {
        setUpReadonly(maplibregl, map, config);
    } else {
        setUpForm(maplibregl, box, map);
    }
}

document.querySelectorAll('[data-street-map]').forEach(setUp);
