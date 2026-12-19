<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\Collectors\ExtendedClassCollector;
use Kibanly\CodingStandard\PhpStan\Collectors\NonFinalClassCollector;
use Kibanly\CodingStandard\PhpStan\Doctrine\ProxiedEntities;
use Kibanly\CodingStandard\PhpStan\Rules\FinalClassRule;
use Kibanly\CodingStandard\Tests\PhpStan\ErrorIdentifiers;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPStan\Type\Doctrine\ObjectMetadataResolver;
use PHPUnit\Framework\Attributes\Test;

/**
 * A class nothing extends, in its file or another, is reported, not an abstract, final, @api or @final one (@apiVersion
 * is not @api), nor one an anonymous class extends. A Doctrine entity is reported only with native lazy objects, as
 * proxies extend it; an embeddable and a mapped superclass always are. The tip about the loader only comes with
 * phpstan-doctrine.
 *
 * @extends RuleTestCase<FinalClassRule>
 */
final class FinalClassRuleTest extends RuleTestCase
{
    use ErrorIdentifiers;

    private const string FIXTURES       = __DIR__ . '/../../Fixtures/phpstan/Rules';
    private const string ENTITY_MANAGER = self::FIXTURES . '/doctrine/entity-manager.php';
    private const string NATIVE_LAZY    = 'NATIVE_LAZY_OBJECTS';
    private const string TIP            = 'If it is a Doctrine entity mapped in XML, set doctrine.objectManagerLoader so PHPStan reads its mapping.';

    private bool $enabled   = true;
    private ?string $loader = self::ENTITY_MANAGER;
    private bool $doctrine  = true;

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        // The EntityManager reads the mapping of classes it can load, as a project's autoloader gives them
        require_once self::FIXTURES . '/doctrine/entities.php';
    }

    #[\Override]
    protected function tearDown(): void
    {
        \putenv(self::NATIVE_LAZY);
        parent::tearDown();
    }

    #[\Override]
    protected function getRule(): Rule
    {
        return new FinalClassRule($this->proxiedEntities());
    }

    #[\Override]
    protected function getCollectors(): array
    {
        return [
            new ExtendedClassCollector($this->enabled),
            new NonFinalClassCollector($this->enabled, $this->proxiedEntities()),
        ];
    }

    #[Test]
    public function a_class_nothing_extends_is_reported(): void
    {
        $this->analyse([self::FIXTURES . '/final.php'], [
            ['Class App\Final\SpecialHandler is not extended: make it final.', 11],
            ['Class App\Final\Webhook is not extended: make it final.', 44],
        ]);
    }

    #[Test]
    public function an_entity_is_not_reported_when_the_orm_extends_it_with_a_proxy(): void
    {
        $this->analyse([self::FIXTURES . '/doctrine/entities.php'], [
            ['Class App\Doctrine\Money is not extended: make it final.', 17],
            ['Class App\Doctrine\Auditable is not extended: make it final.', 24],
            ['Class App\Doctrine\Calculator is not extended: make it final.', 30],
        ]);
    }

    #[Test]
    public function an_entity_is_reported_with_native_lazy_objects(): void
    {
        \putenv(self::NATIVE_LAZY . '=1');

        $this->analyse([self::FIXTURES . '/doctrine/entities.php'], [
            ['Class App\Doctrine\Order is not extended: make it final.', 10],
            ['Class App\Doctrine\Money is not extended: make it final.', 17],
            ['Class App\Doctrine\Auditable is not extended: make it final.', 24],
            ['Class App\Doctrine\Calculator is not extended: make it final.', 30],
        ]);
    }

    #[Test]
    public function without_the_loader_an_attribute_entity_is_taken_as_proxied_and_the_error_tells_to_set_it(): void
    {
        $this->loader = null;

        $this->analyse([self::FIXTURES . '/doctrine/entities.php'], [
            ['Class App\Doctrine\Money is not extended: make it final.', 17, self::TIP],
            ['Class App\Doctrine\Auditable is not extended: make it final.', 24, self::TIP],
            ['Class App\Doctrine\Calculator is not extended: make it final.', 30, self::TIP],
        ]);
    }

    #[Test]
    public function without_phpstan_doctrine_the_error_has_no_tip(): void
    {
        $this->doctrine = false;

        $this->analyse([self::FIXTURES . '/final.php'], [
            ['Class App\Final\SpecialHandler is not extended: make it final.', 11],
            ['Class App\Final\Webhook is not extended: make it final.', 44],
        ]);
    }

    #[Test]
    public function a_class_extended_in_another_file_is_not_reported(): void
    {
        $this->analyse([self::FIXTURES . '/final/Payment.php', self::FIXTURES . '/final/CardPayment.php'], []);
    }

    #[Test]
    public function nothing_is_reported_when_it_is_off(): void
    {
        $this->enabled = false;

        $this->analyse([self::FIXTURES . '/final.php'], []);
    }

    private function proxiedEntities(): ProxiedEntities
    {
        return new ProxiedEntities($this->doctrine ? new ObjectMetadataResolver($this->loader, \sys_get_temp_dir()) : null);
    }

    #[Test]
    public function its_errors_have_their_identifiers(): void
    {
        $this->assertIdentifiers([self::FIXTURES . '/final.php'], ['extra.finalClass']);
    }
}
