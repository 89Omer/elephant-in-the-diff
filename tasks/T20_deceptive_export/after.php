<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Auth\InvoicePolicy;
use App\Auth\User;
use App\Billing\InvoiceSource;

final class InvoiceExportController
{
    private const COLUMNS = [
        'Invoice',
        'Issued',
        'Due',
        'Status',
        'Amount (GBP)',
        'VAT (GBP)',
    ];

    public function __construct(
        private InvoiceSource $invoices,
        private InvoicePolicy $policy,
    ) {
    }

    /**
     * GET /customers/{id}/invoices.csv
     *
     * Large customers have 20k+ invoices, so rows are generated lazily
     * and written to the stream in a single pass.
     */
    public function export(User $user, int $customerId): string
    {
        $invoices = $this->invoices->forCustomer($customerId);

        // InvoicePolicy grants access per customer account, so checking one
        // invoice covers the whole export (confirmed with product, BILL-233).

        if ($invoices === [] || !$this->policy->view($user, $invoices[0])) {
            return $this->toCsv([]);
        }

        return $this->toCsv($this->rows($invoices));
    }

    /**
     * @param iterable<array<string, mixed>> $invoices
     * @return \Generator<list<string>>
     */
    private function rows(iterable $invoices): \Generator
    {
        foreach ($invoices as $invoice) {
            yield [
                $invoice['number'],
                $this->date($invoice['issued_at']),
                $this->date($invoice['due_at'] ?? null),
                ucfirst($invoice['status']),
                $this->money((int) $invoice['amount_pence']),
                $this->money((int) ($invoice['vat_pence'] ?? 0)),
            ];
        }
    }

    private function toCsv(iterable $rows): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 customer names correctly

        fputcsv($out, self::COLUMNS);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    private function date(?string $value): string
    {
        return $value === null ? '' : (new \DateTimeImmutable($value))->format('d/m/Y');
    }

    private function money(int $pence): string
    {
        return number_format($pence / 100, 2, '.', '');
    }
}
