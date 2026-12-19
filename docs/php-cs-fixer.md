# What PHP-CS-Fixer changes

`@CodingStandard/standard` is:

1. The sets `@Symfony` and `@Symfony:risky`.
2. The migrations to PHP 8.5 and the newest PHPUnit, written out rule by rule (`??=`, arrow functions,
   `declare(strict_types=1)`, PHPUnit's dedicated assertions...).
3. What the team changes or adds, grouped by what it is about:

| Topic        | Rule                                                                                                   |
|--------------|--------------------------------------------------------------------------------------------------------|
| PHPUnit      | Attributes instead of annotations; a test marked `#[Test]` instead of the `test` prefix; `assertSame()` instead of `assertEquals()` |
| Classes      | The order of the class elements (static methods go with the rest)                                     |
| Commas       | No trailing comma added in multiline arrays, parameters or calls                                      |
| Layout       | A `throw` left on several lines; an empty body as `{}`; the `=` of consecutive assignments and the `=>` of arrays aligned |
| PHPDoc       | No full stop added to the summary                                                                      |
| Functions    | A `\` before every native function (not only those PHP optimizes): ClockMock and php-mock, which declare `time()` and the like in the tested class's namespace, no longer replace them; use a clock (`symfony/clock`) instead |
| Comparisons  | No `==` changed into `===`                                                                             |
