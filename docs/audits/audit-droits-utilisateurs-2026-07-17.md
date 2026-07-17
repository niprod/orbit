# Audit des droits utilisateurs

Date : 17 juillet 2026

Périmètre : contrôleurs CakePHP, routage, session, vues et requêtes associées aux actions exposées par l'application.
Méthode : revue statique du code ; aucune tentative d'exploitation ni modification des données.

## Conclusion

**Le contrôle d'accès ne protège pas actuellement l'application.** Une requête sans utilisateur de session est traitée comme administrateur, et n'importe quel visiteur peut choisir l'identité d'un utilisateur (y compris un administrateur) via une action publique. Les contrôles de périmètre projet, bien présents dans de nombreux contrôleurs, sont donc contournables avant même leur évaluation.

Il faut considérer l'intégrité des données et la confidentialité des données métier, RH et d'administration comme compromises tant que ces points ne sont pas corrigés.

## Modèle de droits constaté

Les permissions attendues sont stockées dans `user_permissions` : rôle `viewer_only`, `manager` ou `admin`, niveau de périmètre (société/département/service) et visibilité. Les méthodes `canViewProject()`, `canManageProject()` et `accessibleProjectsQuery()` implémentent correctement, dans l'ensemble, cette logique pour les objets projet.

Le problème est qu'aucune authentification applicative ne produit un utilisateur fiable. L'identité est seulement un entier en session, sélectionné par un formulaire visible de tous.

## Constats

| Priorité | Constat | Impact |
| --- | --- | --- |
| Critique | Absence de permission = administrateur | Tout visiteur anonyme peut lire, créer, modifier et supprimer les objets protégés par `requireAdminAccess()` ou `canAdminister()`. |
| Critique | Changement d'utilisateur non autorisé | Toute personne pouvant atteindre l'application peut se faire passer pour n'importe quel utilisateur, dont un administrateur. |
| Élevée | Écrans RH/capacité non filtrés par périmètre | Une personne ayant des droits limités voit les salariés, affectations, rôles et capacités hors de son périmètre. |
| Élevée | Écriture RH possible hors périmètre | Un responsable d'une seule entité peut modifier des affectations ou archiver/supprimer des salariés sans vérifier leur équipe/département cible. |
| Élevée | Actions projet génériques basées sur un champ optionnel | Les créations et déplacements d'activité/jalon peuvent échapper à l'autorisation du projet cible en omettant ou falsifiant `project_version_id`. |
| Moyenne | Données d'administration et référentiels exposées | Les droits, e-mails, responsables, affectations et projets liés sont consultables par URL directe. |

### C-01 — Accès anonyme assimilé à un accès administrateur

- Emplacements : `src/Controller/AppController.php:106-130`, notamment `canAdminister()` ligne 129 ; `accessibleProjectsQuery()` lignes 249-253 ; `canAccessProject()` (même fichier).
- Preuve : `currentPermission()` renvoie `null` sans utilisateur de session ou sans ligne `user_permissions`. `canAdminister()` renvoie alors `true` (`$permission === null`). Les filtres de lecture projet renvoient également la requête non filtrée dans ce cas.
- Impact : toutes les actions qui appellent `requireAdminAccess()` (utilisateurs, permissions, départements, services, affectations CRUD) deviennent accessibles sans connexion ; les projets ne sont pas filtrés ; les contrôles de gestion projet et équipe sont également court-circuités.
- Recommandation : introduire une authentification serveur ; refuser par défaut (`false`) l'absence d'identité ou de permission. Une éventuelle compatibilité « mode développement » doit être explicite, limitée à un environnement local et impossible en production.

### C-02 — Usurpation d'identité par `SessionController::switchUser`

- Emplacements : `src/Controller/SessionController.php:10-26`, formulaire dans `templates/layout/default.php:114-118`.
- Preuve : l'action POST écrit directement l'identifiant reçu dans `Orbit.currentUserId`, sans authentification, contrôle d'autorisation ni même vérification que l'utilisateur existe. La liste proposée contient les noms et e-mails de tous les utilisateurs (`AppController.php:71-79`).
- Impact : élévation de privilèges immédiate vers tout administrateur et contournement de toute séparation de périmètre. Même après correction de C-01, cette action resterait une élévation de privilèges.
- Recommandation : supprimer cette fonction hors outil de développement. En production, utiliser l'identité issue du mécanisme d'authentification. Si une impersonation est une fonction métier, la réserver à un administrateur authentifié, journaliser l'acteur et la cible, vérifier l'existence de la cible et afficher clairement l'état d'impersonation.

### E-01 — Grille des ressources : lecture globale et modification hors équipe

- Emplacements : `src/Controller/EmployeesController.php:20-68`, `71-125`, `399-493`, `496-585`; `src/Controller/AppController.php:201-215`.
- Preuve : `EmployeesController::index()` charge tous les salariés, toutes leurs équipes et leurs rôles sans filtre. `updateRoleAllocation()` vérifie seulement que l'utilisateur est responsable d'au moins un département ou service (`canFillResourceGrid()`), puis modifie l'affectation identifiée sans vérifier que son équipe est gérable par cet utilisateur. `addTeamAssignment()` et `addRoleAssignment()` vérifient la cible équipe, mais l'accès à l'employé reste global. `archive()`, `edit()` et `delete()` ne requièrent que la responsabilité d'un département quelconque et ne rattachent pas le salarié à un périmètre autorisé.
- Impact : fuite des données personnelles et de la planification RH ; modification de capacités hors périmètre ; archivage/suppression globale par un responsable local.
- Recommandation : définir une règle RH explicite (salarié visible/modifiable s'il a au moins une affectation dans un périmètre géré, ou une autre règle validée par le métier), l'appliquer à toutes les requêtes et vérifier l'équipe de l'affectation chargée avant chaque écriture. Ne jamais déduire un droit global du fait de gérer une seule entité.

### E-02 — Vue Capacité : périmètre entièrement piloté par la requête

- Emplacements : `src/Controller/CapacityController.php:13-140`, `146-225`.
- Preuve : `capacityScope()` accepte directement `department_id` et `service_id` depuis la query string ; `teamMatchesScope()` compare seulement les données à ces paramètres. Il n'y a aucun appel à `canManageTeam()`, aucune intersection avec la permission courante et les capacités RH sont ajoutées avant tout contrôle projet.
- Impact : `/capacity`, `/capacity?department_id=X` et `/capacity?service_id=X` permettent de consulter les capacités et affectations de n'importe quelle entité ; la partie projet est filtrée plus tard, mais la partie RH ne l'est pas.
- Recommandation : construire le périmètre à partir de la permission du serveur et refuser (403) toute valeur demandée hors périmètre. Filtrer les affectations en base de données, plutôt que charger puis écarter en PHP.

### E-03 — Création/déplacement d'activités et jalons : projet cible non toujours autorisé

- Emplacements : `src/Controller/ActivitiesController.php:52-103` et `112-142`; `src/Controller/MilestonesController.php:52-119`; `src/Controller/ActivityMilestoneDependenciesController.php:55-108`.
- Preuve : dans `ActivitiesController::add()` et `MilestonesController::add()`, l'autorisation n'est contrôlée que si `redirectVersionId` (issu du POST `project_version_id`) est strictement positif. En l'absence de ce champ, l'entité est enregistrée sans contrôle de son `project_id`/`project_version_id`. Dans `edit()`, le droit est vérifié sur l'objet existant, puis un projet/version cible n'est vérifié que via ce même champ de redirection ; les champs patchés peuvent donc déplacer l'objet vers un autre périmètre. Les listes de choix GET sont également globales.
- Impact : un manager autorisé sur un projet peut créer, déplacer ou rattacher des données à un projet hors de son périmètre ; des identifiants et noms hors périmètre sont révélés dans les formulaires.
- Recommandation : déterminer le projet cible depuis l'entité *après* normalisation/validation, le charger côté serveur et appeler `canManageProject()` systématiquement avant sauvegarde. À l'édition, contrôler à la fois l'objet source et la destination. Restreindre les listes aux projets/versions/activités autorisés.

### E-04 — Référentiels et administration consultables sans contrôle

- Emplacements : `src/Controller/UserPermissionsController.php:18-74`; `UsersController.php:18-42`; `DepartmentsController.php:18-105`; `ServicesController.php:18-76`; `TeamsController.php:18-43`; `EmployeeTeamAssignmentsController.php:18-45`; `EmployeeRoleAssignmentsController.php:18-45`; `UserTeamAssignmentsController.php:18-43`; `UserRoleAssignmentsController.php:18-43`; `RolesController.php:18-43`.
- Preuve : les actions `index` et `view` de ces contrôleurs ne font pas de contrôle d'accès ni de filtrage de périmètre. `UserPermissionsController::index()` rend notamment rôles, périmètres, responsables et options utilisateurs ; les vues de département/service/équipe contiennent projets, affectations ou permissions associés.
- Impact : divulgation des e-mails, organisation, responsabilités, droits des utilisateurs, présence et capacité, même si les contrôles d'écriture sont réparés.
- Recommandation : réserver l'administration des utilisateurs et permissions aux administrateurs ; documenter les référentiels intentionnellement publics, et filtrer les autres par périmètre. Protéger les URL directement, pas seulement les liens de navigation.

### E-05 — Contrôles projet : base saine, mais dépendante des défauts précédents

- Emplacements : `src/Controller/AppController.php:143-246`; `ProjectsController.php`; `ProjectVersionsController.php:40-59`; `ActivitiesController.php`; `MilestonesController.php`; `ActivityRoleLoadsController.php:21-106`; `PublicationReportsController.php`; `PublicationReportItemsController.php`.
- Observation : les listes, vues et mutations de ces ressources appellent généralement `accessibleProjectsQuery()`, `projectAccessDeniedResponse()` ou `projectManageDeniedResponse()`. C'est le bon modèle de contrôle objet.
- Limites : C-01 rend ces protections inopérantes sans permission ; E-03 laisse des voies génériques non liées de façon fiable au projet cible ; certaines listes de sélection de formulaires restent globales.
- Recommandation : conserver ce modèle, puis centraliser une politique d'autorisation par ressource afin que l'oubli d'un contrôle soit détectable en revue et testable.

## Couverture des actions

| Famille d'actions | État |
| --- | --- |
| Projets, versions, activités, jalons, dépendances, charges et rapports | Contrôles objet largement présents, mais annulés par C-01/C-02 et incomplets pour les créations/déplacements génériques. |
| Création/édition/suppression des utilisateurs, permissions, départements, services et affectations CRUD | Contrôles `requireAdminAccess()` présents sur les écritures, mais inefficaces à cause de C-01. Les lectures restent ouvertes. |
| Équipes et rôles | Vérification de périmètre présente pour les écritures ; lectures ouvertes. Les règles service/département ne sont pas homogènes. |
| Ressources et capacité | Contrôles insuffisants : lecture globale et plusieurs mutations contrôlées seulement par un droit « responsable quelque part ». |
| Session | Non sécurisée : C-02. |

## Plan de remédiation recommandé

1. **Bloquer immédiatement les accès non authentifiés** : authentification CakePHP, identité immuable issue de celle-ci, réponse 401/403 et refus par défaut dans `canAdminister()`, `canAccessProject()` et `accessibleProjectsQuery()`.
2. **Supprimer ou isoler le sélecteur d'utilisateur** : aucune identité ne doit provenir d'un champ POST contrôlé par le client.
3. **Protéger l'administration et les données RH** : garde admin systématique pour les permissions/utilisateurs ; politique de visibilité RH explicite et filtre SQL pour employés, affectations, capacités, équipes et rôles.
4. **Autoriser sur les objets réellement ciblés** : pour chaque POST/PATCH/DELETE, charger le parent cible depuis les clés persistées, contrôler source et destination, puis sauvegarder. Ne jamais utiliser un paramètre de redirection comme preuve d'autorisation.
5. **Ajouter des tests de sécurité** : accès anonyme (401/403), viewer, manager service, manager département, admin ; lecture par URL directe ; POST avec identifiants d'un autre périmètre ; tentative de déplacement d'activité/jalon ; paramètres `capacity` hors périmètre ; absence de ligne `user_permissions`.
6. **Journaliser les mutations sensibles** : acteur authentifié, cible, avant/après et date, particulièrement pour droits, personnel, affectations, projets et publications.

## Vérification de l'audit

- Revue statique des 25 contrôleurs applicatifs, du routage, du middleware, du modèle de session, des permissions SQL et des vues concernées.
- Les protections CSRF et les restrictions de méthode HTTP sont présentes pour plusieurs écritures ; elles ne remplacent pas un contrôle d'autorisation.
- Ce rapport ne comporte aucune migration SQL et ne modifie pas le code applicatif.
