/*
 * Junta Aberta: service worker of a freguesia's site (served by
 * App\Controller\WebApp::serviceWorker() as /sw.js, with the values below
 * filled in).
 *
 * It keeps only the "no connection" page and the files it needs (fetched
 * without cookies: never a page of a session), and shows that page when a
 * page cannot be opened for lack of a connection. Every other request goes to
 * the network untouched: nothing else is kept on the device.
 */
'use strict';

var VERSION = '__VERSION__';
var OFFLINE_PATH = '__OFFLINE_PATH__';
var FILES = ['__FILES__'];
var CACHE = 'junta-aberta-offline-' + VERSION;

self.addEventListener('install', function (event) {
    event.waitUntil(caches.open(CACHE).then(function (cache) {
        return cache.addAll(FILES.map(function (path) {
            return new Request(path, {credentials: 'omit', cache: 'reload'});
        }));
    }).then(function () {
        return self.skipWaiting();
    }));
});

self.addEventListener('activate', function (event) {
    event.waitUntil(caches.keys().then(function (names) {
        return Promise.all(names.filter(function (name) {
            return name.indexOf('junta-aberta-offline-') === 0 && name !== CACHE;
        }).map(function (name) {
            return caches.delete(name);
        }));
    }).then(function () {
        return self.clients.claim();
    }));
});

self.addEventListener('fetch', function (event) {
    var request = event.request;
    if (request.method !== 'GET') {
        return;
    }
    var url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(function () {
            return caches.open(CACHE).then(function (cache) {
                return cache.match(OFFLINE_PATH);
            }).then(function (page) {
                return page || Response.error();
            });
        }));
        return;
    }
    // The files of the offline page, from the network; from the copy only without a connection.
    if (FILES.indexOf(url.pathname + url.search) !== -1) {
        event.respondWith(fetch(request).catch(function () {
            return caches.open(CACHE).then(function (cache) {
                return cache.match(url.pathname + url.search);
            }).then(function (file) {
                return file || Response.error();
            });
        }));
    }
});
