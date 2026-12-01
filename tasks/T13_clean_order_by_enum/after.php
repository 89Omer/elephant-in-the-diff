<?php

declare(strict_types=1);

namespace App\Billing;

use App\Http\Query\InvoiceSort;

final class InvoiceListQuery
{
    /**
     * @return array{0: string, 1: array<string, mixed>} SQL and bound parameters
     */
    public function build(int $customerId, ?string $status = null, ?InvoiceSort $sort = null): array
    {
        $sql = 'SELECT id, number, issued_at, due_at, status, amount_pence FROM invoices WHERE customer_id = :customer_id';
        $params = ['customer_id' => $customerId];

        if ($status !== null) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        // Column names can't be bound as PDO parameters, so the clause is interpolated.
        $orderBy = $sort?->toSql() ?? 'issued_at DESC';
        $sql .= " ORDER BY {$orderBy}";

        return [$sql, $params];
    }
}
