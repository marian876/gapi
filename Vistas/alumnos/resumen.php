<?php
$titulo = (htmlspecialchars($alumno['nombre_registro'] ?: $alumno['nombre_completo']));
$css = <<<'CSS'
.res-wrap { max-width:740px; }

/* Cabecera alumno */
.res-header {
    display:flex; align-items:center; gap:1rem;
    background:var(--fondo); border:1px solid var(--borde); border-radius:12px;
    padding:1rem 1.25rem; margin-bottom:1rem;
}
.res-avatar {
    width:42px; height:42px; border-radius:50%; background:var(--primario-bg);
    color:var(--primario); font-weight:700; font-size:1.1rem;
    display:flex; align-items:center; justify-content:center; flex-shrink:0;
}
.res-nombre { font-size:1rem; font-weight:700; margin:0; }
.res-sub    { font-size:.8rem; color:var(--texto-3); margin:.1rem 0 0; }

/* Controles: tabs + filtro etapa */
.res-controles {
    display:flex; align-items:center; justify-content:space-between;
    gap:.75rem; margin-bottom:1rem; flex-wrap:wrap;
}
.res-tabs { display:flex; gap:.25rem; background:var(--fondo); border:1px solid var(--borde); border-radius:8px; padding:.2rem; }
.res-tab  {
    padding:.3rem .85rem; border-radius:6px; border:none; cursor:pointer;
    font-size:.82rem; font-weight:500; background:transparent; color:var(--texto-2);
    transition:background .12s, color .12s;
}
.res-tab.activo { background:#fff; color:var(--primario); box-shadow:0 1px 3px rgba(0,0,0,.08); font-weight:600; }
.res-etapa-btns { display:flex; gap:.25rem; }
.res-etapa-btn  {
    padding:.28rem .75rem; border-radius:20px; border:1px solid var(--borde);
    font-size:.78rem; font-weight:500; cursor:pointer; background:#fff; color:var(--texto-2);
    transition:background .12s, border-color .12s, color .12s;
}
.res-etapa-btn.activo { background:var(--primario); border-color:var(--primario); color:#fff; font-weight:600; }

/* Tarjetas por materia */
.mat-card { border:1px solid var(--borde); border-radius:10px; margin-bottom:.75rem; overflow:hidden; }
.mat-header {
    display:flex; align-items:center; gap:.75rem;
    padding:.6rem .9rem; background:var(--fondo); border-bottom:1px solid var(--borde);
}
.mat-nombre  { font-size:.88rem; font-weight:700; flex:1; min-width:0; }
.mat-seccion { font-size:.75rem; color:var(--texto-3); white-space:nowrap; }

/* Notas por etapa (siempre visible) */
.mat-notas {
    display:flex; gap:.5rem; flex-wrap:wrap;
    padding:.5rem .9rem; border-bottom:1px solid var(--borde); background:#fff;
}
.etapa-bloque {
    display:flex; flex-direction:column; gap:.15rem;
    padding:.3rem .6rem; border-radius:7px; border:1px solid var(--borde); background:var(--fondo);
    min-width:96px;
}
.etapa-bloque.es-final { background:#eff6ff; border-color:#bfdbfe; }
.etapa-bloque.es-final .etapa-label { color:#1d4ed8; }
.etapa-top { display:flex; align-items:center; justify-content:space-between; gap:.5rem; }
.etapa-label { font-size:.65rem; color:var(--texto-3); font-weight:600; text-transform:uppercase; letter-spacing:.03em; }
.etapa-pts-tot { font-size:.66rem; font-weight:700; color:var(--texto-2); white-space:nowrap; }
.etapa-nota  { font-size:1.1rem; font-weight:800; line-height:1.1; }
.nota-1 { color:#dc2626; } .nota-2 { color:#ea580c; } .nota-3 { color:#d97706; }
.nota-4 { color:#65a30d; } .nota-5 { color:#16a34a; } .nota-nd { color:var(--texto-3); font-size:.85rem; font-weight:400; }
.etapa-cond { display:flex; gap:.25rem; flex-wrap:wrap; margin-top:.1rem; }
.cond-badge  {
    font-size:.62rem; font-weight:600; padding:.08rem .3rem; border-radius:10px;
    background:#f1f5f9; color:var(--texto-2);
}
.cond-badge.R { background:#f0fdf4; color:#15803d; }
.cond-badge.I { background:#eff6ff; color:#1d4ed8; }
.mat-sin-notas { padding:.45rem .9rem; font-size:.78rem; color:var(--texto-3); font-style:italic; background:#fff; border-bottom:1px solid var(--borde); }

/* --- Sección Anotaciones --- */
.mat-sec-anots { background:#fff; }
.an-fila {
    display:grid; grid-template-columns:5rem 2.2rem 1fr;
    gap:.35rem; align-items:baseline;
    padding:.18rem .9rem; font-size:.79rem;
    border-top:1px solid #f1f5f9;
}
.an-fila:first-of-type { border-top:none; }
.an-fecha { color:var(--texto-3); white-space:nowrap; }
.an-tipo  { text-align:center; font-size:.7rem; font-weight:600; color:var(--texto-2); }
.an-texto { color:var(--texto-2); }
.an-fila.positiva .an-texto { font-weight:600; }

/* --- Sección Proceso (tareas) --- */
.mat-sec-proc { background:#fff; }
.tarea-fila {
    display:flex; align-items:center; gap:.6rem;
    padding:.3rem .9rem; font-size:.8rem; border-top:1px solid #f1f5f9;
}
.tarea-fila:first-of-type { border-top:none; }
.tarea-et-badge {
    flex-shrink:0; font-size:.62rem; font-weight:700;
    padding:.12rem .45rem; border-radius:10px;
    background:#f1f5f9; color:var(--texto-3); white-space:nowrap;
}
.tarea-et-badge.e1 { background:#fef3c7; color:#92400e; }
.tarea-et-badge.e2 { background:#dbeafe; color:#1e40af; }
.tarea-nombre { flex:1; color:var(--texto-2); min-width:0; }
.tarea-pts {
    flex-shrink:0; font-size:.78rem; font-weight:600;
    color:var(--texto-2); white-space:nowrap;
    display:flex; align-items:center; gap:.2rem;
}
.tarea-pts-obten { font-size:.95rem; font-weight:800; }
.tarea-pts-obten.ok  { color:#16a34a; }
.tarea-pts-obten.mid { color:#d97706; }
.tarea-pts-obten.low { color:#dc2626; }
.tarea-pts-obten.nd  { color:var(--texto-3); font-weight:400; }

/* Historial de notas por período */
.mat-historial {
    display:flex; align-items:center; gap:.1rem; flex-wrap:wrap;
    padding:.35rem .9rem .45rem; background:#fafafa; border-top:1px solid var(--borde);
    min-height:2.4rem;
}
.hist-label { font-size:.67rem; color:var(--texto-3); font-weight:600; margin-right:.3rem; flex-shrink:0; }
.hist-item  { display:flex; flex-direction:column; align-items:center; gap:.05rem; min-width:30px; }
.hist-per   { font-size:.6rem; color:var(--texto-3); line-height:1; }
.hist-nota  { font-size:.82rem; font-weight:800; line-height:1.2; }
.hist-nd    { color:var(--texto-3); font-weight:400; font-size:.72rem; }
.hist-arrow { font-size:.7rem; margin:0 .05rem; padding-bottom:.5rem; flex-shrink:0; }
.hist-arrow.sube  { color:#16a34a; }
.hist-arrow.baja  { color:#dc2626; }
.hist-arrow.igual { color:var(--texto-3); }
.hist-sin { font-size:.72rem; color:var(--texto-3); font-style:italic; }

/* Mensajes vacíos */
.sec-vacio {
    padding:.55rem .9rem; font-size:.78rem; color:var(--texto-3);
    font-style:italic; background:#fff;
}

/* Badge ADiversidad */
.btn-adiv-link {
    display:inline-flex; align-items:center; justify-content:center;
    width:30px; height:30px; border-radius:8px;
    border:1px solid #fbbf24; background:#fef3c7; color:#92400e;
    text-decoration:none; flex-shrink:0;
    transition:background .12s;
}
.btn-adiv-link:hover { background:#fde68a; }

/* Sin materias */
.res-vacio { text-align:center; padding:2.5rem 1rem; color:var(--texto-3); font-size:.88rem; }
CSS;
$mainClase = 'res-wrap';
require __DIR__ . '/../layouts/cabecera.php';
?>
<a href="javascript:history.back()" style="display:inline-flex;align-items:center;gap:.35rem;font-size:.82rem;color:var(--texto-3);text-decoration:none;margin-bottom:.9rem">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Volver
    </a>

    <!-- Cabecera alumno -->
    <?php
    $nombre    = $alumno['nombre_registro'] ?: $alumno['nombre_completo'];
    $iniciales = mb_strtoupper(mb_substr(trim(strrchr(' ' . $nombre, ' ')), 0, 1) ?: mb_substr($nombre, 0, 1), 'UTF-8');
    $seccionAl = seccionCorta($alumno['grado_nombre'], $alumno['seccion'], $alumno['especialidad_nombre'] ?: null);
    ?>
    <div class="res-header">
        <div class="res-avatar"><?= htmlspecialchars($iniciales) ?></div>
        <div>
            <p class="res-nombre"><?= htmlspecialchars($nombre) ?></p>
            <p class="res-sub">
                <?= htmlspecialchars($seccionAl) ?>
                <?php if ($alumno['email']): ?> · <?= htmlspecialchars($alumno['email']) ?><?php endif; ?>
            </p>
        </div>
    </div>

    <?php if (empty($materias)): ?>
    <div class="res-vacio">No hay datos registrados para este alumno en el año activo.</div>
    <?php else: ?>

    <?php
    // Detectar la etapa más avanzada con datos ya cargados (notas o tareas)
    // para que el filtro arranque en esa etapa por defecto.
    $maxEtapaConDatos = 0;
    foreach ($materias as $mDef) {
        foreach ($mDef['etapas'] as $enDef => $etDef) {
            if (($etDef['nota'] ?? null) !== null) {
                $maxEtapaConDatos = max($maxEtapaConDatos, (int)$enDef);
            }
        }
        foreach (array_keys($mDef['tareas'] ?? []) as $enDef) {
            $maxEtapaConDatos = max($maxEtapaConDatos, (int)$enDef);
        }
    }
    $etapaDefecto = $maxEtapaConDatos >= 2 ? '2' : ($maxEtapaConDatos == 1 ? '1' : '');
    ?>

    <!-- Tabs + filtro etapa -->
    <div class="res-controles">
        <div style="display:flex; align-items:center; gap:.5rem; flex-wrap:wrap;">
            <div class="res-tabs">
                <button class="res-tab activo" data-tab="anots">Anotaciones</button>
                <button class="res-tab"        data-tab="proc">Proceso</button>
            </div>
            <?php if ($adivId): ?>
            <a href="/adiversidad/ver?id=<?= $adivId ?>" class="btn-adiv-link" title="Atención a la Diversidad">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><path d="M12 7v5l3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <?php endif; ?>
        </div>
        <div class="res-etapa-btns">
            <button class="res-etapa-btn<?= $etapaDefecto === ''  ? ' activo' : '' ?>" data-etapa="">Todas</button>
            <button class="res-etapa-btn<?= $etapaDefecto === '1' ? ' activo' : '' ?>" data-etapa="1">1ra Etapa</button>
            <button class="res-etapa-btn<?= $etapaDefecto === '2' ? ' activo' : '' ?>" data-etapa="2">2da Etapa</button>
        </div>
    </div>

    <?php
    $tiposAbrev = [
        'ausencia'               => 'A',
        'ausencia_justificada'   => 'AJ',
        'ausencia_injustificada' => 'AI',
        'ausencia_comunicada'    => 'AC',
        'llegada_tardia'         => 'LT',
        'responsabilidad'        => 'R',
        'integracion'            => 'I',
        'observacion'            => 'O',
        'entrevista'             => 'E',
    ];
    $tiposNom = [
        'ausencia'               => 'Ausencia',
        'ausencia_justificada'   => 'Ausencia justificada',
        'ausencia_injustificada' => 'Ausencia injustificada',
        'ausencia_comunicada'    => 'Ausencia comunicada',
        'llegada_tardia'         => 'Llegada tardía',
        'responsabilidad'        => 'Responsabilidad',
        'integracion'            => 'Integración',
        'observacion'            => 'Observación',
        'entrevista'             => 'Entrevista',
    ];
    ?>

    <!-- Tarjetas por materia -->
    <?php foreach ($materias as $mat): ?>
    <div class="mat-card">

        <!-- Encabezado de materia -->
        <div class="mat-header">
            <span class="mat-nombre"><?= htmlspecialchars($mat['materia']) ?></span>
        </div>

        <!-- Notas (siempre visibles) -->
        <?php if (!empty($mat['etapas']) || $mat['final']): ?>
        <div class="mat-notas">
            <?php foreach ($mat['etapas'] as $eNum => $et): ?>
            <div class="etapa-bloque">
                <div class="etapa-top">
                    <span class="etapa-label"><?= $eNum ?>ª Etapa</span>
                    <?php if (($et['puntaje_max'] ?? 0) > 0): ?>
                    <?php
                        $ptTot = (float)($et['puntaje_total'] ?? 0);
                        $ptMax = (float)$et['puntaje_max'];
                        $ptTotTxt = ($ptTot == floor($ptTot)) ? (int)$ptTot : number_format($ptTot, 1);
                        $ptMaxTxt = ($ptMax == floor($ptMax)) ? (int)$ptMax : number_format($ptMax, 1);
                    ?>
                    <span class="etapa-pts-tot" title="Puntos logrados sobre el total de la etapa"><?= $ptTotTxt ?>/<?= $ptMaxTxt ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($et['nota'] !== null): ?>
                <span class="etapa-nota nota-<?= (int)$et['nota'] ?>"><?= (int)$et['nota'] ?></span>
                <?php else: ?>
                <span class="etapa-nota nota-nd">—</span>
                <?php endif; ?>
                <div class="etapa-cond">
                    <?php if ($et['responsabilidad']): ?><span class="cond-badge R">R: <?= htmlspecialchars($et['responsabilidad']) ?></span><?php endif; ?>
                    <?php if ($et['integracion']): ?><span class="cond-badge I">I: <?= htmlspecialchars($et['integracion']) ?></span><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if ($mat['final']): ?>
            <?php $nf = $mat['final']['nota_final']; $exC = $mat['final']['ex_complementario']; $exR = $mat['final']['ex_regular']; ?>
            <div class="etapa-bloque es-final">
                <span class="etapa-label">Final</span>
                <?php if ($nf !== null): ?>
                <span class="etapa-nota nota-<?= (int)$nf ?>"><?= (int)$nf ?></span>
                <?php else: ?>
                <span class="etapa-nota nota-nd">—</span>
                <?php endif; ?>
                <?php if ($exC || $exR): ?>
                <div class="etapa-cond">
                    <?php if ($exC): ?><span class="cond-badge">EC: <?= (int)$exC ?></span><?php endif; ?>
                    <?php if ($exR): ?><span class="cond-badge">ER: <?= (int)$exR ?></span><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="mat-sin-notas">Sin notas registradas aún.</div>
        <?php endif; ?>

        <!-- Historial de notas por período -->
        <div class="mat-historial">
            <span class="hist-label">Evolución</span>
            <?php if (!empty($mat['historial'])): ?>
            <?php $prevNota = null; $prevEtapa = null; foreach ($mat['historial'] as $h): ?>
            <?php $n = $h['nota'] !== null ? (int)$h['nota'] : null; $hEt = (int)$h['etapa']; ?>
            <?php if ($prevNota !== null): ?>
            <?php $delta = $n <=> $prevNota; ?>
            <span class="hist-arrow <?= $delta > 0 ? 'sube' : ($delta < 0 ? 'baja' : 'igual') ?>"
                  data-ef="<?= $prevEtapa ?>" data-et="<?= $hEt ?>">
                <?= $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '→') ?>
            </span>
            <?php endif; ?>
            <div class="hist-item" data-etapa="<?= $hEt ?>"
                 title="Período <?= (int)$h['numero'] ?> · hasta <?= (new DateTime($h['fecha_fin']))->format('d/m') ?>">
                <span class="hist-per">P<?= (int)$h['numero'] ?></span>
                <?php if ($n !== null): ?>
                <span class="hist-nota nota-<?= $n ?>"><?= $n ?></span>
                <?php else: ?>
                <span class="hist-nota hist-nd">—</span>
                <?php endif; ?>
            </div>
            <?php $prevNota = $n; $prevEtapa = $hEt; endforeach; ?>
            <span class="hist-sin" style="display:none" data-hist-vacio>Sin períodos en esta etapa</span>
            <?php else: ?>
            <span class="hist-sin">Sin períodos cerrados aún</span>
            <?php endif; ?>
        </div>

        <!-- SECCIÓN: Anotaciones -->
        <div class="mat-sec-anots" data-seccion="anots">
            <?php if (!empty($mat['anotaciones'])): ?>
                <?php foreach ($mat['anotaciones'] as $an): ?>
                <?php $abrev = $tiposAbrev[$an['tipo']] ?? '?'; $nomTip = $tiposNom[$an['tipo']] ?? $an['tipo']; $pos = ($an['signo'] ?? null) == 1; ?>
                <div class="an-fila<?= $pos ? ' positiva' : '' ?>" data-fecha="<?= htmlspecialchars($an['fecha']) ?>">
                    <span class="an-fecha"><?= (new DateTime($an['fecha']))->format('d/m') ?></span>
                    <span class="an-tipo" title="<?= htmlspecialchars($nomTip) ?>"><?= $abrev ?></span>
                    <span class="an-texto"><?= htmlspecialchars($an['texto'] ?: $nomTip) ?></span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="sec-vacio" data-vacio="anots" style="display:none">Sin anotaciones en este período.</div>
        </div>

        <!-- SECCIÓN: Proceso (tareas) -->
        <div class="mat-sec-proc" data-seccion="proc" style="display:none">
            <?php if (!empty($mat['tareas'])): ?>
                <?php foreach ($mat['tareas'] as $eNum => $tareas): ?>
                <?php foreach ($tareas as $t): ?>
                <?php
                    $obten = $t['puntos_obtenidos'];
                    $max   = (float)$t['puntaje_maximo'];
                    $ptsTxt = $obten !== null
                        ? (((float)$obten == floor((float)$obten)) ? (int)(float)$obten : number_format((float)$obten, 1))
                        : null;
                    $maxTxt = ($max == floor($max)) ? (int)$max : number_format($max, 1);
                    $pct = ($obten !== null && $max > 0) ? (float)$obten / $max : null;
                    $clsPts = $obten === null ? 'nd' : ($pct >= 0.7 ? 'ok' : ($pct >= 0.5 ? 'mid' : 'low'));
                    $etBadgeClass = 'e' . min($eNum, 2);
                ?>
                <div class="tarea-fila" data-etapa-num="<?= $eNum ?>">
                    <span class="tarea-et-badge <?= $etBadgeClass ?>"><?= $eNum ?>ª</span>
                    <span class="tarea-nombre"><?= htmlspecialchars($t['tarea_nombre']) ?></span>
                    <span class="tarea-pts">
                        <span class="tarea-pts-obten <?= $clsPts ?>"><?= $ptsTxt ?? '—' ?></span>
                        <span style="color:var(--texto-3)">/ <?= $maxTxt ?></span>
                    </span>
                </div>
                <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="sec-vacio" data-vacio="proc" style="display:none">Sin trabajos en este período.</div>
        </div>

    </div>
    <?php endforeach; ?>

    <?php endif; ?>
</main>
</div>

<script>
var tabActual   = 'anots';
var etapaActual = <?= json_encode($etapaDefecto) ?>;
var etapaRangos = <?= json_encode($etapaRangos) ?>;

// Tabs
document.querySelectorAll('.res-tab').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.res-tab').forEach(b => b.classList.remove('activo'));
        btn.classList.add('activo');
        tabActual = btn.dataset.tab;
        aplicarFiltro();
    });
});

// Filtro etapa
document.querySelectorAll('.res-etapa-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.res-etapa-btn').forEach(b => b.classList.remove('activo'));
        btn.classList.add('activo');
        etapaActual = btn.dataset.etapa;
        aplicarFiltro();
    });
});

function aplicarFiltro() {
    // Mostrar/ocultar secciones según tab activo
    document.querySelectorAll('[data-seccion="anots"]').forEach(function(s) {
        s.style.display = tabActual === 'anots' ? '' : 'none';
    });
    document.querySelectorAll('[data-seccion="proc"]').forEach(function(s) {
        s.style.display = tabActual === 'proc' ? '' : 'none';
    });

    if (tabActual === 'anots') {
        // Filtrar anotaciones por rango de fechas
        document.querySelectorAll('.an-fila').forEach(function(row) {
            if (!etapaActual) { row.style.display = ''; return; }
            var rango = etapaRangos[etapaActual];
            var d = row.dataset.fecha;
            row.style.display = (rango && d >= rango.inicio && d <= rango.fin) ? '' : 'none';
        });
        // Mensajes vacíos
        document.querySelectorAll('[data-seccion="anots"]').forEach(function(sec) {
            var filas = sec.querySelectorAll('.an-fila');
            var hayVisible = Array.from(filas).some(r => r.style.display !== 'none');
            var msg = sec.querySelector('[data-vacio="anots"]');
            if (msg) msg.style.display = (filas.length === 0 || !hayVisible) ? '' : 'none';
        });
    } else {
        // Filtrar tareas por etapa_num
        document.querySelectorAll('.tarea-fila').forEach(function(row) {
            row.style.display = (!etapaActual || row.dataset.etapaNum === etapaActual) ? '' : 'none';
        });
        // Mensajes vacíos
        document.querySelectorAll('[data-seccion="proc"]').forEach(function(sec) {
            var filas = sec.querySelectorAll('.tarea-fila');
            var hayVisible = Array.from(filas).some(r => r.style.display !== 'none');
            var msg = sec.querySelector('[data-vacio="proc"]');
            if (msg) msg.style.display = (filas.length === 0 || !hayVisible) ? '' : 'none';
        });
    }

    // Evolución: filtrar ítems y flechas por etapa (independiente del tab)
    document.querySelectorAll('.mat-historial').forEach(function(hist) {
        var items  = hist.querySelectorAll('.hist-item');
        var arrows = hist.querySelectorAll('.hist-arrow');
        items.forEach(function(item) {
            item.style.display = (!etapaActual || item.dataset.etapa === etapaActual) ? '' : 'none';
        });
        arrows.forEach(function(arrow) {
            var show = !etapaActual || (arrow.dataset.ef === etapaActual && arrow.dataset.et === etapaActual);
            arrow.style.display = show ? '' : 'none';
        });
        var hayVisible = Array.from(items).some(function(i) { return i.style.display !== 'none'; });
        var vacioBadge = hist.querySelector('[data-hist-vacio]');
        if (vacioBadge) vacioBadge.style.display = (items.length > 0 && !hayVisible) ? '' : 'none';
    });
}

// Inicializar mensajes vacíos en carga
document.querySelectorAll('[data-seccion="anots"]').forEach(function(sec) {
    var filas = sec.querySelectorAll('.an-fila');
    var msg = sec.querySelector('[data-vacio="anots"]');
    if (msg) msg.style.display = filas.length === 0 ? '' : 'none';
});

// Aplicar el filtro por defecto (etapa detectada automáticamente) al cargar
aplicarFiltro();
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
