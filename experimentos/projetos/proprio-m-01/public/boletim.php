<?php

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';
require __DIR__ . '/../includes/report_card.php';

if ($boletim === null) {
    http_response_code(404);
    page_header('Boletim');
    alert('warning', 'Aluno não encontrado.');
    page_footer();
    exit;
}

$periodo = $_GET['periodo'] ?? 'Ano letivo ' . $year;
$modelo = $_GET['modelo'] ?? 'padrao';

page_header('Boletim escolar', 'alunos.php');
?>
<div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
    <div class="btn-group btn-group-sm">
        <a class="btn btn-outline-secondary" href="?aluno=<?= (int) $alunoId ?>&amp;ano=<?= (int) $year ?>&amp;modelo=padrao">Completo</a>
        <a class="btn btn-outline-secondary" href="?aluno=<?= (int) $alunoId ?>&amp;ano=<?= (int) $year ?>&amp;modelo=compacto">Resumido</a>
    </div>
    <form class="d-flex gap-2" method="get" action="boletim_pdf.php">
        <input type="hidden" name="aluno" value="<?= (int) $alunoId ?>">
        <input type="hidden" name="ano" value="<?= (int) $year ?>">
        <input class="form-control form-control-sm" name="titulo" placeholder="Título do documento">
        <button class="btn btn-sm btn-primary">Gerar PDF</button>
    </form>
</div>
<?php
require __DIR__ . '/../includes/report_frame.php';
page_footer();
