# Orbit - Documentation initiale

## Objectif

Créer un logiciel de gestion de projets pour la société, avec une base simple, maintenable et évolutive.

## Pile technique visée

- Framework : CakePHP 5
- Backend : PHP 8.2 minimum
- Base de données : MySQL
- Frontend : templates serveur CakePHP, HTML, CSS, JavaScript léger

Note environnement local :

- PHP par défaut dans le terminal au moment du contrôle initial : `7.4.33`
- PHP utilisé pour Orbit en local : Homebrew `php@8.3`, version `8.3.21`
- Composer disponible : `2.8.9`
- Extensions PHP MySQL disponibles : `mysqli`, `mysqlnd`, `pdo_mysql`
- MySQL local : serveur `8.0.31`, base `orbit`, utilisateur `orbit`
- Le mot de passe MySQL local est stocké dans `config/app_local.php`, fichier ignoré par Git
- Client `mysql` non disponible dans le terminal au moment du contrôle, mais la connexion PDO MySQL fonctionne
- CakePHP local validé avec PHP `8.3.21`

## Principes de départ

- Séparer clairement l'interface, la logique métier et l'accès aux données.
- Démarrer par un noyau fonctionnel minimal avant d'ajouter des modules.
- Prévoir une structure de projet facile à faire évoluer.
- Garder une documentation courte, utile et vivante.

## Fonctions envisagées

- Gestion des utilisateurs et des rôles
- Gestion des projets
- Gestion des tâches
- Planification des charges
- Historique des actions
- Recherche et filtres
- Tableaux de bord simples

## Structure documentaire proposée

- `docs/README.md` : cadrage général
- `docs/fonctionnel.md` : besoins métier
- `docs/technique.md` : architecture et conventions
- `docs/bdd.md` : modèle de données
- `docs/api.md` : contrats d'échange si besoin

## Prochaines étapes

1. Définir le périmètre du MVP.
2. Décrire les rôles utilisateurs.
3. Lister les entités métier principales.
4. Dessiner la structure du projet PHP.
5. Préparer le schéma SQL initial.
