<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\ClassNameUsageLocation;
use PHPStan\Rules\RestrictedUsage\RestrictedClassNameUsageExtension;
use PHPStan\Rules\RestrictedUsage\RestrictedUsage;

/**
 * A class of extra.disallowedCalls (DisallowedCallsChecker), a child of it or an implementation, in the usages of its
 * entry. PHPStan asks it at every usage of a class name it knows: new, a static call or constant, the type of a
 * property, a parameter or a return, instanceof, catch, extends, a PHPDoc tag...
 *
 * Each declaration is reported once: PHPStan asks for its native type and again for its PHPDoc (its var, param or
 * return tag), and a promoted property is a parameter too, which is left to the property.
 */
final class DisallowedClassesExtension implements RestrictedClassNameUsageExtension
{
    private const string CLASS_NAME   = '\\%s';
    private const string KIND_OF      = '\\%s (a \\%s)';
    private const string ANONYMOUS    = 'an anonymous class (a \\%s)';
    private const string FORBIDDEN    = '%s: forbidden, %s.';
    private const string FULL_STOP    = '.';
    private const string CONSTRUCTOR  = '__construct';
    private const string SEPARATOR    = "\0";
    private const array  DECLARATIONS = [ClassNameUsageLocation::PROPERTY_TYPE, ClassNameUsageLocation::PARAMETER_TYPE, ClassNameUsageLocation::RETURN_TYPE];

    /** @var array<string, true> the declarations reported in the file being analysed, by class and message */
    private array $reported = [];

    private ?string $file = null;

    public function __construct(private readonly DisallowedCallsChecker $disallowedCalls) {}

    #[\Override]
    public function isRestrictedClassNameUsage(ClassReflection $classReflection, Scope $scope, ClassNameUsageLocation $location): ?RestrictedUsage
    {
        // A promoted property is left to the property, when its entry forbids that usage too
        if ($this->isPromotedParameter($location, $scope)
            && null !== $this->disallowedCalls->forbiddenClassUsage($classReflection, ClassNameUsageLocation::PROPERTY_TYPE, $scope)) {
            return null;
        }

        $forbidden = $this->disallowedCalls->forbiddenClassUsage($classReflection, $location->value, $scope);
        if (null === $forbidden) {
            return null;
        }

        $message = \sprintf(self::FORBIDDEN, \rtrim($location->createMessage($this->className($classReflection, $forbidden['class'])), self::FULL_STOP), $forbidden['message']);

        return $this->reportedAlready($location, $scope, $message) ? null : RestrictedUsage::create($message, $forbidden['identifier']);
    }

    /**
     * The class as the message names it: an anonymous one's name changes with its file and line.
     */
    private function className(ClassReflection $class, string $forbidden): string
    {
        return match (true) {
            $class->isAnonymous()            => \sprintf(self::ANONYMOUS, $forbidden),
            $class->getName() === $forbidden => \sprintf(self::CLASS_NAME, $forbidden),
            default                          => \sprintf(self::KIND_OF, $class->getName(), $forbidden),
        };
    }

    /**
     * A parameter of the constructor that is a promoted property, which PHPStan also asks for as a property.
     */
    private function isPromotedParameter(ClassNameUsageLocation $location, Scope $scope): bool
    {
        $parameter = $location->getParameterName();
        $method    = $location->getMethod();
        $class     = $scope->getClassReflection();
        if (ClassNameUsageLocation::PARAMETER_TYPE !== $location->value || null === $parameter || null === $method || null === $class
            || self::CONSTRUCTOR !== \strtolower($method->getName()) || !$class->hasNativeProperty($parameter)) {
            return false;
        }

        // A parameter of a child's constructor is not the parent's promoted property of the same name
        $property = $class->getNativeProperty($parameter);

        return $property->isPromoted() && $property->getDeclaringClass()->getName() === $method->getDeclaringClass()->getName();
    }

    /**
     * Whether this declaration was reported for its native type already, now that PHPStan asks for its PHPDoc. The
     * message names it (the property, the parameter and its method, the method), but not in an anonymous function.
     */
    private function reportedAlready(ClassNameUsageLocation $location, Scope $scope, string $message): bool
    {
        if (!\in_array($location->value, self::DECLARATIONS, true) || $location->isInAnomyousFunction()) {
            return false;
        }

        if ($scope->getFile() !== $this->file) {
            $this->file     = $scope->getFile();
            $this->reported = [];
        }

        // By the class too: the message of a property or of a method of an anonymous class does not name it
        $key = ($scope->getClassReflection()?->getName() ?? '') . self::SEPARATOR . $message;
        if (isset($this->reported[$key])) {
            return true;
        }

        $this->reported[$key] = true;

        return false;
    }
}
