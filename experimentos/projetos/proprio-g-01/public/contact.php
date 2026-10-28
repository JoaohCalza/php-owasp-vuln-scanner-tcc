<?php

declare(strict_types=1);

use Loja\Service\Mailer;
use Loja\Support\Validator;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var Mailer $mailer */
$mailer = app(Mailer::class);

$errors = [];
$sent = false;

$subjects = [
    'pedido' => 'Dúvida sobre pedido',
    'troca' => 'Troca ou devolução',
    'produto' => 'Informação de produto',
    'outro' => 'Outro assunto',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new Validator($_POST);
    $validator->required('name', 'nome')
        ->required('email', 'e-mail')
        ->email('email', 'e-mail')
        ->required('message', 'mensagem')
        ->minLength('message', 10, 'mensagem');

    $subjectKey = (string) ($_POST['subject'] ?? 'outro');
    $subject = $subjects[$subjectKey] ?? $subjects['outro'];

    if ($validator->passes()) {
        $mailer->contactMessage(
            'atendimento@exemplo.com',
            $subject,
            (string) $_POST['name'],
            (string) $_POST['email'],
            (string) $_POST['message']
        );
        $sent = true;
    } else {
        $errors = $validator->errors();
    }
}

$pageTitle = 'Fale conosco';
require BASE_PATH . '/includes/header.php';
?>
<section class="contact-page">
    <h1>Fale conosco</h1>

    <?php if ($sent): ?>
        <div class="alert alert-success">Mensagem enviada. Responderemos em até 2 dias úteis.</div>
    <?php endif; ?>

    <?php foreach ($errors as $fieldErrors): ?>
        <div class="alert alert-danger"><?= e($fieldErrors[0]) ?></div>
    <?php endforeach; ?>

    <form method="post" action="/public/contact.php" class="contact-form">
        <label>Nome <input type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>"></label>
        <label>E-mail <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Assunto
            <select name="subject">
            <?php foreach ($subjects as $key => $label): ?>
                <option value="<?= e($key) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
            </select>
        </label>
        <label>Mensagem <textarea name="message" rows="6"><?= e($_POST['message'] ?? '') ?></textarea></label>
        <button type="submit">Enviar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
