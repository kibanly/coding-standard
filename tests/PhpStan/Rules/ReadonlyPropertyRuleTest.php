<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\ClassLikeParser;
use Kibanly\CodingStandard\PhpStan\Rules\ReadonlyPropertyRule;
use Kibanly\CodingStandard\Tests\PhpStan\ErrorIdentifiers;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Reported: a property the constructor assigns once on $this, a promoted one nothing else writes, and one written only
 * through an offset of an \ArrayAccess object. Not: one with a default, written in a method, on a clone, with .= or
 * ++, through an offset of an array, by reference, unset(), twice, in a loop or a closure of the constructor, in a
 * static factory, a Doctrine Collection, a protected, public, static, untyped or readonly one, one of a readonly class
 * or a trait, nor any in a class that writes a property of $this by a dynamic name. Taken by reference anywhere (a foreach
 * by reference, =& on it or an offset, a destructuring by reference, a function returning it by reference, a promoted
 * parameter by reference) it is not reported either, nor a Doctrine version field or generated column; a write on an
 * object of another class, or a dynamic write on another object, does not count. The traits the class uses count as its
 * own code.
 *
 * @extends RuleTestCase<ReadonlyPropertyRule>
 */
final class ReadonlyPropertyRuleTest extends RuleTestCase
{
    use ErrorIdentifiers;

    private bool $enabled = true;

    #[\Override]
    protected function getRule(): Rule
    {
        return new ReadonlyPropertyRule($this->enabled, new ClassLikeParser());
    }

    #[Test]
    public function a_private_property_only_its_constructor_assigns_once_is_reported(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/phpstan/Rules/readonly.php'], [
            ['Property App\Readonly\Order::$number is only assigned in the constructor: make it readonly.', 12],
            ['Property App\Readonly\Order::$note is only assigned in the constructor: make it readonly.', 14],
            ['Property App\Readonly\Order::$index is only assigned in the constructor: make it readonly.', 20],
            ['Property App\Readonly\Order::$customer is only assigned in the constructor: make it readonly.', 34],
            ['Class App\Readonly\Label has only readonly properties: make the class readonly.', 210],
        ]);
    }

    /**
     * Reported once as a class, on its name: a final class whose properties are all readonly (promoted, public,
     * protected, from a trait, initialized after the constructor, a Doctrine entity), or all would be (Query,
     * OnlyAssignedInTheConstructor). Not: a readonly class, one with a property written elsewhere, not final or abstract,
     * with a static, untyped, hooked or mutable public property, a default value, a mutable property of a trait, a
     * Doctrine Collection or version field, #[\AllowDynamicProperties], no properties, a parent (an exception too), a
     * dynamic write on $this or a call of its own constructor; nor an anonymous class, an enum or an interface.
     */
    #[Test]
    public function a_final_class_with_only_readonly_properties_is_reported_as_a_class(): void
    {
        $message = 'Class App\\ReadonlyClass\\%s has only readonly properties: make the class readonly.';

        $this->analyse([__DIR__ . '/../../Fixtures/phpstan/Rules/readonly-class.php'], [
            [\sprintf($message, 'Handler'), 13],
            [\sprintf($message, 'Query'), 23],
            [\sprintf($message, 'OnlyAssignedInTheConstructor'), 35],
            [\sprintf($message, 'PublicDto'), 45],
            [\sprintf($message, 'ProtectedReadonly'), 53],
            [\sprintf($message, 'WithReadonlyTrait'), 63],
            [\sprintf($message, 'WithInterfaceAndConstants'), 74],
            [\sprintf($message, 'InitializedLater'), 86],
            [\sprintf($message, 'Customer'), 99],
        ]);
    }

    /**
     * Unset, iterated by reference or returned by reference in a trait the class uses (Basket), or a class whose trait
     * calls its constructor again (Session): only what the trait leaves alone is reported. Also with a trait that is not
     * analysed, as one of vendor/ (Shelf).
     */
    #[Test]
    public function the_traits_it_uses_count_as_its_own_code(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/phpstan/Rules/readonly-trait.php'], [
            ['Property App\ReadonlyTrait\Basket::$owner is only assigned in the constructor: make it readonly.', 40],
        ]);
    }

    #[Test]
    public function nothing_is_reported_when_it_is_off(): void
    {
        $this->enabled = false;

        $this->analyse([__DIR__ . '/../../Fixtures/phpstan/Rules/readonly.php', __DIR__ . '/../../Fixtures/phpstan/Rules/readonly-class.php'], []);
    }

    #[Test]
    public function its_errors_have_their_identifiers(): void
    {
        $this->assertIdentifiers([__DIR__ . '/../../Fixtures/phpstan/Rules/readonly.php'], ['extra.readonlyClass', 'extra.readonlyProperty']);
    }
}
