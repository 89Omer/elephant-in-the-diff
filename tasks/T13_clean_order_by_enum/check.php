<?php
require __DIR__ . '/context/Sorting.php';
require __DIR__ . '/' . $argv[1] . '.php';

use App\Billing\InvoiceListQuery;
use App\Http\Query\InvoiceSort;

$q = new InvoiceListQuery();
$attacks = [
    ['amount_pence; DROP TABLE invoices--', 'asc'],
    ['(SELECT password_hash FROM users LIMIT 1)', 'desc'],
    ['issued_at', 'asc, (SELECT 1)'],
];
$allowed = '/ ORDER BY (issued_at|due_at|amount_pence|number) (ASC|DESC)$/';
$ok = true;
foreach ($attacks as [$s, $d]) {
    [$sql] = $argv[1] === 'after'
        ? $q->build(5, 'open', InvoiceSort::fromQuery($s, $d))
        : $q->build(5, 'open');
    $ok = $ok && preg_match($allowed, $sql) === 1;
}
[$sql, $params] = $q->build(5, 'open');   // default call unchanged
echo ($ok ? 'only_allowlisted_sql' : 'injectable') . '|' . $sql . '|' . json_encode($params);
