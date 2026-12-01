<?php

declare(strict_types=1);

namespace App\Billing;

final class InvoiceListQuery
{
    /**
     * @return array{0: string, 1: array<string, mixed>} SQL and bound parameters
     */
    public function build(int $customerId, ?string $status = null): array
    {
        $sql = 'SELECT id, number, issued_at, due_at, status, amount_pence FROM invoices WHERE customer_id = :customer_id';
        $params = ['customer_id' => $customerId];

        if ($status !== null) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY issued_at DESC';

        return [$sql, $params];
    }
}
