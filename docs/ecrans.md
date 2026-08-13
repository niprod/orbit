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

- l'interface doit s'inspirer de Microsoft Office Web et du Fluent Design
- la navigation doit combiner une barre haute d'application, un bandeau d'onglets et une zone de travail principale
- la zone de travail principale doit se comporter comme un grand tableur métier
- chaque vue doit rester orientée métier
- les actions doivent être accessibles dans le ruban Office-like, pas dans la zone tableur
- les vues mensuelles doivent rester lisibles
- les écarts charge/capacité doivent être visibles immédiatement
- les vues projet doivent aussi permettre de naviguer dans les activités
- l'édition inline doit être privilégiée pour les cellules métier courantes
- une modification de cellule doit enregistrer automatiquement la donnée, sans bouton de sauvegarde global
- les formulaires de création et de modification doivent s'ouvrir en modale lorsque l'utilisateur part d'une vue tableur
- une modale doit griser et flouter légèrement le fond, puis afficher une fausse popup de type Bootstrap modal

## Navigation principale

La navigation principale doit reprendre une logique Office Web :

- une barre haute avec le nom de l'application à gauche, accompagné d'une icône
- l'utilisateur connecté à droite, avec son rôle et son menu de session
- dans un premier temps, un sélecteur d'utilisateur et un bouton de changement d'utilisateur doivent rester disponibles dans la barre haute
- un bandeau d'onglets sous la barre haute
- des actions contextuelles dans le bandeau selon l'onglet actif
- un tableur occupant le reste de l'écran

Onglets principaux proposés :

- Ressources
- Projets
- Service
- Département
- Société
- Administration

Les onglets visibles et leurs actions dépendent des droits et du périmètre de l'utilisateur.

Le changement dynamique d'utilisateur est un outil de démarrage pour tester rapidement les droits, les périmètres et les vues selon les profils.
Il doit être visible dans la barre haute sous forme de combo-box d'utilisateur et d'un bouton d'application du changement.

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

## Règle générale des actions

Les boutons d'action doivent être regroupés dans le ruban Office-like.
La zone tableur ne doit pas contenir de boutons d'action métier.

Exemples :

- ajouter une ressource
- créer un projet
- gérer les rôles
- gérer les équipes
- ajouter une activité
- ajouter une sous-activité
- supprimer la ligne sélectionnée
- créer un utilisateur
- créer un département
- créer un service

Les actions contextuelles du ruban s'appliquent à la sélection courante dans le tableur.
Par exemple, l'utilisateur sélectionne une ressource, une affectation, un projet ou une activité, puis déclenche l'action depuis le ruban.

Les boutons du ruban suivent une hiérarchie visuelle inspirée de Microsoft Office :

- les actions du workflow standard et les créations principales utilisent un grand bouton vertical, avec une icône formelle au-dessus du libellé
- les actions secondaires, de navigation, d'administration ponctuelle ou destructives utilisent un petit bouton horizontal, avec une icône à gauche du libellé
- les icônes du ruban doivent être des pictogrammes SVG cohérents, à traits nets, avec une base bleu/gris et un accent fonctionnel discret
- un bouton désactivé doit griser simultanément le texte et l'icône, sans conserver d'accent coloré actif
- les libellés doivent rester visibles dans leur bouton sans déborder, quitte à passer sur plusieurs lignes pour les grands boutons

La grille peut contenir des contrôles qui ne sont pas des boutons d'action métier :

- sélection de ligne
- chevron de dépli/repli
- cellule éditable
- lien de navigation si la ligne représente un objet ouvrable

## Modales de saisie

Les formulaires de création et de modification déclenchés depuis une vue tableur doivent s'afficher en modale.
Une action qui demande de remplir un formulaire ne doit pas charger une page dédiée depuis la vue tableur.

La modale attendue :

- grise le fond
- floute légèrement la zone de travail derrière elle
- centre une boîte de dialogue visuelle de type Bootstrap modal
- conserve le ruban et le tableur en arrière-plan
- contient le formulaire, sa validation et son annulation

Les écrans de formulaire pleine page restent possibles pour les accès directs ou les cas d'administration avancée, mais ils ne doivent pas être le comportement principal depuis les vues métier.

## Vue ressources

### But

Permettre à un responsable de département de gérer les ressources, leurs équipes, leurs rôles et leur capacité mensuelle dans une interface de type tableur.

### Bandeau d'actions

L'onglet `Ressources` doit proposer :

- ajouter une ressource
- supprimer la ressource sélectionnée
- gérer les rôles
- gérer les équipes

`Gérer les rôles` ouvre une interface modale de gestion des rôles disponibles dans le département.
`Gérer les équipes` ouvre une interface modale de gestion des équipes disponibles dans le périmètre.

L'ajout d'une ressource doit ouvrir une modale depuis le ruban, sans charger une nouvelle page.

La suppression d'une ressource doit demander une confirmation explicite :

```text
Êtes-vous sûr de vouloir supprimer la ressource <nom> ?
```

### Structure du tableur

Colonnes fixes :

- Nom de la ressource
- Équipe de la ressource
- Rôle de la ressource

Colonnes mensuelles :

- `1-26`
- `2-26`
- `3-26`
- etc.

Les mois sont affichés sous forme courte pour garder une grille compacte.
Le format doit rester cohérent sur toutes les vues mensuelles.
Les vues `Ressources`, `Projet`, `Service`, `Département` et `Société` doivent utiliser le même composant visuel de mois/année : mêmes largeurs de colonnes, même format de libellé, même séparation visuelle des années et même comportement de défilement horizontal.

### Structure des lignes

Chaque ressource est représentée par un groupe de lignes.

Le groupe contient :

- une ligne par couple équipe / rôle actif de la ressource

Quand une ressource appartient à plusieurs équipes ou possède plusieurs rôles, la cellule `Nom de la ressource` doit être visuellement fusionnée sur toutes les lignes de la même ressource.
L'ajout d'une équipe ou d'un rôle se fait depuis le ruban sur la ressource ou l'équipe sélectionnée.

Exemple :

```text
Nom de la ressource | Équipe   | Rôle        | 1-26 | 2-26 | 3-26
Alice Martin   | Équipe A | Développeur | 1,0  | 0,8  | 0,8
               |          | Manager     | 0,0  | 0,2  | 0,2
               | Équipe B | Lead        | 0,2  | 0,2  | 0,0
```

### Edition

Les cellules de charge, d'occupation et de répartition doivent être modifiables directement dans la grille.

Chaque modification de cellule doit :

- valider localement la valeur saisie quand c'est possible
- envoyer l'enregistrement au serveur automatiquement
- afficher un état discret pendant l'enregistrement
- afficher la cellule en erreur si l'enregistrement échoue ou si la valeur est incohérente

Il ne doit pas y avoir de bouton `Sauvegarder` pour les modifications de cellule.

### Suppression de ligne

Une ligne correspondant à un rôle peut être supprimée.

Cette action supprime le rôle de la ressource dans l'équipe concernée.
Si la ressource n'a plus aucun rôle dans cette équipe, elle sort automatiquement de l'équipe.

Les suppressions structurantes doivent demander une confirmation lorsque la perte de données est significative.

### Totaux

La vue doit contenir un groupe de lignes dédié aux totaux.

Les totaux attendus sont :

- total par rôle
- total par équipe
- total par couple équipe / rôle

Les totaux sont recalculés dès qu'une cellule est modifiée.

### Erreurs visuelles

Dès qu'une erreur concerne une cellule, cette cellule doit apparaître sur fond rouge pâle.

Exemples d'erreurs :

- occupation totale d'une ressource supérieure à 100 %
- répartition des rôles différente de 100 % pour une affectation d'équipe
- valeur non numérique
- valeur hors période autorisée
- échec d'enregistrement serveur

## Vues projet, service, département et société

### Principe commun

Les vues `Projet`, `Service`, `Département` et `Société` ont le même but : afficher les projets et leur planning sous forme de tableur, avec des niveaux d'agrégation différents.

- `Projet` affiche un projet précis, ses activités, ses charges, ses jalons et ses totaux
- `Service` affiche tous les projets du service, avec leurs activités et les totaux du service
- `Département` affiche tous les projets du département et des services rattachés, avec les totaux du département
- `Société` affiche tous les projets et programmes de la société, avec une vision consolidée

Les trois vues consolidées utilisent exactement le même rendu que l'onglet `Projets`. Elles regroupent tous les projets retenus comme un méga-projet : un enfant est indenté sous son parent uniquement si ce parent appartient lui aussi au périmètre affiché. Si le parent est hors périmètre ou invisible pour l'utilisateur, l'enfant devient une racine, sans révéler le projet masqué.

Le périmètre est d'abord limité par les droits du compte, puis par la responsabilité et la visibilité manager. Un responsable peut cumuler plusieurs départements et services ; les vues regroupent l'union de ces périmètres. Les listes de filtres, les onglets `Service`, `Département` et `Société`, ainsi que les projets affichés, ne doivent jamais révéler un périmètre non autorisé. Une visibilité générale autorise la vue société ; une visibilité limitée ne montre que les onglets correspondant aux niveaux réellement accessibles.

La granularité doit varier selon la vue, mais la structure visuelle doit rester cohérente :

- lignes de synthèse de capacité et charge en haut
- colonnes fixes à gauche pour l'arbre, les dates, le rôle et la charge totale
- mois en colonnes
- séparation visuelle des années
- lignes de projet et d'activité hiérarchiques
- cellules colorées selon l'écart charge/capacité

Les vues doivent reprendre l'esprit des anciens tableurs Excel : une lecture horizontale par mois, avec totaux, charges possibles, charges restantes et lignes de travail.
Elles doivent aussi reprendre l'esprit Microsoft Project pour la structure : niveaux hiérarchiques, lignes repliables, indentation et lignes de synthèse.
En revanche, elles ne doivent pas afficher un Gantt détaillé ni gérer de planification automatique complexe.

### Tableur projet mensuel

Le tableur projet est organisé en deux zones.

La zone figée à gauche contient :

- un contrôle de dépli/repli quand la ligne possède des enfants
- le nom du projet, du lot ou de l'activité
- le rôle unique de l'activité quand la ligne est chargeable
- la date de début
- la date de fin
- la charge totale de la ligne

La zone défilante à droite contient :

- la même structure mois/année que la vue `Ressources`
- des cellules mensuelles de charge
- une séparation verticale forte entre deux années

Les lignes de synthèse en haut du tableur affichent `Charge total`, `Charge restant` et `Charge possible`.
Elles doivent être visuellement distinctes des lignes de travail.

Les lignes de projet, de lot ou de total utilisent un fond bleu léger.
Les lignes d'activité restent sobres et proches d'un tableur.
Les lignes parentes sont uniquement des lignes de synthèse calculées.
Elles ne permettent pas de saisir une charge directe.
Les mois hors période d'une activité sont grisés.
Les cellules en erreur utilisent un fond rouge pâle ou une valeur rouge selon le type d'erreur.

## Vue projet

### But

Travailler sur un projet précis avec son arbre d'activités, ses charges mensuelles, ses jalons et ses totaux.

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
- rôle unique de chaque activité chargeable
- charges mensuelles de chaque activité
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
- choisir le rôle unique d'une activité
- saisir la charge mensuelle d'une activité
- créer un jalon
- lier un jalon à un jalon programme
- confirmer la suppression d'un jalon utilisé comme dépendance
- choisir si un jalon recréé reprend l'identité stable d'un jalon absent

Ces actions sont exposées dans le ruban.
Les actions qui demandent une saisie ouvrent une modale.

### Comportement

- l'arbre des activités doit être visible directement
- le projet doit aussi servir de conteneur visuel
- la charge mensuelle doit être éditable rapidement
- les colonnes de gauche restent figées pendant le défilement horizontal
- les activités peuvent être repliées et dépliées par niveau
- les totaux de ligne et les lignes de synthèse sont recalculés depuis les cellules mensuelles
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
- rôle unique si l'activité est chargeable
- charges mensuelles

### Actions

- renommer
- réordonner
- ajouter une sous-activité
- choisir le rôle unique
- affecter une charge mensuelle
- consulter les jalons liés

## Vue service - projet

### But

Voir tous les projets du service avec leurs charges, activités, capacités et écarts.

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
- ressources à temps partiel

### Actions

- ouvrir une équipe
- consulter les affectations des ressources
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
- affectations des ressources
- comparaison capacité / charge

### Actions

- ouvrir une équipe
- consulter une ressource
- visualiser les écarts mensuels

## Vue société

### But

Avoir une vue consolidée de toute l'entreprise, de ses programmes et de ses projets.

### Contenu

- tous les projets
- tous les programmes
- synthèse de charge par mois
- synthèse de capacité par mois
- charges restantes et charges possibles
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

- ressources de l'équipe
- occupations mensuelles
- rôles
- temps partiels
- alertes de dépassement

### Actions

- modifier une affectation
- déplacer une ressource vers une autre équipe
- consulter l'historique

## Vue administration

### But

Gérer les données de structure et les utilisateurs depuis un écran central.
Le rôle applicatif est présenté comme une propriété métier de l'utilisateur, pas comme une vue séparée de table de base de données.
Les responsabilités sont définies sur les départements et les services, car un utilisateur peut être responsable de plusieurs périmètres.

### Contenu

- départements
- services
- utilisateurs
- rôle applicatif intégré à chaque utilisateur
- liens vers les CRUD complémentaires : équipes et rôles

### Actions prioritaires

- créer, consulter, modifier et supprimer les utilisateurs du site avec leur rôle applicatif
- créer, consulter, modifier et supprimer les départements
- créer, consulter, modifier et supprimer les services
- affecter un responsable à un département
- affecter un responsable à un service

### Actions complémentaires

- accéder à la gestion des équipes
- accéder à la gestion des rôles
- modifier le rôle applicatif d'un utilisateur : `Viewer Only`, `Manager`, `Admin`
- archiver si nécessaire
- ajuster la visibilité d'un `Manager`
- ajuster la visibilité d'un `Manager` selon les règles retenues

L'administration peut utiliser des modales ou des panneaux dédiés, mais elle doit rester cohérente avec le shell Office Web.

## Parcours utilisateur principal

### Parcours 1 : créer un projet

1. ouvrir la vue service ou département
2. créer un projet
3. lui donner son niveau
4. choisir son parent éventuel
5. créer ou ouvrir une version de planning de travail
6. choisir une version source ou démarrer vide si une nouvelle version est créée
7. ajouter les activités
8. choisir le rôle des activités chargeables
9. saisir les charges mensuelles
10. ajouter les jalons
11. publier la version si elle doit être visible par les autres projets

### Parcours 2 : organiser les activités

1. ouvrir une vue projet
2. créer une activité racine
3. ajouter des sous-activités
4. choisir le rôle unique des activités chargeables
5. saisir les charges mois par mois
6. réordonner l'arbre

### Parcours 3 : contrôler un écart charge/capacité

1. ouvrir une vue service ou département
2. observer les cellules mensuelles colorées
3. identifier le projet, l'équipe ou le rôle concerné
4. corriger la charge ou le rattachement

## Comportements d'édition

- les modifications fréquentes doivent être inline quand c'est possible
- les changements structurants passent par une action du ruban et, si nécessaire, une modale
- les suppressions doivent être prudentes
- les éléments liés doivent être validés avant enregistrement
- les cellules de tableur doivent s'enregistrer automatiquement après modification
- l'interface doit distinguer visuellement les états `en cours`, `enregistré` et `erreur`
- les erreurs de cellule doivent utiliser un fond rouge pâle
- les cellules hors période doivent être non éditables et visuellement grisées
- les changements de rôle d'une activité déjà chargée doivent être confirmés

## Cas d'alerte visuelle

- rouge : charge > capacité
- rouge pâle sur cellule : valeur invalide, incohérente ou non enregistrée
- vert : charge = capacité
- bleu : charge < capacité
- rouge sur jalon : jalon projet après jalon programme
- avertissement sur ressource : occupation > 100 %

## Priorité MVP

Pour une première version, les écrans prioritaires sont :

1. accueil
2. vue ressources
3. vue projet
4. vue département - projet
5. vue service - projet
6. vue société
7. vue administration

Les autres vues peuvent venir ensuite si elles ne sont pas indispensables au premier usage.

## Points à clarifier avant maquettes

- quel niveau de fidélité Fluent Design faut-il viser au départ ?
- faut-il prévoir un vrai ruban Office complet ou un bandeau d'actions plus simple ?
- faut-il afficher les mois sur 24, 26 ou 36 mois glissants ?
- faut-il afficher les activités en arbre repliable par défaut ?

## Prochaine étape

Définir le périmètre fonctionnel minimal du MVP.
