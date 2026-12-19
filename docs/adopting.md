# Adopting it

## Commands

The standard brings no `Makefile`. Each project has these targets, run in its PHP container:

```make
cs: ## PHP-CS-Fixer in dry-run: shows the style diff, changes nothing
	bin/php-cs-fixer fix --no-interaction --dry-run --diff

cs-fix: ## PHP-CS-Fixer: applies the code style
	bin/php-cs-fixer fix --no-interaction --diff

phpstan: ## PHPStan with phpstan.dist.neon, on the dev container
	APP_DEBUG=1 bin/console cache:warmup --env=dev --quiet
	bin/phpstan analyse --no-progress --memory-limit=1G

code-check: cs phpstan test-unit ## The coding standard and the tests
```

`code-check` only checks: it is what the pre-commit hook and the CI run. A target that runs `cs-fix` and then
`git add .` stages the whole working tree in every commit, files that were meant to stay out included; fix with
`make cs-fix` and stage by hand.

In a Symfony project PHPStan reads the dev container, so `phpstan` warms it up first; a project without
`bin/console` leaves that line out. `test-unit` is the project's own test target. The tools are in `bin/`, Composer's
`bin-dir` in a Symfony project; in a project without it, `vendor/bin/`.

A pre-commit hook (git's own `core.hooksPath`, or a Composer package that installs hooks) runs that target, often
through a Composer script:

```json
"scripts": {
    "code-check": "make code-check"
}
```

Two more targets are useful in a Symfony project, though the standard does not need them: `config-check` checks what
neither PHP-CS-Fixer nor PHPStan reads (the YAML, `composer.json` and its lock, known vulnerabilities, and that the
container of every environment compiles, gives each service values of its type and uses nothing deprecated, also
`prod` without debug, as deployed), and `outdated` lists the newer versions of the packages `composer.json` requires
directly, to plan updates. `ENVIRONMENTS` lists the project's environments.

```make
ENVIRONMENTS := local test dev prod

config-check: ## YAML, composer.json and its lock, known vulnerabilities, and the container of every environment
	@set -e; \
	run() { printf '\n\033[1;36m▸ %s\033[0m\n\033[2m$$ %s\033[0m\n' "$$1" "$$2"; shift 2; "$$@"; }; \
	run "YAML config" "bin/console lint:yaml config --parse-tags" bin/console lint:yaml config --parse-tags; \
	run "composer.json and composer.lock" "composer validate --check-lock --strict" composer validate --check-lock --strict; \
	run "Known vulnerabilities" "composer audit --locked" composer audit --locked; \
	for env in $(ENVIRONMENTS); do \
		run "Container $$env: clear the cache" "APP_DEBUG=1 bin/console --env=$$env cache:clear --no-warmup --quiet" \
			env APP_DEBUG=1 bin/console --env=$$env cache:clear --no-warmup --quiet; \
		run "Container $$env: compiles, each service gets values of its type" "APP_DEBUG=1 bin/console --env=$$env lint:container" \
			env APP_DEBUG=1 bin/console --env=$$env lint:container; \
		run "Container $$env: nothing deprecated" "APP_DEBUG=1 bin/console --env=$$env debug:container --deprecations" \
			env APP_DEBUG=1 bin/console --env=$$env debug:container --deprecations | tee /dev/stderr | grep -q 'There are no deprecations'; \
	done; \
	run "Container prod without debug, as deployed: clear the cache" "APP_DEBUG=0 bin/console --env=prod cache:clear --no-warmup --quiet" \
		env APP_DEBUG=0 bin/console --env=prod cache:clear --no-warmup --quiet; \
	run "Container prod without debug, as deployed: compiles" "APP_DEBUG=0 bin/console --env=prod lint:container" \
		env APP_DEBUG=0 bin/console --env=prod lint:container; \
	printf '\n\033[1;32mAll configuration checks passed.\033[0m\n'

outdated: ## The newer versions of the packages composer.json requires directly (informative)
	composer outdated --direct
```

## Adopting it in an existing project

Applying the style changes hundreds of files at once. In a commit of its own, listed in `.git-blame-ignore-revs`,
`git blame` keeps showing who wrote each line rather than that commit.

1. Remove what the standard replaces: the project's PHP-CS-Fixer and PHPStan configurations (keep what is its own, to
   bring to the new ones) and, from its `require-dev`, the tools the standard brings at its versions
   ([Installation](../README.md#installation)); Composer only warns about those the project does not have. Then install the standard ([Installation](../README.md#installation)) and add the two config
   files ([Configuration](../README.md#configuration)):

   ```bash
   composer remove --dev friendsofphp/php-cs-fixer kubawerlos/php-cs-fixer-custom-fixers phpstan/phpstan phpstan/extension-installer \
       phpstan/phpstan-deprecation-rules phpstan/phpstan-strict-rules phpstan/phpstan-beberlei-assert \
       shipmonk/phpstan-rules spaze/phpstan-disallowed-calls symplify/phpstan-rules
   composer require --dev kibanly/coding-standard
   ```

2. Set `require.php` of `composer.json` to the PHP of the project's container (`^8.5`): the set modernises the code
   up to PHP 8.5 and the newest PHPUnit, whatever the project's `composer.json` says.
3. Commit that, then apply the style and commit only what it changed, once the tests pass: the risky rules of
   PHP-CS-Fixer (`call_user_func()` for a direct call, `declare(strict_types=1)`...) change code, not only its
   format. Run PHPStan too before committing. In a project whose tests were in camelCase or had the `test` prefix, run `php-cs-fixer fix`
   twice: the first run names the data providers after the test before it is in snake_case and without the prefix
   (`provide_itAddsTheLines_cases`), the second renames them (`provide_it_adds_the_lines_cases`).
   A `#[Depends('test_creates')]` attribute is not renamed with its test (a `@depends` in the PHPDoc is): fix it by
   hand. A public method of a test class whose name starts with `test` is taken as a test, though it is a helper
   (`tester()`): rename it before. `assertEquals()` becomes `assertSame()`, so a test that compared two equal objects
   that are not the same instance, or `1` with `'1'`, fails: compare their values.

   ```bash
   bin/php-cs-fixer fix
   git commit -am "style: apply the Kibanly coding standard"
   ```

4. List that commit in `.git-blame-ignore-revs`, in the project's root. GitHub reads it by itself; git, once
   configured:

   ```bash
   git rev-parse HEAD >> .git-blame-ignore-revs
   git add .git-blame-ignore-revs && git commit -m "chore: ignore the coding standard's commit in git blame"
   git config blame.ignoreRevsFile .git-blame-ignore-revs
   ```

5. Fix by hand what PHPStan still reports, in commits of their own.
6. Remove the ignores of identifiers the standard does not report, or regenerate the baseline: with
   `reportUnmatchedIgnoredErrors` an ignore that matches nothing fails the analysis. They are those of the packages it
   replaces: `shipmonk.*`, `symplify.*`, `ergebnis.*`, and those of spaze/phpstan-disallowed-calls (`disallowed.function`,
   `disallowed.method`, `disallowed.class`, `disallowed.namespace`...), whose groups are now the standard's
   ([Disallowed calls](phpstan.md#disallowed-calls): `disallowed.debug`, `disallowed.unsafe`...). Each `@phpstan-ignore` in the
   code says why, in brackets after the identifier (`reportIgnoresWithoutComments`); the `ignoreErrors` of
   `phpstan.dist.neon` are not checked.
