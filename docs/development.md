# Development

## Releases

A release is a tag pushed to GitHub, which Packagist picks up by itself through the repository's webhook:

```bash
git tag -a v1.1.0 -m "v1.1.0"
git push origin v1.1.0
```

The CI ([`ci.yml`](../.github/workflows/ci.yml)) runs `make code-check` on every push and pull request, and also
installs the package as a project would, from its archive (`composer archive`, the files `.gitattributes` keeps) at the
lowest and the highest versions of its dependencies, and runs both tools with the configuration of the README.

## The library's tests

```bash
make install      # also runs make install-hooks: git uses .githooks/, so each commit runs make code-check first
make code-check   # the library's own standard and the tests
make consumer-test        # the package installed from its archive in a throwaway project, both tools run on it
make consumer-test-lowest # the same at the lowest versions of its dependencies
```

Every rule, collector and extension of `src/` must be a service with its tag in `rules/extra.neon`
(`ExtensionsRegisteredTest`), and the tests of the rules check the identifiers of their errors too, as projects ignore
them by those. The tests run PHP-CS-Fixer and PHPStan with a project's configuration
(`tests/Fixtures/php-cs-fixer/.php-cs-fixer.dist.php`, `tests/Fixtures/phpstan/phpstan.dist.neon`) in a throwaway
project, on the fixtures of `tests/Fixtures/`, whose `input.php` must give its `expected.php`:

- `php-cs-fixer/Project/<file>/`: files of a project (an entity, a use case, a test, a value object, an enum, `Token`
  with the migrations to PHP 8.5, `Notice` with those of older code (`??=`, `list()`, `Stringable`, heredoc), and
  `Report`, with what is left of the team's rules) with the whole standard. Between them they show every rule `StandardSet` changes or adds to the
  sets.
- `phpstan/Project/`: the same error in `src/` and in `tests/`, which its `phpstan.dist.neon` does not analyse: the test lists
  the errors expected, file and line.
- `phpstan/Rules/`: the cases of each of the standard's own rules, for its `RuleTestCase` (`tests/PhpStan/Rules`), which
  checks the message and the line of each error; `properties.php` is that of `StaticConstructorPropertiesExtension`
  (`tests/PhpStan/Properties`), run with PHPStan's own check of uninitialized properties.

A change in the rules changes those files: `UPDATE_FIXTURES=1 bin/phpunit tests/PhpCsFixer` rewrites the
`expected.php`; review the diff before committing it.
