<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\Line;
use App\Domain\Order;
use App\Domain\Order;
use Symfony\Contracts\Service\Attribute\Required;

#[Required]
final class Report
{
    /** @var positive-int */
    private const MAX_TITLE = 40;

    /** @var array<string, int> */
    private array $totals = [];

    public static function create(): static
    {
        return new self();
    }

    /**
     * @param array<string, bool>   $flags
     * @param list<int|string|null> $lines
     */
    public function title(string|int|null $id, array $flags, array $lines): string
    {
        // Cut to the maximum.
        $title = \substr(\strtoupper('Order \\d' . $id), 0, self::MAX_TITLE);
        if ($flags['detailed'] ?? false) {
            return $title;
        }
        if ([] === $lines) {
            return \strtolower($title);
        }

        /* The lines go after the title. */
        return $title;
    }

    public function sections(): iterable
    {
        yield from ['header', 'footer'];
    }

    public function forget(string $id)
    {
        unset($this->totals['pending'], $this->totals[$id]);

        return null;
    }

    public function export(Order $order, Line $line): string
    {
        /*
         * Plain text, without variables.
         */
        $text = <<<'EOD'
            Order report
            EOD;

        /** The text, followed by the line. */
        return \sprintf(
            '%s %s',
            $text,
            $line->name()
        );
    }

    public function total(): int
    {
        /** @var non-negative-int $total */
        $total = \array_sum($this->totals);

        return $total;
    }

    public function print(): void
    {
        if (isset($this->totals['pending'], $this->totals['paid'])) {
            echo 'Pending and paid';
        }
    }

    public function isPaid(): bool
    {
        $paid = $this->totals['paid'] ?? 0;

        /* Only the paid ones count. */
        return (bool) ($paid > 0);
    }

    /** Counts the lines with a name
     * and the ones without.
     *
     * @param list<string>|null $names
     */
    public function named(?array $names): array
    {
        /**
         * @var int $skipped
         */
        $skipped = 0;
        foreach ($names ?? [] as $name) {
            if ('' === $name) {
                ++$skipped;
            }
        }

        return ['label' => 'Named lines', 'skipped' => $skipped, 'label' => 'Lines with a name'];
    }

    public function summary(): string
    {
        return 'Paid: '
            . ($this->totals['paid'] ?? 0);
    }

    /**
     * The total of a status, which must be in the report
     */
    public function total(string $status): int
    {
        if (!isset($this->totals[$status])) {
            throw new \OutOfBoundsException(
                \sprintf('The report has no total for the status "%s"', $status)
            );
        }

        return $this->totals[$status];
    }
}
