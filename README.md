# FoodLoop – Backend Symfony 7 (API REST pour l'app mobile)

Plateforme anti-gaspillage : restaurants / hôtels / boulangeries publient leurs invendus,
associations et clients les réservent et les récupèrent avec un code (QR).
Implémente le cahier des charges et les diagrammes (cas d'utilisation + classes annotés).

## Installation (base MySQL/MariaDB visible dans phpMyAdmin)

Prérequis : PHP ≥ 8.2 (pdo_mysql, intl, gd), Composer, MySQL/MariaDB (XAMPP, WAMP ou Docker).

```bash
./setup.sh foodloop-api          # crée le projet Symfony 7.4, installe les bundles, copie le code
cd foodloop-api
# vérifier DATABASE_URL dans .env.local (XAMPP : root sans mot de passe)
php bin/console doctrine:database:create
php bin/console make:migration
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n     # données de démo
symfony serve                                 # ou: php -S 0.0.0.0:8000 -t public
php bin/console messenger:consume scheduler_default async -vv   # worker (emails, push, expirations)
```

Sans Docker : utilisez le phpMyAdmin de XAMPP (http://localhost/phpmyadmin) → base `foodloop`.
Avec Docker : `docker compose up -d` → phpMyAdmin http://localhost:8080 (root/root), MailHog http://localhost:8025
(utiliser alors `DATABASE_URL="mysql://root:root@127.0.0.1:3306/foodloop?serverVersion=8.0.32&charset=utf8mb4"`).

Pour obtenir un fichier SQL à importer dans phpMyAdmin :
`php bin/console doctrine:schema:create --dump-sql > foodloop.sql`

Comptes de démo (mot de passe `Password123!`) : `admin@foodloop.tn`, `boulangerie@foodloop.tn`, `hotel@foodloop.tn`,
`resto@foodloop.tn`, `asso@foodloop.tn` (validée), `asso.attente@foodloop.tn` (en attente), `client@foodloop.tn`.
Code de retrait de démo : `DEMO2345` (réservation de l'association sur « Tartes aux fruits »).

## Choix de conception (d'après vos annotations rouges sur le diagramme de classes)

| Annotation | Réalisation |
|---|---|
| « App Mobile », `expoToken` | API REST JSON + JWT ; push Expo (`PUT /api/me/expo-token`) |
| `createdAt`, `updatedAt`, `isDeleted` | `TimestampableTrait` sur toutes les entités (soft delete) |
| `isRead` sur Notification | champ `isRead` + endpoints de lecture |
| `PreferenceNotification` barrée | supprimée ; notification par zone (rayon `app.notification_rayon_km`) |
| `Categorie` barrée → « enumeration » | enum `CategorieOffre` sur `Offre` |
| Types d'établissement (Restaurant, Hôtel, Traiteur…) | enum `TypeEtablissement` (+ HOTEL) |
| `Statistique` / `ParametreStatistique` barrées | calcul par requêtes agrégées (`StatsService`), coefficients dans `services.yaml` |
| `Signalement` conservé | entité + modération admin |

Écarts / ajouts à connaître : champ `Offre.valeurInitiale` (pour le « montant économisé ») ; une réservation
prend la totalité de l'offre (RG2 : une seule réservation active) ; le justificatif d'association est stocké
hors de `public/` et visible uniquement par l'admin. Le cahier excluait le push et le mobile natif en V1, mais
le diagramme prévoit `expoToken` : le push Expo est donc inclus (ignoré si aucun jeton n'est enregistré).

## Architecture

`Controller` → `Service` (OffreService, ReservationService, NotificationService, StatsService) → `Repository` → `Entity`.
DTO validés (`#[MapRequestPayload]`), `OffreVoter` (RG3/RG7), `UserChecker`, Messenger (emails/notifications asynchrones),
Scheduler (chaque minute : RG5 non-retirées, RG6 expiration, rappels, alertes d'expiration).

Règles de gestion : RG1/RG2 `ReservationService::reserver` (verrou pessimiste Doctrine) · RG3/RG7 `OffreVoter` ·
RG4 contrôle du statut d'association · RG5/RG6 `TraiterTachesPlanifieesHandler` · RG8 code unique + usage unique ·
RG9 stats sur `RECUPEREE` uniquement · RG10 `OffreDto::validate`.

Liste des endpoints : `docs/API.md`. Tests : `php bin/phpunit`.

## Version 2 – « pro » : ce qui a été ajouté

| Domaine | Contenu |
|---|---|
| Fonctionnel | **Avis & notes** des commerçants (`AvisService`, 1 avis par retrait validé), **favoris** avec notification des abonnés à chaque nouvelle offre, noms d'entités `Avis`, `Favori` |
| Sécurité | Limitation de débit (`RateLimitSubscriber`, config `rate_limiter.yaml`), en-têtes HTTP de sécurité, **journal d'audit** de toutes les actions admin (`AuditLog`, `GET /api/admin/audit`) |
| Exploitation | `GET /api/health/ready` (readiness), `Dockerfile` multi-stage (PHP 8.3-fpm), `docker-compose.prod.yml` (nginx, php-fpm, worker Messenger, migrations, MySQL, sauvegardes quotidiennes), `.env.prod.example` |
| Qualité | Tests unitaires (`AvisServiceTest`) + **tests d'intégration** (`tests/Functional`), PHPStan niveau 6, PHP-CS-Fixer, `Makefile` (`make quality`), **CI GitHub Actions** (style, analyse statique, tests sur MySQL, `composer audit`, build d'image) |
| Documentation | `docs/openapi.yaml` + Swagger UI (`/api-docs.html`) |
| Dashboard | Back-office web `/dashboard/` : KPI et graphique d'impact, classement, gestion des utilisateurs (valider/refuser/suspendre), modération des offres et signalements, journal d'audit |

**Évolutions v2.1** (détail dans `docs/API.md`) : code de sécurité à 6 chiffres pour le mot de passe oublié, frais FoodLoop (entrée/sortie), délais d'offre, QR code opaque à usage unique avec étiquette FoodLoop, signalement depuis la réservation, vue admin des réservations (bouton Détails), contrats. **Le front doit envoyer `email` + `code` à `reset-password`** (l'ancien champ `token` n'existe plus).

Mise à jour d'un projet existant : `php bin/console make:migration` (nouvelles tables `avis`, `favori`, `audit_log`) puis `doctrine:migrations:migrate`.
Dashboard : ouvrir `http://localhost:8000/dashboard/` et se connecter avec `admin@foodloop.tn`.
Qualité : `make quality` · Production : `cp .env.prod.example .env.prod` (renseigner les secrets) puis `make prod`.

## À prévoir avant la production
HTTPS (reverse proxy / certificat), vrais secrets JWT, `MAILER_DSN` réel (SPF/DKIM), restriction de `CORS_ALLOW_ORIGIN`,
supervision du worker (déjà un service `worker` en compose prod), stockage externe des sauvegardes.
Le code n'a pu être exécuté dans l'environnement de génération (Composer/Packagist inaccessible) : il a été
vérifié syntaxiquement (`php -l`) mais pas lancé contre Symfony ; corrigez d'éventuels écarts de version au premier `cache:clear`.
