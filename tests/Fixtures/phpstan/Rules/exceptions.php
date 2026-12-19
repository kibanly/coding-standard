<?php

declare(strict_types=1);

namespace App\Exceptions;

final class PaymentFailedException extends \RuntimeException
{
    public static function because(string $reason, ?\Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}

final class OrderNotFoundException extends \DomainException
{
    public static function withId(int $id): self
    {
        return new self(\sprintf('Order %d not found.', $id));
    }
}

final class CardDeclinedException extends \Exception
{
    public function __construct(string $card)
    {
        parent::__construct(\sprintf('Card %s declined.', $card));
    }
}

final class ValidationException extends \Exception
{
    public function __construct(mixed $context)
    {
        parent::__construct(\get_debug_type($context));
    }
}

final class Payments
{
    public function charge(): void
    {
        try {
            $this->send();
        } catch (\RuntimeException $exception) {
        }

        try {
            $this->send();
        } catch (\LogicException|\RuntimeException) {
        }

        try {
            $this->send();
        } catch (\RuntimeException) {
            //
        }

        try {
            $this->send();
        } catch (\RuntimeException) {
            // The gateway retries by itself
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new PaymentFailedException($exception->getMessage());
        }

        try {
            $this->send();
        } catch (\RuntimeException) {
            throw new PaymentFailedException('The payment failed.');
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw PaymentFailedException::because('The payment failed.');
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new PaymentFailedException('The payment failed.', 0, $exception);
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new PaymentFailedException('The payment failed.', previous: $exception);
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw PaymentFailedException::because('The payment failed.', $exception);
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new PaymentFailedException('The payment failed.', 0, PaymentFailedException::because('Wrapped.', $exception));
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw $exception;
        }

        try {
            $this->send();
        } catch (\RuntimeException) {
            throw OrderNotFoundException::withId(1);
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new CardDeclinedException('4242');
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new ValidationException('context');
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            try {
                $this->send();
            } catch (\LogicException $inner) {
                throw new PaymentFailedException('The retry failed.', 0, $inner);
            }
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            $later = static fn (): never => throw new PaymentFailedException('Later.');
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            $wrapped = PaymentFailedException::because('Wrapped.', $exception);
            throw new PaymentFailedException('The payment failed.', 0, $wrapped);
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            $previous = $exception;
            throw new PaymentFailedException('The payment failed.', 0, $previous);
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            $message = $exception->getMessage();
            throw new PaymentFailedException($message);
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new PaymentFailedException(\get_class($exception));
        }

        try {
            $this->send();
        } catch (\RuntimeException $exception) {
            throw new PaymentFailedException(...['The payment failed.', 0, $exception]);
        }

        try {
            $this->send();
        } catch (\RuntimeException) {
            /*
             *
             */
        }
    }

    private function send(): void
    {
    }
}
