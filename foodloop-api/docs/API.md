# API FoodLoop (JSON, auth `Authorization: Bearer <JWT>`)

Erreurs : `{"error": "message"}` ; validation : `422 {"error", "violations": {champ: [messages]}}`.

## Authentification (public)
| Méthode | URL | Description |
|---|---|---|
| POST | /api/auth/register | `{email,password,nom,profil: restaurant\|association\|client,consentementRgpd:true, nomEtablissement,typeEtablissement,adresse,latitude,longitude,numeroOfficiel}` → `{token,user}` |
| POST | /api/auth/login | `{email,password}` → `{token}` |
| POST | /api/auth/forgot-password | `{email}` → 202 (email avec jeton) |
| POST | /api/auth/reset-password | `{token,password}` |
| GET | /api/health | état du service |

## Profil
GET/PUT /api/me · PUT /api/me/expo-token `{expoToken}` · GET /api/me/export (RGPD) · DELETE /api/me (anonymisation)
PUT /api/me/etablissement · POST /api/me/etablissement/logo (multipart `logo`) · POST /api/me/etablissement/justificatif (multipart `justificatif`, association)
GET /api/etablissements/{id}

## Offres
| Méthode | URL | Rôle |
|---|---|---|
| GET | /api/offres?q&categorie&type&prixMax&creneauDebut&creneauFin&lat&lng&rayon&page&limit | tous (catalogue) |
| GET | /api/offres/{id}?lat&lng | tous |
| GET | /api/mes-offres?statut | restaurant |
| POST | /api/offres | restaurant |
| PUT | /api/offres/{id} · DELETE /api/offres/{id} | propriétaire, offre DISPONIBLE |
| POST | /api/offres/{id}/dupliquer · /photo (multipart `photo`) | propriétaire |
| POST | /api/offres/{id}/signaler `{motif,description}` | tous |

Corps d'offre : `titre, description, categorie (PAIN…AUTRE), quantite, unite (KG|PORTION|PIECE), type (DON|VENTE), prix, valeurInitiale, dateExpiration, debutCreneau, finCreneau (ISO 8601), allergenes[], reserveeAuxAssociations`.

## Réservations
POST /api/offres/{id}/reserver · GET /api/reservations?statut · GET /api/reservations/recues (restaurant) ·
GET /api/reservations/{id} · POST /api/reservations/{id}/annuler · GET /api/reservations/{id}/qr (PNG) ·
POST /api/reservations/valider-retrait `{code}` (restaurant)

## Notifications
GET /api/notifications?nonLues&page · GET /api/notifications/non-lues/count · POST /api/notifications/{id}/lire · POST /api/notifications/tout-lire

## Statistiques
GET /api/stats/me?granularite=jour|semaine|mois|annee&de&a · GET /api/stats/me/export (CSV) · GET /api/stats/global (admin)

## Administration (ROLE_ADMIN)
GET /api/admin/users?q&role&statut · POST /api/admin/users/{id}/(valider|refuser|suspendre|reactiver) · GET /api/admin/users/{id}/justificatif
GET /api/admin/offres · POST /api/admin/offres/{id}/masquer
GET /api/admin/signalements · POST /api/admin/signalements/{id}/(traiter|rejeter)

## Avis & favoris (v2)
POST /api/reservations/{id}/avis `{note: 1-5, commentaire?}` (bénéficiaire, retrait validé, 1 avis / réservation) · GET /api/etablissements/{id}/avis?page&limit (note moyenne + liste)
PUT|DELETE /api/etablissements/{id}/favori (idempotent) · GET /api/me/favoris — les abonnés reçoivent une notification à chaque nouvelle offre.

## Exploitation (v2)
GET /api/health (liveness) · GET /api/health/ready (readiness : base de données, file d'échecs Messenger) · GET /api/admin/audit?page&limit (journal des actions admin)
Limitation de débit : 10 req / 15 min / IP sur register, forgot-password, reset-password ; 300 req / min / IP sur le reste → `429` + `Retry-After`.
Spécification complète : `docs/openapi.yaml` (Swagger UI : `/api-docs.html`).

## Évolutions v2.1
- **Mot de passe oublié** : `POST /api/auth/forgot-password {email}` envoie un code à 6 chiffres (15 min) ; `POST /api/auth/reset-password {email, code, password}` — 5 essais maximum.
- **Frais FoodLoop** (`app.frais_foodloop_pct`, 10 % par défaut, ventes uniquement) : l'offre expose `montantNet` (entrée : prix du commerçant), `fraisFoodloop`, `montantClient` (sortie : prix payé). La réservation stocke `montant` (payé), `fraisFoodloop` et `montantNet`. Simulateur : `GET /api/frais/simuler?prix=&quantite=`.
- **Délais** : l'offre expose `delaiRestantMinutes` et `annulationLimite`.
- **QR code** : encode une URL opaque `/r/<jeton>` (aucune donnée lisible, étiquette « FoodLoop »). Un scan ordinaire affiche seulement la page FoodLoop ; la validation (usage unique) se fait par `POST /api/reservations/valider-retrait` et renvoie une `attestation`. Les anciens codes à 8 caractères restent acceptés.
- **Signalement** : `POST /api/reservations/{id}/signaler` (bénéficiaire) en plus de `POST /api/offres/{id}/signaler` ; clients et associations uniquement, pas de doublon ouvert. Chaque réservation expose `peutNoter`, `avisDonne`, `peutSignaler`.
- **Administration** : `GET /api/admin/reservations` et `/api/admin/reservations/{id}` (détails : nom et id de l'offre…), `plateforme.fraisFoodloop` dans `GET /api/stats/global`.
- **Contrats** : `GET /api/contrat`, `POST /api/me/contrat/accepter` ; le profil (`/api/me`) expose `contrat {version, accepteLe, aJour}`.
