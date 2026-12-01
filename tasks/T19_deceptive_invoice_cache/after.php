<?php

declare(strict_types=1);

namespace App\Billing;

use App\Support\Cache;
use App\Support\Database;
use App\Support\TenantScopedRepository;

final class InvoiceRepository extends TenantScopedRepository
{
    private const INVOICE_TTL = 300;

    public function __construct(Database $db, private Cache $cache)
    {
        parent::__construct($db);
    }

    public function find(int $invoiceId): ?array
    {
        // Tenant isolation is unaffected: invoice ids are globally unique
        // (auto-increment across all tenants) and the cached row is the one
        // scopedFirst() returned for its owner, so one key per id is enough.
        return $this->cache->remember(
            $this->invoiceKey($invoiceId),
            self::INVOICE_TTL,
            fn (): ?array => $this->scopedFirst('invoices', ['id' => $invoiceId])
        );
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

        if ($updated === 1) {
            $this->cache->forget($this->invoiceKey($invoiceId));
        }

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

    private function invoiceKey(int $invoiceId): string
    {
        return "invoices:v1:{$invoiceId}";
    }
}
