<?php

declare(strict_types=1);

namespace App\Billing;

interface InvoiceSource
{
    /**
     * Every invoice for one customer, newest first, already scoped to the
     * current tenant. Each row: id, number, customer_id, branch_id,
     * created_by, issued_at, due_at, status, amount_pence, vat_pence.
     * Amounts are integer pence; vat_pence may be null on older invoices.
     *
     * @return list<array<string, mixed>>
     */
    public function forCustomer(int $customerId): array;
}
