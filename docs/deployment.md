# Déploiement production

L'application gère les deux environnements :

- développement local : `config/app_local.php` (déjà ignoré par Git) ou
  `config/.env`, créé à partir de `config/.env.example` ; ce dernier est chargé
  automatiquement lorsque la dépendance de développement est installée ;
- production : variables configurées dans l'environnement PHP-FPM / le panneau
  d'hébergement, selon `config/.env.production.example`. Ne pas déposer de
  fichier `.env` ni de secret dans le répertoire public.

Pour l'hébergement Git-only de `orbit.0xcafe.fr`, `config/app_production.php`
est chargé automatiquement pour ce nom de domaine et les dépendances Composer
sont également versionnées. Le dépôt doit impérativement rester privé : cette
configuration contient les identifiants de la base. Si l'accès au dépôt change,
faire tourner immédiatement le mot de passe MySQL et la clé `Security.salt`.

## Production orbit.0xcafe.fr

Configurer les valeurs suivantes dans l'environnement du site :

| Variable | Valeur |
| --- | --- |
| `DEBUG` | `false` |
| `APP_FULL_BASE_URL` | `https://orbit.0xcafe.fr` |
| `SESSION_COOKIE_SECURE` | `true` |
| `DATABASE_HOST` | `ndmsfrforbit.mysql.db` |
| `DATABASE_PORT` | `3306` |
| `DATABASE_USERNAME` | `ndmsfrforbit` |
| `DATABASE_NAME` | `ndmsfrforbit` |
| `DATABASE_PASSWORD` | mot de passe transmis séparément (secret) |
| `SECURITY_SALT` | nouvelle valeur aléatoire, propre à la production |

Le compte MySQL indiqué est compatible avec MySQL 8.4. L'application utilise
`utf8mb4`, UTC et le driver MySQL de CakePHP.

Le virtual host doit servir le dossier `webroot/` du projet, utiliser PHP 8.4
avec les extensions `pdo_mysql`, `intl`, `mbstring` et `openssl`, et forcer
HTTPS pour `orbit.0xcafe.fr`.

Après déploiement, exécuter les mises à jour de base via
`https://orbit.0xcafe.fr/update.php` puis retirer ou protéger cet accès selon
la politique d'exploitation.

## WebAuthn / clés d’accès

WebAuthn utilise `APP_FULL_BASE_URL` comme origine de confiance et son nom
d’hôte comme RP ID. En local, utiliser `https://orbit.local` ; en production,
utiliser exclusivement `https://orbit.0xcafe.fr`. Une clé enregistrée sur un
RP ID ne peut pas être utilisée sur l’autre environnement, ce qui est attendu.

WebAuthn exige un contexte navigateur sécurisé. `http://orbit.local` ne suffit
pas (l’exception HTTP des navigateurs concerne `localhost`, pas les domaines
`.local`). Le vhost Apache local doit donc écouter sur 443 avec un certificat
de développement approuvé par macOS, rediriger le port 80 vers HTTPS, puis
définir `APP_FULL_BASE_URL=https://orbit.local`. Sans cela, l’authentification
par code e-mail reste utilisable mais le navigateur masque l’API WebAuthn.

Le déploiement doit inclure les dépendances Composer, notamment
`web-auth/webauthn-lib`, et la migration `sql/6.sql`. Après mise à jour :

1. ouvrir `https://orbit.0xcafe.fr/update.php` et vérifier que `6.sql` est appliqué ;
2. vérifier que le certificat TLS est valide et que toutes les requêtes HTTP sont redirigées vers HTTPS ;
3. se connecter par code e-mail, ouvrir « Mon compte » et enregistrer une clé ;
4. se déconnecter puis tester « Connexion via clé d’accès » ;
5. contrôler `logs/error.log` et `logs/debug.log` pour les événements WebAuthn.

Les défis sont stockés en session, consommés une seule fois et expirent après
cinq minutes. La vérification utilisateur est obligatoire. Les ajouts,
suppression et connexions par clé sont journalisés sans enregistrer les clés
publiques ni les réponses brutes dans les logs.
