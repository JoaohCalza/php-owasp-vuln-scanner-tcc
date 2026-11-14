<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;
use Clinica\Infra\Media\Thumbnailer;

require_role('admin', 'medico');

$exameId = (int) ($_GET['exame'] ?? $_POST['exame'] ?? 0);
$mensagem = null;
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $miniaturas = new Thumbnailer((string) config('paths.thumbs'));
    $temporario = (string) ($_FILES['laudo']['tmp_name'] ?? '');
    if (is_uploaded_file($temporario) && $miniaturas->supports((string) mime_content_type($temporario))) {
        $miniaturas->create($temporario, (string) $_FILES['laudo']['name']);
    }

    $resultado = app_exam_controller()->upload(Request::fromArrays($_GET, $_POST, $_FILES));

    if ($resultado['ok']) {
        $mensagem = 'Laudo anexado ao exame.';
    } else {
        $erro = $resultado['erro'];
    }
}

$arquivos = $exameId > 0 ? app_exam_controller()->files($exameId) : [];

$pageTitle = 'Enviar laudo';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Enviar laudo · exame nº <?= $exameId ?></h1>
<?php if ($mensagem !== null): ?><div class="alert alert-success"><?= e($mensagem) ?></div><?php endif; ?>
<?php if ($erro !== null): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="col-md-6 mb-4">
    <input type="hidden" name="exame" value="<?= $exameId ?>">
    <input class="form-control mb-2" type="file" name="laudo" accept=".pdf,.jpg,.jpeg,.png,.dcm" required>
    <button class="btn btn-primary">Enviar</button>
</form>
<?php if ($arquivos !== []): ?>
    <h2 class="h5">Arquivos do exame</h2>
    <ul class="list-group col-md-6">
        <?php foreach ($arquivos as $arquivo): ?>
            <li class="list-group-item d-flex justify-content-between">
                <span><?= e($arquivo['nome']) ?></span>
                <span class="small text-muted"><?= e(date('d/m/Y H:i', $arquivo['alterado'])) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/layout/footer.php';
