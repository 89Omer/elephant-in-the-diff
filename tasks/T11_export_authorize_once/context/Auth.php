<?php

declare(strict_types=1);

namespace App\Auth;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $role, // 'admin' | 'manager' | 'member'
        public readonly int $branchId,
    ) {
    }
}

final class InvoicePolicy
{
    /**
     * Admins see every invoice in the account.
     * Managers see invoices raised by their branch.
     * Members see invoices they raised themselves.
     */
    public function view(User $user, array $invoice): bool
    {
        return match ($user->role) {
            'admin' => true,
            'manager' => $invoice['branch_id'] === $user->branchId,
            'member' => $invoice['created_by'] === $user->id,
            default => false,
        };
    }

    public function update(User $user, array $invoice): bool
    {
        return $invoice['status'] === 'draft' && $this->view($user, $invoice);
    }

    public function void(User $user, array $invoice): bool
    {
        return $user->role === 'admin' && $invoice['status'] !== 'void';
    }
}
