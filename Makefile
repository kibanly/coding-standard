## ———— Kibanly Coding Standard ————
help: ## This screen: every target and what it does
	@grep -hE '(^[a-zA-Z_-]+:.*?##.*$$)|(^## ————)' $(MAKEFILE_LIST) \
		| awk 'BEGIN {FS = ":.*?## "}{if ($$1 ~ /^##/) {name = $$0; gsub(/^## *(—)* *| *(—)* *$$/, "", name); printf "\n \033[36m▸ %s\033[0m\n", name} else printf "  \033[32m%-20s\033[0m %s\n", $$1, $$2}'
	@echo ""

install: ## composer install
	composer install

update: ## composer update
	composer update

test-unit: ## PHPUnit: the rule set and both configurations, run on fixtures as a project would
	bin/phpunit --testdox

cs: ## PHP-CS-Fixer in dry-run: shows the style diff, changes nothing
	bin/php-cs-fixer fix --no-interaction --dry-run --diff

cs-fix: ## PHP-CS-Fixer: applies the code style
	bin/php-cs-fixer fix --no-interaction --diff

phpstan: ## PHPStan with phpstan.dist.neon
	bin/phpstan analyse --no-progress --memory-limit=1G

code-check: cs phpstan test-unit ## The library's own coding standard and the tests

consumer-test: ## The package installed from its archive in a throwaway project, both tools run on it (needs network)
	tests/consumer-install.sh

consumer-test-lowest: ## The same, at the lowest versions of its dependencies
	tests/consumer-install.sh --prefer-lowest

install-hooks: ## Points git at .githooks/: each commit runs make code-check first
	./gitHooks

.PHONY: help install update test-unit cs cs-fix phpstan code-check consumer-test consumer-test-lowest install-hooks

.DEFAULT_GOAL := help
