# Architecture

> Schémas d'architecture au format Mermaid pour le skeleton API Platform.
>
> Ce document décrit les **patterns architecturaux** du skeleton (API First, DDD, CQRS, multi-tenant, infra Kubernetes). Les bounded contexts métier sont à définir par chaque projet qui utilise le skeleton ; seul `Identity` est fourni à titre d'exemple.

---

## 1. Vue d'ensemble — Architecture système (API First & Mobile First)

L'API REST est le **point central** de toute l'architecture. Tous les clients (web, mobile, intégrations tierces) consomment la même API.

```mermaid
graph TB
    subgraph Clients["Clients (Mobile First)"]
        direction LR
        MOBILE["📱 App mobile<br/>(iOS / Android — roadmap)"]
        PWA_APP["💻 App web<br/>(CSR — React)"]
        PWA_VITRINE["🌐 Site vitrine<br/>(SSR / SSG — SEO & GEO)"]
        INTEGRATIONS["🔌 Intégrations tierces<br/>(API Business)"]
    end

    subgraph Backend["Backend (API First)"]
        API["🚀 API REST<br/>Symfony + API Platform<br/>(FrankenPHP worker mode)"]
    end

    subgraph Data["Couche données"]
        PG[("🐘 PostgreSQL 16<br/>(mono ou multi-tenant)")]
        REDIS[("⚡ Redis 7<br/>(cache + sessions)")]
        RABBIT[("🐇 RabbitMQ 4<br/>(queues async)")]
    end

    subgraph External["Services externes"]
        FCM["🔔 Firebase Cloud Messaging"]
        MAILER["📧 Mailer SMTP"]
        GOOGLE["🔐 Google OAuth"]
        MICROSOFT["🔐 Microsoft OAuth"]
    end

    MOBILE -->|JWT + REST| API
    PWA_APP -->|JWT + REST| API
    PWA_VITRINE -->|REST public| API
    INTEGRATIONS -->|JWT + REST| API

    API --> PG
    API --> REDIS
    API --> RABBIT
    API --> FCM
    API --> MAILER
    API --> GOOGLE
    API --> MICROSOFT
```

---

## 2. Architecture frontend — SSR vs CSR

La surface frontend est divisée en deux zones aux contraintes de rendu distinctes :

```mermaid
graph LR
    subgraph Internet["Internet"]
        GOOGLE_BOT["🤖 Googlebot"]
        AI_AGENTS["🧠 Agents IA<br/>(ChatGPT, Perplexity,<br/>Google AI Overview)"]
        USER["👤 Utilisateur"]
    end

    subgraph Caddy["Caddy (reverse proxy TLS)"]
        direction TB
        ROUTE{"Route ?"}
    end

    subgraph Vitrine["Site vitrine (SSR / SSG)"]
        direction TB
        SSR["Next.js<br/>Server-Side Rendering"]
        SEO["SEO : meta, sitemap,<br/>JSON-LD, Open Graph"]
        GEO["GEO : contenu structuré,<br/>données factuelles,<br/>tableaux"]
    end

    subgraph App["Application métier (CSR)"]
        direction TB
        CSR["Next.js<br/>Client-Side Rendering"]
        AUTH["🔒 Auth JWT requise"]
        SPA["Navigation SPA-like<br/>React Query"]
    end

    GOOGLE_BOT --> ROUTE
    AI_AGENTS --> ROUTE
    USER --> ROUTE

    ROUTE -->|"Routes publiques (/, /landing/*)"| SSR
    ROUTE -->|"Routes authentifiées (/dashboard, /settings, ...)"| CSR

    SSR --> SEO
    SSR --> GEO
    CSR --> AUTH
    CSR --> SPA
```

---

## 3. Architecture backend — Couches DDD

Chaque bounded context suit une architecture en couches strictes :

```mermaid
graph TB
    subgraph API_Platform["Interface HTTP (API Platform)"]
        RESOURCE["#[ApiResource]<br/>DTOs (Resource/)"]
        PROVIDER["State Providers<br/>(lecture)"]
        PROCESSOR["State Processors<br/>(écriture)"]
    end

    subgraph Application["Application Layer (CQRS)"]
        CMD["Commands<br/>(écriture)"]
        QRY["Queries<br/>(lecture)"]
        CMD_HANDLER["Command Handlers"]
        QRY_HANDLER["Query Handlers"]
        CMD_BUS[["command.bus<br/>(sync + async)"]]
        QRY_BUS[["query.bus<br/>(sync uniquement)"]]
    end

    subgraph Domain["Domain Layer (pur PHP)"]
        ENTITY["Entities"]
        VO["Value Objects"]
        REPO_IF["Repository Interfaces"]
        EVENTS["Domain Events"]
        SERVICES["Domain Services"]
    end

    subgraph Infrastructure["Infrastructure Layer"]
        DOCTRINE["Doctrine ORM<br/>(attributs PHP)"]
        REPO_IMPL["Repository Implémentations"]
        ADAPTERS["Adapters externes<br/>(FCM, Mailer, OAuth...)"]
        SECURITY["Security<br/>(JWT, OAuth)"]
    end

    RESOURCE --> PROCESSOR
    RESOURCE --> PROVIDER
    PROCESSOR --> CMD_BUS
    PROVIDER --> QRY_BUS
    CMD_BUS --> CMD_HANDLER
    QRY_BUS --> QRY_HANDLER
    CMD_HANDLER --> CMD
    QRY_HANDLER --> QRY
    CMD_HANDLER --> ENTITY
    CMD_HANDLER --> REPO_IF
    CMD_HANDLER --> EVENTS
    QRY_HANDLER --> REPO_IF
    ENTITY --> VO
    REPO_IF -.->|implémenté par| REPO_IMPL
    REPO_IMPL --> DOCTRINE
    ADAPTERS --> SECURITY

    style Domain fill:#e8f5e9,stroke:#2e7d32
    style Application fill:#e3f2fd,stroke:#1565c0
    style Infrastructure fill:#fff3e0,stroke:#e65100
    style API_Platform fill:#fce4ec,stroke:#c62828
```

---

## 4. Bounded contexts — exemple fourni

Le skeleton ne contient qu'un seul bounded context, `Identity`, qui sert de **modèle de référence** pour les contextes métier que vous ajouterez :

| Context | Type | Responsabilité |
|---|---|---|
| **Identity** | Generic Domain | Utilisateurs, authentification, vérification email, JWT, SSO |
| *<YourContext>* | Core / Supporting | À définir selon votre produit |

Les patterns d'intégration entre contextes (Shared Kernel, Conformist, Published Language, Domain Events via Messenger) sont prêts à l'emploi — Messenger est configuré avec deux bus :

- `command.bus` : sync + async (RabbitMQ) pour les écritures
- `query.bus` : sync uniquement pour les lectures

---

## 5. Flux CQRS — Commandes et Queries

```mermaid
sequenceDiagram
    participant Client as Client (Web/Mobile)
    participant API as API Platform
    participant Bus as Messenger Bus
    participant Handler as Handler
    participant Domain as Domain Entity
    participant Repo as Repository
    participant DB as PostgreSQL
    participant Event as Domain Event

    Note over Client,Event: ── ÉCRITURE (Command) ──
    Client->>API: POST /api/resource
    API->>Bus: dispatch(Command) via command.bus
    Bus->>Handler: __invoke(Command)
    Handler->>Domain: Entity::factory() ou mutation
    Domain->>Event: record(DomainEvent)
    Handler->>Repo: save(entity)
    Repo->>DB: INSERT/UPDATE
    Handler->>Bus: dispatch(DomainEvents)
    Bus-->>Handler: async listener(s)
    API-->>Client: 201 Created (DTO)

    Note over Client,Event: ── LECTURE (Query) ──
    Client->>API: GET /api/resource/{id}
    API->>Bus: dispatch(Query) via query.bus
    Bus->>Handler: __invoke(Query)
    Handler->>Repo: findBy*(criteria)
    Repo->>DB: SELECT
    Handler-->>API: DTO result
    API-->>Client: 200 OK (JSON-LD)
```

> Pour décider d'adopter CQRS sur un nouveau contexte, voir la grille de décision dans [`adr/0001-cqrs-adoption-criteria.md`](./adr/0001-cqrs-adoption-criteria.md).

---

## 6. Infrastructure de déploiement (Kubernetes)

```mermaid
graph TB
    subgraph Internet["Internet"]
        USER["👤 Utilisateurs"]
    end

    subgraph K8s["Cluster Kubernetes"]
        subgraph Ingress["Ingress (TLS)"]
            ING["Nginx / Traefik<br/>Terminaison SSL"]
        end

        subgraph Workloads["Workloads"]
            PHP["Deployment: php<br/>(FrankenPHP worker mode)<br/>API + Caddy"]
            PWA["Deployment: pwa<br/>(Next.js)"]
            WORKER["Deployment: worker<br/>(Messenger consumer)"]
        end

        subgraph Data["Données"]
            PG[("PostgreSQL 16<br/>(mono ou multi-tenant)")]
            REDIS[("Redis 7<br/>(cache + sessions)")]
            RABBIT[("RabbitMQ 4<br/>(queues async)")]
        end

        subgraph Config["Configuration"]
            CM["ConfigMap<br/>(env non sensibles)"]
            SEC["Secret<br/>(JWT, DB, Firebase)"]
        end
    end

    subgraph Registry["Container Registry"]
        GHCR["GitHub Container<br/>Registry (GHCR)"]
    end

    USER --> ING
    ING --> PHP
    ING --> PWA
    PHP --> PG
    PHP --> REDIS
    PHP --> RABBIT
    WORKER --> PG
    WORKER --> REDIS
    WORKER --> RABBIT
    CM -.-> PHP
    CM -.-> PWA
    SEC -.-> PHP
    GHCR -.->|pull images| PHP
    GHCR -.->|pull images| PWA
```

---

## 7. Pipeline CI/CD

```mermaid
graph LR
    subgraph Trigger["Déclencheur"]
        PUSH["Push / PR"]
        TAG["Tag v*.*.*"]
    end

    subgraph CI["CI — Qualité"]
        PHPSTAN["PHPStan<br/>(niveau 8)"]
        CSFIXER["PHP-CS-Fixer<br/>(PSR-12)"]
        PHPUNIT["PHPUnit<br/>(unit + integration + contract)"]
        TSC["TypeScript<br/>(tsc --noEmit)"]
        LINT["ESLint / Next lint"]
    end

    subgraph Build["Build"]
        DOCKER_PHP["Build image PHP<br/>(FrankenPHP)"]
        DOCKER_PWA["Build image PWA<br/>(Next.js)"]
        PUSH_REG["Push → GHCR"]
    end

    subgraph CD["CD — Déploiement"]
        HELM["helm upgrade<br/>--install"]
        ROLLOUT["kubectl rollout<br/>status"]
    end

    PUSH --> CI
    TAG --> CI
    CI --> Build
    Build --> CD

    PHPSTAN --> DOCKER_PHP
    CSFIXER --> DOCKER_PHP
    PHPUNIT --> DOCKER_PHP
    TSC --> DOCKER_PWA
    LINT --> DOCKER_PWA
    DOCKER_PHP --> PUSH_REG
    DOCKER_PWA --> PUSH_REG
    PUSH_REG --> HELM
    HELM --> ROLLOUT
```

---

## 8. Stratégie multi-tenant (optionnelle)

Le skeleton est conçu pour fonctionner en **mono-tenant** par défaut mais inclut les briques nécessaires pour passer en **multi-tenant** — une base PostgreSQL par client, résolue à chaque requête à partir du JWT ou du sous-domaine.

```mermaid
graph TB
    subgraph Request["Requête HTTP"]
        JWT["JWT Token<br/>(contient tenant_id)"]
    end

    subgraph Resolution["Résolution du tenant"]
        RESOLVER["TenantResolver<br/>(middleware)"]
    end

    subgraph Connections["Connexions dynamiques"]
        FACTORY["ConnectionFactory<br/>(Doctrine)"]
        DB_A[("🐘 DB tenant A")]
        DB_B[("🐘 DB tenant B")]
        DB_C[("🐘 DB tenant C")]
    end

    subgraph Provisioning["Provisioning"]
        CREATE["Création automatique<br/>de la base"]
        MIGRATE["Exécution des<br/>migrations"]
    end

    JWT --> RESOLVER
    RESOLVER --> FACTORY
    FACTORY --> DB_A
    FACTORY --> DB_B
    FACTORY --> DB_C
    RESOLVER -->|"Premier login"| CREATE
    CREATE --> MIGRATE
```

---

## Glossaire DDD

| Terme | Signification |
|---|---|
| **Bounded Context** | Périmètre fonctionnel autonome (un dossier par contexte sous `api/src/`) |
| **Entity** | Objet du domaine avec une identité unique |
| **Value Object** | Objet immuable sans identité propre (Email, UserId, etc.) |
| **Aggregate Root** | Entité racine d'un agrégat |
| **Domain Event** | Fait métier notifiant un changement d'état (UserRegistered, EmailVerified, etc.) |
| **Repository** | Interface d'accès aux agrégats (jamais d'implémentation dans le domaine) |
| **Command** | Intention d'écriture (RegisterUser, VerifyEmail, etc.) |
| **Query** | Intention de lecture |
| **Handler** | Traite exactement une commande ou query |
| **Shared Kernel** | Code partagé entre contexts (ex. valeur d'abonnement / plan) |
| **Published Language** | Contrat d'intégration entre contexts |
