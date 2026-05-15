# API Platform Skeleton — Agent Instructions

## Projet

Skeleton **API First** et **Mobile First** basé sur API Platform 4.3, destiné à servir de point de départ pour des projets assistés par IA. Fournit une authentification de référence (Identity bounded context), un site vitrine SSR/SSG et une application authentifiée CSR.

## Stack

| Couche | Technologie |
|---|---|
| Backend | PHP 8.5, Symfony 7.4, API Platform 4, FrankenPHP (worker mode) |
| Frontend | Next.js 15, MUI v9 (CSS variables), TypeScript |
| Base de données | PostgreSQL 16 |
| Cache / Sessions | Redis 7 |
| Messagerie | Symfony Messenger (CQRS) + RabbitMQ (transport async) |
| Push | Firebase Cloud Messaging (FCM) |
| Auth | JWT ED25519 (lexik/jwt-authentication-bundle) + SSO Google / Microsoft |
| Mail dev | Mailpit (http://localhost:8025) |

## Monorepo

```
api-platform-skeleton/
├── api/          # Backend Symfony/FrankenPHP
├── pwa/          # Frontend Next.js/MUI
├── helm/         # Charts Kubernetes
└── .github/      # CI/CD (GitHub Actions)
```

## Lancer le projet

```bash
docker compose up -d
```

- API : https://localhost/
- PWA : https://localhost/ (proxifiée par Caddy)
- API Docs : https://localhost/docs
- Mailer : http://localhost:8025

## Architecture — bounded contexts

Le skeleton fournit un seul bounded context d'exemple :

| Context | Statut | Responsabilité |
|---|---|---|
| **Identity** | Fourni | Utilisateurs, authentification, vérification email, SSO |
| **<YourContext>** | À ajouter | Vos contextes métier (un dossier par contexte sous `api/src/`) |

Les nouveaux contextes doivent suivre la même structure que `Identity/` (Command/, Handler/, Entity/, Resource/, Repository/, etc.).

## Principes fondamentaux

- **API First** : toutes les fonctionnalités passent par l'API avant l'UI
- **Mobile First** : interfaces conçues d'abord pour mobile
- **DDD** : entités de domaine pures avec mapping Doctrine via attributs PHP (pas de fichiers XML de mapping pour le code applicatif)
- **CQRS** : `command.bus` (sync + async) et `query.bus` (sync uniquement). Voir [`docs/adr/0001-cqrs-adoption-criteria.md`](docs/adr/0001-cqrs-adoption-criteria.md) pour la grille de décision d'adoption.
- **Multi-tenant (optionnel)** : la résolution du tenant s'effectue à chaque requête via le JWT ou le sous-domaine ; activer si votre produit en a besoin
- **Format API JSON-LD obligatoire** : pour toute création ou modification côté API, utiliser le format JSON-LD (`application/ld+json`) pour les payloads, exemples et tests
- **Convention d'identifiants** : utiliser `uuid` au lieu de `id` pour les identifiants (code, DTO, payloads API, schéma SQL, tests et documentation). Objectif : ne jamais utiliser d'identifiants incrémentaux (auto-increment), mais uniquement des identifiants uniques non séquentiels (UUID / hash unique).

## Skills

- `docker-php-commands` : exécuter toutes les commandes PHP/Composer via `docker compose exec php <command>`.
	- Fichier : `.github/skills/docker-php-commands/SKILL.md`
- `docker-pwa-commands` : exécuter toutes les commandes Node.js/npm/pnpm/npx et tooling frontend via `docker compose exec pwa <command>`.
	- Fichier : `.github/skills/docker-pwa-commands/SKILL.md`
- `php-cs-fixer-postwrite` : appliquer PHP CS Fixer après écriture/édition de fichiers PHP côté API (style aligné sur `api/.php-cs-fixer.dist.php`).
	- Fichier : `.github/skills/php-cs-fixer-postwrite/SKILL.md`
