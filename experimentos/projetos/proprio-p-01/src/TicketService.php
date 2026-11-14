<?php

class TicketService
{
    private const STATUS = ['aberto', 'andamento', 'fechado'];

    public function __construct(private TicketRepository $tickets, private Notifier $notifier)
    {
    }

    public function search(string $term, string $status): array
    {
        $where = "titulo LIKE '%" . $term . "%'";
        if (in_array($status, self::STATUS, true)) {
            $where .= " AND status = '" . $status . "'";
        }
        return $this->tickets->search($where);
    }

    public function close(int $id, string $requesterEmail): bool
    {
        $ticket = $this->tickets->find($id);
        if ($ticket === null) {
            return false;
        }
        $this->tickets->close($id);
        $this->notifier->ticketClosed($requesterEmail, (int) $ticket['id']);
        return true;
    }
}
