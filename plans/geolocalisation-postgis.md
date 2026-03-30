# Plan : Validation de proximité géographique via PostGIS

> PRD source : https://github.com/hyosua/sygma/issues/16

## Décisions architecturales

- **Routes** : `POST /api/presences/valider-qr` — inchangée
- **Schéma** : colonnes `decimal` existantes (`latitude`, `longitude`) sur `sessions_emargement` et `presences` — aucun changement de type
- **PostGIS** : activé via migration, calcul de distance via `ST_DWithin` en SQL brut dans le service
- **Docker** : image `postgis/postgis` à la place de `postgres`
- **Seuil** : constante `DISTANCE_MAX_METRES = 50` centralisée dans `EmargementService`
- **Exception** : `DistanceTropGrandeException` dans le domaine `Emargement`, HTTP 422
- **Tests** : nécessitent PostgreSQL + PostGIS (incompatible SQLite)

---

## Phase 1 : Image Docker PostGIS

**User stories** : 9

### À développer

Remplacer l'image `postgres` par `postgis/postgis` dans le `docker-compose.yml`. Aucun changement de comportement applicatif — uniquement l'infrastructure de base de données.

### Critères d'acceptation

- [ ] Le conteneur de base de données démarre sans erreur
- [ ] La connexion Laravel à la base de données fonctionne normalement
- [ ] Les migrations existantes s'exécutent sans régression

---

## Phase 2 : Migration activation PostGIS

**User stories** : 9

### À développer

Ajouter une migration Laravel qui exécute `CREATE EXTENSION IF NOT EXISTS postgis`. L'extension devient disponible pour toutes les phases suivantes.

### Critères d'acceptation

- [ ] La migration s'exécute sans erreur
- [ ] `SELECT PostGIS_Version()` retourne un résultat en base
- [ ] La migration est idempotente (`IF NOT EXISTS`)

---

## Phase 3 : Exception `DistanceTropGrandeException`

**User stories** : 2

### À développer

Créer l'exception dans le domaine `Emargement`. La méthode `render()` retourne une réponse JSON avec statut HTTP 422 et un message explicite indiquant que l'étudiant est trop éloigné.

### Critères d'acceptation

- [ ] L'exception retourne HTTP 422
- [ ] Le corps JSON contient un champ `message` explicite
- [ ] Le format est cohérent avec les autres exceptions du domaine `Emargement`

---

## Phase 4 : Constante `DISTANCE_MAX_METRES`

**User stories** : 9

### À développer

Déclarer la constante `DISTANCE_MAX_METRES = 50` dans `EmargementService`. Centralisée à un seul endroit pour faciliter les modifications futures.

### Critères d'acceptation

- [ ] La constante est déclarée dans le service
- [ ] Elle est accessible dans les tests sans valeur en dur

---

## Phase 5 : Méthode `verifierProximite()` + tests

**User stories** : 1, 5, 8

### À développer

Implémenter la méthode privée `verifierProximite()` dans `EmargementService`. Elle utilise `ST_DWithin` via `DB::selectOne()` pour comparer les coordonnées de la session et de l'étudiant. Si la distance dépasse `DISTANCE_MAX_METRES`, elle lève `DistanceTropGrandeException`.

### Critères d'acceptation

- [ ] Étudiant à moins de 50m → aucune exception
- [ ] Étudiant à plus de 50m → `DistanceTropGrandeException` levée
- [ ] Étudiant exactement à 50m → aucune exception (`ST_DWithin` est inclusif)

---

## Phase 6 : Intégration dans `validerPresenceParJeton`

**User stories** : 1, 2, 5

### À développer

Appeler `verifierProximite()` dans `validerPresenceParJeton()` avant l'enregistrement de la présence. Test end-to-end du flux complet : scan QR avec coordonnées hors zone → HTTP 422.

### Critères d'acceptation

- [ ] Un scan QR avec coordonnées trop éloignées retourne HTTP 422
- [ ] Un scan QR avec coordonnées valides enregistre la présence normalement
- [ ] Les autres flux d'émargement (validation manuelle) ne sont pas affectés

---

## Phase 7 : Skip si coordonnées étudiant nulles

**User stories** : 3, 7

### À développer

Dans `verifierProximite()`, ne pas effectuer la vérification si les coordonnées de l'étudiant sont nulles. La présence est acceptée sans validation de distance.

### Critères d'acceptation

- [ ] Scan QR sans coordonnées étudiant → présence enregistrée normalement
- [ ] Aucune exception levée dans ce cas

---

## Phase 8 : Skip si coordonnées session nulles

**User stories** : 6, 10

### À développer

Dans `verifierProximite()`, ne pas effectuer la vérification si les coordonnées de la session sont nulles. La présence est acceptée sans validation de distance.

### Critères d'acceptation

- [ ] Scan QR sur une session sans coordonnées → présence enregistrée normalement
- [ ] Aucune exception levée dans ce cas

---

## Phase 9 : Champ `geolocalisation_absente` dans la réponse

**User stories** : 4

### À développer

Ajouter le champ booléen `geolocalisation_absente` dans l'API Resource de réponse de `validerPresenceParQR`. Vaut `true` si les coordonnées de l'étudiant étaient nulles au moment du scan, `false` sinon.

### Critères d'acceptation

- [ ] Réponse avec coordonnées → `geolocalisation_absente: false`
- [ ] Réponse sans coordonnées étudiant → `geolocalisation_absente: true`
- [ ] Le champ est présent dans tous les cas de succès (HTTP 200)
