<?php
$accion = $materia ? '/materias/editar' : '/materias/crear';
$titulo = ($materia ? 'Editar' : 'Nueva') . ' materia';
$css = <<<'CSS'
#campo-bachillerato { transition:opacity .15s; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2><?= $materia ? 'Editar materia' : 'Nueva materia' ?></h2>
        <a href="/materias" class="gapi-btn-secundario">Cancelar</a>
    </div>
    <div class="card" style="max-width:520px">
        <form method="POST" action="<?= $accion ?>">
            <?php if ($materia): ?><input type="hidden" name="id" value="<?= $materia['id'] ?>"><?php endif; ?>

            <div class="campo">
                <label>Nombre de la materia <span style="color:var(--peligro)">*</span></label>
                <input type="text" name="nombre" value="<?= htmlspecialchars($materia['nombre'] ?? '') ?>" required>
            </div>

            <div class="campo">
                <label>Ciclo / Nivel <span style="color:var(--peligro)">*</span></label>
                <select name="ciclo" id="select-ciclo" required onchange="toggleBachillerato(this.value)">
                    <option value="">— Seleccioná —</option>
                    <?php foreach (['EEB 1','EEB 2','EEB 3','Educación Media'] as $c): ?>
                    <option value="<?= $c ?>" <?= ($materia['ciclo'] ?? '') === $c ? 'selected' : '' ?>>
                        <?= $c ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <small style="color:var(--texto-2)">
                    EEB 1 = 1° a 3° Grado &nbsp;·&nbsp;
                    EEB 2 = 4° a 6° Grado &nbsp;·&nbsp;
                    EEB 3 = 7° a 9° Grado &nbsp;·&nbsp;
                    Educación Media = 1° a 3° Curso (bachillerato)
                </small>
            </div>

            <div class="campo" id="campo-bachillerato" style="display:none">
                <label>Bachillerato</label>
                <select name="bachillerato_id" id="select-bachillerato">
                    <option value="">— General (aplica a todos los bachilleratos) —</option>
                    <?php foreach ($bachilleratos as $b): ?>
                    <option value="<?= $b['id'] ?>"
                        <?= ($materia['especialidad_id'] ?? 0) == $b['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <small style="color:var(--texto-2)">
                    Si elegís un bachillerato, esta materia solo se ofrecerá en secciones de ese bachillerato.
                    Dejalo en blanco si es común a todos.
                </small>
            </div>

            <div class="campo">
                <label>Umbral de aprobación (%)</label>
                <input type="number" name="umbral" min="1" max="100" step="0.01"
                       value="<?= $materia['porcentaje_umbral_aprobacion'] ?? 70 ?>">
                <small style="color:var(--texto-2)">60% para EEB 1 y EEB 2 · 70% para EEB 3 y Educación Media</small>
            </div>

            <button type="submit" class="gapi-btn-primario"><?= $materia ? 'Guardar cambios' : 'Crear materia' ?></button>
        </form>
    </div>
</main>
</div>
<script>
function toggleBachillerato(ciclo) {
    var campo = document.getElementById('campo-bachillerato');
    campo.style.display = (ciclo === 'Educación Media') ? 'block' : 'none';
}
// Al cargar la página
toggleBachillerato(document.getElementById('select-ciclo').value);
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
