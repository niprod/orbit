# Orbit - Note technique

## Objectif technique

Construire une application web de gestion de projet simple, maintenable et évolutive, avec :

- CakePHP 5
- PHP 8.2 minimum
- une base MySQL
- une interface en templates serveur CakePHP, HTML, CSS et JavaScript léger
- une logique de planification mensuelle

Le système doit rester lisible dans le code comme dans l'interface.

## Environnement local constaté

- PHP par défaut dans le terminal au moment du contrôle initial : `7.4.33`
- PHP utilisé pour Orbit en local : Homebrew `php@8.3`, version `8.3.21`
- Composer disponible : `2.8.9`
- Extensions PHP MySQL disponibles : `mysqli`, `mysqlnd`, `pdo_mysql`
- MySQL local : serveur `8.0.31`, base `orbit`, utilisateur `orbit`
- Le mot de passe MySQL local est configuré dans `config/app_local.php`, ignoré par Git
- Client `mysql` non disponible dans le terminal au moment du contrôle, mais la connexion PDO MySQL fonctionne

CakePHP 5 nécessite PHP 8.2 minimum.
Le développement local utilise donc PHP 8.3.

Le serveur de développement CakePHP peut être lancé avec :

```bash
PHP=/opt/homebrew/opt/php@8.3/bin/php bin/cake server -H 127.0.0.1 -p 8765
```

L'application a été validée localement sur `http://127.0.0.1:8765/`.

Configuration Apache locale attendue pour `orbit.local` :

- `DocumentRoot` doit pointer vers `/Users/ergo/Sites/orbit/webroot`
- le handler PHP-FPM doit pointer vers `proxy:fcgi://127.0.0.1:9000`
- PHP-FPM `php@8.3` doit être démarré via Homebrew

Le fichier `/etc/apache2/vhosts/_orbit.conf` est possédé par `root`.
Sa modification et le redémarrage Apache nécessitent donc un accès `sudo`.

## Principes d'architecture

- séparer clairement présentation, métier et accès données
- éviter les règles métier dispersées dans l'interface
- garder les calculs de charge côté serveur
- limiter le JavaScript à l'interaction, l'affichage dynamique, la navigation et l'édition de grille
- concevoir les vues comme des projections du même modèle métier

## Concept fonctionnel à respecter

Le système repose sur deux axes différents :

1. la hiérarchie métier des projets
2. l'arborescence métier des activités

Ces deux axes doivent rester distincts.

### Projets

- un projet a un niveau fixe à la création
- niveaux possibles : équipe, service, département, société
- un projet peut avoir un parent unique
- le parent peut être changé en cas d'erreur ou de réorganisation
- le changement de parent n'est pas géré comme un historique métier de type "du jour A au jour B"
- un projet de niveau société est toujours un programme
- la hiérarchie des projets doit toujours suivre le sens descendant société, département, service, équipe
- les rattachements inverses sont interdits
- les sauts de niveau sont autorisés uniquement s'ils sont validés explicitement

### Versions de planning

- un projet possède des versions de planning
- le versioning concerne les activités, leurs dates, les charges, les jalons et les dépendances
- les informations de base du projet restent hors version dans le MVP
- une version de travail peut être modifiée sans impacter les autres projets
- plusieurs versions de travail peuvent exister en parallèle pour un même projet
- une version de travail peut être supprimée
- la suppression d'une version de travail est directe, même si elle contient des données de planning
- une version publiée expose ses jalons publics aux projets de la même hiérarchie
- une version publiée est totalement en lecture seule
- une seule version publiée doit exister à la fois pour un projet
- lorsqu'une version est publiée, l'ancienne version publiée passe au statut `archived`; une copie `draft` est créée au premier besoin de modification
- une version `archived` est conservée en lecture seule
- les versions `archived` restent visibles par défaut dans l'interface
- chaque version doit avoir un nom et des horodatages
- les dépendances externes vers des jalons publics sont résolues sur la version publiée actuelle du projet source
- les jalons doivent conserver une identité stable entre versions d'un même projet
- si un jalon attendu n'existe plus dans la version publiée actuelle, la dépendance est conservée et signalée en erreur
- une version de travail peut être créée depuis une version existante du même projet ou depuis rien
- une version source peut être `draft`, `published` ou `archived`
- la source sert uniquement au moment de la copie
- la copie est indépendante et ne garde pas de relation durable obligatoire vers sa source

### Rapports de publication

- publier une version crée automatiquement un rapport de publication
- le rapport est rattaché au projet racine de la hiérarchie
- tous les projets de la même hiérarchie peuvent lire le rapport
- le rapport liste les impacts de publication sur les jalons publics et les dépendances
- un commentaire de publication peut être stocké mais n'est pas obligatoire
- le rapport est informatif et ne bloque pas la publication
- le rapport et ses lignes sont non modifiables après création
- le rapport reste visible indéfiniment
- copier une version duplique ses activités, charges, jalons et dépendances dans une nouvelle version

### Activités

- une activité appartient à un projet
- une activité peut avoir des enfants
- les activités forment l'arbre détaillé du travail
- seules les activités portent la vraie structure hiérarchique profonde
- une activité peut avoir une date de début et une date de fin
- les dates d'activité sont précises au jour
- seules les activités feuilles peuvent porter des charges

### Interface

- l'application doit utiliser un shell visuel inspiré de Microsoft Office Web et du Fluent Design
- la barre haute doit afficher l'icône, le nom de l'application et l'utilisateur connecté
- la barre haute doit aussi intégrer, dans un premier temps, un combo-box d'utilisateur et un bouton permettant de changer dynamiquement l'utilisateur courant
- le bandeau sous la barre haute doit exposer des onglets et des actions contextuelles
- les boutons d'action métier doivent être dans le bandeau Office-like, pas dans la zone tableur
- les actions du bandeau doivent pouvoir s'appliquer à la sélection courante du tableur
- le ruban doit utiliser deux formats de commande : grand bouton vertical pour le workflow standard, petit bouton horizontal pour les actions secondaires
- les icônes du ruban doivent être des SVG inline réutilisables, cohérents avec un style Office formel, et ne doivent pas être remplacées par de simples lettres
- les états désactivés doivent griser l'icône et le texte de la commande pour éviter toute ambiguïté visuelle
- les actions qui nécessitent un formulaire doivent ouvrir une modale depuis la vue tableur
- la zone principale doit être une grille métier de type tableur quand la vue s'y prête
- l'édition de cellule doit enregistrer automatiquement les modifications sans bouton de sauvegarde global
- les vues mensuelles doivent partager le même composant mois/année que la vue `Ressources`
- un projet doit aussi servir de conteneur visuel
- une vue doit permettre d'afficher à la fois les projets et leurs activités
- la vue département doit permettre de voir les projets du département et des services associés

### Tableur métier

Le tableur n'est pas un tableur généraliste.
Il doit fournir uniquement les comportements nécessaires aux vues métier :

- colonnes fixes pour les identifiants métier importants
- colonnes mensuelles compactes
- édition inline des cellules autorisées
- fusion visuelle de cellules pour les groupes de lignes, notamment le nom du salarié
- sélection de ligne pour appliquer les actions contextuelles depuis le ruban
- totaux recalculés après modification
- états visuels par cellule : normal, en cours d'enregistrement, enregistré, erreur
- fond rouge pâle pour toute cellule invalide, incohérente ou non enregistrée

L'enregistrement automatique doit suivre le principe suivant :

1. l'utilisateur modifie une cellule
2. la valeur est validée côté client quand la règle est simple
3. la modification est envoyée au serveur
4. le serveur applique les règles métier et renvoie l'état réel de la cellule et des totaux impactés
5. la grille met à jour les cellules concernées sans recharger toute la page quand c'est possible

Le serveur reste la source de vérité.
Les calculs de capacité, de charge, de totaux et d'erreurs métier doivent être confirmés côté serveur.

### Changement dynamique d'utilisateur

Le changement dynamique d'utilisateur dans la barre haute est conservé pendant la phase de construction du MVP.
Il sert à tester rapidement les rôles applicatifs, les périmètres et les vues sans devoir se reconnecter.

Ce mécanisme doit rester identifiable comme un outil temporaire de développement ou de recette.
Il ne doit pas remplacer durablement le mécanisme normal d'authentification et de session.

## Entités principales

### Structure organisationnelle

- société
- département
- service
- équipe
- salarié
- rôle

### Pilotage projet

- projet
- activité
- jalon
- affectation de charge

### Droits utilisateurs

- le MVP prévoit trois rôles applicatifs : `viewer_only`, `manager`, `admin`
- chaque utilisateur a un seul rôle applicatif édité depuis sa fiche d'administration
- les responsabilités métier sont définies sur les départements et services via leur responsable
- un même utilisateur peut donc être responsable de plusieurs départements ou services
- un `viewer_only` peut consulter selon les règles de visibilité retenues
- un `manager` peut gérer selon les responsabilités déclarées sur les départements et services
- un `admin` a tous les droits
- un `manager` possède aussi une portée de visibilité : `own_and_below`, `include_parent` ou `global`
- les rôles applicatifs contrôlent la lecture, la gestion et la publication sans workflow d'approbation

## Modèle de données cible

### `departments`

- `id`
- `name`
- `code`
- `responsible_user_id`
- `created_at`
- `updated_at`

### `services`

- `id`
- `department_id`
- `name`
- `responsible_user_id`
- `created_at`
- `updated_at`

### `teams`

- `id`
- `department_id`
- `service_id`
- `name`
- `created_at`
- `updated_at`

Règles :

- une équipe peut être rattachée à un service
- une équipe peut être rattachée directement à un département
- si `service_id` est renseigné, le département de l'équipe est déduit du service
- si `service_id` est renseigné, `department_id` doit rester nul pour éviter la duplication
- si `service_id` est nul, `department_id` est obligatoire

### `users`

- `id`
- `first_name`
- `last_name`
- `email`
- `start_date`
- `end_date`
- `created_at`
- `updated_at`

### `user_permissions`

- `id`
- `user_id`
- `role`
- `scope_level`
- `department_id`
- `service_id`
- `manager_visibility`
- `created_at`
- `updated_at`

Règles :

- `role` peut valoir `viewer_only`, `manager` ou `admin`
- l'administration métier édite uniquement le rôle applicatif de l'utilisateur
- les colonnes de périmètre peuvent rester nulles dans ce flux
- les responsabilités de gestion sont portées par `departments.responsible_user_id` et `services.responsible_user_id`
- `manager_visibility` s'applique uniquement au rôle `manager`

### `user_team_assignments`

Historise l'affectation d'un salarié à une équipe et son occupation.

- `id`
- `user_id`
- `team_id`
- `start_month`
- `end_month`
- `occupation_percent`
- `created_at`
- `updated_at`

Règles :

- une occupation est exprimée en pourcentage
- la valeur est historisée dans le temps
- la capacité d'équipe se calcule à partir de ces affectations
- un salarié peut avoir plusieurs affectations d'équipe actives sur un même mois
- la somme mensuelle des occupations d'un salarié ne doit normalement pas dépasser 100 %
- un dépassement de 100 % ne bloque pas l'enregistrement mais doit produire une erreur visible

### `roles`

- `id`
- `department_id`
- `name`
- `created_at`
- `updated_at`

Règles :

- les rôles sont définis uniquement au niveau département
- une équipe rattachée directement à un département utilise les rôles de ce département
- une équipe rattachée à un service utilise les rôles du département parent du service

### `user_role_assignments`

- `id`
- `user_team_assignment_id`
- `role_id`
- `start_month`
- `end_month`
- `allocation_percent`
- `created_at`
- `updated_at`

Règles :

- la répartition des rôles dépend d'une affectation d'équipe
- une même personne peut donc avoir une répartition différente selon l'équipe
- la somme des répartitions actives sur une affectation d'équipe doit normalement atteindre 100 %
- une somme différente de 100 % ne bloque pas l'enregistrement mais doit produire une erreur visible

### `projects`

- `id`
- `parent_project_id` nullable
- `organization_level` enum-like
- `department_id` nullable
- `service_id` nullable
- `team_id` nullable
- `name`
- `code`
- `description`
- `is_program` boolean
- `status`
- `created_at`
- `updated_at`

Règles :

- le niveau du projet est fixé à la création
- le projet peut être racine ou rattaché à un parent unique
- `is_program` est vrai pour tout projet de niveau société
- les clés de rattachement organisationnel doivent être cohérentes avec le niveau
- un parent doit être situé au-dessus du projet enfant dans la hiérarchie organisationnelle
- un parent ne peut jamais être situé à un niveau inférieur au projet enfant
- un saut de niveau doit être identifié comme tel par la logique métier avant validation
- aucune justification textuelle du saut de niveau n'est stockée dans le MVP
- `status` peut valoir `active`, `archived` ou `cancelled`
- un projet `archived` est totalement en lecture seule
- archiver un projet supprime ses versions `draft` et `archived`
- archiver ou annuler un projet racine propage le statut aux enfants, conserve les versions et les rapports, et rend l'ensemble en lecture seule
- un projet non lié à un autre projet peut être supprimé
- un projet lié à un autre projet ne peut être supprimé que par un `admin`

### `project_versions`

- `id`
- `project_id`
- `name`
- `status`
- `published_at`
- `created_at`
- `updated_at`

Règles :

- `status` peut valoir `draft`, `published` ou `archived`
- une version `draft` est modifiable
- une version `draft` peut être supprimée
- la suppression d'une version `draft` est directe
- plusieurs versions `draft` peuvent exister en parallèle pour un même projet
- une version `published` est visible par les autres projets de la même hiérarchie
- une version `published` est totalement en lecture seule
- une version `archived` est conservée en lecture seule
- une version `archived` reste visible par défaut
- une seule version `published` est autorisée par projet
- publier une version archive la version publiée précédente ; le brouillon est créé à la première modification
- les métadonnées du projet ne sont pas versionnées dans le MVP
- une version peut être créée depuis une version source du même projet ou sans source
- la version source peut être `draft`, `published` ou `archived`
- la source n'a pas besoin d'être conservée durablement après copie

### `publication_reports`

- `id`
- `root_project_id`
- `project_id`
- `project_version_id`
- `title`
- `summary`
- `comment`
- `created_at`
- `updated_at`

Règles :

- un rapport est rattaché au projet racine de la hiérarchie via `root_project_id`
- le projet publié est identifié par `project_id`
- la version publiée est identifiée par `project_version_id`
- tous les projets du même arbre racine peuvent lire le rapport
- le rapport est créé automatiquement à chaque publication
- un commentaire de publication peut être stocké mais n'est pas obligatoire
- le rapport ne bloque pas la publication
- le rapport est non modifiable après création
- le rapport reste visible indéfiniment

### `publication_report_items`

- `id`
- `publication_report_id`
- `type`
- `severity`
- `message`
- `related_project_id`
- `related_activity_id`
- `related_milestone_stable_key`
- `created_at`

Règles :

- une ligne décrit un impact de publication
- les types peuvent couvrir les jalons ajoutés, modifiés, supprimés et les dépendances en erreur
- `severity` permet de distinguer information, alerte et erreur
- les lignes de rapport sont non modifiables après création

### `activities`

- `id`
- `project_version_id`
- `project_id`
- `parent_activity_id` nullable
- `role_id` nullable
- `name`
- `start_date`
- `end_date`
- `sort_order`
- `created_at`
- `updated_at`

Règles :

- une activité appartient à un projet
- une activité appartient à une version de planning
- une activité peut avoir des enfants
- l'arbre d'activité est la vraie hiérarchie métier détaillée
- `start_date` et `end_date` sont des dates précises jour/mois/année
- un jalon lié à la fin d'une activité utilise `end_date`
- une activité n'a pas de statut métier dans le MVP
- le système ne suit pas l'avancement des activités
- une activité chargeable possède un seul rôle
- une activité parente ne porte pas de rôle ni de charge directement
- une activité parente est toujours une synthèse calculée de ses enfants
- une activité qui possède des enfants ne peut pas avoir de charges
- une activité qui possède des charges ne peut pas recevoir d'enfant sans déplacement ou suppression préalable des charges

### `activity_role_loads`

Charge mensuelle affectée à une activité.
Le rôle utilisé pour les comparaisons charge/capacité vient de l'activité.

- `id`
- `activity_id`
- `month_key`
- `load_value`
- `created_at`
- `updated_at`

Règles :

- la charge est mensuelle
- la charge peut être décimale
- la charge ne cible pas un salarié précis
- la charge utilise le rôle unique de l'activité
- la charge ne peut être saisie que sur un mois couvert par `start_date` et `end_date` de l'activité
- si un changement de dates rend une charge existante hors période, la charge est conservée et signalée en erreur

### `milestones`

- `id`
- `project_id`
- `project_version_id`
- `stable_key`
- `name`
- `type`
- `visibility`
- `fixed_date` nullable
- `activity_id` nullable
- `linked_program_milestone_id` nullable
- `created_at`
- `updated_at`

Règles :

- un jalon peut être privé ou public
- la visibilité contrôle uniquement la possibilité de référencer le jalon comme dépendance
- un jalon privé ou public peut être fixe ou lié à une activité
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
- un jalon peut être fixé à une date précise jour/mois/année
- un jalon peut dépendre de la date de fin d'une activité
- un jalon lié à une activité n'a pas de date propre : sa date effective est `activity.end_date`
- un jalon projet peut être lié à un jalon programme
- un jalon de projet est affiché en rouge s'il dépasse le jalon programme associé

### `activity_milestone_dependencies`

- `id`
- `activity_id`
- `source_project_id`
- `milestone_stable_key`
- `created_at`
- `updated_at`

Règles :

- une activité peut dépendre d'un jalon public
- le jalon public dépendant doit appartenir à la même hiérarchie de projets que l'activité
- la dépendance est résolue vers le jalon de la version publiée actuelle du projet source
- si aucun jalon correspondant n'existe dans la version publiée actuelle, la dépendance reste enregistrée et devient invalide visuellement
- la validation compare les projets racines des deux projets concernés
- la racine utilisée est le plus haut parent disponible, pas forcément un programme
- dans le MVP, une activité ne peut dépendre que d'un seul jalon
- la table de liaison est conservée pour permettre plusieurs dépendances dans une évolution future
- une activité ne peut pas dépendre d'un jalon dont la date effective vient de sa propre `end_date`
- ce cas doit être empêché par la validation applicative et affiché comme une erreur
- les cycles indirects de dépendances entre activités et jalons doivent être détectés et empêchés dès le MVP
- la validation doit parcourir le graphe activité -> jalon dépendant -> activité productrice avant d'enregistrer une dépendance
- cette dépendance sert à l'alerte, pas à la planification automatique
- si `activity.start_date` est antérieure à la date effective du jalon, le système affiche une alerte
- pour un jalon de type `activity_end`, la date effective est la `end_date` de l'activité liée au jalon
- l'activité n'est jamais déplacée automatiquement
- la saisie n'est pas bloquée

## Calculs métier

### Capacité d'équipe

La capacité d'une équipe sur un mois = somme des occupations des salariés présents dans l'équipe sur ce mois.
La capacité doit aussi être calculable par rôle.

Exemples :

- 1 salarié à 100 % = 1,0 ETP
- 1 salarié à 80 % = 0,8 ETP
- si le salarié porte le rôle développeur, cette capacité alimente la capacité disponible du rôle développeur

Si un salarié possède plusieurs rôles, sa capacité doit être répartie entre ses rôles.
Cette répartition doit être historisée par période mensuelle.
Elle est définie par affectation d'équipe, afin de permettre une répartition différente selon l'équipe.

Exemples :

- salarié à 100 %, répartition 70 % développeur et 30 % manager : `0,7` développeur et `0,3` manager
- salarié à 80 %, répartition 50 % développeur et 50 % manager : `0,4` développeur et `0,4` manager
- salarié à 100 %, répartition 70/30 en 2026 puis 40/60 en 2027 : les calculs mensuels utilisent la répartition active sur le mois demandé
- salarié à 60 % dans une équipe A et 40 % dans une équipe B : la répartition de rôles peut être différente pour chaque affectation d'équipe

Le système doit continuer à surveiller :

- l'occupation totale du salarié pour détecter les dépassements de 100 %, sans bloquer la saisie
- la somme des répartitions de rôles par affectation d'équipe pour détecter une répartition incomplète ou incohérente, sans bloquer la saisie

### Signaux visuels

- temps partiel si occupation totale < 100 %, sans erreur
- erreur visible si occupation cumulée d'un salarié > 100 %
- rouge si charge > capacité
- vert si charge = capacité
- bleu si charge < capacité
- aucun seuil n'est appliqué

### Calcul de charge

Le calcul de charge doit être fait côté serveur pour garantir la cohérence entre les vues :

- vue projet
- vue service
- vue département
- vue société

La comparaison charge/capacité doit se faire sur le rôle unique de l'activité :

- charge mensuelle d'une activité
- rôle porté par l'activité
- capacité mensuelle disponible sur ce rôle dans l'équipe, le service ou le département concerné
- capacité de rôle calculée à partir de l'occupation mensuelle de l'affectation équipe et de sa répartition entre rôles

Une charge mensuelle est valide uniquement si son `month_key` appartient à la période couverte par les dates de l'activité.
Les changements de dates d'activité ne suppriment jamais automatiquement les charges existantes.

Les charges des vues agrégées sont calculées en remontant les charges des activités feuilles vers leurs activités parentes, leurs projets, puis les niveaux service, département et société.

## Requêtes et vues

### Vue projet

Affiche :

- le projet courant
- ses sous-projets ou projets liés dans la hiérarchie
- ses activités et sous-activités
- les colonnes figées d'arbre, rôle, dates et charge totale
- les charges par mois
- les jalons

### Vue service

Affiche :

- tous les projets du service
- les activités associées
- les charges consolidées par mois
- la capacité totale du service

### Vue département

Affiche :

- tous les projets du département et des services
- les activités associées
- les charges consolidées par mois
- la capacité totale du département

### Vue société

Affiche :

- tous les projets de l'entreprise
- les charges consolidées
- les jalons

### Vue salariés

Affiche :

- les salariés du périmètre de l'utilisateur
- les équipes de chaque salarié
- les rôles portés par salarié et par équipe
- les valeurs mensuelles d'occupation ou de répartition
- les lignes d'ajout d'équipe et de rôle
- les totaux par équipe, rôle et couple équipe / rôle

La suppression d'une ligne de rôle supprime le rôle concerné pour l'affectation d'équipe.
Si l'affectation ne contient plus aucun rôle, le salarié sort de l'équipe.

## Structure applicative proposée

La structure doit suivre les conventions CakePHP 5 :

- `webroot/` : point d'entrée web et assets publics
- `src/Controller/` : contrôleurs HTTP
- `src/Model/Table/` : accès aux tables, associations et règles de sauvegarde
- `src/Model/Entity/` : entités CakePHP
- `src/Service/` : logique métier complexe hors contrôleurs et hors tables
- `templates/` : vues serveur
- `config/` : configuration application, routes et datasources
- `plugins/` : extensions éventuelles
- `tests/` : tests automatisés
- `docs/` : documentation projet
- `sql/` : fichiers SQL incrémentaux exécutés par l'outil de mise à jour

## Mise à jour de production

Le site fournit un outil web léger pour installer ou mettre à jour la base après un déploiement :

```text
/update.php
```

Principes :

- l'outil lit les informations de connexion depuis la datasource CakePHP `default`
- les scripts SQL incrémentaux sont stockés dans `sql/`
- les scripts sont nommés `1.sql`, `2.sql`, `3.sql`, etc.
- `sql/current.ini` contient la version appliquée sur l'environnement courant
- `sql/current.ini` n'est pas versionné
- si aucune version courante n'est détectée et que la base n'est pas vide, l'outil demande une confirmation avant d'agir
- au premier lancement autorisé, l'outil vérifie que le projet CakePHP est correctement configuré
- après chaque fichier SQL appliqué, l'outil met à jour `sql/current.ini`

Règle de développement stricte :

- toute modification de structure ou de données SQL nécessaire à l'application doit créer un nouveau fichier incrémental dans `sql/`
- un fichier SQL déjà créé ne doit jamais être modifié après application
- cette règle est aussi documentée dans `AGENTS.md` pour les interventions IA

## Décisions techniques recommandées

- utiliser l'ORM CakePHP pour l'accès MySQL courant
- réserver les requêtes SQL directes aux agrégations ou validations difficiles à exprimer proprement avec l'ORM
- centraliser les règles métier complexes dans des services applicatifs
- utiliser les validations et règles de sauvegarde CakePHP pour les contraintes locales aux tables
- utiliser des transactions pour les opérations de création/modification liées
- prévoir des migrations CakePHP dès le départ
- prévoir des seeds de base pour les départements, services, équipes et rôles de départ
- garder les contrôleurs simples et orientés usage métier
- garder le JavaScript limité aux grilles mensuelles, arbres repliables, éditions inline, autosave et alertes visuelles
- exposer des endpoints ciblés pour l'enregistrement automatique des cellules de grille
- faire renvoyer par ces endpoints les erreurs et totaux recalculés nécessaires à l'interface

## Points de vigilance

- ne pas fusionner projet et activité dans le modèle de données
- ne pas traiter les vues comme des objets métier
- ne pas stocker les charges mensuelles sous forme de texte
- ne pas coder les surcharges comme des blocages fonctionnels
- ne pas rendre le parent d'un projet historisé si ce n'est pas nécessaire au métier
- ne pas remplacer les validations serveur par des validations uniquement côté client
- ne pas introduire un moteur de tableur générique si une grille métier ciblée suffit

## Prochaines étapes

1. définir le schéma SQL initial
2. définir les écrans principaux
3. définir les règles de navigation
4. installer ou activer PHP 8.2+ en local
5. préparer un MVP minimal
