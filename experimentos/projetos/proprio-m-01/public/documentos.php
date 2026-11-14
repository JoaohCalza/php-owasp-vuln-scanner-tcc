<?php

use Escola\Repository\DocumentRepository;
use Escola\Repository\StudentRepository;
use Escola\Service\DocumentService;
use Escola\Support\DocumentStorage;
use Escola\Support\Filesystem;

$allowedProfiles = ['secretaria', 'coordenacao'];

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$alunoId = query_int('aluno');
$files = new Filesystem();
$service = new DocumentService(
    new DocumentRepository($database),
    new DocumentStorage($files, $config['caminhos']['documentos'])
);

$acao = $_GET['acao'] ?? '';
$arquivo = $_GET['arquivo'] ?? '';

if ($acao === 'baixar' && $alunoId > 0 && $arquivo !== '') {
    $service->download($alunoId, $arquivo, (int) $currentUser['id']);
    exit;
}

$previa = null;
if ($acao === 'visualizar' && $alunoId > 0 && $arquivo !== '') {
    try {
        $previa = [
            'mime' => $files->mimeType($arquivo),
            'conteudo' => $service->preview($alunoId, $arquivo),
        ];
    } catch (RuntimeException $error) {
        flash_set('warning', $error->getMessage());
    }
}

$aluno = $alunoId > 0 ? (new StudentRepository($database))->find($alunoId) : null;
$documentos = $aluno !== null ? $service->listFor($alunoId) : [];

page_header('Documentos do aluno', 'documentos.php');
?>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-3">
        <input class="form-control" type="number" name="aluno" placeholder="Código do aluno" value="<?= $alunoId ?: '' ?>">
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Abrir</button></div>
</form>

<?php if ($aluno !== null): ?>
    <h2 class="h5"><?= e($aluno['nome']) ?> <small class="text-muted"><?= e($aluno['matricula']) ?></small></h2>
    <table class="table table-sm">
        <thead><tr><th>Tipo</th><th>Arquivo</th><th>Tamanho</th><th>Enviado em</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($documentos as $doc): ?>
            <?php $link = 'documentos.php?aluno=' . $alunoId . '&arquivo=' . rawurlencode($doc['arquivo']); ?>
            <tr>
                <td><?= e($doc['tipo_rotulo']) ?></td>
                <td><?= e($doc['nome_exibicao']) ?></td>
                <td><?= e($files->humanSize((int) $doc['tamanho'])) ?></td>
                <td><?= e(format_date($doc['criado_em'])) ?></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e($link . '&acao=visualizar') ?>">Visualizar</a>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e($link . '&acao=baixar') ?>">Baixar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($previa !== null): ?>
        <div class="border rounded p-2 mb-3">
            <?php if (str_starts_with($previa['mime'], 'image/')): ?>
                <img class="img-fluid" alt="Pré-visualização" src="data:<?= e($previa['mime']) ?>;base64,<?= e($previa['conteudo']) ?>">
            <?php else: ?>
                <embed type="application/pdf" width="100%" height="600" src="data:application/pdf;base64,<?= e($previa['conteudo']) ?>">
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php elseif ($alunoId > 0): ?>
    <p class="text-muted">Aluno não encontrado.</p>
<?php endif; ?>
<?php
page_footer();
