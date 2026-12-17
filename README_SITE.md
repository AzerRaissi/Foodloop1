# FoodLoop – site vitrine + dashboard repensé

Copier le contenu de ce dossier dans votre projet Symfony (foodloop-api/), en conservant les chemins :

- public/site/        → landing, connexion, inscription, mot de passe oublié, contact, FAQ/légal
- public/dashboard/   → back-office admin redesigné (même API, mêmes fonctions)
- src/Controller/SiteController.php    → "/" redirige vers /site/
- src/Controller/ContactController.php → POST /api/contact (envoie l'email via Mailer)

Une seule modification dans config/packages/security.yaml (access_control) : ajouter `contact`
`- { path: ^/api/(auth/(login|register|forgot-password|reset-password)|health|contact), roles: PUBLIC_ACCESS }`

Puis : php bin/console cache:clear  et  http://localhost:8000/

Photos : déposez vos images dans public/site/assets/img/ sous les noms
commercant.jpg, association.jpg, client.jpg (elles s'affichent automatiquement
par-dessus les illustrations ; sans photo, l'illustration reste).
Chiffres de la landing : modifiables via data-to dans public/site/index.html (valeurs d'exemple).
