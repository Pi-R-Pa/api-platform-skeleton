# PWA — Agent Instructions

## Environnement

```bash
# Installer les dépendances (pnpm, pas npm ni yarn)
docker compose exec pwa pnpm install

# Logs dev
docker compose logs pwa -f
```

La PWA tourne sur le port 3000 du container mais est **proxifiée par Caddy** (container `php`). Elle est accessible via `https://localhost/`, pas directement sur `:3000`.

## Stack

- **Next.js 15** — Pages Router (pas App Router)
- **MUI v9** — CSS variables natives (pas Emotion)
- **TypeScript**
- **pnpm 9** comme gestionnaire de paquets

## MUI v9 — Points critiques

### Pas d'Emotion
MUI v9 utilise les CSS variables natives. Ne pas ajouter `@emotion/react` ou `@emotion/styled`.

### CssVarsProvider (pas ThemeProvider)
```tsx
// ✅ Correct — MUI v9
import { CssVarsProvider, extendTheme } from '@mui/material/styles';
const theme = extendTheme();
<CssVarsProvider theme={theme}>...</CssVarsProvider>

// ❌ À éviter — API MUI v5/v6
import { ThemeProvider, createTheme } from '@mui/material/styles';
```

### transpilePackages obligatoire
`next.config.js` doit déclarer :
```js
transpilePackages: ['@mui/material', '@mui/icons-material', '@mui/system', '@mui/utils']
```
Sans cela, Next.js échoue à résoudre les imports ESM de MUI v9 (`Directory import ... is not supported`).

### Peer dependency warning @api-platform/admin
`@api-platform/admin` (via `ra-ui-materialui`) déclare un peer `@mui/utils@"^5||^6"`. Ce warning peut être ignoré tant que les composants react-admin ne sont pas utilisés directement.

## Structure des pages

```
pages/
├── _app.tsx          # ThemeProvider MUI v9 + QueryClient
├── index.tsx         # Page d'accueil (site vitrine, SSR)
├── auth/             # Pages d'authentification (register, login, verify-email)
└── admin/            # Interface d'administration (API Platform Admin)

components/
├── common/
│   └── Layout.tsx    # QueryClientProvider (react-query)
├── landing/          # Composants du site vitrine (SSR, SEO/GEO)
├── auth/             # Composants d'authentification
└── ...               # Composants MUI par feature (CSR, app métier)

styles/
└── globals.css       # Reset CSS minimal (pas de Tailwind)
```

## Stratégie de rendu (SSR vs CSR)

| Zone | Rendu | Besoin SEO/GEO | Auth |
|---|---|---|---|
| Site vitrine (`/`, `/antiquaires`, `/garagistes`, `/agents-immobiliers`) | SSR / SSG | ✅ Oui — Google + agents IA | Non |
| Application métier (`/dashboard`, `/alerts`, `/leads`, `/settings`) | CSR | ❌ Non | Oui (JWT) |

**Site vitrine** : pages statiques pré-rendues (getStaticProps / getServerSideProps) optimisées pour le référencement classique (SEO) et le référencement auprès des agents IA (GEO — Generative Engine Optimization). Structured data JSON-LD, balises sémantiques, contenu factuel.

**Application métier** : rendu côté client uniquement, données chargées via React Query. Pas de SSR nécessaire car les pages sont protégées par authentification et ne doivent pas être indexées.

## Communication avec l'API

L'URL de base de l'API est injectée via la variable d'environnement :
```
NEXT_PUBLIC_ENTRYPOINT=http://php   # interne Docker
```

En SSR, utiliser `http://php` (résolution interne Docker). Côté client, les appels passent par le proxy Caddy (`https://localhost`).

## Commandes utiles

```bash
# Vérification TypeScript
docker compose exec pwa pnpm exec tsc --noEmit

# Lint
docker compose exec pwa pnpm run lint

# Build de production (pour tester)
docker compose exec pwa pnpm run build
```
