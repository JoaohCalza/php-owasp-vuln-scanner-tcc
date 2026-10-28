<?php

declare(strict_types=1);

use Loja\Database\Connection;

/**
 * Popula o banco com dados de demonstração (categorias, produtos e um operador).
 * Uso: php bin/seed.php   (requer as variáveis de ambiente do banco configuradas).
 * Todas as inserções são parametrizadas.
 */

require dirname(__DIR__) . '/includes/bootstrap.php';

$connection = Connection::fromEnv();
$pdo = $connection->pdo();

$categories = [
    ['name' => 'Eletrônicos', 'slug' => 'eletronicos', 'position' => 1],
    ['name' => 'Informática', 'slug' => 'informatica', 'position' => 2],
    ['name' => 'Casa e Cozinha', 'slug' => 'casa-cozinha', 'position' => 3],
    ['name' => 'Livros', 'slug' => 'livros', 'position' => 4],
    ['name' => 'Esporte e Lazer', 'slug' => 'esporte-lazer', 'position' => 5],
];

$products = [
    ['sku' => 'ELE-0001', 'name' => 'Fone de ouvido Bluetooth', 'price' => 199.90, 'cat' => 1, 'stock' => 40, 'weight' => 0.3],
    ['sku' => 'ELE-0002', 'name' => 'Caixa de som portátil', 'price' => 289.00, 'cat' => 1, 'stock' => 25, 'weight' => 0.8],
    ['sku' => 'INF-0001', 'name' => 'Teclado mecânico ABNT2', 'price' => 349.90, 'cat' => 2, 'stock' => 18, 'weight' => 1.1],
    ['sku' => 'INF-0002', 'name' => 'Mouse sem fio ergonômico', 'price' => 129.90, 'cat' => 2, 'stock' => 60, 'weight' => 0.2],
    ['sku' => 'INF-0003', 'name' => 'Monitor 24 polegadas Full HD', 'price' => 899.00, 'cat' => 2, 'stock' => 12, 'weight' => 3.5],
    ['sku' => 'CAS-0001', 'name' => 'Jogo de panelas antiaderente', 'price' => 459.00, 'cat' => 3, 'stock' => 20, 'weight' => 4.0],
    ['sku' => 'CAS-0002', 'name' => 'Cafeteira elétrica 20 xícaras', 'price' => 219.90, 'cat' => 3, 'stock' => 30, 'weight' => 2.2],
    ['sku' => 'LIV-0001', 'name' => 'Clean Code (edição em português)', 'price' => 119.00, 'cat' => 4, 'stock' => 50, 'weight' => 0.6],
    ['sku' => 'LIV-0002', 'name' => 'Padrões de Projeto', 'price' => 139.00, 'cat' => 4, 'stock' => 35, 'weight' => 0.9],
    ['sku' => 'ESP-0001', 'name' => 'Bola de futebol society', 'price' => 89.90, 'cat' => 5, 'stock' => 45, 'weight' => 0.5],
];

echo "Inserindo categorias...\n";
$catStmt = $pdo->prepare(
    'INSERT INTO categories (name, slug, parent_id, position, active) VALUES (:name, :slug, NULL, :position, 1)'
);
foreach ($categories as $category) {
    $catStmt->execute($category);
}

echo "Inserindo produtos...\n";
$prodStmt = $pdo->prepare(
    'INSERT INTO products (sku, name, slug, description, price_cents, category_id, stock, weight_kg, active, featured, created_at)
     VALUES (:sku, :name, :slug, :description, :price_cents, :category_id, :stock, :weight_kg, 1, :featured, NOW())'
);
foreach ($products as $index => $product) {
    $prodStmt->execute([
        'sku' => $product['sku'],
        'name' => $product['name'],
        'slug' => \Loja\Support\Str::slug($product['name']),
        'description' => 'Produto de demonstração: ' . $product['name'] . '.',
        'price_cents' => (int) round($product['price'] * 100),
        'category_id' => $product['cat'],
        'stock' => $product['stock'],
        'weight_kg' => $product['weight'],
        'featured' => $index < 4 ? 1 : 0,
    ]);
}

echo "Criando operador administrativo...\n";
$adminStmt = $pdo->prepare(
    'INSERT INTO admins (name, email, password_hash, created_at) VALUES (:name, :email, :hash, NOW())'
);
$adminStmt->execute([
    'name' => 'Operador',
    'email' => 'admin@exemplo.com',
    'hash' => password_hash('alterar-no-primeiro-acesso', PASSWORD_DEFAULT),
]);

echo "Concluído.\n";
