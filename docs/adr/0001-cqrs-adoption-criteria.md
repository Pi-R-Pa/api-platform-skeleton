# ADR 0001 - Grille de decision pour l'adoption de CQRS

Date: 2026-05-09
Statut: Proposee
Decideurs: Equipe architecture, equipe backend API, equipe produit
Contexte: Skeleton API Platform (api Symfony, pwa Next.js)

## Contexte

Le skeleton applique deja CQRS au niveau applicatif (command.bus et query.bus), mais tous les cas d'usage ne necessitent pas le meme niveau de separation entre ecriture et lecture.

Chaque projet qui s'appuie sur ce skeleton doit pouvoir decider, contexte par contexte, du niveau d'adoption de CQRS. Nous avons besoin d'un cadre de decision simple pour:
- eviter le sur-design sur les flux CRUD simples,
- investir CQRS la ou il apporte un gain mesurable,
- aligner les choix techniques avec les contraintes produit et operationnelles.

## Probleme

Sans criteres explicites, l'equipe risque:
- d'appliquer CQRS partout (complexite inutile),
- ou de ne pas l'appliquer sur des zones a forte valeur (couplage, performance, maintenabilite).

## Decision

Adopter la grille ci-dessous pour decider, par fonctionnalite ou par bounded context, si CQRS doit etre:
- non adopte,
- adopte partiellement,
- adopte de maniere complete.

### Grille de score (5 questions)

Pour chaque question:
- 0 = non
- 1 = partiellement
- 2 = oui clairement

1. Les besoins de lecture et d'ecriture sont-ils structurellement differents ?
2. Le ratio lectures/ecritures est-il eleve (au moins 5:1) ?
3. Le domaine d'ecriture porte-t-il des invariants metier forts ?
4. La coherence eventuelle est-elle acceptable sur certaines vues de lecture ?
5. Faut-il faire evoluer/scaler lecture et ecriture de maniere independante ?

### Interpretation du score

- 0 a 3: ne pas utiliser CQRS specifique, rester sur un modele simple.
- 4 a 6: appliquer CQRS de maniere ciblee sur les cas chauds.
- 7 a 10: adopter CQRS de maniere forte (separation claire read/write).

### Garde-fous obligatoires

Meme avec un score eleve, la mise en place CQRS n'est validee que si:
- un probleme concret est observe (perf, couplage, complexite requetes, evolutivite),
- la latence de projection est monitorable,
- l'equipe peut maintenir handlers, projections, et workflows de reprise.

## Consequences

### Positives

- Decision reproductible entre squads et contexts.
- Moins de debat abstrait, plus de criteres observables.
- Reduction du risque de sur-architecture.

### Negatives

- Le scoring ajoute une etape de cadrage.
- Une application rigide de la grille peut masquer des cas particuliers.

## Application au contexte Identity (fourni)

Le bounded context `Identity` fourni dans le skeleton sert d'exemple d'application de la grille.

Evaluation:
- Q1: 1 (lectures et ecritures partagent largement le meme modele User)
- Q2: 1 (ratio modere : auth frequente, modifications occasionnelles)
- Q3: 2 (invariants forts : unicite email, verification, politiques de mot de passe, anti-abus)
- Q4: 0 (les ecrans profil/abonnement doivent refleter immediatement les changements)
- Q5: 1 (peu de pression pour scaler read et write independamment a ce stade)
- Score total: 5

Decision:
- CQRS partiel cible sur les commandes sensibles (inscription, verification email, securite, politiques anti-abus).
- Read model simplifie pour les ecrans profil/abonnement, sans projection asynchrone systematique.

> Cette evaluation est indicative. Reevaluez selon votre charge reelle et vos contraintes produit.

## Regles d'implementation minimales

Si CQRS partiel ou complet est retenu:
- Encapsuler les mutations dans des commandes explicites (intention metier).
- Garder les requetes sans effet de bord.
- Nommer les handlers selon le cas d'usage metier, pas selon la techno.
- Definir explicitement les attentes de coherence (forte vs eventuelle) par endpoint.
- Pour les endpoints API Platform de creation/modification, conserver le format JSON-LD (application/ld+json).

## Alternatives considerees

1. CQRS partout par defaut
- Rejete: cout de complexite trop eleve pour des flux simples.

2. Pas de CQRS, architecture CRUD uniforme
- Rejete: limites rapides sur domaines riches et lectures intensives.

3. Decision ad hoc sans grille
- Rejete: heterogeneite et dette de gouvernance.

## Plan de revue

- Reevaluer cette ADR tous les 3 mois ou a chaque evolution majeure de produit.
- Ajouter des metriques de suivi:
  - latence p95 des endpoints read vs write,
  - taux d'echec des commandes,
  - delai de propagation des projections (si asynchrone).

## Statut de migration

- Court terme: utiliser cette grille pour toute nouvelle epic backend.
- Moyen terme: recalibrer les scores avec les metriques de production des contexts en place.
- Long terme: harmoniser les conventions de nommage commandes/requetes dans tous les contexts.
