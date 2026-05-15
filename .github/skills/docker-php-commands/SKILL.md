---
name: docker-php-commands
description: 'Run PHP or Composer commands in the project. Always use docker compose exec php <command> — never run php or composer directly on the host.'
argument-hint: 'The PHP or Composer command to run (example: bin/console cache:clear, composer require vendor/package)'
user-invocable: true
---

# Docker PHP Commands

## Rule

**Never run `php` or `composer` directly on the host.**
All PHP and Composer commands MUST be prefixed with `docker compose exec php`.

## Examples

| Intent | Command |
|---|---|
| Run Symfony console | `docker compose exec php bin/console <command>` |
| Install Composer deps | `docker compose exec php composer install` |
| Require a package | `docker compose exec php composer require vendor/package` |
| Update dependencies | `docker compose exec php composer update` |
| Run PHPUnit | `docker compose exec php bin/phpunit` |
| Run PHPStan | `docker compose exec php vendor/bin/phpstan analyse` |
| Run PHP CS Fixer | `docker compose exec php vendor/bin/php-cs-fixer fix` |
| Run migrations | `docker compose exec php bin/console doctrine:migrations:migrate --no-interaction` |

## Procedure

When asked to run any PHP or Composer command:

1. Wrap the command:
```bash
docker compose exec php <command>
```

2. Working directory is already `/app` inside the container — no `cd` needed.

3. If the container is not running, start it first:
```bash
docker compose up -d
```

4. Never use `docker compose run --rm php` for one-off commands when the container is already running — prefer `exec` to reuse the running container.
