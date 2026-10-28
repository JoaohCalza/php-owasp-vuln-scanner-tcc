<?php

declare(strict_types=1);

use Loja\Database\Connection;
use Loja\Database\QueryRunner;
use Loja\Repository\AddressRepository;
use Loja\Repository\CategoryRepository;
use Loja\Repository\CustomerRepository;
use Loja\Repository\OrderItemRepository;
use Loja\Repository\OrderRepository;
use Loja\Repository\ProductRepository;
use Loja\Repository\ReturnRepository;
use Loja\Repository\ReviewRepository;
use Loja\Service\BackupService;
use Loja\Service\CatalogService;
use Loja\Service\CheckoutService;
use Loja\Service\CouponService;
use Loja\Service\Crypto;
use Loja\Service\FileStorage;
use Loja\Service\Disk;
use Loja\Service\InventoryService;
use Loja\Service\Mailer;
use Loja\Service\NetworkTool;
use Loja\Service\OrderService;
use Loja\Service\Renderer;
use Loja\Service\ReviewService;
use Loja\Service\SearchSuggester;
use Loja\Service\ShippingCalculator;
use Loja\Service\StatsService;
use Loja\Service\Shell;
use Loja\Service\WishlistService;
use Loja\Support\Container;

/**
 * Inicialização comum a todas as páginas: autoloader, variáveis de ambiente, configuração
 * e registro dos serviços no contêiner. Incluído no topo de cada arquivo de public/.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/includes/autoload.php';

loja_load_env(BASE_PATH . '/.env');

$GLOBALS['loja_config'] = require BASE_PATH . '/config/config.php';
$GLOBALS['loja_container'] = loja_build_container();

/**
 * Carrega o arquivo .env para o ambiente do processo.
 */
function loja_load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\"'");

        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
    }
}

function loja_build_container(): Container
{
    $c = new Container();

    $c->set(Connection::class, static fn () => Connection::fromEnv());
    $c->set(QueryRunner::class, static fn (Container $c) => new QueryRunner($c->get(Connection::class)));
    $c->set(ProductRepository::class, static fn (Container $c) => new ProductRepository($c->get(QueryRunner::class)));
    $c->set(CategoryRepository::class, static fn (Container $c) => new CategoryRepository($c->get(Connection::class)));
    $c->set(OrderRepository::class, static fn (Container $c) => new OrderRepository($c->get(Connection::class)));
    $c->set(CustomerRepository::class, static fn (Container $c) => new CustomerRepository($c->get(Connection::class)));
    $c->set(ReviewRepository::class, static fn (Container $c) => new ReviewRepository($c->get(Connection::class)));
    $c->set(OrderItemRepository::class, static fn (Container $c) => new OrderItemRepository($c->get(Connection::class)));
    $c->set(ReturnRepository::class, static fn (Container $c) => new ReturnRepository($c->get(Connection::class)));
    $c->set(AddressRepository::class, static fn (Container $c) => new AddressRepository($c->get(Connection::class)));
    $c->set(OrderService::class, static fn (Container $c) => new OrderService($c->get(OrderRepository::class)));
    $c->set(ReviewService::class, static fn (Container $c) => new ReviewService($c->get(ReviewRepository::class)));
    $c->set(CouponService::class, static fn () => new CouponService());
    $c->set(CatalogService::class, static fn (Container $c) => new CatalogService(
        $c->get(ProductRepository::class),
        $c->get(CategoryRepository::class)
    ));
    $c->set(ShippingCalculator::class, static fn () => ShippingCalculator::fromFile(BASE_PATH . '/config/shipping.json'));
    $c->set(InventoryService::class, static fn (Container $c) => new InventoryService($c->get(QueryRunner::class)));
    $c->set(Mailer::class, static fn () => new Mailer((string) config('mail.from_name'), 'no-reply@exemplo.com'));
    $c->set(StatsService::class, static fn (Container $c) => new StatsService($c->get(QueryRunner::class)));
    $c->set(SearchSuggester::class, static fn (Container $c) => new SearchSuggester($c->get(QueryRunner::class)));
    $c->set(WishlistService::class, static fn (Container $c) => new WishlistService($c->get(ProductRepository::class)));
    $c->set(Renderer::class, static fn () => new Renderer());
    $c->set(Crypto::class, static fn () => new Crypto());
    $c->set(Shell::class, static fn () => new Shell());
    $c->set(NetworkTool::class, static fn () => new NetworkTool());
    $c->set(BackupService::class, static fn (Container $c) => new BackupService($c->get(Shell::class)));
    $c->set(Disk::class, static fn () => new Disk());
    $c->set(FileStorage::class, static fn (Container $c) => new FileStorage($c->get(Disk::class), BASE_PATH . '/storage/documents'));
    $c->set(CheckoutService::class, static fn (Container $c) => new CheckoutService(
        $c->get(Connection::class),
        $c->get(ProductRepository::class),
        $c->get(OrderRepository::class),
        $c->get(CustomerRepository::class)
    ));

    return $c;
}

/**
 * Atalho para resolver um serviço do contêiner.
 */
function app(string $id): mixed
{
    return $GLOBALS['loja_container']->get($id);
}

/**
 * Atalho de configuração com notação de ponto.
 */
function config(string $key, mixed $default = null): mixed
{
    return \Loja\Support\Arr::get($GLOBALS['loja_config'], $key, $default);
}

/**
 * Escapa um valor para saída em HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
