<footer class="boletim-rodape small text-muted mt-3 pt-2 border-top">
    <div class="d-flex justify-content-between">
        <span>Gerado em <?= e($geradoEm) ?></span>
        <?php if (!empty($boletim['codigo_verificacao'])): ?>
            <span>Código de verificação: <code><?= e($boletim['codigo_verificacao']) ?></code></span>
        <?php endif; ?>
    </div>
    <p class="mb-0 mt-2">
        Situação final sujeita à homologação do conselho de classe. Média mínima para aprovação:
        <?= e(format_grade((float) ($config['media_aprovacao'] ?? 6))) ?>; frequência mínima:
        <?= (int) ($config['frequencia_minima'] ?? 75) ?>%.
    </p>
</footer>
