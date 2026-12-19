<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Properties;

use PHPStan\Reflection\ConstructorsHelper;
use PHPStan\Rules\Properties\UninitializedPropertyRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * PHPStan's check of uninitialized properties with the extension: a property assigned on a new instance of its class in
 * a static method of the class or of its traits, which returns it, is initialized; one assigned in an instance method,
 * on another class's object, inside an if, on an instance it does not return, or never, is not; nor one that another
 * static method returning a new instance leaves unassigned (SearchKey::fromString(), Discount::none()), one of a class
 * with a public constructor, one assigned before another return inside an if, or one of an instance created again; nor
 * one of a class whose child may add a public constructor (a protected one in a class that is not final), nor one a
 * method that is not static leaves unassigned on the instance it returns (Sku::blank()).
 *
 * @extends RuleTestCase<UninitializedPropertyRule>
 */
final class StaticConstructorPropertiesExtensionTest extends RuleTestCase
{
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/extension.neon'];
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new UninitializedPropertyRule(self::getContainer()->getByType(ConstructorsHelper::class));
    }

    #[Test]
    public function a_property_its_static_constructor_assigns_is_initialized(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/phpstan/Rules/properties.php'], [
            ['Class App\Properties\Order has an uninitialized property $note. Give it default value or assign it in the constructor.', 42],
            ['Class App\Properties\Invoice has an uninitialized property $number. Give it default value or assign it in the constructor.', 59],
            ['Class App\Properties\Refund has an uninitialized property $reason. Give it default value or assign it in the constructor.', 72],
            ['Class App\Properties\Money has an uninitialized property $amount. Give it default value or assign it in the constructor.', 86],
            ['Class App\Properties\Money has an uninitialized property $currency. Give it default value or assign it in the constructor.', 87],
            ['Class App\Properties\SearchKey has an uninitialized property $preferredForm. Give it default value or assign it in the constructor.', 111],
            ['Class App\Properties\Discount has an uninitialized property $percent. Give it default value or assign it in the constructor.', 145],
            ['Class App\Properties\Coupon has an uninitialized property $code. Give it default value or assign it in the constructor.', 167],
            ['Class App\Properties\Voucher has an uninitialized property $code. Give it default value or assign it in the constructor.', 184],
            ['Class App\Properties\BoardingPass has an uninitialized property $code. Give it default value or assign it in the constructor.', 205],
            // A child may add a public constructor (OrderIdentifier), and a method that is not static may create one too
            ['Class App\Properties\Identifier has an uninitialized property $id. Give it default value or assign it in the constructor.', 223],
            ['Class App\Properties\Sku has an uninitialized property $code. Give it default value or assign it in the constructor.', 247],
            // The trait is not analysed, as one of vendor/: its empty() is still read whole
            ['Class App\Properties\Parcel has an uninitialized property $code. Give it default value or assign it in the constructor.', 296],
            // A method that is no factory may return from inside an if or a closure (Email), but not a new instance (Phone)
            ['Class App\Properties\Phone has an uninitialized property $number. Give it default value or assign it in the constructor.', 360],
            // Any other new of the class creates an instance they are not assigned on: in a closure, an if or a ternary
            ['Class App\Properties\Badge has an uninitialized property $label. Give it default value or assign it in the constructor.', 386],
            ['Class App\Properties\Tag has an uninitialized property $name. Give it default value or assign it in the constructor.', 411],
            ['Class App\Properties\Level has an uninitialized property $value. Give it default value or assign it in the constructor.', 431],
            ['Class App\Properties\Node has an uninitialized property $value. Give it default value or assign it in the constructor.', 453],
        ]);
    }
}
