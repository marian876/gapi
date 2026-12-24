<?php
$tituloSeccion = seccionCorta($asignacion['grado_nombre'], $asignacion['seccion'], $asignacion['especialidad_nombre'] ?? null);
$titulo = (htmlspecialchars($asignacion['materia_nombre'])) . ' – ' . (htmlspecialchars($tituloSeccion));
$css = <<<'CSS'
/* ── Pestañas ── */
.pestanas { display:flex; gap:0; border-bottom:2px solid var(--borde); margin-bottom:1.25rem; }
.pestana {
    padding:.55rem 1.1rem; font-size:.875rem; font-weight:600;
    color:var(--texto-3); border-bottom:2px solid transparent; margin-bottom:-2px;
    text-decoration:none; transition:color .12s, border-color .12s;
}
.pestana:hover { color:var(--texto); }
.pestana.activa { color:var(--primario); border-bottom-color:var(--primario); }

/* ── Grilla ── */
.tabla-grilla { width:100%; border-collapse:collapse; font-size:.82rem; }
.tabla-grilla th, .tabla-grilla td {
    padding:.32rem .45rem; border:1px solid var(--borde); text-align:center; white-space:nowrap;
}
.tabla-grilla th { background:var(--fondo); font-weight:600; font-size:.78rem; }
.tabla-grilla .col-nombre { text-align:left; white-space:normal; min-width:160px; max-width:220px; }
.tabla-grilla .col-nombre th { text-align:left; }
.inp-pts {
    width:48px; border:1px solid var(--borde); border-radius:var(--radio);
    padding:.2rem .3rem; text-align:center; font-size:.82rem;
    background:var(--fondo-input, #fff);
}
.inp-pts:focus { outline:2px solid var(--primario); border-color:var(--primario); }
.badge-cat {
    display:inline-block; font-size:.67rem; font-weight:700; border-radius:4px;
    padding:.1rem .35rem; letter-spacing:.03em;
}
.badge-cp { background:#ede9fe; color:#6d28d9; }
.badge-ci { background:#e0f2fe; color:#0369a1; }
.badge-cd { background:#fef3c7; color:#92400e; }
.col-total { background:#f0fdf4; font-weight:700; }
.col-total-bonus { background:#86efac !important; color:#14532d !important; font-weight:700; }
.inp-cpcicd { background:transparent;border:none;text-align:center;width:44px;font-weight:600;font-size:inherit;color:inherit;padding:0; }
.inp-obs-etapa { width:110px;border:1px solid var(--borde);border-radius:var(--radio);padding:.2rem .4rem;font-size:.78rem;background:var(--fondo-input,#fff);cursor:pointer;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
.inp-obs-etapa:hover { border-color:var(--primario); }
.col-nota  { background:#eff6ff; font-weight:700; font-size:.9rem; }
.nota-1 { color:var(--peligro); }
.nota-2 { color:#d97706; }
.nota-3 { color:#7c3aed; }
.nota-4 { color:var(--exito); }
.nota-5 { color:var(--primario); }
.fila-max td { background:var(--fondo); font-weight:700; font-size:.78rem; }
.col-excluida { opacity:.35; }
.th-sort:hover { background:#eef2ff; }
.sort-icon { opacity:.4; font-style:normal; font-size:.7rem; pointer-events:none; }

/* ── Grilla: columna y fila fija (sticky) ── */
.grilla-wrapper { overflow-x:auto; position:relative; border:1px solid var(--borde); border-radius:var(--radio); }
.tabla-grilla thead { position:relative; z-index:3; }
.tabla-grilla thead th { background:var(--fondo); }
.tabla-grilla .col-nombre { position:sticky; left:0; z-index:1; background:#fff; box-shadow:2px 0 4px rgba(0,0,0,.05); }
.tabla-grilla thead .col-nombre { z-index:4; background:var(--fondo); }
.tabla-grilla tfoot tr td:first-child { position:sticky; left:0; background:inherit; z-index:1; box-shadow:2px 0 4px rgba(0,0,0,.05); }
.fila-max td:first-child { background:var(--fondo); }

/* ── Toolbar planilla ── */
.grilla-toolbar {
    display:flex; align-items:center; gap:.4rem; flex-wrap:wrap;
    background:#fff; border:1px solid var(--borde); border-bottom:none;
    border-radius:var(--radio) var(--radio) 0 0;
    padding:.4rem .6rem;
}
.btn-toolbar {
    display:inline-flex; align-items:center; gap:.3rem;
    padding:.28rem .6rem; border:1px solid var(--borde); border-radius:6px;
    background:#fff; font-size:.78rem; font-weight:600; cursor:pointer;
    color:var(--texto-2); transition:background .12s, color .12s;
    white-space:nowrap;
}
.btn-toolbar:hover { background:var(--fondo); color:var(--texto); }
.btn-toolbar.activo { background:var(--primario-cl); color:var(--primario); border-color:var(--primario-brd); }
.fuente-size { font-size:.75rem; color:var(--texto-3); min-width:2rem; text-align:center; }

/* ── Vista final ── */
.tabla-final-wrapper { overflow-x:auto; overflow-y:clip; border:1px solid var(--borde); border-radius:var(--radio); }
.tabla-final { width:100%; border-collapse:collapse; font-size:.8rem; }
.tabla-final th, .tabla-final td { padding:.3rem .4rem; border:1px solid var(--borde); text-align:center; white-space:nowrap; }
.tabla-final .col-nombre { text-align:left; white-space:normal; min-width:160px; }
.tabla-final thead th { position:sticky; top:0; z-index:2; background:#f8fafc; font-weight:600; font-size:.75rem; }
.tabla-final .grupo-th { background:#eff6ff; font-weight:700; color:var(--primario); }
.tabla-final .fila-max td, .tabla-final .fila-max th { background:#f1f5f9; font-size:.75rem; color:var(--texto-2); }
.tabla-final .col-total { background:#f0fdf4; font-weight:700; }
.tabla-final .col-nota  { background:#eff6ff; font-weight:700; }

/* Fila de alumno resaltada al pasar el mouse — todas las pestañas (Final / 1ra / 2da) */
.tabla-final tbody tr[id^="alumno-"]:hover td,
.tabla-grilla tbody tr[id^="alumno-"]:hover td { background:#eff4ff !important; }
/* Nombre clicable en TODA la celda → detalle de proceso de la etapa (1ra / 2da) */
.tabla-grilla tbody tr[id^="alumno-"] td.col-nombre { cursor:pointer; }
/* Columnas congeladas: N° (primera) y Nombre (segunda) */
.tabla-final thead th:first-child { position:sticky; left:0; z-index:4; }
.tabla-final thead th.col-nombre  { position:sticky; z-index:4; background:#f8fafc; box-shadow:2px 0 4px rgba(0,0,0,.06); }
.tabla-final tbody td:first-child  { position:sticky; left:0; z-index:1; background:#fff; box-shadow:2px 0 4px rgba(0,0,0,.05); }
.tabla-final tbody td.col-nombre   { position:sticky; z-index:1; background:#fff; box-shadow:2px 0 4px rgba(0,0,0,.05); }
.inp-cond {
    width:52px; border:1px solid var(--borde); border-radius:var(--radio);
    padding:.18rem .25rem; text-align:center; font-size:.78rem; background:#fff;
}
.inp-cond:focus { outline:2px solid var(--primario); }
.inp-obs {
    width:120px; border:1px solid var(--borde); border-radius:var(--radio);
    padding:.18rem .35rem; font-size:.78rem; background:#fff;
}
.inp-obs:focus { outline:2px solid var(--primario); }
CSS;
$mainAttr = 'style="max-width:100%;padding:1.25rem 1.5rem"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
<?php if (!empty($avisoEduMeg)): ?>
<div style="font-size:.84rem;margin:.25rem 0 .75rem;padding:.55rem .85rem;border-radius:var(--radio);background:#fef3c7;color:#78350f;border:1px solid #fcd34d">
    <?= htmlspecialchars($avisoEduMeg) ?>
</div>
<?php endif; ?>

    <!-- Fila superior: título + Volver -->
    <div style="display:flex;align-items:baseline;justify-content:space-between;gap:.75rem;margin-bottom:.5rem;flex-wrap:wrap">
        <div style="display:flex;align-items:baseline;gap:.5rem;flex-wrap:wrap;min-width:0">
            <h2 style="margin:0;font-size:1.05rem;white-space:nowrap"><?= htmlspecialchars($asignacion['materia_nombre']) ?></h2>
            <span style="color:var(--texto-3);font-size:.83rem">
                <?= htmlspecialchars($tituloSeccion) ?> · <?= htmlspecialchars($asignacion['anio'] ?? '') ?>
                · Docente: <?= htmlspecialchars($asignacion['profesor_nombre'] ?? '') ?>
            </span>
        </div>
        <a href="<?= $urlVolver ?>?anio_id=<?= $anioId ?>" class="gapi-btn-secundario" style="font-size:.83rem;flex-shrink:0">← Volver</a>
    </div>

    <!-- Fila inferior: tabs izquierda / botones acción derecha -->
    <?php
    $base          = "/asignaciones/ver?id={$asignacion['id']}&anio_id={$anioId}" . ($from ? "&from={$from}" : "");
    $btnTab        = 'display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:7px;cursor:pointer;transition:background .15s,color .15s;flex-shrink:0';
    $etapaActualId = ($tab === 'etapa1') ? ($etapa1['id'] ?? 0) : ($etapa2['id'] ?? 0);
    ?>
    <div style="display:flex;align-items:flex-end;justify-content:space-between;border-bottom:2px solid var(--borde);margin-bottom:1.25rem">
        <div style="display:flex;gap:0;margin-bottom:-2px">
            <a href="<?= $base ?>&tab=final"  class="pestana <?= $tab === 'final'  ? 'activa' : '' ?>">Final</a>
            <a href="<?= $base ?>&tab=etapa1" class="pestana <?= $tab === 'etapa1' ? 'activa' : '' ?>"><?= htmlspecialchars($etapa1['nombre'] ?? '1ra Etapa') ?></a>
            <a href="<?= $base ?>&tab=etapa2" class="pestana <?= $tab === 'etapa2' ? 'activa' : '' ?>"><?= htmlspecialchars($etapa2['nombre'] ?? '2da Etapa') ?></a>
        </div>
        <div style="display:flex;align-items:center;gap:.3rem;padding-bottom:.4rem">
        <?php if ($tab === 'final'): ?>
            <a href="/asignaciones/exportar-final?id=<?= $asignacion['id'] ?>&anio_id=<?= $anioId ?>"
               title="Exportar Excel"
               style="<?= $btnTab ?>;background:#fff;border:1px solid var(--borde);color:var(--texto-2);text-decoration:none">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <span id="estado-guardado-final" style="font-size:.78rem;color:var(--texto-3)"></span>
            <button type="submit" form="form-final" title="Guardar planilla final"
                    style="<?= $btnTab ?>;background:var(--primario);border:none;color:#fff">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M17 21v-8H7v8M7 3v5h8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        <?php else: ?>
            <button type="button" title="Agregar tarea"
                    onclick="document.getElementById('modal-tarea').style.display='flex'"
                    style="<?= $btnTab ?>;background:var(--primario);border:none;color:#fff">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 8v8M8 12h8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
            <?php if (!empty($tareas)): ?>
            <button type="button" title="Eliminar tareas" onclick="abrirModalEliminar()"
                    style="<?= $btnTab ?>;background:#fff;border:1px solid #fca5a5;color:#dc2626">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <?php endif; ?>
            <span style="width:1px;height:20px;background:var(--borde);margin:0 .1rem"></span>
            <a href="/asignaciones/importar?mc_id=<?= $asignacion['id'] ?>&etapa_id=<?= $etapaActualId ?>&anio_id=<?= $anioId ?>&tab=<?= $tab ?>"
               title="Importar desde Teams"
               style="<?= $btnTab ?>;background:#fff;border:1px solid var(--borde);color:var(--texto-2);text-decoration:none">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a href="/asignaciones/importar-planilla?mc_id=<?= $asignacion['id'] ?>&etapa_id=<?= $etapaActualId ?>&anio_id=<?= $anioId ?>&tab=<?= $tab ?>"
               title="Importar desde Planilla"
               style="<?= $btnTab ?>;background:#fff;border:1px solid var(--borde);color:var(--texto-2);text-decoration:none">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="2"/><path d="M3 9h18M9 9v12M3 15h18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M12 6v3M10 8l2 2 2-2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a href="/asignaciones/edumeg?mc_id=<?= $asignacion['id'] ?>&etapa_id=<?= $etapaActualId ?>&anio_id=<?= $anioId ?>&tab=<?= $tab ?>"
               title="Vincular con EduMeg"
               style="<?= $btnTab ?>;background:#fff;border:1px solid var(--borde);color:var(--texto-2);text-decoration:none">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M10 14a4 4 0 005.66 0l3-3a4 4 0 00-5.66-5.66l-1 1M14 10a4 4 0 00-5.66 0l-3 3a4 4 0 005.66 5.66l1-1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <?php if (array_filter($tareas ?? [], fn($t) => ClienteEduMeg::leerIdExterno($t['tarea_externa_id'] ?? null))): ?>
            <form method="POST" action="/asignaciones/edumeg-actualizar" style="display:inline;margin:0">
                <input type="hidden" name="mc_id"    value="<?= $asignacion['id'] ?>">
                <input type="hidden" name="etapa_id" value="<?= $etapaActualId ?>">
                <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
                <input type="hidden" name="tab"      value="<?= $tab ?>">
                <button type="submit" title="Actualizar ahora las notas de EduMeg"
                        style="<?= $btnTab ?>;background:#fff;border:1px solid var(--borde);color:var(--texto-2)">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M21 12a9 9 0 01-15.36 6.36L3 16M3 12a9 9 0 0115.36-6.36L21 8M21 3v5h-5M3 21v-5h5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </form>
            <?php endif; ?>
            <?php if (array_filter($tareas ?? [], fn($t) => ClienteAplicacion::leerIdExterno($t['tarea_externa_id'] ?? null))): ?>
            <form method="POST" action="/asignaciones/aplicacion-actualizar" style="display:inline;margin:0"
                  onsubmit="return confirm('Se van a traer los puntajes actuales de Empresario y JuegoOffice. Si corregiste alguno a mano en esas tareas, se reemplaza. ¿Continuar?')">
                <input type="hidden" name="mc_id"    value="<?= $asignacion['id'] ?>">
                <input type="hidden" name="etapa_id" value="<?= $etapaActualId ?>">
                <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
                <input type="hidden" name="tab"      value="<?= $tab ?>">
                <button type="submit" title="Importar de nuevo los puntajes de Empresario y JuegoOffice"
                        style="<?= $btnTab ?>;width:auto;padding:0 .6rem;gap:.35rem;font-size:.78rem;white-space:nowrap;background:#fff;border:1px solid var(--borde);color:var(--texto-2)">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Importar puntajes
                </button>
            </form>
            <?php endif; ?>
            <a href="/asignaciones/exportar-etapa?mc_id=<?= $asignacion['id'] ?>&etapa_id=<?= $etapaActualId ?>&anio_id=<?= $anioId ?>&tab=<?= $tab ?>"
               title="Exportar Excel"
               style="<?= $btnTab ?>;background:#fff;border:1px solid var(--borde);color:var(--texto-2);text-decoration:none">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <?php if (!empty($tareas)): ?>
            <span id="estado-guardado" style="font-size:.78rem;color:var(--texto-3)"></span>
            <button type="submit" form="form-grilla" title="Guardar calificaciones"
                    style="<?= $btnTab ?>;background:var(--primario);border:none;color:#fff">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M17 21v-8H7v8M7 3v5h8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    </div>

<?php if ($tab === 'final'): ?>
    <!-- ═══════════════════════════ VISTA FINAL ═══════════════════════════ -->
    <?php
    $COND_OPCIONES = ['','I','A','B','MB','E'];
    $etapa1Id = $etapa1['id'] ?? 0;
    $etapa2Id = $etapa2['id'] ?? 0;
    $anioNum  = (int)($asignacion['anio'] ?? date('Y'));
    ?>
    <?php if (empty($alumnos)): ?>
    <p style="color:var(--texto-3)">No hay alumnos en esta sección.</p>
    <?php else: ?>

    <form method="POST" action="/asignaciones/guardar-final" id="form-final">
        <input type="hidden" name="mc_id"      value="<?= $asignacion['id'] ?>">
        <input type="hidden" name="curso_id"   value="<?= $asignacion['curso_id'] ?>">
        <input type="hidden" name="etapa1_id"  value="<?= $etapa1Id ?>">
        <input type="hidden" name="etapa2_id"  value="<?= $etapa2Id ?>">
        <input type="hidden" name="anio_id"    value="<?= $anioId ?>">
        <input type="hidden" name="anio_num"   value="<?= $anioNum ?>">

    <div class="tabla-final-wrapper" style="margin-bottom:.75rem">
    <table class="tabla-final" id="tabla-final">
        <thead>
            <!-- Fila 1: grupos principales -->
            <tr>
                <th rowspan="3" style="min-width:30px">Nº</th>
                <th rowspan="3" class="col-nombre" style="min-width:170px;text-align:left">Apellido(s) y Nombre(s)</th>
                <th colspan="7" class="grupo-th"><?= htmlspecialchars($etapa1['nombre'] ?? '1ra Etapa') ?></th>
                <th colspan="7" class="grupo-th"><?= htmlspecialchars($etapa2['nombre'] ?? '2da Etapa') ?></th>
                <th rowspan="3" style="background:#fef9c3;font-weight:700;font-size:.75rem">SUMA<br>CALIFIC</th>
                <th rowspan="3" style="background:#eff6ff;font-weight:700;font-size:.75rem">Nota<br>Final</th>
                <th rowspan="3" style="font-size:.75rem">Ex.<br>Compl.</th>
                <th rowspan="3" style="font-size:.75rem">Ex.<br>Regul.</th>
                <th rowspan="3" style="min-width:110px;font-size:.75rem">Observaciones</th>
            </tr>
            <!-- Fila 2: sub-columnas -->
            <tr>
                <th>C. Prio.<br><small>70%</small></th>
                <th>C. Inst.<br><small>15%</small></th>
                <th>C. Dep.<br><small>15%</small></th>
                <th>Puntaje<br>Total</th>
                <th>Calif</th>
                <th colspan="2">Cond.Integr.</th>
                <th>C. Prio.<br><small>70%</small></th>
                <th>C. Inst.<br><small>15%</small></th>
                <th>C. Dep.<br><small>15%</small></th>
                <th>Puntaje<br>Total</th>
                <th>Calif</th>
                <th colspan="2">Cond.Integr.</th>
            </tr>
            <!-- Fila 3: máximos + R e I -->
            <tr class="fila-max">
                <th style="font-weight:normal"><?= $maxCP1 ?: '' ?></th>
                <th style="font-weight:normal"><?= $maxCI1 ?: '' ?></th>
                <th style="font-weight:normal"><?= $maxCD1 ?: '' ?></th>
                <th style="font-weight:normal"><?= $max1 ?: '' ?></th>
                <th></th>
                <th>R</th><th>I</th>
                <th style="font-weight:normal"><?= $maxCP2 ?: '' ?></th>
                <th style="font-weight:normal"><?= $maxCI2 ?: '' ?></th>
                <th style="font-weight:normal"><?= $maxCD2 ?: '' ?></th>
                <th style="font-weight:normal"><?= $max2 ?: '' ?></th>
                <th></th>
                <th>R</th><th>I</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($alumnos as $i => $a):
            $r1   = $res1[$a['id']] ?? null;
            $r2   = $res2[$a['id']] ?? null;
            $rf   = $resFinal[$a['id']] ?? null;
            // "tiene calificación real" = nota no es null (si solo tiene R/I, nota queda NULL)
            $r1g  = ($r1 && $r1['nota'] !== null);
            $r2g  = ($r2 && $r2['nota'] !== null);
            $n1   = $r1g ? (int)$r1['nota'] : null;
            $n2   = $r2g ? (int)$r2['nota'] : null;
            // SUMA CALIFIC: vacío si falta alguna nota (igual que Excel)
            $suma = ($n1 !== null && $n2 !== null) ? $n1 + $n2 : null;
            $nf = ControladorAsignaciones::calcularNotaFinal($n1, $n2);
            $aid  = $a['id'];
        ?>
        <tr id="alumno-<?= $aid ?>">
            <td><?= $i + 1 ?></td>
            <td class="col-nombre"><?= htmlspecialchars($a['nombre_completo']) ?></td>
            <!-- Etapa 1 -->
            <td><?= $r1g ? min((int)$r1['cp_obtenido'], $maxCP1) : '' ?></td>
            <td><?= $r1g ? min((int)$r1['ci_obtenido'], $maxCI1) : '' ?></td>
            <td><?= $r1g ? min((int)$r1['cd_obtenido'], $maxCD1) : '' ?></td>
            <td class="col-total"><?= $r1g ? min((int)$r1['puntaje_total'], $max1) : '' ?></td>
            <td class="col-nota nota-<?= $n1 ?? '' ?>"><?= $n1 ?? '' ?></td>
            <td>
                <select name="r1[<?= $aid ?>]" class="inp-cond" onchange="programarGuardadoFinal()">
                    <?php foreach ($COND_OPCIONES as $op): ?>
                    <option value="<?= $op ?>" <?= ($r1['responsabilidad'] ?? '') === $op ? 'selected' : '' ?>><?= $op ?: '–' ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
            <td>
                <select name="i1[<?= $aid ?>]" class="inp-cond" onchange="programarGuardadoFinal()">
                    <?php foreach ($COND_OPCIONES as $op): ?>
                    <option value="<?= $op ?>" <?= ($r1['integracion'] ?? '') === $op ? 'selected' : '' ?>><?= $op ?: '–' ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
            <!-- Etapa 2 -->
            <td><?= $r2g ? min((int)$r2['cp_obtenido'], $maxCP2) : '' ?></td>
            <td><?= $r2g ? min((int)$r2['ci_obtenido'], $maxCI2) : '' ?></td>
            <td><?= $r2g ? min((int)$r2['cd_obtenido'], $maxCD2) : '' ?></td>
            <td class="col-total"><?= $r2g ? min((int)$r2['puntaje_total'], $max2) : '' ?></td>
            <td class="col-nota nota-<?= $n2 ?? '' ?>"><?= $n2 ?? '' ?></td>
            <td>
                <select name="r2[<?= $aid ?>]" class="inp-cond" onchange="programarGuardadoFinal()">
                    <?php foreach ($COND_OPCIONES as $op): ?>
                    <option value="<?= $op ?>" <?= ($r2['responsabilidad'] ?? '') === $op ? 'selected' : '' ?>><?= $op ?: '–' ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
            <td>
                <select name="i2[<?= $aid ?>]" class="inp-cond" onchange="programarGuardadoFinal()">
                    <?php foreach ($COND_OPCIONES as $op): ?>
                    <option value="<?= $op ?>" <?= ($r2['integracion'] ?? '') === $op ? 'selected' : '' ?>><?= $op ?: '–' ?></option>
                    <?php endforeach; ?>
                </select>
            </td>
            <!-- Finales -->
            <td style="background:#fef9c3;font-weight:700"><?= $suma ?? '' ?></td>
            <td class="col-nota nota-<?= $nf ?? '' ?>" style="font-weight:700"><?= $nf ?? '' ?></td>
            <td>
                <input type="text" name="ex_compl[<?= $aid ?>]" class="inp-cond"
                       value="<?= htmlspecialchars($rf['ex_complementario'] ?? '') ?>" placeholder="–"
                       oninput="programarGuardadoFinal()">
            </td>
            <td>
                <input type="text" name="ex_regul[<?= $aid ?>]" class="inp-cond"
                       value="<?= htmlspecialchars($rf['ex_regular'] ?? '') ?>" placeholder="–"
                       oninput="programarGuardadoFinal()">
            </td>
            <td>
                <input type="text" name="obs[<?= $aid ?>]" class="inp-obs"
                       value="<?= htmlspecialchars($rf['observaciones'] ?? '') ?>"
                       oninput="programarGuardadoFinal()">
                <?php
                $obs1 = trim($r1['observacion'] ?? '');
                $obs2 = trim($r2['observacion'] ?? '');
                if ($obs1 !== '' || $obs2 !== ''):
                ?>
                <div style="font-size:.7rem;color:var(--texto-3);margin-top:.25rem;line-height:1.3">
                    <?php if ($obs1 !== ''): ?><span title="1ra Etapa"><strong>1ª:</strong> <?= htmlspecialchars($obs1) ?></span><?php endif; ?>
                    <?php if ($obs1 !== '' && $obs2 !== ''): ?><br><?php endif; ?>
                    <?php if ($obs2 !== ''): ?><span title="2da Etapa"><strong>2ª:</strong> <?= htmlspecialchars($obs2) ?></span><?php endif; ?>
                </div>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    </form>
    <?php endif; ?>

<?php else: /* etapa1 o etapa2 */ ?>
    <!-- ═══════════════════════════ VISTA ETAPA ═══════════════════════════ -->
    <?php
    $COND_OPCIONES     = ['','I','A','B','MB','E'];
    $etapaActualNombre = ($tab === 'etapa1') ? ($etapa1['nombre'] ?? '1ra Etapa') : ($etapa2['nombre'] ?? '2da Etapa');
    $etapaActualId     = ($tab === 'etapa1') ? ($etapa1['id'] ?? 0) : ($etapa2['id'] ?? 0);
    ?>


    <?php if (empty($tareas)): ?>
    <div style="text-align:center;padding:2rem;color:var(--texto-3)">
        <p>No hay tareas aún. Agregá la primera tarea para empezar a registrar puntos.</p>
        <button type="button" onclick="document.getElementById('modal-tarea').style.display='flex'"
                class="gapi-btn-primario" style="font-size:.85rem;margin-top:.5rem">+ Agregar tarea</button>
    </div>
    <?php else: ?>


    <?php
    $notasEtapa1 ??= [];
    // Separar tareas por tipo para calcular maxCP/CI/CD (auxiliares sin tipo no se suman)
    $maxCP = $maxCI = $maxCD = 0;
    foreach ($tareas as $t) {
        if (!($t['cuenta_puntaje'] ?? 1)) continue;
        if ($t['categoria'] === 'CP')       $maxCP += (int)$t['puntaje_maximo'];
        elseif ($t['categoria'] === 'CI')   $maxCI += (int)$t['puntaje_maximo'];
        elseif ($t['categoria'] === 'CD')   $maxCD += (int)$t['puntaje_maximo'];
    }
    ?>

    <form method="POST" action="/asignaciones/guardar-grilla" id="form-grilla">
        <input type="hidden" name="mc_id"    value="<?= $asignacion['id'] ?>">
        <input type="hidden" name="etapa_id" value="<?= $etapaActualId ?>">
        <input type="hidden" name="curso_id" value="<?= $asignacion['curso_id'] ?>">
        <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
        <input type="hidden" name="tab"      value="<?= $tab ?>">

        <!-- Toolbar: buscar + filtro + fuente + expandir -->
        <div class="grilla-toolbar">
            <input type="text" id="buscar-alumno" placeholder="Buscar alumno..."
                   oninput="filtrarGrilla()"
                   style="padding:.28rem .55rem;border:1px solid var(--borde);border-radius:6px;font-size:.82rem;min-width:160px">
            <select id="filtro-nota" onchange="filtrarGrilla()"
                    style="padding:.28rem .55rem;border:1px solid var(--borde);border-radius:6px;font-size:.82rem">
                <option value="">Todas las notas</option>
                <option value="1">Nota 1</option>
                <option value="2">Nota 2</option>
                <option value="3">Nota 3</option>
                <option value="4">Nota 4</option>
                <option value="5">Nota 5</option>
            </select>
            <span id="lbl-visibles" style="font-size:.78rem;color:var(--texto-3)"></span>
            <span style="flex:1"></span>
            <!-- Registro: copiar nombre + total de cada alumno -->
            <button type="button" class="btn-toolbar" id="btn-registro" onclick="copiarRegistro()" title="Copiar Nombre y TP de cada alumno de esta etapa para pegar en el registro">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><rect x="9" y="2" width="6" height="4" rx="1" stroke="currentColor" stroke-width="2"/><path d="M9 4H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V6a2 2 0 00-2-2h-2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span id="btn-registro-label">Registro</span>
            </button>
            <!-- Tamaño de fuente -->
            <button class="btn-toolbar" onclick="ajustarFuente(-1)" title="Reducir fuente">A−</button>
            <span class="fuente-size" id="lbl-fuente">100%</span>
            <button class="btn-toolbar" onclick="ajustarFuente(1)" title="Aumentar fuente">A+</button>
            <!-- Expandir -->
            <button class="btn-toolbar" id="btn-expandir" onclick="toggleExpandir()" title="Pantalla completa">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 00-2 2v3M21 8V5a2 2 0 00-2-2h-3M16 21h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Expandir
            </button>
        </div>

        <div class="grilla-wrapper" id="grilla-wrapper" style="margin-bottom:.75rem">
        <table class="tabla-grilla" id="grilla">
            <thead>
                <!-- Fila 1: nombres de tareas (+ columnas que abarcan 2 filas) -->
                <tr>
                    <th class="col-nombre th-sort" data-col="0" onclick="sortarGrilla(0,this)"
                        rowspan="2" style="cursor:pointer;vertical-align:middle">
                        Alumno <span class="sort-icon">↕</span>
                    </th>
                    <?php foreach ($tareas as $ti => $t):
                        $nombreVisible = !empty($t['nombre_corto']) ? $t['nombre_corto'] : $t['nombre'];
                        $tooltip       = !empty($t['nombre_corto']) ? htmlspecialchars($t['nombre']) : '';
                    ?>
                    <th data-cat="<?= $t['categoria'] ?>" data-max="<?= (int)$t['puntaje_maximo'] ?>"
                        data-tarea-id="<?= $t['id'] ?>" data-nombre="<?= htmlspecialchars($nombreVisible) ?>"
                        class="th-sort<?= ($t['cuenta_puntaje'] ?? 1) ? '' : ' col-excluida' ?>"
                        data-col="<?= $ti + 1 ?>" onclick="sortarGrilla(<?= $ti + 1 ?>,this)"
                        style="cursor:pointer;min-width:80px;vertical-align:bottom;border-bottom:1px solid var(--borde)">
                        <div style="writing-mode:vertical-rl;transform:rotate(180deg);white-space:normal;line-height:1.2;font-size:.75rem;height:120px;overflow:hidden"
                             <?= $tooltip ? "title=\"{$tooltip}\"" : '' ?>>
                            <?php if (ClienteEduMeg::leerIdExterno($t['tarea_externa_id'] ?? null)): ?><span title="Viene de EduMeg" style="color:#16a34a">●</span> <?php elseif ($refApp = ClienteAplicacion::leerIdExterno($t['tarea_externa_id'] ?? null)): ?><span title="Viene de <?= ClienteAplicacion::APLICACIONES[$refApp['app']] ?>" style="color:#2563eb">●</span> <?php endif; ?><?= htmlspecialchars($nombreVisible) ?> <span class="sort-icon">↕</span>
                        </div>
                    </th>
                    <?php endforeach; ?>
                    <?php $nTareas = count($tareas); ?>
                    <th class="th-sort" data-col="<?= $nTareas+1 ?>" onclick="sortarGrilla(<?= $nTareas+1 ?>,this)" style="background:#ede9fe;color:#6d28d9;min-width:36px;cursor:pointer;vertical-align:bottom;border-bottom:1px solid var(--borde)">CP <span class="sort-icon">↕</span></th>
                    <th class="th-sort" data-col="<?= $nTareas+2 ?>" onclick="sortarGrilla(<?= $nTareas+2 ?>,this)" style="background:#e0f2fe;color:#0369a1;min-width:36px;cursor:pointer;vertical-align:bottom;border-bottom:1px solid var(--borde)">CI <span class="sort-icon">↕</span></th>
                    <th class="th-sort" data-col="<?= $nTareas+3 ?>" onclick="sortarGrilla(<?= $nTareas+3 ?>,this)" style="background:#fef3c7;color:#92400e;min-width:36px;cursor:pointer;vertical-align:bottom;border-bottom:1px solid var(--borde)">CD <span class="sort-icon">↕</span></th>
                    <th class="col-total th-sort" data-col="<?= $nTareas+4 ?>" onclick="sortarGrilla(<?= $nTareas+4 ?>,this)" style="cursor:pointer;vertical-align:bottom;border-bottom:1px solid var(--borde)">Total <span class="sort-icon">↕</span></th>
                    <th class="col-nota th-sort" data-col="<?= $nTareas+5 ?>" onclick="sortarGrilla(<?= $nTareas+5 ?>,this)" style="cursor:pointer;vertical-align:bottom;border-bottom:1px solid var(--borde)">Nota <span class="sort-icon">↕</span></th>
                    <th rowspan="2" style="min-width:52px;vertical-align:middle;background:#f0fdf4;color:#166534">R</th>
                    <th rowspan="2" style="min-width:52px;vertical-align:middle;background:#f0fdf4;color:#166534">I</th>
                    <th rowspan="2" style="min-width:130px;vertical-align:middle;color:var(--texto-3)">Observaciones</th>
                </tr>
                <!-- Fila 2: puntaje máximo por tarea + máximos CP/CI/CD/Total -->
                <tr>
                    <?php foreach ($tareas as $ti => $t): ?>
                    <th class="th-pts th-sort<?= ($t['cuenta_puntaje'] ?? 1) ? '' : ' col-excluida' ?>"
                        data-tarea-id="<?= $t['id'] ?>"
                        data-col="<?= $ti + 1 ?>" onclick="sortarGrilla(<?= $ti + 1 ?>,this)"
                        style="cursor:pointer;font-size:.7rem;color:var(--texto-3);font-weight:500;padding:.2rem .5rem;vertical-align:top">
                        <?= (int)$t['puntaje_maximo'] ?>pts <span class="sort-icon">↕</span>
                    </th>
                    <?php endforeach; ?>
                    <th class="th-pts th-sort" data-col="<?= $nTareas+1 ?>" onclick="sortarGrilla(<?= $nTareas+1 ?>,this)" style="cursor:pointer;font-size:.7rem;color:#7c3aed;font-weight:500;padding:.2rem .5rem;vertical-align:top;background:#ede9fe"><span id="max-cp-h"><?= $maxCP ?></span>pts <span class="sort-icon">↕</span></th>
                    <th class="th-pts th-sort" data-col="<?= $nTareas+2 ?>" onclick="sortarGrilla(<?= $nTareas+2 ?>,this)" style="cursor:pointer;font-size:.7rem;color:#0369a1;font-weight:500;padding:.2rem .5rem;vertical-align:top;background:#e0f2fe"><span id="max-ci-h"><?= $maxCI ?></span>pts <span class="sort-icon">↕</span></th>
                    <th class="th-pts th-sort" data-col="<?= $nTareas+3 ?>" onclick="sortarGrilla(<?= $nTareas+3 ?>,this)" style="cursor:pointer;font-size:.7rem;color:#92400e;font-weight:500;padding:.2rem .5rem;vertical-align:top;background:#fef3c7"><span id="max-cd-h"><?= $maxCD ?></span>pts <span class="sort-icon">↕</span></th>
                    <th class="th-pts th-sort" data-col="<?= $nTareas+4 ?>" onclick="sortarGrilla(<?= $nTareas+4 ?>,this)" style="cursor:pointer;font-size:.7rem;color:var(--texto-3);font-weight:500;padding:.2rem .5rem;vertical-align:top;background:#f0fdf4"><span id="max-total-h"><?= $maxTotal ?></span>pts <span class="sort-icon">↕</span></th>
                    <th class="th-pts th-sort" data-col="<?= $nTareas+5 ?>" onclick="sortarGrilla(<?= $nTareas+5 ?>,this)" style="cursor:pointer;font-size:.7rem;color:var(--texto-3);font-weight:500;padding:.2rem .5rem;vertical-align:top;background:#eff6ff">1–5 <span class="sort-icon">↕</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alumnos as $i => $a): ?>
                <?php
                $nota1Alum  = $notasEtapa1[$a['id']] ?? null;
                $notaActual = isset($resultados[$a['id']]['nota']) ? (int)$resultados[$a['id']]['nota'] : null;
                $styleRojo  = $notaActual === 1 ? ' style="color:#dc2626"' : '';
                $tituloN1   = $nota1Alum === 1 ? 'Nota 1 en 1ª Etapa — necesita 3 o más para pasar · clic para ver solo este alumno' : 'Clic para ver solo este alumno';
                $nombre     = htmlspecialchars($a['nombre_completo']);
                $onclickAlumno = "abrirPopupAlumno(" . (int)$a['id'] . "," . htmlspecialchars(json_encode($a['nombre_completo']), ENT_QUOTES) . ")";
                ?>
                <tr id="alumno-<?= $a['id'] ?>" data-alumno="<?= $a['id'] ?>">
                    <td class="col-nombre" title="<?= htmlspecialchars($tituloN1) ?>"
                        onclick="<?= $onclickAlumno ?>"><?= ($i+1) ?>.
                        <?php if ($nota1Alum === 1): ?><strong class="nombre-text"<?= $styleRojo ?>><?= $nombre ?></strong><?php else: ?><span class="nombre-text"<?= $styleRojo ?>><?= $nombre ?></span><?php endif; ?></td>
                    <?php foreach ($tareas as $t):
                        $val = $grid[$a['id']][$t['id']] ?? '';
                        $deEduMeg = ClienteEduMeg::leerIdExterno($t['tarea_externa_id'] ?? null) !== null;
                    ?>
                    <td>
                        <input type="number" class="inp-pts"<?= $deEduMeg ? ' readonly title="Nota de EduMeg: se cambia en EduMeg" style="background:#f0fdf4"' : '' ?>
                               name="puntos[<?= $a['id'] ?>][<?= $t['id'] ?>]"
                               value="<?= $val !== '' ? $val : '' ?>"
                               min="0"
                               placeholder="–"
                               data-cat="<?= $t['categoria'] ?>"
                               data-max="<?= (int)$t['puntaje_maximo'] ?>"
                               data-tarea-id="<?= $t['id'] ?>"
                               data-cuenta="<?= (int)($t['cuenta_puntaje'] ?? 1) ?>">
                    </td>
                    <?php endforeach; ?>
                    <td class="col-cp" style="color:#6d28d9">
                        <input type="number" class="inp-cpcicd inp-cp" name="cp[<?= $a['id'] ?>]"
                               value="<?= $resultados[$a['id']]['cp_obtenido'] ?? '' ?>"
                               min="0" placeholder="–"></td>
                    <td class="col-ci" style="color:#0369a1">
                        <input type="number" class="inp-cpcicd inp-ci" name="ci[<?= $a['id'] ?>]"
                               value="<?= $resultados[$a['id']]['ci_obtenido'] ?? '' ?>"
                               min="0" placeholder="–"></td>
                    <td class="col-cd" style="color:#92400e">
                        <input type="number" class="inp-cpcicd inp-cd" name="cd[<?= $a['id'] ?>]"
                               value="<?= $resultados[$a['id']]['cd_obtenido'] ?? '' ?>"
                               min="0" placeholder="–"></td>
                    <td class="col-total">–</td>
                    <td class="col-nota">–</td>
                    <td style="background:#f0fdf4">
                        <select name="r[<?= $a['id'] ?>]" class="inp-cond">
                            <?php foreach ($COND_OPCIONES as $op): ?>
                            <option value="<?= $op ?>" <?= ($resultados[$a['id']]['responsabilidad'] ?? '') === $op ? 'selected' : '' ?>><?= $op ?: '–' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td style="background:#f0fdf4">
                        <select name="i[<?= $a['id'] ?>]" class="inp-cond">
                            <?php foreach ($COND_OPCIONES as $op): ?>
                            <option value="<?= $op ?>" <?= ($resultados[$a['id']]['integracion'] ?? '') === $op ? 'selected' : '' ?>><?= $op ?: '–' ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="obs[<?= $a['id'] ?>]" class="inp-obs-etapa"
                               value="<?= htmlspecialchars($resultados[$a['id']]['observacion'] ?? '') ?>"
                               placeholder="–"
                               readonly
                               onclick="abrirObsPopup(this, <?= htmlspecialchars(json_encode($a['nombre_completo'])) ?>)"
                               style="cursor:pointer">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="fila-max">
                    <td class="col-nombre" style="text-align:left"><strong>Máximo posible</strong></td>
                    <?php foreach ($tareas as $t): ?>
                    <td><?= (int)$t['puntaje_maximo'] ?></td>
                    <?php endforeach; ?>
                    <td id="max-cp"><?= $maxCP ?></td>
                    <td id="max-ci"><?= $maxCI ?></td>
                    <td id="max-cd"><?= $maxCD ?></td>
                    <td id="max-total" class="col-total"><?= $maxTotal ?></td>
                    <td class="col-nota">–</td>
                    <td style="background:#f0fdf4"></td>
                    <td style="background:#f0fdf4"></td>
                    <td></td>
                </tr>
                <?php
                $pctCP = $maxTotal > 0 ? round($maxCP / $maxTotal * 100) : 0;
                $pctCI = $maxTotal > 0 ? round($maxCI / $maxTotal * 100) : 0;
                $pctCD = $maxTotal > 0 ? round($maxCD / $maxTotal * 100) : 0;
                $colorCP = ($pctCP >= 65 && $pctCP <= 75) ? 'inherit' : '#dc2626';
                $colorCI = ($pctCI >= 10 && $pctCI <= 20) ? 'inherit' : '#dc2626';
                $colorCD = ($pctCD >= 10 && $pctCD <= 20) ? 'inherit' : '#dc2626';
                ?>
                <tr style="background:#f0f9ff;font-size:.75rem">
                    <td class="col-nombre" style="text-align:left;color:var(--texto-3);font-weight:600">Tipo de capacidad</td>
                    <?php foreach ($tareas as $t): ?>
                    <td data-tarea-id="<?= $t['id'] ?>"
                        style="text-align:center<?= ($t['cuenta_puntaje'] ?? 1) ? '' : ';opacity:.35' ?>">
                        <span class="badge-cat badge-<?= strtolower($t['categoria']) ?>"><?= $t['categoria'] ?></span>
                    </td>
                    <?php endforeach; ?>
                    <td style="color:<?= $colorCP ?>;text-align:center;font-weight:700"><?= $pctCP ?>%</td>
                    <td style="color:<?= $colorCI ?>;text-align:center;font-weight:700"><?= $pctCI ?>%</td>
                    <td style="color:<?= $colorCD ?>;text-align:center;font-weight:700"><?= $pctCD ?>%</td>
                    <td class="col-total" style="font-size:.7rem;color:var(--texto-3)">meta:70/15/15</td>
                    <td class="col-nota"></td>
                </tr>
                <tr style="background:#f8fafc">
                    <td class="col-nombre" style="font-size:.72rem;color:var(--texto-3);font-weight:600;text-align:left">Suma al total</td>
                    <?php foreach ($tareas as $t): ?>
                    <td data-tarea-id="<?= $t['id'] ?>" style="text-align:center;padding:.3rem .25rem">
                        <input type="checkbox"
                               class="chk-cuenta-puntaje"
                               data-tarea-id="<?= $t['id'] ?>"
                               data-cat="<?= $t['categoria'] ?>"
                               data-max="<?= (int)$t['puntaje_maximo'] ?>"
                               <?= ($t['cuenta_puntaje'] ?? 1) ? 'checked' : '' ?>
                               title="<?= ($t['cuenta_puntaje'] ?? 1) ? 'Suma al total (clic para excluir)' : 'No suma al total (clic para incluir)' ?>"
                               style="width:14px;height:14px;cursor:pointer;accent-color:var(--primario)">
                    </td>
                    <?php endforeach; ?>
                    <td colspan="5"></td>
                </tr>
                <tr style="background:#f1f5f9">
                    <td class="col-nombre" style="font-size:.72rem;color:var(--texto-3);font-weight:600;text-align:left">Más detalles</td>
                    <?php foreach ($tareas as $t): ?>
                    <td data-tarea-id="<?= $t['id'] ?>"
                        style="text-align:center;padding:.3rem .25rem<?= ($t['cuenta_puntaje'] ?? 1) ? '' : ';opacity:.35' ?>">
                        <button type="button"
                                onclick="abrirEditarTarea(<?= $t['id'] ?>,<?= htmlspecialchars(json_encode($t['nombre'])) ?>,<?= (int)$t['puntaje_maximo'] ?>,'<?= $t['categoria'] ?>',<?= htmlspecialchars(json_encode($t['nombre_corto'] ?? '')) ?>)"
                                style="background:#fff;border:1px solid var(--borde);border-radius:5px;cursor:pointer;padding:.28rem .38rem;color:var(--texto-2);line-height:0;display:inline-flex;align-items:center"
                                title="Editar / eliminar «<?= htmlspecialchars(!empty($t['nombre_corto']) ? $t['nombre_corto'] : $t['nombre']) ?>»">
                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24">
                                <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </td>
                    <?php endforeach; ?>
                    <td colspan="5"></td>
                </tr>
            </tfoot>
        </table>
        </div>

    </form>
    <?php endif; ?>


    <!-- Popup: observación de etapa -->
    <div id="obs-popup" style="display:none;position:fixed;inset:0;z-index:1100;align-items:center;justify-content:center;background:rgba(0,0,0,.4)"
         onclick="if(event.target===this)cerrarObsPopup(false)">
        <div style="background:#fff;border-radius:10px;padding:1.25rem;width:min(420px,92vw);box-shadow:0 12px 40px rgba(0,0,0,.2)">
            <p id="obs-popup-label" style="margin:0 0 .6rem;font-size:.82rem;font-weight:600;color:var(--texto-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"></p>
            <textarea id="obs-popup-ta" rows="5"
                      style="width:100%;border:1px solid var(--borde);border-radius:var(--radio);padding:.45rem .55rem;font-size:.875rem;resize:vertical;font-family:inherit"
                      placeholder="Sin observaciones…"></textarea>
            <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.75rem">
                <button type="button" class="gapi-btn-secundario" onclick="cerrarObsPopup(false)">Cancelar</button>
                <button type="button" class="gapi-btn-primario"   onclick="cerrarObsPopup(true)">Aceptar</button>
            </div>
        </div>
    </div>

    <!-- Popup: vista individual del alumno (para mostrar en pantalla sin exponer al resto del curso) -->
    <div id="popup-alumno" style="display:none;position:fixed;inset:0;z-index:1150;align-items:center;justify-content:center;background:var(--fondo)"
         onclick="if(event.target===this)cerrarPopupAlumno()">
        <div id="popup-alumno-caja" style="background:#fff;border-radius:12px;width:min(440px,92vw);max-height:85vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.25)">
            <div style="position:sticky;top:0;z-index:2;background:#fff;border-radius:12px 12px 0 0;display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;padding:1.5rem 1.5rem 1rem;box-shadow:0 1px 0 var(--borde)">
                <h3 id="popup-alumno-nombre" style="margin:0;font-size:1.05rem"></h3>
                <button type="button" onclick="cerrarPopupAlumno()" title="Cerrar"
                        style="background:none;border:none;cursor:pointer;font-size:1.3rem;line-height:1;color:var(--texto-3);padding:0 .15rem">&times;</button>
            </div>
            <div style="padding:0 1.5rem 1.5rem">
            <table style="width:100%;border-collapse:collapse;font-size:.85rem">
                <thead>
                    <tr style="font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--texto-3)">
                        <th style="text-align:left;padding:.3rem .5rem;border-bottom:2px solid var(--borde)">Trabajo</th>
                        <th style="text-align:center;padding:.3rem .5rem;border-bottom:2px solid var(--borde)">Cat.</th>
                        <th style="text-align:right;padding:.3rem .5rem;border-bottom:2px solid var(--borde)">Puntaje</th>
                    </tr>
                </thead>
                <tbody id="popup-alumno-tbody"></tbody>
            </table>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1rem">
                <div style="flex:1;min-width:60px;text-align:center;background:#ede9fe;border-radius:8px;padding:.5rem .3rem">
                    <div style="font-size:.68rem;color:#6d28d9;font-weight:600">CP</div>
                    <div id="popup-alumno-cp" style="font-size:.92rem;font-weight:700;color:#6d28d9;white-space:nowrap"></div>
                </div>
                <div style="flex:1;min-width:60px;text-align:center;background:#e0f2fe;border-radius:8px;padding:.5rem .3rem">
                    <div style="font-size:.68rem;color:#0369a1;font-weight:600">CI</div>
                    <div id="popup-alumno-ci" style="font-size:.92rem;font-weight:700;color:#0369a1;white-space:nowrap"></div>
                </div>
                <div style="flex:1;min-width:60px;text-align:center;background:#fef3c7;border-radius:8px;padding:.5rem .3rem">
                    <div style="font-size:.68rem;color:#92400e;font-weight:600">CD</div>
                    <div id="popup-alumno-cd" style="font-size:.92rem;font-weight:700;color:#92400e;white-space:nowrap"></div>
                </div>
                <div style="flex:1;min-width:60px;text-align:center;background:#eff6ff;border-radius:8px;padding:.5rem .3rem">
                    <div style="font-size:.68rem;color:var(--primario);font-weight:600">Nota</div>
                    <div id="popup-alumno-nota" style="font-size:1.05rem;font-weight:700;color:var(--primario)"></div>
                </div>
                <div style="flex:1;min-width:60px;text-align:center;background:#f0fdf4;border-radius:8px;padding:.5rem .3rem">
                    <div style="font-size:.68rem;color:#166534;font-weight:600">Puntaje de proceso</div>
                    <div id="popup-alumno-total" style="font-size:.92rem;font-weight:700;color:#166534;white-space:nowrap"></div>
                </div>
            </div>
            <div style="display:flex;justify-content:space-between;gap:.5rem;margin-top:1.25rem">
                <button type="button" id="popup-alumno-prev" onclick="popupAlumnoIr(-1)" class="gapi-btn-secundario" style="flex:1">← Anterior</button>
                <button type="button" id="popup-alumno-next" onclick="popupAlumnoIr(1)"  class="gapi-btn-secundario" style="flex:1">Siguiente →</button>
            </div>
            </div>
        </div>
    </div>

    <!-- Modal: eliminar tareas seleccionadas -->
    <div id="modal-eliminar" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center">
        <div style="background:#fff;border-radius:12px;padding:1.5rem;max-width:480px;width:90%;max-height:85vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.25)">
            <h3 style="margin:0 0 .25rem;font-size:1rem;color:#dc2626">Eliminar tareas</h3>
            <p style="margin:0 0 1rem;font-size:.83rem;color:var(--texto-3)">
                Seleccioná las tareas a eliminar. Esta acción también borra todos sus puntajes.
            </p>
            <form method="POST" action="/asignaciones/eliminar-tareas" id="form-eliminar-tareas-sel">
                <input type="hidden" name="mc_id"    value="<?= $asignacion['id'] ?>">
                <input type="hidden" name="etapa_id" value="<?= $etapaActualId ?>">
                <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
                <input type="hidden" name="tab"      value="<?= $tab ?>">

                <div style="margin-bottom:.6rem">
                    <label style="font-size:.8rem;cursor:pointer;display:flex;align-items:center;gap:.4rem;color:var(--texto-3)">
                        <input type="checkbox" id="chk-elim-todos" onchange="toggleElimTodos(this)" checked>
                        Seleccionar / deseleccionar todas
                    </label>
                </div>
                <div style="display:flex;flex-direction:column;gap:.3rem;margin-bottom:1.25rem;max-height:40vh;overflow-y:auto;border:1px solid var(--borde);border-radius:var(--radio);padding:.5rem">
                    <?php foreach ($tareas as $t): ?>
                    <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;padding:.3rem .4rem;border-radius:4px;font-size:.84rem" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                        <input type="checkbox" name="ids[]" value="<?= $t['id'] ?>" class="chk-elim-item" checked>
                        <span><?= htmlspecialchars($t['nombre']) ?></span>
                        <span style="margin-left:auto;font-size:.76rem;color:var(--texto-3)"><?= $t['categoria'] ?> · <?= $t['puntaje_maximo'] ?> pts</span>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:.6rem">
                    <button type="button" class="gapi-btn-secundario" onclick="cerrarModalEliminar()">Cancelar</button>
                    <button type="submit" class="gapi-btn-peligro" id="btn-confirmar-elim">Eliminar seleccionadas</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: agregar tarea -->
    <div id="modal-tarea" class="modal-fondo" style="display:none">
        <div class="modal-caja" style="max-width:420px">
            <h3 class="modal-titulo">Agregar tarea</h3>
            <form method="POST" action="/asignaciones/agregar-tarea">
                <input type="hidden" name="mc_id"    value="<?= $asignacion['id'] ?>">
                <input type="hidden" name="etapa_id" value="<?= $etapaActualId ?>">
                <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
                <input type="hidden" name="tab"      value="<?= $tab ?>">

                <div class="campo">
                    <label for="tarea-app">Aplicación</label>
                    <select id="tarea-app" onchange="elegirAplicacion(this.value)">
                        <option value="">— Ninguna (cargo los puntos a mano)</option>
                        <option value="edumeg">EduMeg</option>
                        <?php foreach (ClienteAplicacion::APLICACIONES as $app => $nombreApp): ?>
                        <option value="<?= $app ?>"><?= $nombreApp ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p id="tarea-app-ayuda" style="display:none;font-size:.84rem;color:var(--texto-3);margin:0 0 1rem">
                    En el paso siguiente elegís el curso y las actividades. Cada una se agrega como tarea, con los puntajes de los alumnos.
                </p>
                <div id="tarea-manual">
                <div class="campo">
                    <label>Nombre de la tarea</label>
                    <input type="text" name="nombre" required placeholder="Ej: Ejercicio 1 (Evaluación)">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                    <div class="campo">
                        <label>Competencia</label>
                        <select name="categoria">
                            <option value="">— Sin tipo (auxiliar)</option>
                            <option value="CP">CP</option>
                            <option value="CI">CI</option>
                            <option value="CD">CD</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label>Puntos máximos</label>
                        <input type="number" name="puntaje_maximo" required min="0" max="999" placeholder="Ej: 10">
                    </div>
                </div>
                </div>
                <div class="modal-acciones">
                    <button type="button" class="gapi-btn-secundario"
                            onclick="document.getElementById('modal-tarea').style.display='none'">Cancelar</button>
                    <button type="submit" id="btn-tarea-agregar" class="gapi-btn-primario">Agregar</button>
                    <button type="button" id="btn-tarea-importar" class="gapi-btn-primario" style="display:none"
                            onclick="importarPuntajesApp()">Importar puntajes</button>
                </div>
            </form>
        </div>
    </div>
    <script>
    function elegirAplicacion(app) {
        document.getElementById('tarea-manual').style.display       = app ? 'none' : '';
        document.getElementById('tarea-app-ayuda').style.display    = app ? '' : 'none';
        document.getElementById('btn-tarea-agregar').style.display  = app ? 'none' : '';
        document.getElementById('btn-tarea-importar').style.display = app ? '' : 'none';
    }
    function importarPuntajesApp() {
        var app    = document.getElementById('tarea-app').value;
        var params = <?= json_encode(http_build_query(['mc_id' => $asignacion['id'], 'etapa_id' => $etapaActualId, 'anio_id' => $anioId, 'tab' => $tab])) ?>;
        location.href = app === 'edumeg' ? '/asignaciones/edumeg?' + params
                                         : '/asignaciones/aplicacion?app=' + encodeURIComponent(app) + '&' + params;
    }
    // Al volver con «Atrás» el navegador recuerda la aplicación elegida
    window.addEventListener('pageshow', function () { elegirAplicacion(document.getElementById('tarea-app').value); });
    </script>

    <!-- ══ Modal: editar tarea ══ -->
    <div id="modal-editar-tarea" class="modal-fondo" style="display:none"
         onclick="if(event.target===this)this.style.display='none'">
        <div class="modal-caja" style="max-width:420px">
            <h3 class="modal-titulo">Editar tarea</h3>
            <form method="POST" action="/asignaciones/editar-tarea" id="form-editar-tarea">
                <input type="hidden" name="mc_id"    value="<?= $asignacion['id'] ?>">
                <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
                <input type="hidden" name="tab"      value="<?= $tab ?>">
                <input type="hidden" name="tarea_id" id="et-id">

                <div class="campo">
                    <label>Nombre completo</label>
                    <input type="text" name="nombre" id="et-nombre" required>
                </div>
                <div class="campo">
                    <label>Nombre corto <span style="color:var(--texto-3);font-weight:400">(opcional — se muestra en la columna)</span></label>
                    <input type="text" name="nombre_corto" id="et-nombre-corto" maxlength="25"
                           placeholder="Ej: Ej.1 o T01">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                    <div class="campo">
                        <label>Competencia</label>
                        <select name="categoria" id="et-cat">
                            <option value="">— Sin tipo (auxiliar)</option>
                            <option value="CP">CP</option>
                            <option value="CI">CI</option>
                            <option value="CD">CD</option>
                        </select>
                    </div>
                    <div class="campo">
                        <label>Puntos máximos</label>
                        <input type="number" name="puntaje_maximo" id="et-max" required min="0" max="999">
                    </div>
                </div>
                <div class="modal-acciones">
                    <button type="button" class="gapi-btn-secundario btn-peligro" onclick="confirmarEliminarTarea()">
                        Eliminar tarea
                    </button>
                    <span style="flex:1"></span>
                    <button type="button" class="gapi-btn-secundario"
                            onclick="document.getElementById('modal-editar-tarea').style.display='none'">Cancelar</button>
                    <button type="submit" class="gapi-btn-primario">Guardar</button>
                </div>
            </form>
            <!-- Formulario separado para la eliminación (evita conflicto con el submit de editar) -->
            <form method="POST" action="/asignaciones/eliminar-tarea" id="form-eliminar-tarea" style="display:none">
                <input type="hidden" name="mc_id"    value="<?= $asignacion['id'] ?>">
                <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
                <input type="hidden" name="tab"      value="<?= $tab ?>">
                <input type="hidden" name="tarea_id" id="et-del-id">
            </form>
        </div>
    </div>
<?php endif; ?>

</main>
</div>

<?php if ($tab === 'final' && !empty($alumnos)): ?>
<script>
var _saveTimerF = null;
var _estadoElF  = document.getElementById('estado-guardado-final');
function programarGuardadoFinal() {
    clearTimeout(_saveTimerF);
    _estadoElF.textContent = '';
    _saveTimerF = setTimeout(function () {
        _estadoElF.textContent = 'Guardando…';
        var form = document.getElementById('form-final');
        fetch('/asignaciones/guardar-final', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form)
        })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            _estadoElF.textContent = j.ok ? 'Guardado ✓' : 'Error al guardar';
            if (j.ok) setTimeout(function () { _estadoElF.textContent = ''; }, 2500);
        })
        .catch(function () { _estadoElF.textContent = 'Error al guardar'; });
    }, 1500);
}

// Sticky multicabecera + columna congelada tabla-final
(function () {
    var table = document.getElementById('tabla-final');
    if (!table) return;
    var rows = table.querySelectorAll('thead tr');
    var top = 0;
    rows.forEach(function (row) {
        row.querySelectorAll('th').forEach(function (th) {
            if (!th.style.top) th.style.top = top + 'px';
        });
        top += row.offsetHeight;
    });
    // left para col-nombre = ancho de la primera columna (N°)
    var firstTh = table.querySelector('thead th:first-child');
    if (firstTh) {
        var leftNombre = firstTh.offsetWidth + 'px';
        table.querySelectorAll('th.col-nombre, td.col-nombre').forEach(function (el) {
            el.style.left = leftNombre;
        });
    }
})();
</script>
<?php endif; ?>

<?php if ($tab !== 'final' && !empty($tareas)): ?>
<script>
var REGISTRO_CURSO_TITULO = <?= json_encode(trim(($asignacion['materia_nombre'] ?? '') . ' — ' . $tituloSeccion)) ?>;
var REGISTRO_ETAPA_ACTUAL = <?= json_encode($etapaActualNombre) ?>;
(function () {
    // Restaurar estado expandido si estaba activo
    if (localStorage.getItem('gapi_planilla_exp') === '1') {
        document.body.classList.add('planilla-expandida');
        var btn = document.getElementById('btn-expandir');
        if (btn) { btn.classList.add('activo'); }
    }

    let maxTotal = parseInt(document.getElementById('max-total').textContent) || 0;
    let maxCP    = parseInt(document.getElementById('max-cp').textContent)    || 0;
    let maxCI    = parseInt(document.getElementById('max-ci').textContent)    || 0;
    let maxCD    = parseInt(document.getElementById('max-cd').textContent)    || 0;

    function calcNota(pts, max) {
        if (!max) return '–';
        const u2       = Math.floor((max * 7 + 5) / 10); // ROUND(max×0.7) entero — evita punto flotante
        const restante = max - u2 + 1;
        const base     = Math.trunc(restante / 4);
        const rem      = restante % 4;
        const fin2 = (u2 - 1) + base + (rem >= 3 ? 1 : 0);
        const fin3 = fin2      + base + (rem >= 1 ? 1 : 0);
        const fin4 = fin3      + base + (rem >= 2 ? 1 : 0);
        if (pts >= fin4 + 1) return 5;
        if (pts >= fin3 + 1) return 4;
        if (pts >= fin2 + 1) return 3;
        if (pts >= u2)       return 2;
        return 1;
    }

    function colorNota(n) {
        return ['','nota-1','nota-2','nota-3','nota-4','nota-5'][n] || '';
    }

    function actualizarTotal(tr) {
        const cpInp = tr.querySelector('.inp-cp');
        const ciInp = tr.querySelector('.inp-ci');
        const cdInp = tr.querySelector('.inp-cd');
        const cp = Math.round(parseFloat(cpInp.value) || 0);
        const ci = Math.round(parseFloat(ciInp.value) || 0);
        const cd = Math.round(parseFloat(cdInp.value) || 0);
        cpInp.closest('td').classList.toggle('col-total-bonus', maxCP > 0 && cp > maxCP);
        ciInp.closest('td').classList.toggle('col-total-bonus', maxCI > 0 && ci > maxCI);
        cdInp.closest('td').classList.toggle('col-total-bonus', maxCD > 0 && cd > maxCD);
        const total   = cp + ci + cd;
        const tdTotal = tr.querySelector('.col-total');
        tdTotal.textContent = total;
        tdTotal.classList.toggle('col-total-bonus', maxTotal > 0 && total > maxTotal);
        const notaEl = tr.querySelector('.col-nota');
        const n = calcNota(total, maxTotal);
        notaEl.textContent = n;
        notaEl.className   = 'col-nota ' + colorNota(n);
        const nombreEl = tr.querySelector('.nombre-text');
        if (nombreEl) nombreEl.style.color = (n === 1) ? '#dc2626' : '';
    }

    function actualizarFila(tr) {
        let cp = 0, ci = 0, cd = 0;
        tr.querySelectorAll('.inp-pts').forEach(inp => {
            if (!parseInt(inp.dataset.cuenta ?? '1')) return;
            const v = Math.round(parseFloat(inp.value) || 0);
            if (inp.dataset.cat === 'CP')       cp += v;
            else if (inp.dataset.cat === 'CI')  ci += v;
            else if (inp.dataset.cat === 'CD')  cd += v;
        });
        tr.querySelector('.inp-cp').value = cp;
        tr.querySelector('.inp-ci').value = ci;
        tr.querySelector('.inp-cd').value = cd;
        actualizarTotal(tr);
    }

    function recalcularMaximos() {
        maxCP = maxCI = maxCD = 0;
        document.querySelectorAll('.chk-cuenta-puntaje').forEach(chk => {
            if (!chk.checked) return;
            const cat = chk.dataset.cat;
            const max = parseInt(chk.dataset.max || '0');
            if (cat === 'CP')      maxCP += max;
            else if (cat === 'CI') maxCI += max;
            else if (cat === 'CD') maxCD += max;
        });
        maxTotal = maxCP + maxCI + maxCD;
        document.getElementById('max-cp').textContent    = maxCP;
        document.getElementById('max-ci').textContent    = maxCI;
        document.getElementById('max-cd').textContent    = maxCD;
        document.getElementById('max-total').textContent = maxTotal;
        // También los máximos que se muestran en el encabezado (…pts)
        var setTxt = function (id, v) { var e = document.getElementById(id); if (e) e.textContent = v; };
        setTxt('max-cp-h', maxCP);
        setTxt('max-ci-h', maxCI);
        setTxt('max-cd-h', maxCD);
        setTxt('max-total-h', maxTotal);
    }

    // Inicializar filas — si hay tareas excluidas, recalcular siempre desde puntajes individuales
    const hayExcluidas = document.querySelectorAll('.chk-cuenta-puntaje:not(:checked)').length > 0;
    document.querySelectorAll('#grilla tbody tr').forEach(tr => {
        const cpInp = tr.querySelector('.inp-cp');
        if (!hayExcluidas && cpInp && cpInp.value !== '') {
            actualizarTotal(tr);
        } else {
            actualizarFila(tr);
        }
    });

    // ── Auto-guardado ─────────────────────────────────────────────────────
    var _saveTimer = null;
    var _estadoEl  = document.getElementById('estado-guardado');

    function programarGuardado() {
        clearTimeout(_saveTimer);
        _estadoEl.textContent = '';
        _saveTimer = setTimeout(function () {
            _estadoEl.textContent = 'Guardando…';
            var form = document.getElementById('form-grilla');
            fetch('/asignaciones/guardar-grilla', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form)
            })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                _estadoEl.textContent = j.ok ? 'Guardado ✓' : 'Error al guardar';
                if (j.ok) setTimeout(function () { _estadoEl.textContent = ''; }, 2500);
            })
            .catch(function () { _estadoEl.textContent = 'Error al guardar'; });
        }, 1500);
    }

    // Cambios en puntajes individuales → recalcular CP/CI/CD + auto-guardar
    document.querySelectorAll('.inp-pts').forEach(inp => {
        inp.addEventListener('input', () => {
            if (parseInt(inp.value) < 0) inp.value = 0;
            actualizarFila(inp.closest('tr'));
            programarGuardado();
        });
    });

    // Cambio manual en CP/CI/CD → recalcular Total/Nota + auto-guardar
    document.querySelectorAll('.inp-cpcicd').forEach(inp => {
        inp.addEventListener('input', () => {
            if (parseInt(inp.value) < 0) inp.value = 0;
            actualizarTotal(inp.closest('tr'));
            programarGuardado();
        });
    });

    // Cambio en R/I → auto-guardar
    document.querySelectorAll('.inp-cond').forEach(sel => {
        sel.addEventListener('change', () => { programarGuardado(); });
    });

    // Toggle "suma al total" por tarea
    document.querySelectorAll('.chk-cuenta-puntaje').forEach(chk => {
        chk.addEventListener('change', function () {
            const tareaId = this.dataset.tareaId;
            const cuenta  = this.checked ? 1 : 0;

            // Actualizar data-cuenta en los inputs de esa tarea
            document.querySelectorAll('.inp-pts[data-tarea-id="' + tareaId + '"]').forEach(inp => {
                inp.dataset.cuenta = cuenta;
            });

            // Dim visual en todos los elementos de esa columna.
            // Se maneja tanto el opacity inline como la clase .col-excluida (usada en los
            // encabezados): si solo se tocaba el inline, la clase volvía a atenuar la columna.
            const opacidad = cuenta ? '' : '0.35';
            document.querySelectorAll('[data-tarea-id="' + tareaId + '"]:not(.chk-cuenta-puntaje)').forEach(el => {
                el.style.opacity = opacidad;
                el.classList.toggle('col-excluida', !cuenta);
            });

            // Recalcular máximos y todas las filas
            recalcularMaximos();
            document.querySelectorAll('#grilla tbody tr').forEach(actualizarFila);

            // Guardar en DB via AJAX
            fetch('/asignaciones/toggle-cuenta-puntaje', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest',
                           'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'tarea_id=' + tareaId + '&cuenta=' + cuenta + '&_csrf=' + window._csrf
            }).catch(function () {});
        });
    });

    // ── Actualizar contador de visibles ──────────────────────────────────
    function actualizarContador() {
        const filas = document.querySelectorAll('#grilla tbody tr');
        const vis   = [...filas].filter(tr => tr.style.display !== 'none').length;
        const lbl   = document.getElementById('lbl-visibles');
        if (lbl) lbl.textContent = vis < filas.length ? vis + ' de ' + filas.length + ' alumnos' : '';
    }

    // ── Buscar + filtrar nota ─────────────────────────────────────────────
    window.filtrarGrilla = function() {
        const buscar = (document.getElementById('buscar-alumno').value || '').toLowerCase().trim();
        const nota   = document.getElementById('filtro-nota').value;
        document.querySelectorAll('#grilla tbody tr').forEach(tr => {
            const nombre    = (tr.querySelector('.col-nombre')?.textContent || '').toLowerCase();
            const notaTr    = (tr.querySelector('.col-nota')?.textContent || '').trim();
            const okNombre  = !buscar || nombre.includes(buscar);
            const okNota    = !nota   || notaTr === nota;
            tr.style.display = (okNombre && okNota) ? '' : 'none';
        });
        actualizarContador();
    };

    // ── Tamaño de fuente ─────────────────────────────────────────────────
    const FUENTE_MIN = 60, FUENTE_MAX = 130, FUENTE_PASO = 10;
    let fuentePct = parseInt(localStorage.getItem('gapi_grilla_fuente') || '100');

    function aplicarFuente() {
        document.getElementById('grilla').style.fontSize = fuentePct + '%';
        var lbl = document.getElementById('lbl-fuente');
        if (lbl) lbl.textContent = fuentePct + '%';
    }

    window.ajustarFuente = function(dir) {
        fuentePct = Math.min(FUENTE_MAX, Math.max(FUENTE_MIN, fuentePct + dir * FUENTE_PASO));
        localStorage.setItem('gapi_grilla_fuente', fuentePct);
        aplicarFuente();
    };

    aplicarFuente(); // restaurar al cargar

    // ── Expandir / contraer planilla ─────────────────────────────────────
    window.toggleExpandir = function() {
        var exp = document.body.classList.toggle('planilla-expandida');
        var btn = document.getElementById('btn-expandir');
        if (btn) {
            btn.classList.toggle('activo', exp);
            btn.querySelector('svg + *') || (btn.lastChild.textContent = exp ? ' Reducir' : ' Expandir');
            // Reescribir el texto del botón
            var spans = btn.childNodes;
            spans.forEach(function(n) { if (n.nodeType === 3) n.textContent = exp ? ' Reducir' : ' Expandir'; });
        }
        // Si expandido, ocultar sidebar temporalmente (independiente del estado persistido)
        if (exp && !localStorage.getItem('gapi_sidebar_mini_prev')) {
            var ya = document.body.classList.contains('sidebar-mini');
            localStorage.setItem('gapi_sidebar_mini_prev', ya ? '1' : '0');
        }
        if (!exp) { localStorage.removeItem('gapi_sidebar_mini_prev'); }
        localStorage.setItem('gapi_planilla_exp', exp ? '1' : '0');
    };

    // ── Sortear por columna ───────────────────────────────────────────────
    let _sortCol = -1, _sortAsc = true;

    window.sortarGrilla = function(colIdx, th) {
        if (_sortCol === colIdx) { _sortAsc = !_sortAsc; }
        else { _sortCol = colIdx; _sortAsc = true; }

        // Actualizar indicadores visuales
        document.querySelectorAll('.th-sort .sort-icon').forEach(ic => ic.textContent = '↕');
        const icon = th.querySelector('.sort-icon');
        if (icon) icon.textContent = _sortAsc ? '↑' : '↓';

        const tbody = document.querySelector('#grilla tbody');
        const filas = [...tbody.querySelectorAll('tr')];

        filas.sort((a, b) => {
            let va, vb;
            if (colIdx === 0) {
                // Columna alumno: texto
                va = a.querySelector('.col-nombre')?.textContent.trim().toLowerCase() || '';
                vb = b.querySelector('.col-nombre')?.textContent.trim().toLowerCase() || '';
                return _sortAsc ? va.localeCompare(vb, 'es') : vb.localeCompare(va, 'es');
            }
            // Columnas numéricas: task inputs o td de totales/nota
            const tdsA = a.querySelectorAll('td');
            const tdsB = b.querySelectorAll('td');
            const tdA  = tdsA[colIdx];
            const tdB  = tdsB[colIdx];
            if (!tdA || !tdB) return 0;
            // Si tiene un input, leer su valor; si no, leer textContent
            const inpA = tdA.querySelector('input[type=number]');
            const inpB = tdB.querySelector('input[type=number]');
            va = parseFloat((inpA ? inpA.value : tdA.textContent) || '0') || 0;
            vb = parseFloat((inpB ? inpB.value : tdB.textContent) || '0') || 0;
            return _sortAsc ? (va - vb) : (vb - va);
        });

        filas.forEach(tr => tbody.appendChild(tr));
        actualizarContador();
    };

    // ── Sticky thead via JS (funciona aunque el padre tenga overflow-x:auto) ──
    (function() {
        var wrapper = document.getElementById('grilla-wrapper');
        var tbl = wrapper && wrapper.querySelector('.tabla-grilla');
        var thead = tbl && tbl.querySelector('thead');
        if (!thead) return;
        function syncThead() {
            var top = tbl.getBoundingClientRect().top;
            thead.style.transform = top < 0 ? 'translateY(' + (-top) + 'px)' : '';
        }
        window.addEventListener('scroll', syncThead, { passive: true });
        syncThead();
    })();

    // ── Editar tarea (modal) ────────────────────────────────────────
    window.abrirEditarTarea = function(id, nombre, max, cat, nombreCorto) {
        document.getElementById('et-id').value           = id;
        document.getElementById('et-del-id').value       = id;
        document.getElementById('et-nombre').value       = nombre;
        document.getElementById('et-nombre-corto').value = nombreCorto || '';
        document.getElementById('et-max').value          = max;
        document.getElementById('et-cat').value          = cat;
        document.getElementById('modal-editar-tarea').style.display = 'flex';
        document.getElementById('et-nombre').focus();
    };

    window.confirmarEliminarTarea = function() {
        if (confirm('¿Eliminar esta tarea y todas sus calificaciones? Esta acción no se puede deshacer.')) {
            document.getElementById('form-eliminar-tarea').submit();
        }
    };

    // ── Popup de vista individual del alumno (una tarea por fila, sin exponer al resto) ──
    function popupAlumnoFila(nombre, cat, val, max, excluida) {
        var tr = document.createElement('tr');

        var tdNombre = document.createElement('td');
        tdNombre.textContent = nombre;
        tdNombre.style.cssText = 'padding:.4rem .5rem;border-bottom:1px solid #f1f5f9' + (excluida ? ';opacity:.45' : '');

        var tdCat = document.createElement('td');
        tdCat.style.cssText = 'padding:.4rem .5rem;border-bottom:1px solid #f1f5f9;text-align:center' + (excluida ? ';opacity:.45' : '');
        if (cat) {
            var badge = document.createElement('span');
            badge.className = 'badge-cat badge-' + cat.toLowerCase();
            badge.textContent = cat;
            tdCat.appendChild(badge);
        } else {
            tdCat.textContent = '–';
        }

        var tdVal = document.createElement('td');
        tdVal.style.cssText = 'padding:.4rem .5rem;border-bottom:1px solid #f1f5f9;text-align:right;font-variant-numeric:tabular-nums;font-weight:600' + (excluida ? ';opacity:.45' : '');
        tdVal.textContent = val + ' / ' + max;

        tr.appendChild(tdNombre);
        tr.appendChild(tdCat);
        tr.appendChild(tdVal);
        return tr;
    }

    var _popupAlumnoId = null;

    // Alumnos visibles en el orden actual de la tabla (respeta orden y filtro aplicados)
    function popupAlumnoListaVisible() {
        return [...document.querySelectorAll('#grilla tbody tr')].filter(function(tr) {
            return tr.style.display !== 'none';
        });
    }

    window.abrirPopupAlumno = function(alumnoId, nombreAlumno) {
        var tr = document.getElementById('alumno-' + alumnoId);
        if (!tr) return;
        _popupAlumnoId = alumnoId;

        document.getElementById('popup-alumno-nombre').textContent = nombreAlumno;

        // Recalcular CP/CI/CD/Total en base a las tareas tal como se ven abajo
        // (no confiar en los campos guardados: pueden haber quedado desactualizados
        // si una tarea se dejó sin calificar después de la última recalculación)
        var tbody = document.getElementById('popup-alumno-tbody');
        tbody.innerHTML = '';
        var cp = 0, ci = 0, cd = 0;
        tr.querySelectorAll('.inp-pts').forEach(function(inp) {
            var th = document.querySelector('#grilla thead th[data-tarea-id="' + inp.dataset.tareaId + '"][data-nombre]');
            var nombreTarea = th ? th.dataset.nombre : '';
            var val = inp.value !== '' ? inp.value : '–';
            var excluida = inp.dataset.cuenta === '0';
            tbody.appendChild(popupAlumnoFila(nombreTarea, inp.dataset.cat || '', val, inp.dataset.max || '0', excluida));

            if (!excluida) {
                var pts = Math.round(parseFloat(inp.value) || 0);
                if (inp.dataset.cat === 'CP')      cp += pts;
                else if (inp.dataset.cat === 'CI') ci += pts;
                else if (inp.dataset.cat === 'CD') cd += pts;
            }
        });
        var total = cp + ci + cd;
        var nota  = calcNota(total, maxTotal);

        // Mostrar "obtenido / máximo" para que se note cuando hay puntos perdidos
        document.getElementById('popup-alumno-cp').textContent    = cp    + ' / ' + maxCP;
        document.getElementById('popup-alumno-ci').textContent    = ci    + ' / ' + maxCI;
        document.getElementById('popup-alumno-cd').textContent    = cd    + ' / ' + maxCD;
        document.getElementById('popup-alumno-total').textContent = total + ' / ' + maxTotal;
        document.getElementById('popup-alumno-nota').textContent  = nota;

        var visibles = popupAlumnoListaVisible();
        var soloUno  = visibles.length <= 1;
        document.getElementById('popup-alumno-prev').disabled = soloUno;
        document.getElementById('popup-alumno-next').disabled = soloUno;

        document.getElementById('popup-alumno-caja').scrollTop = 0;
        document.getElementById('popup-alumno').style.display = 'flex';
    };

    window.popupAlumnoIr = function(dir) {
        if (_popupAlumnoId === null) return;
        var visibles = popupAlumnoListaVisible();
        if (visibles.length < 2) return;
        var idx = visibles.findIndex(function(tr) { return tr.dataset.alumno === String(_popupAlumnoId); });
        if (idx === -1) idx = 0;
        var siguiente = visibles[(idx + dir + visibles.length) % visibles.length];
        var nombreTexto = siguiente.querySelector('.nombre-text').textContent.trim();
        abrirPopupAlumno(siguiente.dataset.alumno, nombreTexto);
    };

    window.cerrarPopupAlumno = function() {
        document.getElementById('popup-alumno').style.display = 'none';
        _popupAlumnoId = null;
    };
    document.addEventListener('keydown', function(e) {
        if (document.getElementById('popup-alumno').style.display === 'none') return;
        if (e.key === 'Escape')     cerrarPopupAlumno();
        else if (e.key === 'ArrowLeft')  popupAlumnoIr(-1);
        else if (e.key === 'ArrowRight') popupAlumnoIr(1);
    });

})();

// ── Registro: copiar tabla (Nombre + TP) con formato, lista para pegar en un correo ──
function registroEscapeHtml(s) {
    var d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

// Arma el bloque de una sola etapa: título (curso · etapa) + tabla Nombre/TP + fila Total
function construirBloqueRegistro(tituloBloque, filas, maxTxt) {
    var borde  = '1px solid #cbd5e1';
    var fF     = "font-family:Arial,Helvetica,sans-serif;";
    var nowrap = 'white-space:nowrap;';
    var blanco = 'color:#ffffff !important;';

    var html = '<div style="' + fF + 'display:inline-block">';

    // Encabezado: nombre del curso/etapa a la izquierda, total a la derecha
    html += '<table style="width:100%;border-collapse:collapse;margin-bottom:8px"><tr>';
    html += '<td style="' + fF + nowrap + 'font-size:15px;font-weight:bold;color:#1e293b;padding:0 12px 0 0">' + registroEscapeHtml(tituloBloque) + '</td>';
    html += '<td style="' + fF + nowrap + 'font-size:13px;font-weight:bold;color:#1e293b;text-align:right;padding:0">Total: ' + registroEscapeHtml(maxTxt) + '</td>';
    html += '</tr></table>';

    // Tabla Nombre / TP — el ancho de cada columna se ajusta solo al contenido
    // (celdas de encabezado como <td>, no <th>, y el color en un <span> interno:
    // Word suele reimponer su propio estilo de tabla sobre el <td>, pero respeta
    // el color puesto directo en el texto)
    html += '<table style="width:100%;border-collapse:collapse;' + fF + 'font-size:13px">';
    html += '<tbody><tr>';
    html += '<td style="text-align:left;padding:6px 14px;background:#2563eb;font-weight:bold;border:' + borde + ';' + nowrap + '"><span style="' + blanco + '">Nombre</span></td>';
    html += '<td style="text-align:center;padding:6px 14px;background:#2563eb;font-weight:bold;border:' + borde + ';' + nowrap + '"><span style="' + blanco + '">TP</span></td>';
    html += '</tr>';

    filas.forEach(function (fila, i) {
        var fondo = (i % 2 === 0) ? '#ffffff' : '#f8fafc';
        html += '<tr>';
        html += '<td style="padding:5px 14px;border:' + borde + ';background:' + fondo + ';' + nowrap + '">' + registroEscapeHtml(fila[0]) + '</td>';
        html += '<td style="padding:5px 14px;border:' + borde + ';background:' + fondo + ';text-align:center;font-weight:600;' + nowrap + '">' + registroEscapeHtml(fila[1]) + '</td>';
        html += '</tr>';
    });

    html += '<tr>';
    html += '<td style="padding:6px 14px;border:' + borde + ';background:#eff6ff;font-weight:bold;' + nowrap + '">Total</td>';
    html += '<td style="padding:6px 14px;border:' + borde + ';background:#eff6ff;font-weight:bold;text-align:center;' + nowrap + '">' + registroEscapeHtml(maxTxt) + '</td>';
    html += '</tr>';

    html += '</tbody></table></div>';
    return html;
}

// Lee la etapa actualmente abierta directo del DOM (incluye ediciones aún no guardadas)
function registroDatosEtapaActualDom() {
    var maxEl  = document.getElementById('max-total');
    var maxTxt = maxEl ? maxEl.textContent.trim() : '';
    var maxNum = parseInt(maxTxt) || 0;
    var filas  = [];
    document.querySelectorAll('#grilla tbody tr').forEach(function (tr) {
        var nombreEl = tr.querySelector('.nombre-text');
        var totalEl  = tr.querySelector('.col-total');
        if (!nombreEl || !totalEl) return;
        // El total no puede superar el máximo: si hay bonus, se copia el máximo
        var totalNum = parseInt(totalEl.textContent.trim());
        var totalTxt = isNaN(totalNum) ? totalEl.textContent.trim()
                     : String(maxNum > 0 ? Math.min(totalNum, maxNum) : totalNum);
        filas.push([nombreEl.textContent.trim(), totalTxt]);
    });
    return { nombre: REGISTRO_ETAPA_ACTUAL, max: maxTxt, filas: filas };
}

// Selecciona un contenedor oculto y lo copia (rich HTML) al portapapeles
function registroCopiarHtml(html, idLabel, textoLabel) {
    var contenedor = document.createElement('div');
    contenedor.innerHTML = html;
    contenedor.style.position = 'fixed';
    contenedor.style.left = '-9999px';
    contenedor.style.top  = '0';
    document.body.appendChild(contenedor);

    var seleccion   = document.getSelection();
    var rangoPrevio = seleccion.rangeCount > 0 ? seleccion.getRangeAt(0) : null;

    var rango = document.createRange();
    rango.selectNodeContents(contenedor);
    seleccion.removeAllRanges();
    seleccion.addRange(rango);

    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }

    seleccion.removeAllRanges();
    if (rangoPrevio) seleccion.addRange(rangoPrevio);
    document.body.removeChild(contenedor);

    var lbl = document.getElementById(idLabel);
    if (ok) {
        if (lbl) {
            lbl.textContent = '¡Copiado!';
            setTimeout(function () { lbl.textContent = textoLabel; }, 1500);
        }
    } else {
        alert('No se pudo copiar automáticamente. Probá de nuevo o copiá manualmente.');
    }
}

function copiarRegistro() {
    var actual = registroDatosEtapaActualDom();
    var html = construirBloqueRegistro(REGISTRO_CURSO_TITULO + ' · ' + actual.nombre, actual.filas, actual.max);
    registroCopiarHtml(html, 'btn-registro-label', 'Registro');
}

// ── Modal eliminar tareas ─────────────────────────────────────────────────
function abrirModalEliminar() {
    var m = document.getElementById('modal-eliminar');
    m.style.display = 'flex';
    document.getElementById('chk-elim-todos').checked = true;
    document.querySelectorAll('.chk-elim-item').forEach(function(c) { c.checked = true; });
    actualizarBtnEliminar();
}
function cerrarModalEliminar() {
    document.getElementById('modal-eliminar').style.display = 'none';
}
function toggleElimTodos(chk) {
    document.querySelectorAll('.chk-elim-item').forEach(function(c) { c.checked = chk.checked; });
    actualizarBtnEliminar();
}
function actualizarBtnEliminar() {
    var n = document.querySelectorAll('.chk-elim-item:checked').length;
    var btn = document.getElementById('btn-confirmar-elim');
    btn.textContent = n > 0 ? 'Eliminar ' + n + ' tarea' + (n > 1 ? 's' : '') : 'Eliminar seleccionadas';
    btn.disabled = n === 0;
}
document.querySelectorAll('.chk-elim-item').forEach(function(c) {
    c.addEventListener('change', function() {
        var total = document.querySelectorAll('.chk-elim-item').length;
        var marcados = document.querySelectorAll('.chk-elim-item:checked').length;
        document.getElementById('chk-elim-todos').checked = (marcados === total);
        actualizarBtnEliminar();
    });
});
// Cerrar al hacer clic fuera del panel
document.getElementById('modal-eliminar').addEventListener('click', function(e) {
    if (e.target === this) cerrarModalEliminar();
});
actualizarBtnEliminar();

// ── Popup de observaciones ───────────────────────────────────────────────────
var _obsInputActivo = null;
window.abrirObsPopup = function(inp, nombreAlumno) {
    _obsInputActivo = inp;
    document.getElementById('obs-popup-label').textContent = nombreAlumno;
    document.getElementById('obs-popup-ta').value = inp.value;
    document.getElementById('obs-popup').style.display = 'flex';
    setTimeout(function () { document.getElementById('obs-popup-ta').focus(); }, 50);
};
window.cerrarObsPopup = function(guardar) {
    if (guardar && _obsInputActivo) {
        _obsInputActivo.value = document.getElementById('obs-popup-ta').value;
        programarGuardado();
    }
    document.getElementById('obs-popup').style.display = 'none';
    _obsInputActivo = null;
};
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && document.getElementById('obs-popup').style.display !== 'none') {
        cerrarObsPopup(false);
    }
});

</script>
<?php endif; ?>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
