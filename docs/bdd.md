# Orbit - Schéma base de données

## Objectif

Définir un socle SQL simple et cohérent pour :

- l'organisation de l'entreprise
- la gestion des projets
- l'arborescence des activités
- la charge mensuelle des activités mono-rôle
- les jalons

Le modèle doit rester lisible et évolutif.
La base cible est MySQL, utilisée via CakePHP 5 et ses migrations.
La base locale de développement s'appelle `orbit` et utilise l'utilisateur MySQL `orbit`.

## Mises à jour incrémentales

Les changements SQL sont appliqués par fichiers incrémentaux dans le dossier `sql/`.

Règles :

- chaque changement SQL requis par le code doit créer un nouveau fichier `N.sql`
- `N` est un entier strictement croissant
- les fichiers sont exécutés dans l'ordre numérique par `webroot/update.php`
- la version appliquée est stockée localement dans `sql/current.ini`
- `sql/current.ini` n'est pas versionné
- si la base n'est pas vide et qu'aucune version courante n'existe, l'outil demande confirmation avant le premier lancement

## Choix de modélisation

- identifiants techniques en `BIGINT` auto-incrémentés ou équivalent
- dates de structure en `DATE`
- granularité mensuelle représentée par une clé mois
- valeurs de charge en décimal
- contraintes fortes sur les relations parent/enfant

## Référentiel organisationnel

### `departments`

Champs :

- `id`
- `name`
- `code`
- `responsible_user_id`
- `created_at`
- `updated_at`

Contraintes :

- `name` obligatoire
- `code` unique
- `responsible_user_id` nullable

### `services`

Champs :

- `id`
- `department_id`
- `name`
- `responsible_user_id`
- `created_at`
- `updated_at`

Contraintes :

- `department_id` obligatoire
- `name` obligatoire
- un service appartient à un seul département

Index :

- `(department_id)`
- `(responsible_user_id)`

### `teams`

Champs :

- `id`
- `department_id`
- `service_id`
- `name`
- `created_at`
- `updated_at`

Contraintes :

- `department_id` nullable
- `service_id` nullable si `department_id` est renseigné
- une équipe doit être rattachée soit à un service, soit directement à un département
- `name` obligatoire
- si `service_id` est renseigné, le département de l'équipe est celui du service
- si `service_id` est renseigné, `department_id` doit être nul
- si `service_id` est nul, `department_id` est obligatoire

Index :

- `(department_id)`
- `(service_id)`

### `users`

Champs :

- `id`
- `first_name`
- `last_name`
- `email`
- `start_date`
- `end_date`
- `created_at`
- `updated_at`

Contraintes :

- `email` unique
- `start_date` nullable mais recommandé
- `end_date` nullable

### `user_permissions`

Rôle applicatif one-to-one des utilisateurs.
Les responsabilités métier ne sont pas portées ici : elles sont définies sur les départements et les services via `responsible_user_id`, car un même utilisateur peut gérer plusieurs départements ou services.

Champs :

- `id`
- `user_id`
- `role`
- `scope_level`
- `department_id`
- `service_id`
- `manager_visibility`
- `created_at`
- `updated_at`

Contraintes :

- `user_id` obligatoire
- `role` obligatoire
- `scope_level` nullable pour un `admin`
- `department_id` nullable
- `service_id` nullable
- `manager_visibility` nullable sauf pour un `manager`

Types suggérés pour `role` :

- `viewer_only`
- `manager`
- `admin`

Types suggérés pour `scope_level` :

- `service`
- `department`
- `society`

Types suggérés pour `manager_visibility` :

- `own_and_below`
- `include_parent`
- `global`

Règles :

- un utilisateur possède au plus un rôle applicatif
- un `viewer_only` peut consulter selon les règles de visibilité retenues
- un `manager` peut gérer selon les responsabilités déclarées sur les départements et services
- un `admin` a tous les droits
- les colonnes de périmètre historiques peuvent rester nulles dans l'administration métier
- `manager_visibility` définit la visibilité supplémentaire d'un `manager`

Index :

- `(user_id)`
- `(role)`
- `(scope_level)`
- `(department_id)`
- `(service_id)`

### `user_team_assignments`

Historique d'affectation des salariés aux équipes.

Champs :

- `id`
- `user_id`
- `team_id`
- `start_month`
- `end_month`
- `occupation_percent`
- `created_at`
- `updated_at`

Contraintes :

- `user_id` obligatoire
- `team_id` obligatoire
- `start_month` obligatoire
- `occupation_percent` obligatoire
- `occupation_percent >= 0`
- `occupation_percent <= 100` au niveau ligne
- `end_month` nullable

Règles :

- un salarié peut changer d'équipe dans le temps
- un salarié peut avoir plusieurs lignes successives
- un salarié peut avoir plusieurs lignes actives sur le même mois pour des équipes différentes
- la somme des occupations d'un salarié sur un mois ne doit normalement pas dépasser 100 %
- un dépassement de 100 % ne bloque pas l'enregistrement mais doit produire une erreur visible
- si la somme des occupations d'un salarié sur un mois est inférieure à 100 %, le salarié est considéré à temps partiel
- une occupation totale inférieure à 100 % est valide

Index :

- `(user_id, start_month, end_month)`
- `(team_id, start_month, end_month)`

### `roles`

Champs :

- `id`
- `department_id`
- `name`
- `created_at`
- `updated_at`

Contraintes :

- `department_id` obligatoire
- `name` obligatoire
- les rôles sont définis uniquement au niveau département
- une équipe rattachée directement à un département utilise les rôles de ce département
- une équipe rattachée à un service utilise les rôles du département parent du service

Index :

- `(department_id)`

### `user_role_assignments`

Historique de répartition de l'occupation d'une affectation d'équipe entre des rôles.

Champs :

- `id`
- `user_team_assignment_id`
- `role_id`
- `start_month`
- `end_month`
- `allocation_percent`
- `created_at`
- `updated_at`

Contraintes :

- une affectation d'équipe peut être répartie entre plusieurs rôles
- un rôle peut appartenir à plusieurs salariés
- `user_team_assignment_id` obligatoire
- `start_month` obligatoire
- `end_month` nullable
- `allocation_percent` obligatoire
- `allocation_percent >= 0`
- `allocation_percent <= 100`
- la somme des `allocation_percent` actifs d'une affectation d'équipe sur un mois doit normalement atteindre 100 %
- une somme différente de 100 % ne bloque pas l'enregistrement mais doit produire une erreur visible

Index :

- `(user_team_assignment_id, start_month, end_month)`
- `(role_id)`
- `(user_team_assignment_id, role_id, start_month, end_month)`

## Référentiel projet

### `projects`

Champs :

- `id`
- `parent_project_id`
- `organization_level`
- `department_id`
- `service_id`
- `team_id`
- `name`
- `code`
- `description`
- `is_program`
- `has_level_skip`
- `status`
- `created_at`
- `updated_at`

Contraintes :

- `name` obligatoire
- `organization_level` obligatoire
- `is_program` boolean
- `has_level_skip` boolean
- `status` obligatoire
- `parent_project_id` nullable
- un seul parent possible
- niveau fixe après création

Types suggérés pour `status` :

- `draft`
- `active`
- `archived`

Règles d'intégrité :

- si `organization_level = society`, alors `is_program = true`
- si `organization_level != society`, alors `is_program = false`
- si `organization_level = department`, alors `department_id` obligatoire
- si `organization_level = service`, alors `service_id` obligatoire
- si `organization_level = team`, alors `team_id` obligatoire
- si `organization_level = society`, les autres clés organisationnelles doivent être nulles
- un projet racine peut n'avoir aucun parent
- un projet enfant doit référencer un parent cohérent selon la hiérarchie métier
- un projet enfant ne peut pas être rattaché à un parent situé plus bas dans la hiérarchie organisationnelle
- un saut de niveau est autorisé uniquement s'il est explicite et stocké via `has_level_skip`
- `has_level_skip = true` si au moins un niveau organisationnel est sauté entre le parent et l'enfant
- `has_level_skip = false` pour un rattachement direct ou un projet racine
- aucune justification textuelle du saut de niveau n'est stockée dans le MVP
- `status` peut valoir `active`, `archived` ou `cancelled`
- un projet `archived` est totalement en lecture seule
- un projet `cancelled` est totalement en lecture seule et ses charges ne sont pas comptées
- l’archivage ou l’annulation d’un projet racine se propage à tous ses enfants ; un enfant ne peut pas être clos seul
- les versions et rapports sont conservés lors de l’archivage ou de l’annulation
- un projet non lié à un autre projet peut être supprimé
- un projet lié à un autre projet ne peut être supprimé que par un `admin`

Index :

- `(parent_project_id)`
- `(organization_level)`
- `(department_id)`
- `(service_id)`
- `(team_id)`
- `(code)` si utilisé comme identifiant métier

### `project_versions`

Versions de planning d'un projet.

Champs :

- `id`
- `project_id`
- `name`
- `status`
- `published_at`
- `created_at`
- `updated_at`

Contraintes :

- `project_id` obligatoire
- `name` obligatoire
- `status` obligatoire
- `published_at` nullable
- une seule version publiée par projet
- une version `draft` est créée automatiquement depuis la publication lorsque le responsable commence à modifier le planning

Types suggérés pour `status` :

- `draft`
- `published`
- `archived`

Règles :

- le versioning concerne les activités, les dates d'activités, les charges, les jalons et les dépendances
- les informations de base du projet restent hors version dans le MVP
- une version `draft` est modifiable
- une version `draft` peut être supprimée
- la suppression d'une version `draft` est directe, même si elle contient des activités, charges, jalons ou dépendances
- plusieurs versions `draft` peuvent exister en parallèle pour un même projet
- une version `published` expose ses jalons publics aux projets de la même hiérarchie
- une version `published` est totalement en lecture seule
- une version `archived` est conservée en lecture seule
- une version `archived` reste visible par défaut dans l'interface
- publier une version archive la version publiée précédente ; le brouillon identique est créé à la première modification
- le `name`, `created_at` et `updated_at` permettent de distinguer les versions
- une version peut être créée depuis une version source du même projet ou sans source
- la version source peut avoir le statut `draft`, `published` ou `archived`
- si une version source est choisie à la création, ses activités, charges, jalons et dépendances sont copiés dans la nouvelle version
- les jalons copiés conservent leur identité stable pour permettre aux dépendances externes de suivre la version publiée actuelle
- si aucune version source n'est choisie, la version démarre vide
- la source de copie n'est pas conservée durablement dans le modèle

Index :

- `(project_id)`
- `(project_id, status)`

### `publication_reports`

Rapports informatifs créés automatiquement lors de la publication d'une version.

Champs :

- `id`
- `root_project_id`
- `project_id`
- `project_version_id`
- `title`
- `summary`
- `comment`
- `created_at`
- `updated_at`

Contraintes :

- `root_project_id` obligatoire
- `project_id` obligatoire
- `project_version_id` obligatoire
- `title` obligatoire
- `comment` nullable

Règles :

- le rapport est rattaché au projet racine de la hiérarchie
- tous les projets du même arbre racine peuvent lire le rapport
- le rapport liste les impacts de publication
- le rapport est créé automatiquement à chaque publication
- un commentaire de publication peut être stocké mais n'est pas obligatoire
- le rapport est informatif et ne bloque pas la publication
- le rapport et ses lignes sont non modifiables après création
- le rapport reste visible indéfiniment

Index :

- `(root_project_id)`
- `(project_id)`
- `(project_version_id)`

### `publication_report_items`

Détail des impacts dans un rapport de publication.

Champs :

- `id`
- `publication_report_id`
- `type`
- `severity`
- `message`
- `related_project_id`
- `related_activity_id`
- `related_milestone_stable_key`
- `created_at`

Contraintes :

- `publication_report_id` obligatoire
- `type` obligatoire
- `severity` obligatoire
- `message` obligatoire

Types suggérés :

- `milestone_added`
- `milestone_updated`
- `milestone_removed`
- `dependency_warning`
- `dependency_error`

Sévérités suggérées :

- `info`
- `warning`
- `error`

Index :

- `(publication_report_id)`
- `(related_project_id)`

### `activities`

Champs :

- `id`
- `project_version_id`
- `project_id`
- `parent_activity_id`
- `role_id`
- `name`
- `start_date`
- `end_date`
- `sort_order`
- `created_at`
- `updated_at`

Contraintes :

- `project_version_id` obligatoire
- `project_id` obligatoire
- `name` obligatoire
- `parent_activity_id` nullable
- `role_id` nullable
- `start_date` nullable
- `end_date` nullable
- une activité appartient à un seul projet
- une activité appartient à une seule version de planning
- une activité peut avoir des enfants

Règles :

- l'arborescence profonde existe uniquement ici
- le `sort_order` permet d'ordonner les activités au sein d'un même niveau
- les dates d'activité sont des dates précises jour/mois/année
- un jalon lié à une activité utilise le `end_date` de cette activité
- les activités n'ont pas de statut métier dans le MVP
- le système ne suit pas l'avancement des activités
- une activité chargeable possède un seul rôle via `role_id`
- une activité parente ne doit pas porter de rôle directement
- seules les activités feuilles peuvent porter des charges
- une activité parente est toujours une synthèse calculée de ses enfants
- une activité parente ne doit pas avoir de ligne dans `activity_role_loads`
- une activité déjà chargée ne doit pas recevoir d'enfant sans déplacement ou suppression préalable de ses charges

Index :

- `(project_version_id)`
- `(project_id)`
- `(parent_activity_id)`
- `(role_id)`
- `(project_id, parent_activity_id, sort_order)`
- `(start_date)`
- `(end_date)`

### `activity_role_loads`

Charge mensuelle par activité.
Le nom historique de la table peut rester `activity_role_loads`, mais le rôle métier de l'activité est porté par `activities.role_id`.

Champs :

- `id`
- `activity_id`
- `month_key`
- `load_value`
- `created_at`
- `updated_at`

Contraintes :

- `activity_id` obligatoire
- `month_key` obligatoire
- `load_value` obligatoire
- `load_value >= 0`

Règles :

- une ligne = une charge pour un mois donné
- les décimales sont autorisées
- la charge n'est pas nominative
- la charge utilise le rôle unique porté par l'activité
- la charge est autorisée uniquement si l'activité ciblée est une feuille
- la charge est autorisée uniquement si `month_key` est compris dans la période couverte par `start_date` et `end_date` de l'activité
- si les dates d'une activité changent, les charges existantes devenues hors période sont conservées et signalées en erreur

Index :

- `(activity_id, month_key)` unique recommandé
- `(month_key)`

### `milestones`

Champs :

- `id`
- `project_id`
- `project_version_id`
- `stable_key`
- `name`
- `type`
- `visibility`
- `fixed_date`
- `activity_id`
- `linked_program_milestone_id`
- `created_at`
- `updated_at`

Contraintes :

- `project_id` obligatoire
- `project_version_id` obligatoire
- `stable_key` obligatoire
- `name` obligatoire
- `type` obligatoire
- `visibility` obligatoire
- `fixed_date` nullable
- `activity_id` nullable
- `linked_program_milestone_id` nullable

Types suggérés :

- `fixed_date`
- `activity_end`

Visibilités suggérées :

- `private`
- `public`

Règles :

- un jalon fixé utilise `fixed_date` avec une date précise jour/mois/année
- un jalon lié à une activité utilise `activity_id`
- un jalon lié à une activité n'a pas de date propre : sa date effective est le `end_date` de l'activité liée
- un jalon privé est visible uniquement dans son projet
- un jalon privé ou public peut être fixe ou lié à une activité
- la visibilité contrôle uniquement la possibilité de référencer le jalon comme dépendance
- un jalon public peut être référencé par une activité du même projet ou d'un projet rattaché à la même hiérarchie
- un jalon public ne doit pas être proposé comme dépendance en dehors de sa hiérarchie de projets
- seuls les jalons publics d'une version publiée peuvent être référencés par d'autres projets
- une dépendance vers un jalon public est résolue sur la version publiée actuelle du projet source
- `stable_key` identifie le même jalon logique entre plusieurs versions d'un projet
- un nouveau jalon reçoit un nouveau `stable_key`
- un jalon recréé avec le même nom qu'un jalon absent peut réutiliser l'ancien `stable_key` uniquement après choix explicite de l'utilisateur
- supprimer un jalon utilisé comme dépendance nécessite une confirmation utilisateur
- la même hiérarchie correspond au même arbre de projets racine
- le projet racine peut être de niveau société, département, service ou équipe
- un jalon projet peut pointer vers un jalon programme via `linked_program_milestone_id`
- si un jalon projet dépasse le jalon programme associé, l'interface le signale en rouge

Index :

- `(project_id)`
- `(project_version_id)`
- `(project_id, project_version_id, stable_key)` unique recommandé
- `(activity_id)`
- `(linked_program_milestone_id)`
- `(visibility)`

### `activity_milestone_dependencies`

Lien non bloquant entre une activité et un jalon public.

Champs :

- `id`
- `activity_id`
- `source_project_id`
- `milestone_stable_key`
- `created_at`
- `updated_at`

Contraintes :

- `activity_id` obligatoire
- `source_project_id` obligatoire
- `milestone_stable_key` obligatoire
- le jalon résolu dans la version publiée actuelle du projet source doit être public
- si aucun jalon correspondant n'existe dans la version publiée actuelle, la dépendance est conservée et affichée en erreur
- le jalon référencé doit appartenir à la même hiérarchie de projets que l'activité
- la validation compare les projets racines de l'activité et du jalon
- la racine utilisée est le plus haut parent disponible, pas forcément un programme
- l'activité ne doit pas référencer un jalon de type `activity_end` lié à elle-même
- la dépendance ne doit pas créer de cycle indirect entre activités et jalons

Règles :

- une activité peut dépendre d'un jalon public
- le jalon public doit appartenir à la même hiérarchie de projets que l'activité
- la même hiérarchie correspond au même arbre de projets racine
- la racine peut être un programme société ou un projet racine de niveau département, service ou équipe
- la dépendance pointe vers le jalon équivalent dans la version publiée actuelle du projet source
- si le jalon équivalent est introuvable dans la version publiée actuelle, la dépendance reste enregistrée et devient invalide visuellement
- dans le MVP, une activité ne peut dépendre que d'un seul jalon
- la table de liaison est conservée pour permettre plusieurs dépendances dans une évolution future
- une activité ne peut pas dépendre d'un jalon qu'elle produit elle-même
- ce cas doit être empêché par la validation applicative et affiché comme une erreur
- les cycles indirects de dépendances entre activités et jalons doivent être détectés et empêchés dès le MVP
- cette dépendance sert uniquement à afficher une alerte
- le système ne déplace jamais automatiquement l'activité
- le système ne bloque jamais la saisie
- si `activity.start_date` est antérieure à la date effective du jalon, une alerte visible est affichée
- pour un jalon de type `activity_end`, la date effective est le `end_date` de l'activité liée au jalon

Index :

- `(activity_id)` unique pour le MVP
- `(source_project_id, milestone_stable_key)`
- `(activity_id, source_project_id, milestone_stable_key)` unique recommandé

## Contraintes métier globales

### Capacité équipe

La capacité équipe sur un mois se calcule à partir des affectations des salariés dans `user_team_assignments`.
La capacité doit aussi être calculable par rôle à partir de `user_role_assignments` et de `allocation_percent`.
La répartition des rôles dépend de l'affectation d'équipe, pas seulement du salarié.

Le stockage doit permettre :

- la lecture par mois
- la somme des capacités par équipe
- la somme des capacités par équipe et par rôle
- la comparaison entre la charge mensuelle d'une activité et la capacité disponible sur le rôle unique de cette activité
- la détection d'un salarié occupé à plus de 100 %, sans blocage de saisie
- la détection d'une répartition de rôles incomplète ou incohérente, sans blocage de saisie

### Charge vs capacité

- capacité = ce que l'équipe peut fournir
- charge = ce que les activités consomment
- les deux doivent être comparables à la même granularité mensuelle
- la comparaison doit se faire par rôle avant agrégation
- capacité par rôle = occupation mensuelle de l'affectation équipe multipliée par son pourcentage de répartition sur ce rôle

### Hiérarchie projet

- un projet peut avoir un parent unique
- le niveau du projet reste fixe
- un changement de niveau se fait par création d'un nouveau projet

### Activités

- les activités sont les seules entités à avoir une vraie hiérarchie profonde
- un projet peut contenir des activités et des sous-activités

## Intégrité et performances

### Contraintes recommandées

- clés étrangères sur toutes les relations
- suppression en cascade uniquement si le besoin métier est explicite
- suppression douce recommandée pour les objets principaux si l'audit est important

### Index recommandés

- toutes les colonnes de jointure
- toutes les clés de recherche fréquentes
- les colonnes temporelles utilisées dans les vues mensuelles

### Requêtes fréquentes

- charge par mois et par équipe
- charge par mois et par service
- charge par mois et par département
- liste des activités d'un projet
- arbre des activités d'un projet
- jalons d'un projet et comparaison avec jalon programme

## Convention de dates mensuelles

Pour simplifier les calculs mensuels, il est recommandé d'utiliser une clé de mois normalisée :

- format suggéré : `YYYY-MM`

Exemples :

- `2026-01`
- `2026-02`

## Points à trancher avant implémentation

- faut-il conserver un historique complet des changements de parent de projet, ou seulement l'état courant ?
- faut-il gérer la suppression douce partout, ou seulement sur les entités métier principales ?
- faut-il interdire qu'un salarié ait plusieurs lignes d'affectation qui se chevauchent sur un même mois ?
- faut-il autoriser plusieurs jalons de même type sur un même projet ?

## Prochaine étape

Définir les premiers écrans et le parcours utilisateur minimal pour le MVP.
