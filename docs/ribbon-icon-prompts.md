# Prompts de conception des icônes du ruban

Ce document fournit un prompt indépendant pour chaque métaphore utilisée dans
le ruban. Il est destiné à ChatGPT Image afin d'obtenir un **visuel de
référence** qui sera ensuite redessiné en SVG propre et validé avant
l'intégration. Une image générée ne doit pas être ajoutée telle quelle au
produit : elle ne garantit pas la géométrie, le poids de trait et la lisibilité
nécessaires aux tailles 16, 20 et 32 px.

## Règles de validation

Pour chaque résultat, conserver uniquement une proposition qui respecte ces
critères :

- vue frontale, métaphore immédiatement compréhensible, un élément principal
  et au plus un modificateur ;
- style monoligne Office/Windows, trait régulier, sans texte, chiffre, logo ni
  bordure de tuile ;
- aplats uniquement : pas de dégradé, ombre, texture, perspective, effet 3D ou
  photoréalisme ;
- fond transparent à la livraison ; contour gris foncé et, seulement si elle
  clarifie l'action, une couleur d'accent ;
- redessin vectoriel sur une grille 32 x 32 : trait de 1 px aux sorties 16–32
  px, marges de 2 px à 32 px, et espace de 1 px entre une base et un
  modificateur.

Ces règles reprennent le style *Monoline* des [instructions Microsoft pour les
icônes de ruban](https://learn.microsoft.com/fr-fr/office/dev/add-ins/design/add-in-icons).

## Prompts

Copier un bloc complet dans ChatGPT. Demander une seule proposition à la fois,
afin de pouvoir évaluer sa lisibilité avant la vectorisation.

### Activité

```text
Crée un visuel de référence pour l'icône d'une action « Ajouter une activité » dans un logiciel de planification de projet. Métaphore : une feuille de tâche simple avec deux courtes lignes, accompagnée d'un petit signe plus comme modificateur en bas à droite. Style des icônes monolignes de ruban Microsoft 365 : vue frontale, géométrie nette, contour gris anthracite régulier, fond blanc discret seulement à l'intérieur de la feuille, signe plus bleu Office. Une seule couleur d'accent. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. L'icône doit rester évidente à 16 px.
```

### Archiver

```text
Crée un visuel de référence pour l'action « Archiver ». Métaphore : une boîte d'archives frontale avec son couvercle et une petite fente horizontale. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, remplissage blanc ou gris très clair, aucun accent décoratif. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. L'icône doit être claire à 16 px.
```

### Retour aux projets

```text
Crée un visuel de référence pour l'action « Retour aux projets ». Métaphore : une flèche simple pointant vers la gauche, avec une courte barre verticale à gauche pour évoquer le retour à la liste. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, une seule couleur neutre, sans remplissage superflu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Capacité

```text
Crée un visuel de référence pour l'action « Capacité » d'un outil de gestion des ressources. Métaphore : un tableau ou calendrier très simple à trois colonnes, avec une seule zone de capacité occupée en bleu. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, fond blanc ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Limiter les détails pour une lecture à 16 px.
```

### Supprimer

```text
Crée un visuel de référence pour l'action destructive « Supprimer ». Métaphore : une corbeille frontale minimaliste avec couvercle, et un petit X rouge comme modificateur. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, corbeille blanche ou gris très clair, une seule couleur d'accent rouge réservée au X. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Rester net à 16 px.
```

### Département

```text
Crée un visuel de référence pour « Département ». Métaphore : un immeuble de bureau frontale très simplifié, avec une porte et quelques ouvertures carrées, sans détails architecturaux. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, remplissage blanc ou gris très clair, un petit accent bleu uniquement sur la porte. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Modifier

```text
Crée un visuel de référence pour l'action « Modifier ». Métaphore : un document simple et un crayon diagonal en petit modificateur au coin inférieur droit. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, document blanc, crayon bleu Office, avec un espace clair entre les deux formes. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Rester lisible à 16 px.
```

### Exporter vers Excel

```text
Crée un visuel de référence pour l'action « Exporter vers Excel ». Métaphore : une feuille de calcul simple, avec trois lignes de grille et une flèche dirigée vers le bas pour signifier le téléchargement ou l'export. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, fond blanc, un seul accent vert associé à la flèche ou à une cellule. Ne pas utiliser la lettre X, le mot Excel, ni le logo Microsoft. Canevas carré, sujet centré, sans texte, chiffres, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Filtrer

```text
Crée un visuel de référence pour l'action « Filtres ». Métaphore : un entonnoir simple, avec un petit signe plus bleu en modificateur au coin inférieur droit pour évoquer l'ajout ou l'ouverture de filtres. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, remplissage blanc ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Rester compréhensible à 16 px.
```

### Jalon

```text
Crée un visuel de référence pour « Ajouter un jalon » dans un planning. Métaphore : un petit drapeau triangulaire sur une hampe verticale, avec une seule zone d'accent bleu dans le drapeau. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, géométrie minimale et nette. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. L'icône doit rester nette et identifiable à 16 px.
```

### Nouveau projet

```text
Crée un visuel de référence pour « Nouveau projet ». Métaphore : un panneau de planification simple divisé en deux zones, avec un petit signe plus bleu comme modificateur en bas à droite. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, remplissage blanc ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Garder seulement les éléments indispensables pour 16 px.
```

### Nouvelle version

```text
Crée un visuel de référence pour « Créer une nouvelle version ». Métaphore : un document simple avec le coin supérieur plié, puis un petit signe plus bleu en bas à droite. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, fond blanc ou gris très clair, une seule couleur d'accent bleu, écart visuel net entre document et modificateur. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Suivant

```text
Crée un visuel de référence pour l'action de navigation « Après » ou « Suivant ». Métaphore : une flèche simple pointant vers la droite, suivie d'une courte barre verticale à droite. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, une seule couleur neutre, aucune décoration. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Ajouter une ressource

```text
Crée un visuel de référence pour l'action « Ajouter une ressource » dans un outil de planification. Métaphore : un buste de personne de face, avec un petit signe plus bleu en bas à droite. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, silhouette blanche ou gris très clair, une seule couleur d'accent bleu réservée au plus. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Rester clair à 16 px.
```

### Précédent

```text
Crée un visuel de référence pour l'action de navigation « Avant » ou « Précédent ». Métaphore : une flèche simple pointant vers la gauche, précédée d'une courte barre verticale à gauche. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, une seule couleur neutre, aucune décoration. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Projet

```text
Crée un visuel de référence pour « Ouvrir un projet ». Métaphore : un panneau de planification ou dossier de projet simple, partagé en deux zones, avec une petite tâche bleue dans la zone inférieure droite. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, remplissage blanc ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Conserver une lecture immédiate à 16 px.
```

### Publier

```text
Crée un visuel de référence pour l'action « Publier ». Métaphore : un document validé avec une coche, et une petite ligne de partage ou de sortie au bas du document. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, document blanc, une seule couleur d'accent verte ou bleue pour la coche. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Retirer / supprimer une association

```text
Crée un visuel de référence pour l'action « Retirer » : supprimer une association sans supprimer l'objet lui-même. Métaphore : un carré ou carte neutre avec un signe moins horizontal gris foncé, et une fine diagonale rouge comme modificateur discret. Style monoligne de ruban Microsoft 365 : vue frontale, remplissage blanc ou gris très clair, une seule couleur d'accent rouge. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Rester net à 16 px.
```

### Rôle

```text
Crée un visuel de référence pour « Rôle ». Métaphore : une carte d'identité ou badge de fonction simple, avec trois courtes lignes et un petit carré bleu en bas à droite. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, fond blanc ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Le badge doit rester identifiable à 16 px.
```

### Service

```text
Crée un visuel de référence pour « Service ». Métaphore : une mallette de travail frontale très simple, avec une poignée et deux courtes lignes intérieures, plus un petit carré bleu comme détail de statut. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, remplissage blanc ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Lisible à 16 px.
```

### Sous-activité

```text
Crée un visuel de référence pour « Ajouter une sous-activité ». Métaphore : une arborescence minimale avec une ligne verticale et deux embranchements, menant à une petite carte de tâche ; ajouter un petit signe plus bleu en bas à droite. Style monoligne de ruban Microsoft 365 : vue frontale, contour gris anthracite régulier, carte blanche ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Réduire les détails pour 16 px.
```

### Équipe

```text
Crée un visuel de référence pour « Équipe ». Métaphore : deux bustes de personnes de face, l'un légèrement plus petit derrière l'autre, avec un petit signe plus bleu au coin supérieur droit. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, silhouettes blanches ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Les deux personnes doivent rester lisibles à 16 px.
```

### Aujourd'hui

```text
Crée un visuel de référence pour l'action « Aujourd'hui » dans une vue calendrier. Métaphore : un calendrier de face, avec ses deux anneaux en haut et un unique carré bleu indiquant le jour courant. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, fond blanc ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Aucun chiffre de date ; lisible à 16 px.
```

### Ajouter un utilisateur

```text
Crée un visuel de référence pour « Ajouter un utilisateur ». Métaphore : un buste de personne de face, plus un signe plus bleu placé comme petit modificateur à droite. Style monoligne de ruban Microsoft 365 : contour gris anthracite régulier, silhouette blanche ou gris très clair, une seule couleur d'accent bleu. Canevas carré, sujet centré, sans texte, lettres, chiffres, logo, cadre, ombre, dégradé, texture, perspective ni effet 3D. Conserver une distinction nette avec l'icône de groupe et une lecture à 16 px.
```

## Après la génération

1. Sélectionner le visuel le plus simple et le plus lisible à petite taille.
2. Le redessiner à la main en SVG avec des tracés élémentaires, plutôt que de
   vectoriser automatiquement une image raster.
3. Préparer les déclinaisons PNG transparentes 16, 20 et 32 px si une
   intégration Office les exige ; l'interface Orbit actuelle utilise des SVG
   inline.
4. Vérifier chaque icône sur fond blanc, gris clair et dans les états survolé,
   actif et désactivé du ruban.
