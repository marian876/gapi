/*
 * gapi.js — helpers compartidos por todas las vistas (se carga desde layouts/cabecera.php).
 * Evita repetir en cada vista el escape de HTML, la fecha de hoy y el POST con CSRF.
 */

/** Escapa texto para insertarlo en HTML. */
function gapiEsc(s) {
    var d = document.createElement('div');
    d.textContent = (s == null) ? '' : String(s);
    return d.innerHTML;
}

/** Fecha de hoy en formato ISO (YYYY-MM-DD), en hora local. */
function gapiHoy() {
    var d = new Date();
    var m  = ('0' + (d.getMonth() + 1)).slice(-2);
    var dd = ('0' + d.getDate()).slice(-2);
    return d.getFullYear() + '-' + m + '-' + dd;
}

/** "2026-09-18" → "18/09" (sin año, como se usa en las listas). */
function gapiFechaCorta(f) {
    if (!f) return '';
    var p = String(f).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] : f;
}

/**
 * POST AJAX con el token CSRF incluido. `datos` puede ser un objeto plano o un FormData.
 * Devuelve una promesa con el JSON de respuesta ({ok: true|false, ...}).
 */
function gapiPost(url, datos) {
    var fd = (datos instanceof FormData) ? datos : new FormData();
    if (!(datos instanceof FormData) && datos) {
        Object.keys(datos).forEach(function (k) { fd.append(k, datos[k]); });
    }
    fd.append('_csrf', window._csrf || '');
    return fetch(url, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    }).then(function (r) { return r.json(); });
}

/** GET AJAX que devuelve JSON. */
function gapiGet(url) {
    return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); });
}

/**
 * Muestra brevemente el resultado de un guardado en un <span> de estado:
 * "…" mientras guarda, "✓" verde si ok, "✕" rojo si falló.
 */
function gapiEstado(el, estado) {
    if (!el) return;
    if (estado === 'guardando') { el.style.color = 'var(--texto-3)'; el.textContent = '…'; return; }
    el.style.color   = estado ? '#16a34a' : '#dc2626';
    el.textContent   = estado ? '✓' : '✕';
    if (estado) setTimeout(function () { el.textContent = ''; }, 1500);
}
