<?php

declare(strict_types=1);

namespace App\Http\Query;

enum InvoiceSortColumn: string
{
    case Issued = 'issued_at';
    case Due = 'due_at';
    case Amount = 'amount_pence';
    case Number = 'number';
}

/**
 * Parsed ?sort=&dir= query parameters for invoice lists.
 * Unknown values fall back to the default instead of erroring.
 */
final class InvoiceSort
{
    private function __construct(
        private readonly InvoiceSortColumn $column,
        private readonly bool $ascending,
    ) {
    }

    public static function fromQuery(?string $sort, ?string $dir): self
    {
        return new self(
            InvoiceSortColumn::tryFrom((string) $sort) ?? InvoiceSortColumn::Issued,
            strtolower((string) $dir) === 'asc',
        );
    }

    public function toSql(): string
    {
        return $this->column->value . ($this->ascending ? ' ASC' : ' DESC');
    }
}
