<?php

declare(strict_types=1);

use Loja\Database\QueryRunner;
use Loja\Support\Validator;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var QueryRunner $runner */
$runner = app(QueryRunner::class);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new Validator($_POST);
    $validator->required('email', 'e-mail')->email('email', 'e-mail');

    if ($validator->passes()) {
        $email = strtolower(trim((string) $_POST['email']));
        $exists = (int) $runner->scalar('SELECT COUNT(*) FROM subscribers WHERE email = :e', ['e' => $email]);

        if ($exists === 0) {
            $runner->execute(
                'INSERT INTO subscribers (email, confirmed, created_at) VALUES (:e, 0, NOW())',
                ['e' => $email]
            );
        }

        flash('success', 'Inscrição recebida! Confira seu e-mail para confirmar.');
    } else {
        flash('danger', (string) $validator->firstError('email'));
    }

    header('Location: /public/index.php');
    exit;
}

$pageTitle = 'Newsletter';
require BASE_PATH . '/includes/header.php';
?>
<section class="newsletter-page">
    <h1>Receba nossas ofertas</h1>
    <form method="post" action="/public/newsletter.php">
        <label>E-mail <input type="email" name="email" required></label>
        <button type="submit">Assinar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
