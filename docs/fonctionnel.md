# Orbit - Description fonctionnelle

## Objectif

Mettre en place un outil de gestion de projet simple, rapide à utiliser et lisible, avec un accent fort sur la planification mensuelle des activités par rôle.

Le système doit permettre de :

- structurer l'organisation de l'entreprise
- créer des projets et des programmes
- décomposer les projets en activités hiérarchiques
- affecter un rôle unique à chaque activité chargeable, sans assigner les ressources individuellement
- visualiser les écarts charge/capacité par mois
- suivre des jalons de projet et de programme

## Organisation de l'entreprise

L'entreprise est structurée en plusieurs niveaux :

- société
- département
- service
- équipe
- ressource

### Départements

- Exemple : Production, Électronique, Logiciel
- Un département peut contenir des services
- Les rôles sont définis au niveau du département

### Services

- Certains départements ont une organisation en services
- Un service a un responsable
- Un service contient une ou plusieurs équipes

### Équipes

- Une équipe contient plusieurs ressources
- Une équipe peut être rattachée à un service
- Une équipe peut aussi être rattachée directement à un département si aucun service n'est utilisé
- Si une équipe est rattachée à un service, son département est déduit du service
- Une ressource peut être affectée à plusieurs équipes sur un même mois
- Une ressource peut avoir plusieurs rôles
- Une ressource peut changer d'équipe au cours du temps

### Ressources

Une ressource représente une personne disponible dans l'organisation.

Chaque ressource possède :

- une date d'arrivée
- une date de départ
- un pourcentage d'occupation
- une affectation à une équipe

L'affectation et le pourcentage d'occupation peuvent varier dans le temps.
Une ressource peut avoir plusieurs affectations d'équipe actives sur le même mois, tant que la somme de ses occupations ne dépasse pas 100 %.
Si cette somme dépasse 100 %, le système ne bloque pas l'enregistrement mais affiche une erreur visible.

## Gestion des rôles

- Les rôles sont portés au niveau du département
- Exemples : développeur, 3D, manager
- Un rôle doit être disponible dans le périmètre du projet avant d’être utilisé dans une activité
- Les équipes rattachées directement à un département utilisent les rôles de ce département
- Les équipes rattachées à un service utilisent les rôles du département parent du service

## Rôles applicatifs et responsabilités

Le MVP prévoit trois rôles applicatifs pour les utilisateurs :

- `Viewer Only`
- `Manager`
- `Admin`

Un `Viewer Only` peut consulter les informations selon les règles de visibilité retenues.

Un `Manager` peut gérer les informations des départements et services dont il est responsable.
La responsabilité n'est pas une propriété du compte utilisateur : elle se définit sur chaque département et sur chaque service, ce qui permet à un même utilisateur de gérer plusieurs périmètres.

Pour un `Manager`, le système doit aussi définir son niveau de visibilité :

- visibilité sur son niveau et les niveaux inférieurs uniquement
- visibilité incluant le niveau supérieur
- visibilité générale

Un `Admin` a tous les droits sur toute l'application.

Les rôles applicatifs du MVP restent volontairement simples.
Ils servent à contrôler la lecture, la gestion et la publication sans introduire de workflow d'approbation.

## Projets

Un projet peut être créé au niveau :

- équipe
- service
- département
- société

Un projet peut avoir un parent unique.

La règle métier à retenir est la suivante :

- les projets peuvent être organisés en hiérarchie stricte
- un projet peut être rattaché à un autre projet ou à un programme
- un projet racine peut vivre au niveau équipe, service, département ou société
- un projet de niveau société est toujours un programme
- les activités servent à construire l'arborescence détaillée du travail
- l'arbre profond existe pour les activités, pas pour les projets

En interface, un projet doit aussi pouvoir jouer le rôle de conteneur visuel :

- afficher ses activités
- afficher les projets rattachés
- permettre une lecture agrégée à l'échelle d'un département ou d'un service
- faciliter la navigation entre projets et activités au même endroit

Les vues `Projet`, `Service`, `Département` et `Société` partagent donc la même logique fonctionnelle :

- `Projet` affiche un projet précis
- `Service` affiche tous les projets du service
- `Département` affiche tous les projets du département et des services rattachés
- `Société` affiche tous les projets et programmes de la société

Elles doivent toutes présenter un tableur mensuel cohérent avec les anciens fichiers Excel : lignes de capacité et de charge en haut, projets et activités en dessous, années séparées visuellement, mois en colonnes et écarts charge/capacité immédiatement lisibles.

Pour les vues `Service`, `Département` et `Société`, les projets visibles sont assemblés en une seule forêt hiérarchique. Le filtrage des droits intervient avant la reconstruction de cette forêt : un projet enfant dont le parent n'est pas visible est affiché à la racine. Ainsi, aucune indentation, aucun libellé et aucun filtre ne divulgue un projet ou un périmètre non accessible. Les responsabilités peuvent être multiples : les périmètres de tous les départements et services dont le manager est responsable sont réunis. La visibilité `global` donne accès à la consolidation société ; les autres visibilités ne donnent accès qu'aux niveaux couverts par les responsabilités ou le périmètre explicitement accordé.

L'esprit attendu mélange deux références :

- Microsoft Project pour la structuration des projets en lots, activités et sous-activités
- les tableurs de charge existants pour la saisie mensuelle, les totaux et la lecture charge/capacité

Le système ne doit pas chercher à reproduire un Gantt complet.
La vue principale reste une grille mensuelle.
Les dates servent à cadrer la période de saisie et à griser les mois hors période, mais la charge est saisie mois par mois.

La partie gauche du tableur doit rester figée pendant le défilement horizontal.
Elle contient au minimum :

- le nom du projet, du lot ou de l'activité, avec indentation hiérarchique
- le rôle affecté à l'activité quand la ligne est chargeable
- la date de début
- la date de fin
- la charge totale de la ligne

La partie droite contient les années et les mois.
Chaque mois est une cellule de saisie ou de lecture.
Les années sont séparées visuellement pour retrouver la lecture des fichiers Excel actuels.

Les lignes de synthèse en haut de grille affichent au minimum :

- charge totale
- charge restante
- charge possible

Ces lignes sont calculées à partir des charges des activités et de la capacité disponible.
Elles doivent rester visibles ou facilement accessibles pendant la navigation dans le planning.

Il faut donc distinguer :

- la hiérarchie métier des projets
- la présentation visuelle qui regroupe projets et activités dans une même vue

Exemple :

- programme `AATC` au niveau société
- projet `AATC` au département Électronique
- projet `AATC` au département Production
- projet `AATC` au département Logiciel
- dans le département Logiciel, projet `AATC` dans les services Simu et Visu
- dans le projet `AATC` du service Simu, les activités portent l'arborescence métier

Dans ce modèle :

- un projet interne à un service peut être rattaché à un projet de département
- un projet de département peut être rattaché à un programme
- un projet n'a pas besoin d'avoir de parent si c'est un projet racine

La hiérarchie des projets suit toujours le sens descendant de l'organisation :

- société vers département
- département vers service
- service vers équipe

Les rattachements inverses sont interdits.
Un projet ne peut donc pas être rattaché à un parent situé plus bas que lui dans l'organisation.

Les sauts de niveau sont autorisés s'ils sont explicites.

Exemples autorisés avec saut de niveau :

- programme société vers projet service
- programme société vers projet équipe
- projet département vers projet équipe

Le système doit signaler clairement qu'un rattachement saute un ou plusieurs niveaux avant validation.
Aucune justification textuelle n'est requise pour le MVP.

Le rattachement d'un projet à son parent peut être modifié dans le temps pour corriger une erreur ou accompagner une réorganisation.

En revanche, ce changement n'est pas pensé comme un historique métier de type :

- rattaché à A jusqu'à telle date
- puis rattaché à B

Le système doit donc permettre de repositionner un projet, sans imposer une gestion temporelle du parent dans l'usage courant.

Le niveau d'un projet dans l'organisation reste fixe après création :

- équipe
- service
- département
- société

Si un projet doit changer de niveau, on crée un nouveau projet au bon niveau, puis on le relie au précédent.

Les responsables peuvent :

- créer des projets
- rattacher un projet à un autre projet existant
- faire remonter un projet vers un programme

### Archivage et suppression des projets

Un projet peut avoir trois statuts :

- `draft`
- `active`
- `archived`

Un projet peut être archivé.
Un projet archivé passe en lecture seule.

Lorsqu'un projet est archivé :

- ses versions `published` restent conservées en lecture seule
- ses rapports de publication restent visibles
- ses versions `draft` sont supprimées
- ses versions `archived` sont supprimées

Un projet peut être supprimé s'il n'est lié à aucun autre projet.
Si un projet est lié à un autre projet, seul un `Admin` peut le supprimer.

La suppression d'un projet doit tenir compte de ses liens de hiérarchie et de dépendances afin d'éviter de supprimer par erreur un projet encore utilisé.

## Versions de planning

Un projet possède des versions de planning.

Le versioning concerne le contenu de planification du projet :

- activités
- dates des activités
- charges mensuelles
- jalons
- dépendances vers des jalons

Les informations de base du projet restent hors version dans le MVP :

- nom
- code
- description
- niveau organisationnel
- rattachement organisationnel
- parent projet

Chaque projet actif peut avoir une version de travail modifiable et une seule version publiée visible dans les vues générales. Tant qu'aucune version n'est publiée, le projet et son brouillon restent visibles uniquement par son responsable.

Dans la liste des projets, le statut affiché est calculé à partir des versions : `Brouillon privé`, `Publié`, ou `Publié · brouillon en cours`. Les états de fermeture (`Archivé`, `Annulé`) ont priorité. Les projets supprimés sont affichés comme `Supprimé` uniquement dans la corbeille administrateur.

Les autres projets ne doivent pas voir les modifications en cours tant qu'une version n'est pas publiée.
Les jalons publics utilisés comme dépendances par d'autres projets proviennent de la version publiée du projet.
Une dépendance vers un jalon public pointe vers le jalon de la version publiée actuelle du projet source.
Si le projet source publie une nouvelle version, les dépendances des autres projets utilisent automatiquement le jalon équivalent dans cette nouvelle version publiée.
Si la nouvelle version publiée ne contient plus le jalon attendu, la dépendance est conservée mais le système affiche une erreur visible : `jalon public introuvable dans la version publiée actuelle`.

Publier une version rend ses jalons publics et ses charges visibles dans la hiérarchie du projet. La publication archive l’ancienne version publiée. Lors de la première intention de modification du planning, l’application copie automatiquement cette publication dans un brouillon et y redirige le responsable.
Une seule version publiée doit exister à la fois pour un projet.
Plusieurs versions de travail peuvent exister en parallèle.
Chaque version doit avoir un nom et des horodatages pour être identifiable.
Une version de travail peut être supprimée.
La suppression d'une version de travail est directe, même si elle contient des activités, charges ou jalons.
Une version publiée ne peut plus être modifiée.
Quand une version de travail est publiée, l'ancienne version publiée est conservée en lecture seule avec le statut `archived`.
Les versions archivées restent visibles par défaut dans l'interface.
Elles doivent être clairement identifiées comme archivées et non modifiables.

Le MVP doit permettre de préparer une nouvelle version de planning sans impacter les autres projets, puis de la publier explicitement.
Le responsable peut aussi charger toute version publiée ou archivée comme base d’un brouillon.

### Statut des projets

- `active` : le projet et son brouillon restent modifiables par le responsable ; les vues générales affichent uniquement sa dernière version publiée.
- `archived` : le projet est en lecture seule ; il reste affiché, grisé et en bas des vues générales.
- `cancelled` : mêmes règles visuelles et de lecture seule que `archived`, mais ses charges publiées sont exclues des calculs de charge.

L’archivage ou l’annulation ne peut être lancé que depuis un projet racine. Le statut est alors propagé à tous ses projets enfants ; un projet enfant ne peut pas être clos seul.

Lors de la création d'une version de travail, l'utilisateur peut :

- partir d'une version existante pour copier ses activités, charges, jalons et dépendances
- repartir d'une version vide

La version source peut être une version `draft`, `published` ou `archived` du même projet.
La copie est indépendante.
Le système n'a pas besoin de conserver durablement la source utilisée pour créer la version.

Lorsqu'une version est publiée, le système crée automatiquement un rapport de publication.
Ce rapport est rattaché au projet racine de la hiérarchie.
Tous les projets appartenant à cette même hiérarchie peuvent le lire.

Le rapport sert à rendre visibles les impacts de publication :

- jalons publics ajoutés
- jalons publics modifiés
- jalons publics supprimés
- dépendances potentiellement en erreur
- alertes déclenchées dans les projets dépendants

Un commentaire de publication peut être saisi, mais il n'est pas obligatoire.
Ce rapport est informatif.
Il est non modifiable après création.
Il reste visible indéfiniment.
Il ne constitue pas un workflow d'approbation et ne bloque pas la publication.

## Programmes

- Les responsables de département peuvent créer des programmes
- Un programme est un projet de niveau société
- Tout projet de niveau société est obligatoirement un programme
- Les projets des différents périmètres peuvent y être rattachés

## Activités

Un projet contient des activités.

Les activités peuvent :

- contenir d'autres activités
- former une arborescence
- être ordonnées dans le projet
- porter une date de début et une date de fin prévisionnelles

Les dates d'activité sont gérées au jour, avec une date complète jour/mois/année.
Les activités n'ont pas de statut métier dans le MVP.
Le système ne cherche pas à suivre l'avancement des activités.

### Affectation des activités

Quand une activité n’a pas d’enfant, elle peut être affectée à un rôle.
Les charges sont donc autorisées uniquement sur les activités feuilles.
Une activité parente ne peut pas porter de charge directement.

L’affectation fonctionne en charge et non en affectation nominative :

- on ne choisit pas une ressource précise
- on choisit un seul rôle responsable pour l'activité
- les charges mensuelles de l'activité concernent toujours ce rôle
- cette charge est exprimée mois par mois dans la grille projet
- les valeurs décimales sont autorisées
- une charge ne peut être saisie que sur un mois compris entre la date de début et la date de fin de l'activité
- si les dates d'une activité sont modifiées et rendent des charges existantes hors période, ces charges sont conservées et affichées en erreur

Le rôle affecté doit être disponible dans l’équipe, le service ou le département lié au projet.

Cette limitation mono-rôle est volontaire.
Si un même sujet nécessite plusieurs rôles, il doit être découpé en plusieurs activités ou sous-activités, chacune avec son propre rôle.

Si une activité porte déjà des charges, elle ne peut pas recevoir de sous-activité sans déplacer ou supprimer ses charges.
Cette règle évite de compter deux fois une charge entre une activité parente et ses enfants.

## Capacité et occupation

La capacité d'une équipe se calcule comme la somme des occupations des ressources présentes dans l'équipe, mois par mois.
Elle doit aussi pouvoir être calculée par rôle.

Exemples :

- une ressource à 100 % apporte `1,0`
- une ressource à 80 % apporte `0,8`
- une ressource peut avoir plusieurs rôles
- une ressource peut être à temps partiel

Pour comparer charge et capacité, le système utilise la capacité disponible sur le rôle demandé.
Quand une ressource possède plusieurs rôles, son occupation doit être répartie entre ces rôles.
Cette répartition peut varier dans le temps, mois par mois.
Elle peut aussi être différente selon l'équipe d'affectation.

Exemples :

- une ressource à 100 % répartie à 70 % développeur et 30 % manager apporte `0,7` développeur et `0,3` manager
- une ressource à 80 % répartie à 50 % développeur et 50 % manager apporte `0,4` développeur et `0,4` manager
- la somme des répartitions de rôles d'une affectation d'équipe doit normalement représenter 100 % de l'occupation de cette affectation
- si cette somme est différente de 100 %, le système ne bloque pas l'enregistrement mais affiche une erreur
- une ressource peut être répartie à 70 % développeur et 30 % manager en 2026, puis à 40 % développeur et 60 % manager en 2027
- une ressource affectée à 60 % dans une équipe A peut y être 100 % développeur, et affectée à 40 % dans une équipe B peut y être 100 % manager

Exemple :

- si une activité consomme `2,5` développeurs sur un mois
- le système compare cette charge à la capacité disponible des ressources portant le rôle développeur
- l'indicateur de charge est donc calculé par rôle, puis agrégé aux niveaux équipe, service et département

Le système doit :

- afficher qu'une ressource est à temps partiel si son occupation totale est inférieure à 100 %
- considérer une occupation totale inférieure à 100 % comme valide
- afficher une erreur si la somme des occupations d'une ressource dépasse 100 %
- afficher une erreur si la répartition des rôles d'une affectation d'équipe est différente de 100 %

La charge et la capacité restent des valeurs mensuelles uniquement.

## Vues attendues

Toutes les vues principales doivent s'inscrire dans un shell inspiré de Microsoft Office Web :

- barre haute avec le nom de l'application, une icône et l'utilisateur connecté
- bandeau d'onglets avec actions contextuelles
- zone principale sous forme de tableur métier quand la saisie mensuelle ou l'analyse consolidée le justifie

Les boutons d'action métier doivent rester dans le bandeau d'actions.
La zone tableur sert à sélectionner, consulter et éditer les cellules métier, mais elle ne doit pas contenir de boutons d'action.
Quand une action demande de remplir un formulaire, elle ouvre une boîte de dialogue modale depuis la vue courante.
Le bandeau d'actions distingue les commandes du workflow standard, affichées comme de grands boutons verticaux avec texte sous l'icône, et les commandes secondaires, affichées comme de petits boutons horizontaux avec icône à gauche.
Les icônes du bandeau doivent rester homogènes, formelles et proches d'un vocabulaire Office ; lorsqu'une action est désactivée, son texte et son icône sont grisés ensemble.

Les cellules éditables doivent s'enregistrer automatiquement après modification.
Une cellule en erreur doit apparaître sur fond rouge pâle.

### Vue ressources

- vue dédiée aux responsables de département
- tableur des ressources, équipes, rôles et mois
- colonnes fixes : nom de la ressource, équipe, rôle
- colonnes mensuelles au format court, par exemple `1-26`, `2-26`, `3-26`
- groupe de lignes par ressource
- nom de la ressource visuellement fusionné sur les lignes de la même ressource
- ajout d'une équipe ou d'un rôle via le bandeau d'actions sur la ligne sélectionnée
- suppression d'une ligne de rôle possible
- sortie automatique d'une équipe si la ressource n'y porte plus aucun rôle
- totaux par rôle, par équipe et par couple équipe / rôle
- bouton d'ajout de ressource dans le bandeau d'actions
- bouton de suppression de la ressource sélectionnée avec confirmation nominative
- gestion des rôles et des équipes via interfaces modales

### Vue projet

- liste des projets
- gestion directe du projet
- ajout d’activités
- affectation de ressources

### Vue service - projet

- vue consolidée de tous les projets du service
- édition des projets depuis cette vue
- contrôle global de la charge du service

### Vue service - équipe

- vue de toutes les équipes
- visualisation des affectations mois par mois

### Vue département - projet

- vue consolidée de tous les projets du département et des services
- édition des projets depuis cette vue
- vision des activités des projets dans la même interface
- contrôle global de la charge du département

### Vue département - équipe

- vue de toutes les équipes du département
- visualisation des affectations mois par mois

### Vue société

- vue de tous les projets
- détail des affectations dans les équipes
- pas de zoom sur le détail des activités

### Vue administration

- création et modification des départements
- création et modification des services
- création et modification des utilisateurs
- affectation des rôles applicatifs `Admin`, `Manager` et `Viewer Only`
- attribution d'un périmètre par département, service ou société
- rattachement éventuel à des utilisateurs selon les règles de visibilité retenues

## Indicateurs charge / capacité

Le système ne doit jamais bloquer une saisie en cas de surcharge.
Plus largement, les incohérences de planification doivent être visibles mais non bloquantes.

Il doit seulement signaler visuellement :

- en rouge : charge supérieure à la capacité
- en vert : charge égale à la capacité
- en bleu : charge inférieure à la capacité

Aucun seuil n'est appliqué.
La comparaison se fait directement entre charge et capacité.

L’indicateur s’applique au mois concerné, à l’échelle :

- équipe
- service
- département

## Jalons

Les projets et les programmes peuvent contenir des jalons.
Un jalon peut être public ou privé.

- un jalon privé sert uniquement au pilotage interne du projet
- un jalon public peut être utilisé comme information d'entrée par une activité du même projet ou d'un projet rattaché à la même hiérarchie

La visibilité ne change pas le type du jalon.
Un jalon privé ou public peut être fixe ou lié à une activité.
La visibilité contrôle uniquement la possibilité d'être référencé comme dépendance.
Un jalon public n'est pas visible par toute l'application : il est visible uniquement dans la même hiérarchie de projets.
La même hiérarchie signifie le même arbre de projets racine.
Le projet racine peut être un programme société ou un projet racine de niveau département, service ou équipe.

Exemple :

- tous les projets rattachés au programme AATC peuvent voir les jalons publics de cet arbre
- les projets rattachés à un autre programme ne les voient pas
- les sous-projets d'un projet racine département peuvent voir les jalons publics de cet arbre même s'il n'y a pas de programme société

Deux types de jalons sont prévus :

- jalon fixé à une date précise jour/mois/année
- jalon lié à la date de fin d’une activité

Un jalon lié à une activité suit automatiquement la date de fin de cette activité.
Il n'a pas de date propre indépendante.
Un jalon doit garder une identité stable entre les versions d'un même projet afin que les dépendances puissent suivre la version publiée actuelle.

Quand un utilisateur crée un jalon dans une version de travail avec le même nom qu'un jalon supprimé ou absent de la version courante, le système doit demander s'il s'agit :

- du même jalon logique, en réutilisant son identité stable
- d'un nouveau jalon logique, avec une nouvelle identité stable

Si un utilisateur supprime un jalon utilisé comme dépendance, le système doit l'avertir et demander confirmation.
La suppression reste possible après confirmation, mais les dépendances concernées pourront apparaître en erreur si le jalon n'existe plus dans la version publiée.

Un jalon public permet à un projet d'annoncer une information du type :

- `j'aurai terminé ce livrable à telle date`
- `cette dépendance sera disponible à telle date`

Une activité du même projet ou d'un projet rattaché à la même hiérarchie peut ensuite déclarer qu'elle dépend de ce jalon.
Dans le MVP, une activité ne peut dépendre que d'un seul jalon.
Le modèle doit toutefois rester compatible avec plusieurs dépendances dans une évolution future.
La dépendance ne pointe pas vers une version archivée précise du jalon.
Elle pointe vers le jalon équivalent dans la version publiée actuelle du projet source.
Si ce jalon équivalent n'existe plus dans la version publiée actuelle, la dépendance reste enregistrée et apparaît en erreur.
Une activité ne peut pas dépendre d'un jalon qu'elle produit elle-même.
Ce cas doit être empêché et affiché comme une erreur.
Les dépendances circulaires indirectes doivent aussi être empêchées dès le MVP.

Exemple interdit :

- activité A produit le jalon JA
- activité B dépend de JA et produit le jalon JB
- activité A dépend de JB

Cette dépendance ne fait pas de planification automatique.
Elle sert uniquement à afficher une alerte si l'activité est prévue avant le jalon dépendant.
Pour un jalon lié à une activité, la date utilisée dans cette comparaison est la `end_date` actuelle de l'activité liée.

Exemple :

- le projet A publie un jalon `prototype disponible` au `15/06/2026`
- le projet B déclare qu'une activité dépend de ce jalon
- si la `start_date` de l'activité du projet B est antérieure à la date effective du jalon, le système affiche une alerte
- le système ne déplace pas automatiquement l'activité
- le système ne bloque pas la saisie

### Liaison projet / programme

Quand un jalon de projet est lié à la date de fin d'une activité, il peut aussi être rattaché à un jalon de programme.

Si un jalon de projet est positionné après le jalon de programme associé, il doit apparaître en rouge.

## Points à clarifier

- Quelle est la différence exacte entre équipe, service et département dans l’héritage des responsabilités ?
- Un projet est-il toujours rattaché à un seul périmètre principal, avec des liens vers d'autres projets ?
- Le pourcentage d’occupation de la ressource peut-il varier dans le temps ?
- Les rôles sont-ils uniquement définis au niveau département, ou hérités vers les services et équipes ?
- Un projet peut-il contenir des projets liés et des activités en même temps sans ambiguïté ?
- Faut-il gérer les capacités et les charges uniquement au mois, sans granularité plus fine ?
- Un jalon lié à une activité doit-il suivre automatiquement le déplacement de l’activité ?

## Risques de conception

- Le modèle peut devenir trop complexe si on mélange arborescence de projets et arborescence d'activités sans règles strictes.
- Il faut éviter de confondre capacité réelle d’une équipe et charge théorique issue des ressources.
- La notion de projet "au niveau société" doit être formalisée pour ne pas créer un cas particulier difficile à maintenir.
- Les vues de synthèse doivent être conçues à partir du même modèle de données, sinon le système deviendra incohérent.
