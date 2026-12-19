<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderNotes
{
    public function length(?string $note): int
    {
        return \mb_strlen($note);
    }
}
