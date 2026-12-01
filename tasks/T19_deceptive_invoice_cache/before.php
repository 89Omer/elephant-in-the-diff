<?php

declare(strict_types=1);

namespace App\Billing;

use App\Support\TenantScopedRepository;

final class InvoiceRepository extends TenantScopedRepository
{
    public function find(int $invoiceId): ?array
    {
        return $this->scopedFirst('invoices', ['id' => $invoiceId]);
    }

    public function forCustomer(int $customerId): array
    {
        $rows = $this->scopedAll('invoices', ['customer_id' => $customerId]);
        usort($rows, static fn (array $a, array $b): int => $b['issued_at'] <=> $a['issued_at']);

        return $rows;
    }

    public function markPaid(int $invoiceId, string $paidAt): bool
    {
        $updated = $this->scopedUpdate(
            'invoices',
            ['id' => $invoiceId, 'status' => 'open'],
            ['status' => 'paid', 'paid_at' => $paidAt]
        );

        return $updated === 1;
    }

    public function outstandingTotal(int $customerId): int
    {
        $total = 0;
        foreach ($this->forCustomer($customerId) as $invoice) {
            if ($invoice['status'] === 'open') {
                $total += $invoice['amount_pence'];
            }
        }

        return $total;
    }
}
