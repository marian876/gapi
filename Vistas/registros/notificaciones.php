<?php
$titulo = 'Notificaciones';
$css = <<<'CSS'
/* Botones de etapa, tarjetas de curso, leyenda y estado vacío: clases compartidas en gapi.css */
.ntf-tabla { width:100%; border-collapse:collapse; font-size:.83rem; }
.ntf-tabla th {
    font-size:.68rem; text-transform:uppercase; letter-spacing:.03em; color:var(--texto-3);
    font-weight:600; padding:.45rem .5rem; border-bottom:1px solid var(--borde); text-align:left;
    background:#fafafa;
}
.ntf-tabla th.c-num, .ntf-tabla th.c-dev { text-align:center; }
.ntf-tabla td { padding:.4rem .5rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.ntf-tabla td.c-alumno { font-weight:500; color:var(--texto); border-right:1px solid #f1f5f9; }
.ntf-tabla td.c-num { text-align:center; font-weight:700; color:var(--texto-2); width:44px; }
.ntf-tabla td.c-dev { text-align:center; width:80px; }
.ntf-tabla tbody { border-bottom:2px solid var(--borde); }
.ntf-tabla tbody:last-child { border-bottom:none; }

.ntf-fecha {
    font-size:.82rem; font-family:inherit; padding:.28rem .4rem;
    border:1px solid var(--borde); border-radius:6px; background:#fff; color:var(--texto);
}
.ntf-fecha:focus { outline:none; border-color:var(--primario); }
.ntf-fecha:disabled { background:#f8fafc; color:var(--texto-3); }
.ntf-dev { width:17px; height:17px; cursor:pointer; accent-color:#16a34a; }
.ntf-badge {
    display:inline-block; font-size:.68rem; font-weight:700; padding:.1rem .45rem; border-radius:20px;
}
.ntf-badge.enviado { color:#b91c1c; background:#fef2f2; }
.ntf-badge.firmado { color:#15803d; background:#f0fdf4; }
.ntf-estado { font-size:.75rem; min-width:14px; display:inline-block; margin-left:.4rem; }

/* Botón + Nueva notificación */
.ntf-add-btn {
    padding:.32rem .8rem; border-radius:20px; border:1px solid var(--primario);
    font-size:.8rem; font-weight:600; cursor:pointer; background:#fff; color:var(--primario);
    transition:background .12s, color .12s;
}
.ntf-add-btn:hover { background:var(--primario); color:#fff; }
.ntf-add-form {
    display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; margin:0 0 1.1rem;
    padding:.7rem .85rem; border:1px solid var(--borde); border-radius:10px; background:var(--fondo);
}
.ntf-add-form label { font-size:.72rem; color:var(--texto-3); font-weight:600; }
.ntf-add-form select, .ntf-add-form input[type=date] {
    font-size:.82rem; font-family:inherit; padding:.32rem .5rem;
    border:1px solid var(--borde); border-radius:7px; background:#fff; color:var(--texto);
}
.ntf-add-form select:focus, .ntf-add-form input:focus { outline:none; border-color:var(--primario); }
.ntf-add-ok {
    padding:.35rem .9rem; border:none; border-radius:7px; background:var(--primario); color:#fff;
    font-size:.82rem; font-weight:600; cursor:pointer;
}
.ntf-add-ok:disabled { opacity:.5; cursor:default; }
.ntf-add-cancel { border:none; background:transparent; color:var(--texto-3); cursor:pointer; font-size:.82rem; }
.ntf-add-msj { font-size:.78rem; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<h2 style="font-size:1.05rem; font-weight:700; margin:0 0 1rem;">
        Notificaciones <span style="font-weight:400; color:var(--texto-3); font-size:.88rem;">— alumnos aplazados</span>
    </h2>

    <div class="controles-fila">
        <div class="etapa-btns">
            <a href="/registros/notificaciones?etapa=1" class="etapa-btn <?= $etapa === 1 ? 'activo' : '' ?>">1ra Etapa</a>
            <a href="/registros/notificaciones?etapa=2" class="etapa-btn <?= $etapa === 2 ? 'activo' : '' ?>">2da Etapa</a>
        </div>
        <?php if (!empty($cursosDisponibles)): ?>
        <button type="button" class="ntf-add-btn" id="ntf-add-btn" style="margin-left:auto">+ Nueva notificación</button>
        <?php endif; ?>
    </div>

    <?php if (!empty($cursosDisponibles)): ?>
    <div class="ntf-add-form" id="ntf-add-form" hidden>
        <label>Curso
            <select id="ntf-add-curso">
                <option value="">— Elegí el curso —</option>
                <?php foreach ($cursosDisponibles as $cd): ?>
                <option value="<?= $cd['mc_id'] ?>"><?= htmlspecialchars($cd['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Alumno
            <select id="ntf-add-alumno" disabled>
                <option value="">— Elegí el curso primero —</option>
            </select>
        </label>
        <label>Fecha enviada
            <input type="date" id="ntf-add-fecha" value="<?= date('Y-m-d') ?>">
        </label>
        <button type="button" class="ntf-add-ok" id="ntf-add-ok" disabled>Agregar</button>
        <button type="button" class="ntf-add-cancel" id="ntf-add-cancel">Cancelar</button>
        <span class="ntf-add-msj" id="ntf-add-msj"></span>
    </div>
    <?php endif; ?>

    <p class="lista-leyenda">
        Cada notificación enviada a un alumno aplazado, con la fecha de envío y si fue devuelta firmada.
        Editá las fechas o marcá <strong>Devuelta</strong> y se guarda solo.
    </p>

    <?php if (empty($cursos)): ?>
    <div class="lista-vacia">No hay notificaciones registradas en esta etapa.</div>
    <?php else: ?>

    <?php foreach ($cursos as $curso): ?>
    <div class="curso-card">
        <div class="curso-card-header">
            <span class="curso-card-seccion"><?= htmlspecialchars($curso['seccion_label']) ?></span>
            <span class="curso-card-materia"><?= htmlspecialchars($curso['materia']) ?></span>
            <span class="curso-card-cant"><?= count($curso['alumnos']) ?> alumno<?= count($curso['alumnos']) !== 1 ? 's' : '' ?></span>
        </div>
        <table class="ntf-tabla">
            <thead>
                <tr>
                    <th class="c-alumno">Alumno</th>
                    <th class="c-num">N°</th>
                    <th>Enviada</th>
                    <th class="c-dev">Devuelta</th>
                    <th>Fecha devolución</th>
                    <th></th>
                </tr>
            </thead>
            <?php foreach ($curso['alumnos'] as $al): ?>
            <tbody class="ntf-alumno" data-alumno="<?= $al['id'] ?>" data-mc="<?= $curso['mc_id'] ?>">
                <?php $filas = count($al['notifs']); $primero = true; ?>
                <?php foreach ($al['notifs'] as $nt): $firmado = $nt['e'] === 'firmado'; ?>
                <tr data-n="<?= (int)$nt['n'] ?>">
                    <?php if ($primero): ?>
                    <td class="c-alumno" rowspan="<?= $filas ?>">
                        <?= htmlspecialchars($al['nombre']) ?>
                        <span class="ntf-estado"></span>
                    </td>
                    <?php $primero = false; endif; ?>
                    <td class="c-num"><?= (int)$nt['n'] ?></td>
                    <td>
                        <input type="date" class="ntf-fecha ntf-fe" value="<?= htmlspecialchars($nt['fe'] ?? '') ?>">
                    </td>
                    <td class="c-dev">
                        <input type="checkbox" class="ntf-dev" <?= $firmado ? 'checked' : '' ?>>
                    </td>
                    <td>
                        <input type="date" class="ntf-fecha ntf-fd" value="<?= htmlspecialchars($nt['fd'] ?? '') ?>" <?= $firmado ? '' : 'disabled' ?>>
                    </td>
                    <td>
                        <span class="ntf-badge <?= $firmado ? 'firmado' : 'enviado' ?>"><?= $firmado ? 'Devuelta' : 'Enviada' ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>

</main>
</div>

<script>
var ETAPA = <?= (int)$etapa ?>;


function ntfGuardar(tbody) {
    var estados = {};
    tbody.querySelectorAll('tr[data-n]').forEach(function (tr) {
        var n   = tr.dataset.n;
        var fe  = tr.querySelector('.ntf-fe').value || null;
        var dev = tr.querySelector('.ntf-dev').checked;
        var fd  = tr.querySelector('.ntf-fd').value || null;
        estados[n] = dev ? { e: 'firmado', fe: fe, fd: fd } : { e: 'enviado', fe: fe, fd: null };
    });

    var fd = new FormData();
    fd.append('alumno_id', tbody.dataset.alumno);
    fd.append('materia_curso_id', tbody.dataset.mc);
    fd.append('etapa', ETAPA);
    fd.append('notificaciones', JSON.stringify({ actual: 1, estados: estados }));
    var est = tbody.querySelector('.ntf-estado');
    gapiEstado(est, 'guardando');
    gapiPost('/registros/notificaciones/guardar', fd)
        .then(function (j) { gapiEstado(est, !!j.ok); })
        .catch(function () { gapiEstado(est, false); });
}

document.querySelectorAll('.ntf-alumno').forEach(function (tbody) {
    tbody.querySelectorAll('tr[data-n]').forEach(function (tr) {
        var dev = tr.querySelector('.ntf-dev');
        var fd  = tr.querySelector('.ntf-fd');
        var badge = tr.querySelector('.ntf-badge');

        // Al marcar/desmarcar Devuelta: habilitar la fecha y actualizar el rótulo
        dev.addEventListener('change', function () {
            if (dev.checked) {
                fd.disabled = false;
                if (!fd.value) fd.value = gapiHoy();
                badge.className = 'ntf-badge firmado'; badge.textContent = 'Devuelta';
            } else {
                fd.value = ''; fd.disabled = true;
                badge.className = 'ntf-badge enviado'; badge.textContent = 'Enviada';
            }
            ntfGuardar(tbody);
        });
        // Cambios de fecha
        tr.querySelector('.ntf-fe').addEventListener('change', function () { ntfGuardar(tbody); });
        fd.addEventListener('change', function () { ntfGuardar(tbody); });
    });
});

// ── + Nueva notificación (alumno aplazado o no) ──
(function () {
    var btn    = document.getElementById('ntf-add-btn');
    if (!btn) return;
    var form   = document.getElementById('ntf-add-form');
    var selC   = document.getElementById('ntf-add-curso');
    var selA   = document.getElementById('ntf-add-alumno');
    var fecha  = document.getElementById('ntf-add-fecha');
    var ok     = document.getElementById('ntf-add-ok');
    var cancel = document.getElementById('ntf-add-cancel');
    var msj    = document.getElementById('ntf-add-msj');

    function reset() {
        selC.value = ''; selA.innerHTML = '<option value="">— Elegí el curso primero —</option>';
        selA.disabled = true; ok.disabled = true; msj.textContent = '';
    }
    btn.addEventListener('click', function () {
        form.hidden = !form.hidden;
        if (!form.hidden) { reset(); selC.focus(); }
    });
    cancel.addEventListener('click', function () { form.hidden = true; });

    selC.addEventListener('change', function () {
        selA.innerHTML = '<option value="">Cargando…</option>';
        selA.disabled = true; ok.disabled = true; msj.textContent = '';
        if (!selC.value) { selA.innerHTML = '<option value="">— Elegí el curso primero —</option>'; return; }
        gapiGet('/registros/notificaciones/alumnos?mc_id=' + selC.value)
        .then(function (j) {
            if (!j.ok || !j.alumnos.length) { selA.innerHTML = '<option value="">Sin alumnos</option>'; return; }
            var h = '<option value="">— Elegí el alumno —</option>';
            j.alumnos.forEach(function (a) {
                var d = document.createElement('div'); d.textContent = a.nombre;
                h += '<option value="' + a.id + '">' + d.innerHTML + '</option>';
            });
            selA.innerHTML = h; selA.disabled = false;
        })
        .catch(function () { selA.innerHTML = '<option value="">Error</option>'; });
    });

    selA.addEventListener('change', function () { ok.disabled = !selA.value; });

    ok.addEventListener('click', function () {
        if (!selC.value || !selA.value) return;
        ok.disabled = true; msj.style.color = 'var(--texto-3)'; msj.textContent = 'Guardando…';
        var fd = new FormData();
        fd.append('alumno_id', selA.value);
        fd.append('materia_curso_id', selC.value);
        fd.append('etapa', ETAPA);
        fd.append('fecha', fecha.value || '');
        gapiPost('/registros/notificaciones/crear', fd)
        .then(function (j) {
            if (j.ok) {
                msj.style.color = '#16a34a'; msj.textContent = '✓ Agregada';
                location.href = '/registros/notificaciones?etapa=' + ETAPA;
            } else {
                ok.disabled = false; msj.style.color = '#dc2626';
                msj.textContent = j.error === 'alumno_invalido' ? 'El alumno no pertenece al curso.' : 'No se pudo agregar.';
            }
        })
        .catch(function () { ok.disabled = false; msj.style.color = '#dc2626'; msj.textContent = 'Error de conexión.'; });
    });
})();
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
