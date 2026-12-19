# Security policy

## Supported versions

Only the latest minor version of the latest major receives fixes.

## Reporting a vulnerability

Do not open a public issue. Report it privately through GitHub: the repository's
[Security tab → Report a vulnerability](https://github.com/kibanly/coding-standard/security/advisories/new).

The standard runs inside the projects that install it, on their developers' machines and in their CI: a report about
code it loads or writes (PHPStan's configuration computed from the project, the loaders of the Symfony kernel and of
Doctrine, the temporary files) is especially welcome. You will get an answer within a week, and the fix is released
as a patch version with a GitHub security advisory.
