<?php

declare(strict_types=1);

$itensMenu = [
    ['url' => '/index.php', 'label' => 'Início', 'perm' => null],
    ['url' => '/pacientes/index.php', 'label' => 'Pacientes', 'perm' => 'pacientes.ver'],
    ['url' => '/agenda/index.php', 'label' => 'Agenda do dia', 'perm' => 'agenda.ver'],
    ['url' => '/agenda/semana.php', 'label' => 'Agenda da semana', 'perm' => 'agenda.ver'],
    ['url' => '/exames/index.php', 'label' => 'Exames', 'perm' => 'exames.ver'],
    ['url' => '/convenios/index.php', 'label' => 'Convênios', 'perm' => 'convenios.ver'],
    ['url' => '/faturamento/index.php', 'label' => 'Faturamento', 'perm' => 'faturamento.ver'],
    ['url' => '/relatorios/index.php', 'label' => 'Relatórios', 'perm' => 'relatorios.ver'],
    ['url' => '/admin/index.php', 'label' => 'Administração', 'perm' => 'admin'],
    ['url' => '/ajuda.php', 'label' => 'Ajuda', 'perm' => null],
];

$caminhoAtual = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
?>
<ul class="nav flex-column">
    <?php foreach ($itensMenu as $item): ?>
        <?php if ($item['perm'] !== null && !user_can($item['perm'])) {
            continue;
        } ?>
        <li class="nav-item">
            <a class="nav-link<?= $caminhoAtual === $item['url'] ? ' active fw-bold' : '' ?>" href="<?= e($item['url']) ?>">
                <?= e($item['label']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
