<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Database\Connection;
use Loja\Model\Cart;
use Loja\Model\Product;
use Loja\Repository\CustomerRepository;
use Loja\Repository\OrderRepository;
use Loja\Repository\ProductRepository;
use Loja\Support\Money;

/**
 * Orquestra o fechamento do pedido: valida o carrinho, calcula totais, grava o pedido
 * e dá baixa no estoque dentro de uma transação.
 */
final class CheckoutService
{
    private Connection $connection;
    private ProductRepository $products;
    private OrderRepository $orders;
    private CustomerRepository $customers;

    public function __construct(
        Connection $connection,
        ProductRepository $products,
        OrderRepository $orders,
        CustomerRepository $customers
    ) {
        $this->connection = $connection;
        $this->products = $products;
        $this->orders = $orders;
        $this->customers = $customers;
    }

    /**
     * Cadastra um novo cliente, protegendo a senha com o algoritmo recomendado do PHP.
     *
     * @param array<string, mixed> $data
     */
    public function register(array $data): int
    {
        return $this->customers->insert([
            'name' => (string) $data['name'],
            'email' => (string) $data['email'],
            'document' => (string) ($data['document'] ?? ''),
            'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'phone' => (string) ($data['phone'] ?? ''),
        ]);
    }

    /**
     * Fecha o pedido a partir do carrinho e do frete calculado.
     *
     * @param array<int, Product> $catalog
     */
    public function placeOrder(int $customerId, Cart $cart, array $catalog, Money $shipping): int
    {
        $subtotal = $cart->subtotal($catalog);

        $this->connection->beginTransaction();

        try {
            $orderId = $this->orders->insert([
                'customer_id' => $customerId,
                'status' => 'pendente',
                'subtotal_cents' => $subtotal->cents(),
                'shipping_cents' => $shipping->cents(),
                'reference' => $this->reference(),
            ]);

            foreach ($cart->items() as $productId => $quantity) {
                $this->products->decrementStock($productId, $quantity);
            }

            $this->connection->commit();

            return $orderId;
        } catch (\Throwable $e) {
            $this->connection->rollBack();

            throw $e;
        }
    }

    private function reference(): string
    {
        return 'PED-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
