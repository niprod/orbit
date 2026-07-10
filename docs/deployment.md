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
