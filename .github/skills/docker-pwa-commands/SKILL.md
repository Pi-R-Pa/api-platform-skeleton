---
name: docker-pwa-commands
description: 'Run Node.js, npm, pnpm or frontend tooling commands in the project. Always use docker compose exec pwa <command> — never run node, npm, pnpm or npx directly on the host.'
argument-hint: 'The Node.js or package manager command to run (example: pnpm install, pnpm run build, npx vitest)'
user-invocable: true
---

# Docker PWA Commands

## Rule

**Never run `node`, `npm`, `pnpm`, or `npx` directly on the host.**
All frontend commands MUST be prefixed with `docker compose exec pwa`.

## Examples

| Intent | Command |
|---|---|
| Install dependencies | `docker compose exec pwa pnpm install` |
| Start dev server | `docker compose exec pwa pnpm run dev` |
| Production build | `docker compose exec pwa pnpm run build` |
| Run Vitest tests | `docker compose exec pwa pnpm run test` |
| Run Playwright e2e | `docker compose exec pwa pnpm exec playwright test` |
| Add a package | `docker compose exec pwa pnpm add package-name` |
| Add a dev package | `docker compose exec pwa pnpm add -D package-name` |
| Remove a package | `docker compose exec pwa pnpm remove package-name` |
| Type-check | `docker compose exec pwa pnpm run type-check` |
| Lint | `docker compose exec pwa pnpm run lint` |
| Run arbitrary node script | `docker compose exec pwa node scripts/foo.js` |

## Procedure

When asked to run any Node.js or frontend tooling command:

1. Wrap the command:
```bash
docker compose exec pwa <command>
```

2. Working directory is already `/app` inside the container — no `cd` needed.

3. If the container is not running, start it first:
```bash
docker compose up -d
```

4. Prefer `exec` over `docker compose run --rm pwa` when the container is already running.
