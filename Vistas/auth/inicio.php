<?php
$titulo = 'Panel';
$css = <<<'CSS'
.dash-bienvenida {
        display:flex; justify-content:space-between; align-items:flex-start;
        margin-bottom:1.8rem; gap:1rem;
    }
    .dash-bienvenida h2 { margin:0 0 .2rem; }
    .dash-bienvenida p  { margin:0; }
    .flash-mini {
        font-size:.78rem; padding:.55rem .9rem; border-radius:8px;
        max-width:260px; line-height:1.4; flex-shrink:0; align-self:center;
    }
    .flash-mini.flash-ok    { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
    .flash-mini.flash-error { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
    .flash-mini.flash-info  { background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; }

    .panel-section { margin-bottom:2rem; }
    .panel-header  { display:flex; align-items:center; gap:.75rem; margin-bottom:1.1rem; }
    .panel-header h3 { margin:0; font-size:1rem; font-weight:700; color:var(--texto); }

    /* Toggle de etapa: parece un badge pero es un botón */
    .btn-etapa-toggle {
        font-size:.75rem; font-weight:600; padding:.28rem .75rem;
        border-radius:20px; border:1px solid var(--primario);
        background:var(--primario); color:#fff;
        cursor:pointer; display:inline-flex; align-items:center; gap:.4rem;
        transition:opacity .12s;
    }
    .btn-etapa-toggle:hover { opacity:.85; }
    .btn-etapa-toggle svg { flex-shrink:0; }

    .panel-filtro { display:flex; align-items:center; gap:.6rem; margin-bottom:.9rem; }
    .panel-filtro label { font-size:.8rem; color:var(--texto-3); white-space:nowrap; }
    .panel-filtro select {
        font-size:.8rem; padding:.3rem .55rem; border-radius:7px;
        border:1px solid var(--borde); background:#fff; color:var(--texto);
        max-width:280px;
    }
    .avisos-grid {
        display:grid; grid-template-columns:repeat(5,1fr); gap:.55rem;
    }
    .aviso-card {
        display:flex; align-items:center; gap:.65rem;
        background:#fff; border:1px solid var(--borde); border-radius:10px;
        padding:.7rem .8rem;
        text-decoration:none; color:inherit;
        transition:box-shadow .15s, border-color .15s;
    }
    .aviso-card:hover { box-shadow:0 4px 12px rgba(0,0,0,.08); border-color:#cbd5e1; }
    .aviso-icono {
        width:36px; height:36px; border-radius:9px; flex-shrink:0;
        display:flex; align-items:center; justify-content:center;
    }
    .aviso-icono-1 { background:#fee2e2; color:#dc2626; }
    .aviso-icono-2 { background:#ffedd5; color:#ea580c; }
    .aviso-icono-3 { background:#fef3c7; color:#d97706; }
    .aviso-icono-4 { background:#ecfccb; color:#65a30d; }
    .aviso-icono-5 { background:#dcfce7; color:#16a34a; }
    .aviso-icono-0 { background:#f1f5f9; color:#94a3b8; }
    .aviso-numero { font-size:1.45rem; font-weight:800; line-height:1; }
    .aviso-desc   { font-size:.72rem; color:var(--texto-3); margin-top:.15rem; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<div class="dash-bienvenida">
        <div style="width:100%;">
            <h2>Bienvenida, <?= htmlspecialchars($_SESSION['nombre']) ?> 👋</h2>
            <div style="display:flex;align-items:center;gap:.75rem;margin-top:.15rem;justify-content:space-between;">
                <p style="margin:0;">Rol: <strong><?= htmlspecialchars($_SESSION['rol_nombre']) ?></strong></p>
                <?php if (!empty($avisos)): ?>
                <form method="post" action="/inicio/toggle-etapa" style="margin:0;">
                    <button type="submit" class="btn-etapa-toggle">
                        <?= htmlspecialchars($avisos['nota1']['etapa_label']) ?>
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24">
                            <path d="M7 16V4m0 0L3 8m4-4l4 4M17 8v12m0 0l4-4m-4 4l-4-4" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($flash): ?>
        <div class="flash-mini flash-<?= htmlspecialchars($flash['tipo']) ?>">
            <?= htmlspecialchars($flash['mensaje']) ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($avisos)): ?>
    <?php $n = $avisos['nota1']; ?>
    <div class="panel-section">
        <?php
        $mcFiltro   = (int)($_GET['mc_id'] ?? 0);
        $mcIdParam  = $mcFiltro > 0 ? "&mc_id=$mcFiltro" : '';
        $coloresHex = [1=>'#dc2626', 2=>'#ea580c', 3=>'#d97706', 4=>'#65a30d', 5=>'#16a34a'];
        ?>

        <?php if (!empty($cursosPanel)): ?>
        <form method="get" action="/inicio" class="panel-filtro">
            <label for="sel-curso">Curso:</label>
            <select id="sel-curso" name="mc_id" onchange="this.form.submit()">
                <option value="">Todos</option>
                <?php foreach ($cursosPanel as $cp): ?>
                <?php $etiq = seccionCorta($cp['grado_nombre'] ?? '', $cp['seccion'] ?? '', $cp['especialidad_nombre'] ?? null) . ' — ' . $cp['materia']; ?>
                <option value="<?= $cp['id'] ?>" <?= $mcFiltro === (int)$cp['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($etiq) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>

        <?php
        $iconosSvg  = [
            1 => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><line x1="12" y1="9" x2="12" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="17" x2="12.01" y2="17" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>',
            2 => '<circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="16" x2="12.01" y2="16" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>',
            3 => '<circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2"/><line x1="8" y1="12" x2="16" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
            4 => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><polyline points="22 4 12 14.01 9 11.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
            5 => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="currentColor" fill-opacity=".15"/>',
        ];
        ?>
        <div class="avisos-grid">
            <?php foreach (range(1,5) as $notaNum): ?>
            <?php $av = $avisos["nota$notaNum"] ?? null; if (!$av) continue; ?>
            <?php $icono = $av['cantidad'] > 0 ? $notaNum : 0; ?>
            <a href="/panel/nota?n=<?= $notaNum ?><?= $mcIdParam ?>" class="aviso-card">
                <div class="aviso-icono aviso-icono-<?= $icono ?>">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24"><?= $iconosSvg[$notaNum] ?></svg>
                </div>
                <div>
                    <div class="aviso-numero" style="color:<?= $av['cantidad'] > 0 ? $coloresHex[$notaNum] : 'var(--texto-3)' ?>"><?= $av['cantidad'] ?></div>
                    <div class="aviso-desc">Nota <?= $notaNum ?></div>
                </div>
            </a>
            <?php endforeach; ?>
        </div><!-- avisos-grid -->
    </div><!-- panel-section -->
    <?php endif; ?>

    <?php if (isset($variaciones)): ?>
    <?php
    $vp            = $variaciones;
    $vmcIdParam    = $vp['vm_id'] > 0 ? "&vm_id={$vp['vm_id']}" : '';
    $regDesdeParam = $vp['reg_desde'] > 0 ? "&v_reg_desde={$vp['reg_desde']}" : '';
    $labelDesde    = $vp['reg_desde'] > 0 ? "Registro {$vp['reg_desde']}" : '—';
    ?>
    <div class="panel-section" style="margin-top:1.8rem;">
        <div style="display:flex; align-items:center; gap:.6rem; margin-bottom:.85rem; flex-wrap:wrap;">
            <h3 style="margin:0; font-size:1rem; font-weight:700;">Variaciones de notas</h3>
            <?php if ($vp['reg_desde'] > 0): ?>
            <span style="font-size:.72rem; color:var(--texto-3);">(<?= $labelDesde ?> → Hoy)</span>
            <?php endif; ?>
        </div>

        <?php if (!empty($vp['periodos'])): ?>
        <form method="get" action="/inicio" class="panel-filtro" style="margin-bottom:.85rem; flex-wrap:wrap; gap:.5rem;">
            <?php if ($mcFiltro > 0): ?><input type="hidden" name="mc_id" value="<?= $mcFiltro ?>"><?php endif; ?>
            <label style="font-size:.8rem; color:var(--texto-3);">Curso:</label>
            <select name="vm_id" onchange="this.form.submit()" style="font-size:.8rem; padding:.3rem .55rem; border-radius:7px; border:1px solid var(--borde); background:#fff; max-width:220px;">
                <option value="">Todos</option>
                <?php foreach ($cursosPanel as $cp): ?>
                <?php $etiq = seccionCorta($cp['grado_nombre'] ?? '', $cp['seccion'] ?? '', $cp['especialidad_nombre'] ?? null) . ' — ' . $cp['materia']; ?>
                <option value="<?= $cp['id'] ?>" <?= $vp['vm_id'] === (int)$cp['id'] ? 'selected' : '' ?>><?= htmlspecialchars($etiq) ?></option>
                <?php endforeach; ?>
            </select>
            <label style="font-size:.8rem; color:var(--texto-3);">Desde:</label>
            <select name="v_reg_desde" onchange="this.form.submit()" style="font-size:.8rem; padding:.3rem .55rem; border-radius:7px; border:1px solid var(--borde); background:#fff;">
                <?php foreach ($vp['periodos'] as $p): ?>
                <option value="<?= (int)$p['numero'] ?>" <?= $vp['reg_desde'] === (int)$p['numero'] ? 'selected' : '' ?>>
                    Registro <?= (int)$p['numero'] ?>
                </option>
                <?php endforeach; ?>
            </select>
            <span style="font-size:.8rem; color:var(--texto-3);">→ Hoy</span>
            <?php if ($vp['vm_id'] > 0): ?>
            <a href="/inicio<?= $mcFiltro > 0 ? "?mc_id=$mcFiltro" : '' ?>" style="font-size:.75rem; color:var(--texto-3); text-decoration:none;">✕ Limpiar</a>
            <?php endif; ?>
        </form>
        <?php elseif (empty($vp['periodos'])): ?>
        <p style="font-size:.82rem; color:var(--texto-3); font-style:italic; margin:0 0 .85rem;">
            Aún no hay registros cerrados con datos guardados.
        </p>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:.55rem; max-width:340px;">
            <a href="/panel/variacion?tipo=bajo<?= $vmcIdParam ?><?= $regDesdeParam ?>" class="aviso-card">
                <div class="aviso-icono aviso-icono-<?= $vp['bajo'] > 0 ? '1' : '0' ?>">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><polyline points="19 12 12 19 5 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div>
                    <div class="aviso-numero" style="color:<?= $vp['bajo'] > 0 ? '#dc2626' : 'var(--texto-3)' ?>"><?= $vp['bajo'] ?></div>
                    <div class="aviso-desc">Bajaron</div>
                </div>
            </a>
            <a href="/panel/variacion?tipo=subio<?= $vmcIdParam ?><?= $regDesdeParam ?>" class="aviso-card">
                <div class="aviso-icono aviso-icono-<?= $vp['subio'] > 0 ? '5' : '0' ?>">
                    <svg width="20" height="20" fill="none" viewBox="0 0 24 24"><line x1="12" y1="19" x2="12" y2="5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><polyline points="5 12 12 5 19 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div>
                    <div class="aviso-numero" style="color:<?= $vp['subio'] > 0 ? '#16a34a' : 'var(--texto-3)' ?>"><?= $vp['subio'] ?></div>
                    <div class="aviso-desc">Subieron</div>
                </div>
            </a>
        </div>
    </div>
    <?php endif; ?>

</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
