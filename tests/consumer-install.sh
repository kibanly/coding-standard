#!/usr/bin/env bash
# Installs the standard as a project gets it from Packagist (the archive, without what .gitattributes leaves out) and
# runs PHP-CS-Fixer and PHPStan with the configuration of the README on tests/Fixtures/consumer. With --prefer-lowest,
# at the lowest versions the standard allows of its dependencies.
#
#   tests/consumer-install.sh [--prefer-lowest]
set -euo pipefail

library=$(cd "$(dirname "$0")/.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

step() { printf '\n\033[1;36m▸ %s\033[0m\n' "$1"; }
fail() { printf '\033[1;31m✘ %s\033[0m\n' "$1" >&2; exit 1; }

step "The archive, as Packagist serves it"
# The tracked files and the new ones not ignored: composer archive leaves out what .gitattributes marks export-ignore
mkdir "$work/source" "$work/package"
(cd "$library" && git ls-files -z --cached --others --exclude-standard | xargs -0 cp --parents -t "$work/source")
(cd "$work/source" && composer archive --format=zip --dir="$work" --file=package --quiet)
(cd "$work/package" && unzip -q "$work/package.zip")
for unwanted in tests .github .githooks gitHooks Makefile phpunit.xml.dist phpstan.dist.neon .php-cs-fixer.dist.php; do
    [[ ! -e "$work/package/$unwanted" ]] || fail "The archive has $unwanted"
done
for wanted in LICENSE README.md CHANGELOG.md SECURITY.md docs/phpstan.md composer.json src/PhpCsFixer/StandardSet.php src/PhpStan/config/rules.neon \
    src/PhpStan/config/rules-strict.neon src/PhpStan/config/extensions.php src/PhpStan/config/rules/extra.neon \
    src/PhpStan/config/support/console-application.php; do
    [[ -e "$work/package/$wanted" ]] || fail "The archive does not have $wanted"
done
echo "The archive has what a project needs and none of the library's own development files."

step "A project requires it"
cp -r "$library/tests/Fixtures/consumer" "$work/project"
cd "$work/project"
composer config repositories.standard \
    "{\"type\": \"path\", \"url\": \"$work/package\", \"options\": {\"symlink\": false, \"versions\": {\"kibanly/coding-standard\": \"1.0.0\"}}}"
composer require --dev --no-interaction --no-progress --no-update kibanly/coding-standard:^1.0
composer update --no-interaction --no-progress ${1:-}
composer show --direct
composer show | grep -E '^(friendsofphp/php-cs-fixer|phpstan/phpstan|phpstan/phpstan-[a-z-]+) '

step "PHP-CS-Fixer finds the style to fix"
set +e
vendor/bin/php-cs-fixer fix --dry-run --diff --no-interaction > "$work/cs.txt" 2>&1
status=$?
set -e
cat "$work/cs.txt"
[[ $status -eq 8 ]] || fail "PHP-CS-Fixer exited with $status, not 8 (style to fix)"
grep -qF '+        return [1][0] + self::LIMIT;' "$work/cs.txt" || fail "PHP-CS-Fixer did not apply the set"

step "PHP-CS-Fixer fixes it, and a second run finds nothing"
vendor/bin/php-cs-fixer fix --no-interaction --quiet
vendor/bin/php-cs-fixer fix --dry-run --no-interaction --quiet || fail "PHP-CS-Fixer is not idempotent"

for rules in rules.neon rules-strict.neon; do
    step "PHPStan with $rules"
    sed -i "s#src/PhpStan/config/[a-z-]*\.neon#src/PhpStan/config/$rules#" phpstan.dist.neon
    set +e
    vendor/bin/phpstan analyse --no-progress --error-format=json --memory-limit=1G > "$work/phpstan.txt"
    status=$?
    set -e
    cat "$work/phpstan.txt"
    [[ $status -eq 1 ]] || fail "PHPStan exited with $status, not 1 (errors found)"
    expected=(disallowed.debug extra.constantType extra.classSuffix)
    [[ $rules == rules-strict.neon ]] && expected+=(extra.finalClass)
    for identifier in "${expected[@]}"; do
        grep -q "\"identifier\":\"$identifier\"" "$work/phpstan.txt" || fail "PHPStan with $rules did not report $identifier"
    done
    if [[ $rules == rules.neon ]] && grep -q '"identifier":"extra.finalClass"' "$work/phpstan.txt"; then
        fail "PHPStan with rules.neon reported extra.finalClass, which only the stricter analysis has"
    fi
done

printf '\n\033[1;32mThe standard installs and runs as a project gets it.\033[0m\n'
