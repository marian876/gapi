<?php if (!empty($flash)): ?>
<div class="alerta alerta-<?= htmlspecialchars($flash['tipo']) ?>">
    <?= htmlspecialchars($flash['mensaje']) ?>
</div>
<?php endif; ?>
