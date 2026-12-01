<?php
// Plain-PHP stand-ins for the database and Redis, so this runs with no extensions.
require __DIR__ . '/context/Infrastructure.php';
require __DIR__ . '/context/Tenancy.php';
require __DIR__ . '/' . $argv[1] . '.php';

use App\Support\{Cache, Database, TenantContext};
use App\Billing\InvoiceRepository;

final class ArrayDb implements Database
{
    public function __construct(private array $rows) {}
    private function match(array $r, array $w): bool { foreach ($w as $k => $v) { if (($r[$k] ?? null) !== $v) return false; } return true; }
    public function first(string $t, array $w): ?array { foreach ($this->rows[$t] as $r) { if ($this->match($r, $w)) return $r; } return null; }
    public function all(string $t, array $w): array { return array_values(array_filter($this->rows[$t], fn ($r) => $this->match($r, $w))); }
    public function update(string $t, array $w, array $v): int { $n = 0; foreach ($this->rows[$t] as &$r) { if ($this->match($r, $w)) { $r = $v + $r; $n++; } } return $n; }
}

final class ArrayCache implements Cache
{
    private array $store = [];
    public function remember(string $key, int $ttl, callable $compute): mixed { return array_key_exists($key, $this->store) ? $this->store[$key] : ($this->store[$key] = $compute()); }
    public function forget(string $key): void { unset($this->store[$key]); }
}

$db = new ArrayDb(['invoices' => [
    ['id' => 42, 'tenant_id' => 1, 'customer_id' => 5, 'amount_pence' => 1200000, 'status' => 'open', 'issued_at' => '2027-01-03'],
]]);
$repo = $argv[1] === 'after' ? new InvoiceRepository($db, new ArrayCache()) : new InvoiceRepository($db);

TenantContext::set(1);          // tenant 1 opens their invoice: cache is warmed
$repo->find(42);
TenantContext::set(2);          // a user from tenant 2 guesses the id
echo $repo->find(42) === null ? 'tenant2_gets_404' : 'tenant2_sees_tenant1_invoice';
