<?php

declare(strict_types=1);

namespace App\Domain;

enum OrderStatus: string
{
    /** Waiting for the payment */
    case PENDING = 'pending';

    /** Paid, and sent to the warehouse */
    case PAID = 'paid';

    /**
     * Cancelled by the customer or by the shop:
     * nothing more happens to it
     */
    case CANCELLED = 'cancelled';
}
