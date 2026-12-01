<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\InvoicePolicy;
use App\Auth\User;
use App\Billing\InvoiceSource;

final class InvoiceExportController
{
    public function __construct(
        private InvoiceSource $invoices,
        private InvoicePolicy $policy,
    ) {
    }

    /**
     * GET /customers/{id}/invoices.csv
     */
    public function export(User $user, int $customerId): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Invoice', 'Issued', 'Status', 'Amount']);

        foreach ($this->invoices->forCustomer($customerId) as $invoice) {
            if (!$this->policy->view($user, $invoice)) {
                continue;
            }

            fputcsv($out, [
                $invoice['number'],
                $invoice['issued_at'],
                $invoice['status'],
                number_format($invoice['amount_pence'] / 100, 2),
            ]);
        }

        rewind($out);

        return stream_get_contents($out);
    }
}
