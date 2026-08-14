# Orbit - MVP

## Objectif du MVP

Livrer une première version utile du logiciel avec le minimum de fonctionnalités nécessaires pour :

- structurer l'organisation
- créer et lier les projets
- gérer les activités en arbre
- affecter un rôle unique aux activités chargeables
- saisir la charge mensuelle des activités
- visualiser les capacités et les écarts charge/capacité

Le MVP doit être exploitable rapidement par un petit groupe d'utilisateurs pilotes.

## Ce que le MVP doit faire

### Organisation

- gérer les départements
- gérer les services
- gérer les équipes
- rattacher une équipe à un service ou directement à un département
- gérer les utilisateurs
- gérer les rôles
- définir un responsable par département et par service
- affecter les ressources à une équipe avec un pourcentage d'occupation
- autoriser plusieurs affectations d'équipe sur le même mois pour un utilisateur
- répartir l'occupation de chaque affectation d'équipe entre des rôles
- historiser la répartition des rôles des utilisateurs par période mensuelle
- afficher une erreur si la répartition des rôles d'une affectation d'équipe n'atteint pas 100 % ou dépasse 100 %
- gérer trois rôles applicatifs : `Viewer Only`, `Manager`, `Admin`
- éditer le rôle applicatif directement dans la fiche utilisateur d'administration
- définir la portée de visibilité d'un `Manager`
- fournir une vue `Ressources` en tableur pour gérer les affectations équipe / rôle par mois
- permettre l'ajout et la suppression d'une ressource depuis le bandeau d'actions
- permettre la gestion des rôles et des équipes depuis des interfaces modales
- afficher les totaux par équipe, par rôle et par couple équipe / rôle
- enregistrer automatiquement les modifications de cellule sans bouton de sauvegarde global

### Projets

- créer un projet
- fixer son niveau à la création
- rattacher un projet à un parent unique
- gérer tout projet de niveau société comme un programme
- modifier le parent d'un projet
- interdire les rattachements inverses dans la hiérarchie organisationnelle
- autoriser les sauts de niveau uniquement avec validation explicite
- stocker un saut de niveau avec un simple indicateur booléen
- afficher les projets dans les vues métier
- utiliser une même logique de tableur projet pour les vues `Projet`, `Service`, `Département` et `Société`
- mélanger une structure type Microsoft Project simplifiée avec une saisie mensuelle type tableur de charge
- afficher les années et les mois en colonnes
- figer les colonnes d'arbre, de rôle, de dates et de charge totale à gauche
- afficher les lignes `Charge total`, `Charge restant` et `Charge possible` en haut du tableur
- afficher un seul projet dans `Projet`
- afficher tous les projets d'un service dans `Service`
- afficher tous les projets d'un département et de ses services dans `Département`
- afficher tous les projets et programmes dans `Société`
- gérer les statuts projet `draft`, `active` et `archived`
- créer une version de planning de travail pour un projet
- autoriser plusieurs versions de travail en parallèle pour un projet
- nommer les versions de planning pour les distinguer
- choisir une version source à copier lors de la création d'une version de travail
- autoriser la copie depuis une version de travail, publiée ou archivée, notamment pour charger une ancienne publication en brouillon
- créer une version de planning vide
- supprimer une version de travail
- supprimer directement une version de travail, même si elle contient des données de planning
- publier explicitement une version de planning
- garantir qu'une seule version de planning est publique par projet
- rendre la version publiée totalement en lecture seule
- archiver automatiquement l'ancienne version publiée, puis créer un brouillon à partir de la publication au premier besoin de modification
- conserver les versions archivées en lecture seule
- afficher les versions archivées par défaut dans l'interface
- créer automatiquement un rapport de publication à chaque publication
- rattacher le rapport de publication au projet racine de la hiérarchie
- rendre ce rapport lisible par tous les projets de la même hiérarchie
- rendre les rapports de publication non modifiables après création
- conserver et afficher les rapports de publication indéfiniment
- permettre un commentaire de publication facultatif
- garder les informations de base du projet hors version
- archiver un projet en lecture seule
- supprimer les versions `draft` et `archived` lorsqu'un projet est archivé
- conserver toutes les versions et les rapports lors de l'archivage ou de l'annulation d'un projet ; propager cette fermeture aux projets enfants
- supprimer un projet non lié à un autre projet
- réserver à l'`Admin` la suppression d'un projet lié à un autre projet

### Activités

- créer des activités
- créer des sous-activités
- réordonner les activités
- afficher l'arbre des activités
- ne pas gérer de statut métier ou d'avancement sur les activités
- saisir une date de début et une date de fin sur une activité
- rattacher un rôle unique à chaque activité chargeable
- saisir les charges mensuelles d'une activité pour son rôle unique
- limiter la saisie des charges aux mois couverts par les dates de l'activité
- conserver les charges existantes devenues hors période après modification des dates et les afficher en erreur
- autoriser les charges uniquement sur les activités feuilles
- traiter les activités parentes comme des synthèses calculées, sans charge directe
- empêcher qu'une activité chargée devienne parente sans déplacement ou suppression des charges

### Charges et capacité

- saisir une charge par mois
- accepter des valeurs décimales
- calculer la capacité mensuelle d'une équipe
- calculer la capacité mensuelle disponible par rôle
- prendre en compte la répartition de chaque affectation d'équipe entre plusieurs rôles
- comparer la charge d'une activité à la capacité disponible du rôle concerné
- afficher en rouge si charge > capacité
- afficher en vert si charge = capacité
- afficher en bleu si charge < capacité
- ne pas appliquer de seuil
- signaler une ressource à temps partiel sans la considérer comme une erreur
- afficher une erreur visible si une ressource dépasse 100 %
- alerter sans bloquer si une répartition de rôles est incomplète ou dépasse 100 %

### Jalons

- créer un jalon de date fixe jour/mois/année
- créer un jalon lié à la date de fin d'une activité
- faire suivre automatiquement un jalon lié lorsque la date de fin de son activité change
- demander si un jalon recréé avec le même nom qu'un jalon absent doit réutiliser l'identité stable précédente
- avertir et demander confirmation avant de supprimer un jalon utilisé comme dépendance
- définir un jalon comme public ou privé
- permettre à une activité de dépendre d'un jalon public publié du même projet ou d'un projet de la même hiérarchie
- faire pointer une dépendance vers le jalon de la version publiée actuelle du projet source
- conserver une dépendance dont le jalon public n'existe plus dans la version publiée actuelle et l'afficher en erreur
- limiter la visibilité des jalons publics à la même hiérarchie de projets
- limiter le MVP à un seul jalon dépendant par activité
- empêcher qu'une activité dépende d'un jalon qu'elle produit elle-même
- empêcher les cycles indirects de dépendances entre activités et jalons
- afficher une alerte si une activité est prévue avant le jalon dont elle dépend
- rattacher un jalon projet à un jalon programme
- afficher un jalon en rouge s'il est en retard par rapport au jalon programme lié

### Vues

- shell applicatif inspiré Microsoft Office Web et Fluent Design
- barre haute avec nom de l'application, icône et utilisateur connecté
- sélecteur temporaire d'utilisateur connecté dans la barre haute, avec bouton de changement
- bandeau d'onglets avec actions contextuelles
- vue ressources
- vue projet
- vue service - projet
- vue département - projet
- vue société
- vue administration avec CRUD utilisateurs, départements et services
- rôle applicatif édité dans la fiche utilisateur, sans vue séparée de table `droits`
- formulaires de création et modification ouverts en modale depuis les vues tableur
- actions globales regroupées dans le ruban Office-like
- commandes principales du workflow affichées en grands boutons verticaux, commandes secondaires en petits boutons horizontaux
- icônes de ruban formelles et homogènes ; texte et icône grisés ensemble quand une commande est désactivée
- aucun bouton d'action métier dans la zone tableur
- actions contextuelles du ruban appliquées à la sélection courante du tableur
- même composant de colonnes mois/année pour les vues `Ressources`, `Projet`, `Service`, `Département` et `Société`
- lignes hiérarchiques repliables dans la vue projet
- lignes de synthèse visuellement distinctes des lignes d'activité

## Ce que le MVP ne doit pas faire

- gestion détaillée des droits complexes
- workflow d'approbation
- versioning complet des rattachements de projet
- planification intra-mensuelle
- déplacement automatique des activités à partir des dépendances de jalons
- affectation nominative d'une ressource à une activité
- intégration email, export avancé, ou reporting complexe
- notifications temps réel
- gestion avancée des congés et absences
- interface complète de type Excel généraliste

## Priorités fonctionnelles

### Priorité 1

Les fonctions indispensables pour faire tourner le produit :

- shell Office Web / Fluent Design
- vue ressources en tableur
- structure organisationnelle
- projets
- activités
- charge mensuelle
- capacité mensuelle
- vues projet et département

### Priorité 2

Les fonctions utiles mais non bloquantes :

- vue service
- vue société
- jalons
- vue administration avancée

### Priorité 3

Les fonctions à repousser :

- export PDF/Excel
- tableaux de bord avancés
- filtres très poussés
- personnalisation graphique
- audit complet des modifications

## Parcours MVP cible

### Création de structure

1. créer les départements
2. créer les services
3. créer les équipes
4. créer les rôles
5. créer les utilisateurs
6. affecter les utilisateurs aux équipes
7. répartir l'occupation de chaque affectation d'équipe entre les rôles

### Gestion des ressources

1. ouvrir l'onglet `Ressources`
2. ajouter une ressource depuis le bandeau d'actions
3. sélectionner la ressource puis ajouter une équipe depuis le ruban
4. sélectionner l'équipe puis ajouter un ou plusieurs rôles depuis le ruban
5. saisir les valeurs mensuelles directement dans la grille
6. laisser chaque cellule s'enregistrer automatiquement
7. corriger les cellules sur fond rouge pâle
8. contrôler les totaux par équipe et par rôle

### Création projet

1. créer un projet
2. choisir son niveau
3. définir son parent
4. créer les activités
5. choisir le rôle unique des activités chargeables
6. saisir les charges mois par mois
7. créer les jalons

### Contrôle

1. ouvrir une vue service ou département
2. observer les charges et capacités par mois
3. repérer les zones rouges, vertes ou bleues
4. ouvrir le détail projet ou activité
5. corriger la charge ou le rattachement

## Règles de coupe pour le MVP

- rester strict sur la granularité mensuelle
- garder la hiérarchie des projets simple
- conserver l'arbre des activités comme seule hiérarchie profonde
- limiter le versioning au planning du projet, sans versionner les métadonnées projet
- éviter toute complexité de droits au départ
- privilégier une interface tableur claire à une interface riche ou générique
- limiter le tableur aux comportements métier nécessaires

## Données minimales à préparer

- départements de l'entreprise
- services rattachés
- équipes de base
- ressources pilotes
- rôles métiers principaux
- un ou deux programmes
- quelques projets liés
- des activités tests
- des charges mensuelles fictives

## Critères de réussite du MVP

Le MVP est réussi si l'on peut :

- représenter l'organisation réelle de l'entreprise
- gérer les ressources, équipes et rôles depuis une vue tableur dédiée
- modifier une cellule et voir la donnée enregistrée sans bouton de sauvegarde
- suivre plusieurs projets liés à un programme
- voir les activités sous forme d'arbre
- saisir une charge mensuelle sur une activité mono-rôle
- comparer cette charge à la capacité mensuelle disponible sur le même rôle
- visualiser les écarts charge/capacité sans bloquer la saisie
- visualiser l'égalité charge/capacité en vert
- visualiser les erreurs d'occupation ou de répartition sans bloquer la saisie
- identifier rapidement les problèmes de capacité

## Ce qui viendra après

Une fois le MVP validé, on pourra ajouter :

- vues plus détaillées
- filtres avancés
- exports
- historique enrichi
- droits plus fins
- ergonomie de saisie plus poussée

## Prochaine étape

Définir le schéma SQL initial sous forme de fichier incrémental dans `sql/`, puis coder les premiers écrans.
