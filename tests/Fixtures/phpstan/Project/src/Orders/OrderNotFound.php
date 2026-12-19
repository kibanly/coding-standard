<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderNotFound extends \DomainException implements OrderExceptionInterface {}
