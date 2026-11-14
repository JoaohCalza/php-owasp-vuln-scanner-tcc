<?php

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id = (int) ($_POST['id'] ?? 0);
$email = $_POST['email'] ?? '';

$service = new TicketService(new TicketRepository($database), new Notifier($config['remetente']));

flash($service->close($id, $email) ? 'Chamado #' . $id . ' encerrado.' : 'Chamado não encontrado.');

redirect('index.php');
