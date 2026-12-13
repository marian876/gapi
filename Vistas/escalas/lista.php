<?php
$titulo = 'Escalas';
$mainAttr = 'style="max-width:520px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2>Calculadora de escala</h2>
    </div>

    <div class="card">
        <div class="campo">
            <label>Puntos máximos</label>
            <input type="number" id="inp-max" min="1" max="9999" placeholder="Ej: 47"
                   style="width:140px">
        </div>

        <div id="resultado-escala" style="margin-top:.75rem;display:none">
            <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                <thead>
                    <tr style="background:var(--fondo)">
                        <th style="padding:.4rem .6rem;text-align:left;border-radius:var(--radio) 0 0 0">Nota</th>
                        <th style="padding:.4rem .6rem;text-align:left">Desde</th>
                        <th style="padding:.4rem .6rem;text-align:left">Hasta</th>
                        <th style="padding:.4rem .6rem;text-align:left;border-radius:0 var(--radio) 0 0">Nivel</th>
                    </tr>
                </thead>
                <tbody id="tabla-rangos"></tbody>
            </table>

            <button id="btn-copiar" class="gapi-btn-secundario" style="margin-top:.85rem;display:flex;align-items:center;gap:.4rem">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24">
                    <rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <span id="lbl-copiar">Copiar escala</span>
            </button>
        </div>
    </div>
</main>
</div>

<script>
(function () {
    const inp    = document.getElementById('inp-max');
    const res    = document.getElementById('resultado-escala');
    const tbody  = document.getElementById('tabla-rangos');
    const btnCop = document.getElementById('btn-copiar');
    const lblCop = document.getElementById('lbl-copiar');

    const NIVELES = ['Insuficiente','Aceptable','Bueno','Muy Bueno','Excelente'];
    const COLORES = ['var(--peligro)','var(--advertencia)','#8b5cf6','var(--exito)','var(--primario)'];

    let ultimoU = null;

    function calcular(max) {
        if (!max || max <= 0) return null;
        const u2       = Math.floor((max * 7 + 5) / 10);
        const restante = max - u2 + 1;
        const base     = Math.trunc(restante / 4);
        const rem      = restante % 4;
        const fin2 = (u2 - 1) + base + (rem >= 3 ? 1 : 0);
        const fin3 = fin2      + base + (rem >= 1 ? 1 : 0);
        const fin4 = fin3      + base + (rem >= 2 ? 1 : 0);
        return { u2, u3: fin2+1, u4: fin3+1, u5: fin4+1, max };
    }

    function renderizar(u) {
        ultimoU = u;
        const rangos = [
            [1, 0,    u.u2-1, 0],
            [2, u.u2, u.u3-1, 1],
            [3, u.u3, u.u4-1, 2],
            [4, u.u4, u.u5-1, 3],
            [5, u.u5, u.max,  4],
        ];
        tbody.innerHTML = rangos.map(([n, desde, hasta, ci]) =>
            `<tr>
                <td style="padding:.35rem .6rem;font-weight:700;color:${COLORES[ci]}">${n}</td>
                <td style="padding:.35rem .6rem">${desde}</td>
                <td style="padding:.35rem .6rem">${hasta}</td>
                <td style="padding:.35rem .6rem;color:${COLORES[ci]};font-weight:500">${NIVELES[ci]}</td>
            </tr>`
        ).join('');
        res.style.display = 'block';
        lblCop.textContent = 'Copiar escala';
    }

    inp.addEventListener('input', () => {
        const u = calcular(parseInt(inp.value));
        if (u) renderizar(u); else { res.style.display='none'; ultimoU=null; }
    });

    btnCop.addEventListener('click', () => {
        if (!ultimoU) return;
        const u = ultimoU;
        const lineas = [
            `Escala — ${u.max} puntos (70%)`,
            `1 Insuficiente : 0 – ${u.u2-1}`,
            `2 Aceptable     : ${u.u2} – ${u.u3-1}`,
            `3 Bueno         : ${u.u3} – ${u.u4-1}`,
            `4 Muy Bueno     : ${u.u4} – ${u.u5-1}`,
            `5 Excelente     : ${u.u5} – ${u.max}`,
        ];
        navigator.clipboard.writeText(lineas.join('\n')).then(() => {
            lblCop.textContent = '¡Copiado!';
            setTimeout(() => { lblCop.textContent = 'Copiar escala'; }, 2000);
        });
    });
})();
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
