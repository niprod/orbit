# Orbit - Écrans et parcours

## Objectif

Définir les écrans principaux du logiciel de manière simple, lisible et exploitable, en gardant une logique de navigation cohérente entre :

- projets
- activités
- équipes
- services
- départements
- société

L'interface doit permettre à la fois :

- une lecture de synthèse
- une édition rapide
- une navigation fluide entre les niveaux

## Principes d'interface

- chaque vue doit rester orientée métier
- les actions fréquentes doivent être accessibles sans navigation lourde
- les vues mensuelles doivent rester lisibles
- les écarts charge/capacité doivent être visibles immédiatement
- les vues projet doivent aussi permettre de naviguer dans les activités

## Navigation principale

Menu principal proposé :

- Accueil
- Projets
- Activités
- Équipes
- Services
- Départements
- Société
- Référentiels

## Écran d'accueil

### But

Donner une vision rapide de l'état global.

### Contenu

- projets récents
- projets avec écart charge/capacité
- jalons à venir
- alertes de capacité
- raccourcis vers les vues principales

### Actions

- ouvrir un projet
- ouvrir une vue service
- ouvrir une vue département
- créer un projet

## Vue projet

### But

Travailler sur un projet précis avec son arbre d'activités et ses jalons.

### Contenu

- informations générales du projet
- parent du projet
- niveau organisationnel
- statut du projet : brouillon, actif ou archivé
- version de planning courante
- statut de version : travail ou publiée
- nom et horodatage de la version
- versions archivées visibles en lecture seule
- rapports de publication de la hiérarchie
- activités du projet
- sous-activités
- charges mensuelles par rôle
- jalons du projet
- lien vers le projet parent ou le programme

### Actions

- modifier le projet
- déplacer le projet dans la hiérarchie
- archiver le projet
- supprimer le projet si les droits et les liens le permettent
- créer une version de planning de travail
- choisir une version source ou démarrer vide
- nommer une version de planning
- publier une version de planning
- consulter les rapports de publication de la hiérarchie
- créer une activité
- créer une sous-activité
- affecter une charge à un rôle
- créer un jalon
- lier un jalon à un jalon programme
- confirmer la suppression d'un jalon utilisé comme dépendance
- choisir si un jalon recréé reprend l'identité stable d'un jalon absent

### Comportement

- l'arbre des activités doit être visible directement
- le projet doit aussi servir de conteneur visuel
- la charge mensuelle doit être éditable rapidement
- les modifications de planning restent dans la version de travail tant qu'elles ne sont pas publiées
- les autres projets utilisent uniquement la version publiée pour les jalons publics
- les rapports de publication sont visibles par tous les projets du même arbre racine
- un projet archivé est affiché en lecture seule

## Vue activité

### But

Gérer finement une activité et ses charges.

### Contenu

- nom de l'activité
- projet parent
- version de planning
- activité parente
- ordre d'affichage
- enfants
- charges mensuelles par rôle

### Actions

- renommer
- réordonner
- ajouter une sous-activité
- affecter une charge mensuelle
- consulter les jalons liés

## Vue service - projet

### But

Voir tous les projets du service avec leurs charges et activités.

### Contenu

- liste des projets du service
- hiérarchie visuelle des projets
- activités associées
- synthèse mensuelle des charges
- capacité mensuelle du service

### Actions

- ouvrir un projet
- créer un projet dans le service
- modifier un rattachement
- ajouter une activité
- consulter les écarts charge/capacité

### Règle d'affichage

- charge > capacité : rouge
- charge = capacité : vert
- charge < capacité : bleu

## Vue service - équipe

### But

Voir les équipes du service et leur charge mois par mois.

### Contenu

- liste des équipes du service
- capacité de chaque équipe
- charge consommée par les projets
- écarts mensuels
- salariés à temps partiel

### Actions

- ouvrir une équipe
- consulter les affectations des salariés
- visualiser les écarts charge/capacité

## Vue département - projet

### But

Avoir une lecture globale du département, de ses services et de tous les projets associés.

### Contenu

- liste des projets du département
- liste des projets des services rattachés
- hiérarchie visuelle des projets
- activités des projets
- synthèse mensuelle des charges
- capacité du département

### Actions

- ouvrir un projet
- créer un projet
- rattacher un projet à un autre projet
- créer une activité
- consulter les jalons

### Règle d'affichage

- la vue doit agréger les projets du département et des services
- elle doit permettre de voir les activités dans la même interface

## Vue département - équipe

### But

Voir les équipes du département et leur charge mois par mois.

### Contenu

- toutes les équipes du département
- capacité mensuelle de chaque équipe
- affectations des salariés
- comparaison capacité / charge

### Actions

- ouvrir une équipe
- consulter un salarié
- visualiser les écarts mensuels

## Vue société

### But

Avoir une vue consolidée de toute l'entreprise sans entrer dans le détail des activités.

### Contenu

- tous les projets
- tous les programmes
- synthèse de charge par mois
- alertes majeures
- jalons principaux

### Actions

- ouvrir un projet
- ouvrir un programme
- filtrer par département, service ou équipe

## Vue équipe

### But

Consulter une équipe et ses ressources.

### Contenu

- salariés de l'équipe
- occupations mensuelles
- rôles
- temps partiels
- alertes de dépassement

### Actions

- modifier une affectation
- déplacer un salarié vers une autre équipe
- consulter l'historique

## Vue référentiel

### But

Gérer les données de structure.

### Contenu

- départements
- services
- équipes
- rôles
- utilisateurs
- droits utilisateurs

### Actions

- créer
- modifier
- archiver si nécessaire
- attribuer un rôle applicatif : `Viewer Only`, `Manager`, `Admin`
- définir le périmètre et la visibilité d'un `Manager`

## Parcours utilisateur principal

### Parcours 1 : créer un projet

1. ouvrir la vue service ou département
2. créer un projet
3. lui donner son niveau
4. choisir son parent éventuel
5. créer ou ouvrir une version de planning de travail
6. choisir une version source ou démarrer vide si une nouvelle version est créée
7. ajouter les activités
8. répartir les charges mensuelles
9. ajouter les jalons
10. publier la version si elle doit être visible par les autres projets

### Parcours 2 : organiser les activités

1. ouvrir une vue projet
2. créer une activité racine
3. ajouter des sous-activités
4. affecter les charges par rôle
5. réordonner l'arbre

### Parcours 3 : contrôler un écart charge/capacité

1. ouvrir une vue service ou département
2. observer les cellules mensuelles colorées
3. identifier le projet, l'équipe ou le rôle concerné
4. corriger la charge ou le rattachement

## Comportements d'édition

- les modifications fréquentes doivent être inline quand c'est possible
- les changements structurants peuvent passer par un formulaire dédié
- les suppressions doivent être prudentes
- les éléments liés doivent être validés avant enregistrement

## Cas d'alerte visuelle

- rouge : charge > capacité
- vert : charge = capacité
- bleu : charge < capacité
- rouge sur jalon : jalon projet après jalon programme
- avertissement sur salarié : occupation > 100 %

## Priorité MVP

Pour une première version, les écrans prioritaires sont :

1. accueil
2. vue projet
3. vue service - projet
4. vue département - projet
5. vue équipe
6. vue société

Les autres vues peuvent venir ensuite si elles ne sont pas indispensables au premier usage.

## Points à clarifier avant maquettes

- faut-il une navigation en arborescence à gauche ou un menu horizontal ?
- faut-il une grille mensuelle compacte ou une vue par onglets ?
- faut-il privilégier l'édition directe dans les tableaux ou des formulaires séparés ?
- faut-il afficher les activités en arbre repliable par défaut ?

## Prochaine étape

Définir le périmètre fonctionnel minimal du MVP.
