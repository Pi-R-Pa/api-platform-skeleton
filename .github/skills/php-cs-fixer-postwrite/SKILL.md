---
name: php-cs-fixer-postwrite
description: 'Apply PHP CS Fixer after writing or editing PHP code in the API. Use when you finish PHP changes and need style compliance with api/.php-cs-fixer.dist.php before tests or commit.'
argument-hint: 'Optional: changed file paths to fix first (example: src/Foo.php tests/Unit/FooTest.php)'
user-invocable: true
---

# PHP CS Fixer Post-Write

## When To Use
- You created or edited PHP files in the API.
- You need formatting aligned with the project style reference.
- You want to run lint/tests/commit on already formatted code.

## Style Source Of Truth
- Always use `api/.php-cs-fixer.dist.php` as the style reference.
- Do not rely on editor defaults or personal formatting preferences.

## Procedure
1. If specific files changed, run fixer on those files first:

```bash
docker compose run --rm php vendor/bin/php-cs-fixer fix --config=api/.php-cs-fixer.dist.php --path-mode=intersection <file1> <file2>
```

2. If many files changed or paths are unknown, run on the API codebase:

```bash
docker compose run --rm php vendor/bin/php-cs-fixer fix --config=api/.php-cs-fixer.dist.php api
```

3. Optionally verify without modifying files:

```bash
docker compose run --rm php vendor/bin/php-cs-fixer fix --dry-run --diff --config=api/.php-cs-fixer.dist.php api
```

4. Continue with quality checks (PHPStan/tests) only after fixer has been applied.
