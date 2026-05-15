# API — Agent Instructions

## Environnement

```bash
# Exécuter une commande dans le container
docker compose exec php bin/console <commande>
docker compose run --rm php composer <commande>

# Logs
docker compose logs php -f
```

## Architecture DDD

```
src/
├── Identity/              # Seul contexte implémenté à ce stade
├── Alerting/              # À implémenter
├── LeadDetection/         # À implémenter
│   └── Scraping/          # Clients HTTP (ZenRows, ScraperAPI)
├── Notification/          # À implémenter
│   └── Firebase/          # Adapter FCM (push notifications)
└── Technical/             # Partagé : Security helpers, Test utilities
```

## Règles strictes

### Entités de domaine
- **Utiliser les attributs Doctrine (PHP attributes)** sur les entités (et classes persistées) — ne pas créer de mapping XML applicatif
- Value Objects immuables, un type Doctrine custom par Value Object

### API Platform
- `#[ApiResource]` uniquement sur les DTOs
- State Providers pour les opérations de lecture (remplacent DataProviders)
- State Processors pour les opérations d'écriture (remplacent DataPersisters)
- Exceptions métier mappées vers des codes HTTP dans `api_platform.yaml`
- Pour toute création ou modification d'API, utiliser JSON-LD (`application/ld+json`) pour les requêtes/réponses, exemples et tests

#### API PLatform permissions métier
- Pour les permissions métier, privilégier des voters Symfony dédiés plutôt que des expressions `security` longues et difficiles à maintenir
- Utiliser des attributs métier explicites dans les voters, par exemple `ALERT_READ`, `ALERT_EDIT`, `LEAD_VIEW`
- Pour une opération item sur une ressource existante, appeler le voter via `is_granted('<ATTRIBUTE>', object)`
- Pour une opération `POST`, utiliser `securityPostDenormalize` si la règle dépend de l'objet soumis, car l'objet n'existe pas avant dénormalisation
- Si la décision dépend de l'état avant et après modification, utiliser `previous_object` avec `securityPostDenormalize`
- Ne pas s'appuyer sur des voters pour filtrer une collection `GET` ; appliquer le filtrage dans un state provider ou une extension Doctrine
- Quand un refus post-dénormalisation doit renvoyer un vrai `403`, définir `extraProperties: ['throw_on_access_denied' => true]`
- Préférer `securityMessage` et `securityPostDenormalizeMessage` pour expliciter les refus côté API
- Dans un voter, préférer `AccessDecisionManagerInterface` à `Security::isGranted()` pour rester cohérent avec le token en cours
- Pour les performances, étendre la classe Symfony `Voter` et implémenter `supportsAttribute()` et `supportsType()` si utile
- Ajouter `securityMessage` ou `securityPostDenormalizeMessage` quand une opération API doit renvoyer un message d'accès refusé explicite.

### CQRS via Messenger
- Commands → `command.bus` (peut être async via transport `async`)
- Queries → `query.bus` (sync uniquement, jamais async)
- `default_bus: command.bus` est configuré (obligatoire avec plusieurs buses)
- **Attention** : `HandlerFailedException::getWrappedExceptions()` indexe par FQCN du handler, pas par `[0]` — utiliser `reset()` pour récupérer la première exception

### Doctrine ORM 3
- `enable_lazy_ghost_objects: true` est obligatoire (ne pas désactiver)
- `symfony/var-exporter` doit rester à `7.2.*` (v8 a supprimé `LazyGhostTrait`)
- Mapping par attributs : utiliser `enumType` (camelCase) pour les enums Doctrine quand nécessaire

### JWT
- Clés ED25519 sans passphrase dans `config/jwt/`
- `lexik_jwt_authentication.yaml` : pas de `pass_phrase`
- `getUserIdentifier()` retourne l'UUID utilisateur (pas l'email) — le sub JWT contient l'UUID
- `UserProvider::loadUserByIdentifier` gère les deux cas : UUID (refresh JWT) et email (json_login)

### Architecture Security
- `User` (domain entity) implémente directement `UserInterface` et `PasswordAuthenticatedUserInterface`
- **Pas de classe `SecurityUser` séparée** — l'entité sert directement d'utilisateur Symfony Security
- `UserProvider` reste une classe `Identity/` séparée car elle nécessite l'accès au repository (dépendance qu'une entité Doctrine ne peut pas avoir)
- `getHashedPassword()` retourne le `HashedPassword` value object (usage domaine)
- `getPassword()` retourne `?string` (interface Symfony Security — retourne `null` pour les comptes SSO sans mot de passe)

## Qualité du code

### Référence de style obligatoire
- **Référence unique de style** : `vendor/bin/php-cs-fixer` avec la configuration du projet `api/.php-cs-fixer.dist.php`
- Après toute modification de code PHP, exécuter PHP CS Fixer avant de finaliser le travail
- Ne pas utiliser de conventions de style ad hoc ni d'autres formateurs comme source de vérité

### Workflow post-écriture
- Utiliser la skill projet `php-cs-fixer-postwrite` dans `.github/skills/php-cs-fixer-postwrite/SKILL.md` pour appliquer le formatage après écriture

```bash
# PHPStan niveau 8
docker compose run --rm php composer phpstan -- --ansi

# PHP CS Fixer
docker compose run --rm php vendor/bin/php-cs-fixer fix

# Tests
docker compose run --rm php bin/phpunit
```

## Commandes utiles

```bash
# Migrations Doctrine
docker compose exec php bin/console doctrine:migrations:diff
docker compose exec php bin/console doctrine:migrations:migrate

# Cache
docker compose exec php bin/console cache:clear

# Créer les clés JWT (si absentes)
docker compose run --rm php sh -c "mkdir -p config/jwt && openssl genpkey -algorithm ed25519 -out config/jwt/private.pem && openssl pkey -in config/jwt/private.pem -pubout -out config/jwt/public.pem"
```

## Variables d'environnement clés

| Variable | Valeur dev |
|---|---|
| `DATABASE_URL` | `postgresql://app:!ChangeMe!@database:5432/app` |
| `REDIS_URL` | `redis://redis:6379` |
| `MAILER_DSN` | `smtp://mailer:1025` |
| `MESSENGER_TRANSPORT_DSN` | `doctrine://default?auto_setup=0` |
| `JWT_TTL` | `3600` |

Les secrets (`APP_SECRET`, `SCRAPER_API_KEY`, `FIREBASE_CREDENTIALS`) sont définis dans `.env.local` (non commité).

<!-- BEGIN AI_MATE_INSTRUCTIONS -->
AI Mate Summary:
- Role: MCP-powered, project-aware coding guidance and tools.
- Required action: Read and follow `mate/AGENT_INSTRUCTIONS.md` before taking any action in this project, and prefer MCP tools over raw CLI commands whenever possible.
- Installed extensions: symfony/ai-mate, symfony/ai-monolog-mate-extension, symfony/ai-symfony-mate-extension.
<!-- END AI_MATE_INSTRUCTIONS -->
