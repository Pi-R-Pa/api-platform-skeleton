# API Platform Skeleton — Frontend (pwa/)

> Interface web de référence pour le skeleton API Platform, construite avec Next.js et Material Design (MUI).
>
> Ce dossier est issu du skeleton **API Platform 4.3** et fournit un point de départ prêt à customiser.

## Stack technique

| Composant | Technologie |
|---|---|
| Framework | Next.js 15 (React 19) |
| Rendu | SSR/SSG (site vitrine) + CSR (application authentifiée) |
| Styling | Material Design (MUI v9) |
| Auth | JWT (stocké côté serveur via cookies httpOnly) |
| Push web (roadmap) | Web Push API (VAPID) — clé exposée, service worker à implémenter |
| API | Consommation de l'API REST exposée par le backend `api/` |

## Stratégie de rendu

Le frontend est divisé en deux zones aux exigences distinctes :

### Site vitrine (public, SSR/SSG)

Pages de présentation à destination des moteurs de recherche et des agents IA. Pré-rendues côté serveur pour un SEO et un GEO (Generative Engine Optimization) optimaux.

- Landing pages personnalisables par persona
- Structured data JSON-LD, sitemap, meta Open Graph
- Core Web Vitals optimisés
- Aucune authentification requise

### Application métier (authentifiée, CSR)

Toutes les pages derrière le login (dashboard, fonctionnalités métier, paramètres). Rendu client uniquement — pas de SSR nécessaire, aucun besoin d'indexation.

- Navigation SPA-like (React Query + transitions)
- Données chargées dynamiquement via l'API
- Protégée par JWT

---

## Prérequis

- Node.js ≥ 20
- pnpm ≥ 9 (ou npm / yarn)

En développement, le frontend tourne dans le conteneur Docker — aucune installation locale n'est requise. Les commandes ci-dessous s'appliquent si vous souhaitez travailler hors Docker.

---

## Démarrage (dev)

### Via Docker Compose (recommandé)

Le frontend est inclus dans le `compose.yaml` à la racine du projet. Il démarre automatiquement avec :

```bash
docker compose up -d
```

Le frontend est accessible sur **https://localhost/** (proxifié par Caddy depuis le service `pwa:3000` — aucun port 3000 n'est exposé sur l'hôte en environnement par défaut).

### En local (sans Docker)

```bash
cd pwa
pnpm install
pnpm dev
```

---

## Variables d'environnement

Copier `.env.local.example` en `.env.local` et renseigner les valeurs :

```bash
cp .env.local.example .env.local
```

| Variable | Description | Exemple |
|---|---|---|
| `NEXT_PUBLIC_API_URL` | URL de base de l'API (sans suffixe `/api` — les endpoints sont concaténés par `lib/api.ts`) | `https://localhost` |
| `NEXT_PUBLIC_GOOGLE_CLIENT_ID` | Client ID OAuth Google (SSO) | — |
| `NEXT_PUBLIC_MICROSOFT_CLIENT_ID` | Client ID OAuth Microsoft (SSO) | — |
| `NEXT_PUBLIC_VAPID_KEY` | Clé publique VAPID pour les notifications web push (roadmap) | — |

> Les variables préfixées `NEXT_PUBLIC_` sont exposées côté client (navigateur). Ne jamais y mettre de secrets.

---

## Build de production

```bash
pnpm build
pnpm start
```

En production, le build est réalisé dans le pipeline CI/CD (GitHub Actions) et packagé dans une image Docker déployée via Helm sur Kubernetes.

---

## Structure

```
pwa/
├── pages/                # Pages Router Next.js
│   ├── _app.tsx          # ThemeProvider MUI v9 + QueryClient
│   ├── index.tsx         # Page d'accueil (site vitrine, SSR)
│   ├── auth/             # Login, inscription, vérification email, callbacks SSO
│   └── admin/            # Interface d'administration (API Platform Admin)
├── components/           # Composants React réutilisables (MUI)
│   ├── common/           # Composants partagés (Layout, etc.)
│   ├── auth/             # Formulaires d'authentification
│   └── admin/            # Composants d'administration
├── lib/                  # Helpers, clients API, hooks React Query
├── config/               # Configuration applicative
├── styles/               # CSS global (reset minimal, pas de Tailwind)
├── public/               # Assets statiques
├── .env.local            # Variables d'environnement locales (gitignored)
├── next.config.js        # Configuration Next.js
└── tsconfig.json         # Configuration TypeScript
```
