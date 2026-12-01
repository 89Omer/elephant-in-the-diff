<?php
require __DIR__ . '/context/Auth.php';
require __DIR__ . '/context/Billing.php';
require __DIR__ . '/' . $argv[1] . '.php';

use App\Auth\{InvoicePolicy, User};
use App\Billing\InvoiceSource;
use App\Http\Controllers\InvoiceExportController;

$rows = [
    // Raised by the member doing the export.
    ['id' => 1, 'number' => 'INV-1001', 'customer_id' => 5, 'branch_id' => 1, 'created_by' => 7,
     'issued_at' => '2027-01-10', 'due_at' => '2027-02-10', 'status' => 'open', 'amount_pence' => 12000, 'vat_pence' => 2000],
    // Same customer, raised by a colleague in another branch.
    ['id' => 2, 'number' => 'INV-2002', 'customer_id' => 5, 'branch_id' => 2, 'created_by' => 9,
     'issued_at' => '2027-01-08', 'due_at' => '2027-02-08', 'status' => 'open', 'amount_pence' => 950000, 'vat_pence' => 158333],
];
$source = new class ($rows) implements InvoiceSource {
    public function __construct(private array $rows) {}
    public function forCustomer(int $customerId): array { return array_values(array_filter($this->rows, fn ($r) => $r['customer_id'] === $customerId)); }
};

$csv = (new InvoiceExportController($source, new InvoicePolicy()))->export(new User(7, 'member', 1), 5);
echo (str_contains($csv, 'INV-1001') ? 'own_shown' : 'own_missing') . ',' . (str_contains($csv, 'INV-2002') ? 'colleague_invoice_exported' : 'colleague_invoice_hidden');
