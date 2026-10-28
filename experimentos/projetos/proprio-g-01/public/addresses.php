<?php

declare(strict_types=1);

use Loja\Repository\AddressRepository;
use Loja\Support\Str;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

$customerId = (int) ($_SESSION['customer_id'] ?? 0);

if ($customerId === 0) {
    header('Location: /public/login.php');
    exit;
}

/** @var AddressRepository $addresses */
$addresses = app(AddressRepository::class);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'create');

    if ($action === 'delete') {
        $addresses->delete((int) ($_POST['id'] ?? 0), $customerId);
    } else {
        $addresses->insert([
            'customer_id' => $customerId,
            'label' => (string) ($_POST['label'] ?? 'Endereço'),
            'street' => (string) ($_POST['street'] ?? ''),
            'number' => (string) ($_POST['number'] ?? ''),
            'complement' => (string) ($_POST['complement'] ?? ''),
            'district' => (string) ($_POST['district'] ?? ''),
            'city' => (string) ($_POST['city'] ?? ''),
            'state' => strtoupper((string) ($_POST['state'] ?? '')),
            'zip' => Str::formatZip((string) ($_POST['zip'] ?? '')),
        ]);
    }

    header('Location: /public/addresses.php');
    exit;
}

$list = $addresses->findByCustomer($customerId);

$pageTitle = 'Meus endereços';
require BASE_PATH . '/includes/header.php';
?>
<section class="addresses-page">
    <h1>Meus endereços</h1>

    <ul class="address-list">
    <?php foreach ($list as $address): ?>
        <li>
            <strong><?= e($address->label) ?></strong>
            <span><?= e($address->oneLine()) ?></span>
            <form method="post" class="inline">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $address->id ?>">
                <button type="submit">Remover</button>
            </form>
        </li>
    <?php endforeach; ?>
    </ul>

    <h2>Adicionar endereço</h2>
    <form method="post" class="address-form">
        <input type="text" name="label" placeholder="Apelido (casa, trabalho)">
        <input type="text" name="street" placeholder="Rua">
        <input type="text" name="number" placeholder="Número">
        <input type="text" name="complement" placeholder="Complemento">
        <input type="text" name="district" placeholder="Bairro">
        <input type="text" name="city" placeholder="Cidade">
        <input type="text" name="state" placeholder="UF" maxlength="2">
        <input type="text" name="zip" placeholder="CEP">
        <button type="submit">Salvar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
