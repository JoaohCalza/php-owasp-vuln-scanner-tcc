<?php

declare(strict_types=1);

use Loja\Repository\CategoryRepository;
use Loja\Support\Str;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var CategoryRepository $categories */
$categories = app(CategoryRepository::class);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'create');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name !== '') {
            $categories->insert([
                'name' => $name,
                'slug' => Str::slug($name),
                'parent_id' => null,
                'position' => (int) ($_POST['position'] ?? 0),
            ]);
        }
    } elseif ($action === 'toggle') {
        $categories->toggleActive((int) ($_POST['id'] ?? 0), ((string) ($_POST['active'] ?? '1')) === '1');
    }

    header('Location: /public/admin/categories.php');
    exit;
}

$list = $categories->listActive();

$pageTitle = 'Categorias';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-categories">
    <h1>Categorias</h1>

    <table class="categories-table">
        <thead><tr><th>Nome</th><th>Slug</th><th>Posição</th><th>Produtos</th></tr></thead>
        <tbody>
        <?php foreach ($list as $category): ?>
            <tr>
                <td><?= e($category->name) ?></td>
                <td><?= e($category->slug) ?></td>
                <td><?= (int) $category->position ?></td>
                <td><?= $categories->countProducts($category->id) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Nova categoria</h2>
    <form method="post" class="category-form">
        <input type="hidden" name="action" value="create">
        <input type="text" name="name" placeholder="Nome da categoria">
        <input type="number" name="position" placeholder="Posição" value="0">
        <button type="submit">Criar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
