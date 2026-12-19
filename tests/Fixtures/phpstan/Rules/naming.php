<?php

declare(strict_types=1);

namespace App\Naming;

interface OrderRepository {}

interface OrderFailure extends \Throwable {}

interface OrderExceptionInterface extends \Throwable {}

final class OrderMissing extends \DomainException implements OrderExceptionInterface {}

abstract class OrderEvent {}

trait OrderLogging {}

final class OrderLimits
{
    public const int MAX_LINES = 50;
    public const int maxGifts  = 3;
}

abstract class OrderCommand
{
    public const string defaultName = 'order';
}

final class ShipOrderCommand extends OrderCommand
{
    public const string defaultName = 'order:ship';
}

abstract class BaseController {}

abstract class ActionController extends BaseController {}

final class ShipOrderAction extends ActionController {}

final class CancelOrder extends ActionController {}

final class PaymentRefused extends \DomainException implements \JsonSerializable
{
    public function jsonSerialize(): mixed
    {
        return [];
    }
}

final class OrderSerializable extends \DomainException implements \JsonSerializable
{
    public function jsonSerialize(): mixed
    {
        return [];
    }
}

trait PagingTrait
{
    public const int pageSize = 10;
}

final class OrderPage
{
    use PagingTrait;

    public const int pageSize = 10;
}
