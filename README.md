# Orbit

Application de gestion de projets et de planification de charge.

## Stack

- CakePHP 5
- PHP 8.3 en local
- MySQL 8
- Templates serveur, HTML/CSS et JavaScript léger

## Lancement local

```bash
brew services start php@8.3
PHP=/opt/homebrew/opt/php@8.3/bin/php bin/cake server -H 127.0.0.1 -p 8765
```

URL de test :

```text
http://127.0.0.1:8765/
```

Le vhost prévu est `http://orbit.local`.
Il doit pointer vers `webroot/` et utiliser PHP-FPM 8.3.

## Mise à jour base de données

Après un `git pull`, ouvrir :

```text
http://orbit.local/update.php
```

L'outil applique les fichiers SQL incrémentaux du dossier `sql/` et maintient
la version locale dans `sql/current.ini`.

## Documentation

La documentation projet est dans `docs/`.
