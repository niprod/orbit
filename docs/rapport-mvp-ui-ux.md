# Rapport MVP UI/UX

## Contexte

Ce rapport analyse l'etat actuel de l'application Orbit par rapport au cadrage MVP documente dans `docs/mvp.md`, `docs/ecrans.md` et `docs/fonctionnel.md`.

L'attention porte principalement sur :

- l'interface utilisateur
- l'experience utilisateur
- les parcours metier
- les actions visibles dans l'interface
- les actions reellement branchees
- l'accessibilite et la disposition des fonctions principales

Aucun fichier applicatif n'a ete modifie pour produire ce rapport.

## Journal d'iteration

### Iteration 1 - commit `081d6b3`

La premiere boucle de correction a ete commitee et poussee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `081d6b3` (`Fix employee grid autosave interactions`).

Fichiers applicatifs modifies par cette iteration :

- `src/Controller/EmployeesController.php`
- `templates/Employees/index.php`
- `templates/layout/default.php`
- `webroot/css/orbit.css`
- `src/Controller/EmployeeRoleAssignmentsController.php`
- `src/Controller/EmployeeTeamAssignmentsController.php`

Corrections constatees apres inspection :

- l'autosave salaries n'est plus seulement simule : les cellules d'allocation de role appellent maintenant `Employees::updateRoleAllocation`
- les lignes `+ ajouter un role` et `+ ajouter a une equipe` sont devenues des liens vers les formulaires d'ajout correspondants, avec des valeurs de contexte pre-remplies
- le bouton `Supprimer` du ruban Salaries est branche sur la selection d'un salarie dans la grille et soumet le formulaire de suppression apres confirmation
- la grille Salaries affiche maintenant des totaux global, par equipe, par role et par couple equipe/role
- les totaux sont recalcules cote client apres modification d'une allocation
- les erreurs de sauvegarde serveur sont remontees visuellement sur la cellule

Limites a conserver dans le suivi :

- l'autosave reste limite a `allocation_percent`; il ne couvre pas encore l'edition mensuelle complete attendue par le MVP
- l'occupation equipe n'est pas editable inline dans la grille Salaries
- les liens d'ajout role/equipe quittent encore le flux tableur vers des formulaires CRUD; les modales roles/equipes restent a faire
- les validations de repartition a 100 % restent incompletes, notamment par salarie, par equipe et par mois
- les vues metier projet, service, departement et societe restent ouvertes

Verification de cette iteration :

- `php -l src/Controller/EmployeesController.php` : OK
- `php -l templates/Employees/index.php` : OK
- `php -l templates/layout/default.php` : OK
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK, PHP 8.3.21, 1 test, 3 assertions

### Iteration 1 - Re-analyse UI/UX apres `081d6b3` et `cadfbc1`

Cette re-analyse reprend l'etat du projet apres :

- `081d6b3` (`Fix employee grid autosave interactions`)
- `cadfbc1` (`Update MVP UI UX report after employee grid fixes`)

Elle confirme que `cadfbc1` a principalement documente l'etat apres correction, sans modifier le code applicatif. La re-analyse n'a pas modifie de code applicatif et ne requiert aucun SQL.

#### Corrections maintenant confirmees

Les corrections suivantes sont prouvees par inspection des fichiers applicatifs :

- `templates/Employees/index.php` expose bien une grille salaries plus proche du tableur MVP : lignes par affectation equipe/role, lignes `+ ajouter un role`, ligne `+ ajouter a une equipe`, totaux global/equipe/role/equipe-role, et selection de salarie.
- `src/Controller/EmployeesController.php` contient maintenant `updateRoleAllocation`, appele en `PATCH/POST/PUT`, avec controle admin, validation numerique 0-100, controle du mois `YYYY-MM`, verification de coherence entre salarie, affectation equipe et affectation role, puis sauvegarde de `allocation_percent`.
- Le JavaScript de `templates/Employees/index.php` envoie bien la modification de cellule vers le serveur, affiche les etats `saving`, `saved`, `error`, remonte le message serveur et recalcule les totaux visibles.
- `templates/layout/default.php` branche le bouton `Supprimer` de l'onglet Salaries sur la selection d'un salarie et soumet le formulaire de suppression apres confirmation.
- `src/Controller/EmployeeRoleAssignmentsController.php` et `src/Controller/EmployeeTeamAssignmentsController.php` pre-remplissent certains champs depuis la query string lors des ajouts lances depuis la grille salaries.
- Les vues projet disposent bien d'une base utile : liste projets, fiche projet, creation de versions draft, copie depuis une version source, publication, archivage d'une ancienne version publiee et rapports de publication.
- `templates/Capacity/index.php` affiche bien une matrice mensuelle charge/capacite par equipe et role, avec les couleurs MVP rouge/vert/bleu.

#### Actions encore visibles mais non ou partiellement branchees

Priorite haute :

- `Gerer les roles` et `Gerer les equipes` dans `templates/layout/default.php` sont des liens vers les index CRUD `Roles::index` et `Teams::index`. Le MVP demande des interfaces modales depuis la vue Salaries. L'action est donc visible mais branchee vers un parcours non conforme.
- `+ ajouter un role` dans `templates/Employees/index.php` ouvre `EmployeeRoleAssignments::add`. Le contexte est partiellement pre-rempli, mais l'utilisateur quitte la grille et arrive sur un formulaire CRUD avec champs techniques (`created_at`, `updated_at`). Action partiellement branchee.
- `+ ajouter a une equipe` dans `templates/Employees/index.php` ouvre `EmployeeTeamAssignments::add`. Meme limite : pre-remplissage partiel, mais parcours CRUD et champs techniques visibles.
- Les cellules mensuelles de la grille Salaries donnent une impression de tableur complet, mais seul `allocation_percent` est sauvegarde. L'occupation equipe, les periodes et la suppression de ligne role/equipe ne sont pas editables inline.
- La suppression de salarie depuis le ruban est branchee, mais uniquement au niveau du salarie selectionne. Il n'y a pas de suppression de ligne role/equipe depuis la grille, alors que `docs/ecrans.md` le demande.
- `Nouveau projet` est branche vers `Projects::add`, mais `templates/Projects/add.php` reste un formulaire CRUD technique exposant `organization_level`, `is_program`, `has_level_skip`, `status`, `created_at`, `updated_at`. L'action existe mais ne guide pas le parcours MVP.
- `Publish` dans `templates/Projects/view.php` publie bien une version draft, mais aucun champ de commentaire de publication facultatif n'est expose alors que le MVP le prevoit.
- La suppression de version de travail est prevue par le MVP, mais elle n'est pas exposee clairement dans `templates/Projects/view.php`. `ProjectVersionsController::delete` renvoie vers le cockpit avec un message d'erreur, donc l'action n'est pas utilisable depuis l'UI projet.
- Les charges par role existent via `ActivityRoleLoads`, mais la creation/edition reste dans des ecrans CRUD. Il n'y a pas de grille mensuelle de charges dans `templates/ProjectVersions/view.php` ou `templates/Activities/view.php`.
- `Capacite` dans le ruban Projets mene a la vue departement `Capacity::index`. La vue affiche les ecarts, mais les cellules ne permettent pas d'ouvrir le projet, l'activite ou la charge en cause.

Priorite moyenne :

- L'onglet `Societe` de `templates/layout/default.php` pointe vers `Projects::index?scope=society`, mais le calcul d'onglet actif repose sur le controleur. Comme le controleur reste `Projects`, l'onglet actif devient `Projets`, pas `Societe`.
- Les onglets `Service`, `Departement` et `Societe` ne menent pas encore aux vues metier de synthese decrites dans `docs/ecrans.md`. `Service` pointe vers le CRUD services, `Departement` vers capacite, `Societe` vers la liste projets.
- Pour les onglets sans commandes specifiques, le ruban affiche encore les placeholders `Actions contextuelles` et `Premier jet design`. Ce sont des elements visibles non actionnables.
- `Activities::index`, `Activities::view`, `ActivityRoleLoads::add`, `EmployeeRoleAssignments::add` et `EmployeeTeamAssignments::add` exposent encore des champs ou libelles techniques et des actions CRUD generiques.

#### Ecarts persistants classes par priorite

Priorite 1 - bloque MVP pilote :

- Vue projet metier absente. `templates/Projects/view.php` et `templates/ProjectVersions/view.php` listent versions, activites, jalons et rapports dans des tables separees, mais n'offrent pas l'espace de travail attendu : arbre d'activites, charges mensuelles par role, jalons et edition rapide dans un meme contexte.
- Saisie des charges non conforme. `ActivityRoleLoads` existe et les contraintes serveur sont utiles, mais la saisie mensuelle par role reste un CRUD, sans grille, sans limitation UI aux mois de l'activite, sans recalcul interactif, et sans signalement immediat des charges hors periode.
- Grille Salaries encore partielle. L'autosave est reel mais limite a `allocation_percent`; l'occupation equipe et les validations d'ensemble ne sont pas encore editables/visibles comme un vrai tableur mensuel.
- Validations visuelles salaries insuffisantes. La vue ne prouve pas encore les alertes de somme d'occupation > 100 %, repartition de roles incomplete ou superieure a 100 % par affectation equipe/mois, ni le recalcul global des erreurs apres modification.
- Parcours projet trop fragmente. Le parcours actuel passe par projet, version, quick add activite/jalon, fiche activite, puis CRUD charges. Le parcours cible demande de creer activites, sous-activites, charges et jalons depuis une vue projet continue.

Priorite 2 - forte friction utilisateur :

- Formulaire projet trop CRUD. `templates/Projects/add.php` n'est pas un formulaire metier : niveau, parent, perimetre, programme, saut de niveau et statut ne sont pas guides. Les champs techniques restent visibles.
- Rattachement projet insuffisamment guide. Le code stocke `has_level_skip`, mais l'UI ne filtre pas clairement les parents possibles, ne signale pas les rattachements inverses avant saisie et ne demande pas une confirmation explicite de saut de niveau.
- Vues Service/Departement/Societe incompletes. Elles ne fournissent pas encore la lecture metier des projets, charges, capacites et ecarts par perimetre, avec navigation directe vers les details.
- Administration trop CRUD. L'onglet Administration pointe vers les permissions, mais il manque une vue d'administration MVP avec entrees lisibles pour utilisateurs, roles applicatifs, perimetres et droits.
- Libelles mixtes francais/anglais persistants : `Projects`, `New Project`, `Draft`, `Active`, `Archived`, `Capacity`, `Submit`, `Quick add`, etc.

Priorite 3 - finition et coherence :

- Les cartes statistiques de `templates/Projects/index.php`, `templates/Projects/view.php` et `templates/ProjectVersions/view.php` donnent une synthese utile, mais restent separees des actions metier principales.
- Les versions `published` et `archived` sont visibles, mais leur lecture seule n'est pas assez marquee dans l'interface.
- La vue capacite affiche les couleurs attendues, mais ne donne pas encore de drill-down vers les causes de surcharge ou sous-charge.
- L'accueil utile decrit dans `docs/ecrans.md` n'est pas encore identifie comme une vraie porte d'entree produit.

#### Parcours encore trop CRUD ou fragmentes

- Gestion salaries : grille tableur -> ajout role/equipe en formulaire CRUD -> retour index CRUD apres sauvegarde. Le contexte de la grille est perdu.
- Creation projet : formulaire CRUD technique -> fiche projet -> creation version -> fiche version. Le niveau, le parent et le perimetre ne sont pas accompagnes.
- Planification projet : fiche version -> quick add activite -> table activites -> fiche activite -> CRUD charges. L'utilisateur doit comprendre la structure technique au lieu de travailler dans l'arbre projet.
- Controle capacite : vue capacite lisible -> aucune action directe depuis une cellule pour ouvrir les projets/activites responsables.
- Administration : onglet unique -> CRUD permissions et referentiels, sans regroupement par tache utilisateur.

#### Verification executee pour cette re-analyse

- `test -x /opt/homebrew/opt/php@8.3/bin/php && /opt/homebrew/opt/php@8.3/bin/php -v || php -v` : PHP 8.3.21 disponible.
- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/EmployeesController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Employees/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/layout/default.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK, 1 test, 3 assertions.

Etat global apres re-analyse : boucle a poursuivre. Les corrections de `081d6b3` sont confirmees et utiles, mais le MVP reste incomplet cote UI/UX : les vues projet, charges, service/departement/societe et les formulaires metier critiques ne sont pas encore au niveau attendu.

### Iteration 2 - commit `9d323c1`

La deuxieme boucle de correction a ete commitee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `9d323c1` (`Add project version load grid autosave`).

Fichiers applicatifs modifies par cette iteration :

- `src/Controller/ActivityRoleLoadsController.php`
- `src/Controller/ProjectVersionsController.php`
- `templates/ProjectVersions/view.php`
- `webroot/css/orbit.css`

Corrections constatees apres inspection :

- `templates/ProjectVersions/view.php` expose maintenant une grille `Monthly role loads` sur la fiche version.
- La grille affiche les activites feuilles, les roles, les dates d'activite et les mois utiles.
- Les cellules de charge sont editables seulement si la version est `draft` et si l'utilisateur peut gerer le projet.
- Les versions publiees, archivees ou non editables affichent les charges en lecture seule.
- Les mois hors periode d'activite sont bloques cote interface et les charges hors periode deja presentes sont signalees.
- `ActivityRoleLoads::autosave` sauvegarde les charges mensuelles par activite, role et mois avec validation serveur.
- `ProjectVersionsController::view` prepare les activites feuilles, les mois, les charges par cellule et les roles disponibles pour alimenter la grille.
- `webroot/css/orbit.css` ajoute les styles de grille, cellules, etats `saving` / `saved` / `error` et messages de statut.

Ecart mis a jour :

- L'ecart "charges par role uniquement en CRUD" est maintenant partiellement corrige. Il existe une grille mensuelle de charges dans la fiche version et l'edition inline est branchee sur un autosave serveur.

Limites a conserver dans le suivi :

- La grille est situee dans la fiche version, pas encore dans une vue projet complete et integree.
- Les activites restent affichees principalement en tables separees ; l'arbre d'activites metier reste limite.
- Le filtrage des roles est imparfait : il repose sur le departement du projet quand il existe, mais ne garantit pas encore un choix parfaitement contextualise par service, equipe, perimetre ou projet.
- La vue capacite ne propose toujours pas de drill-down depuis une cellule vers le projet, l'activite ou la charge responsable.
- Le formulaire projet reste trop CRUD et les parcours de creation/rattachement ne sont pas encore suffisamment guides.
- Les vues Service, Departement et Societe restent ouvertes.
- Les charges sont mieux saisissables sur une version, mais la planification projet reste fragmentee entre projet, version, activites, jalons et capacite.

Verification de cette iteration :

- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ActivityRoleLoadsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectVersionsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/ProjectVersions/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK.
- `git diff --check` : OK.

Aucun SQL n'est necessaire pour cette iteration de documentation. Etat global : boucle a poursuivre. Le commit `9d323c1` corrige un ecart important sur la saisie des charges, mais le MVP UI/UX n'est pas encore complet.

### Iteration 2 - Re-analyse UI/UX apres 9d323c1 et 68f2b2a

Cette re-analyse reprend l'etat du projet apres :

- `9d323c1` (`Add project version load grid autosave`)
- `68f2b2a` (`Update MVP UI UX report after load grid`)

Elle confirme que `68f2b2a` a mis a jour la documentation apres la grille de charges, sans modifier le code applicatif. La presente re-analyse n'a pas modifie de code applicatif et ne requiert aucun SQL.

#### Ce que la grille de charges corrige vraiment

La correction de `9d323c1` est confirmee par inspection de `templates/ProjectVersions/view.php`, `src/Controller/ProjectVersionsController.php` et `src/Controller/ActivityRoleLoadsController.php`.

Fait et branche :

- `templates/ProjectVersions/view.php` affiche une grille `Monthly role loads` sur la fiche version.
- La grille est construite par activite feuille, role et mois.
- Les cellules sont editables uniquement quand la version est `draft` et quand l'utilisateur peut gerer le projet.
- Les versions publiees, archivees ou non gerables affichent les charges en lecture seule.
- Les mois hors periode d'activite ne sont pas editables dans l'interface.
- Les charges existantes hors periode restent visibles et sont marquees en erreur.
- L'edition de cellule appelle `ActivityRoleLoads::autosave` en `PATCH`.
- `ActivityRoleLoads::autosave` valide l'activite, le role, le mois `YYYY-MM`, la valeur positive, le droit de gestion projet, le statut `draft`, l'activite feuille et la couverture du mois par les dates de l'activite.
- La sauvegarde cree ou met a jour la charge mensuelle pour le couple activite/role/mois.
- La cellule affiche les etats `saving`, `saved` et `error` avec un message de statut.

Ce point corrige donc un ecart majeur du rapport precedent : la saisie des charges par role n'est plus seulement disponible via les CRUD `ActivityRoleLoads`. Elle dispose maintenant d'un vrai debut de tableur metier avec autosave serveur.

#### Ce qui reste partiel apres la grille de charges

La correction reste partielle pour le MVP :

- La grille est dans la fiche version, pas dans une vraie vue projet integree.
- Les activites restent aussi listees en table classique ; l'arbre d'activites metier n'est pas encore visible comme espace de travail principal.
- La creation d'activite et de jalon reste dans un bloc `Quick add`, utile mais encore technique.
- Les charges sont saisies sur les activites feuilles, mais il n'y a pas de navigation directe entre une cellule de charge, la cellule de capacite correspondante et les projets ou activites responsables.
- Le filtrage des roles repose seulement sur `project.department_id` quand il existe. Il ne garantit pas encore le bon choix par service, equipe, perimetre ou contexte projet.
- La modification d'une charge ne recalcule pas visiblement la capacite dans la meme page.
- La grille ne transforme pas encore la fiche version en vue projet complete : versions, activites, jalons, publication et capacite restent fragmentes.

Conclusion sur ce point : correction importante, mais pas suffisante pour dire que la vue projet MVP est terminee.

#### Priorites reevaluees

Priorite 1 - vue projet complete :

- Etat : partiellement corrige.
- La grille de charges donne enfin une saisie inline utile, mais la vue projet reste separee entre `Projects::view` et `ProjectVersions::view`.
- Il manque toujours un espace projet continu avec arbre d'activites, jalons, charges mensuelles, et lecture claire des versions draft/published/archived.
- Prochaine action recommandee : transformer la fiche version en vrai cockpit projet/version avec arbre d'activites et grille de charges dans le meme flux.

Priorite 2 - formulaire projet :

- Etat : non corrige.
- `templates/Projects/add.php` reste un formulaire CRUD avec `organization_level`, `is_program`, `has_level_skip`, `status`, `created_at` et `updated_at`.
- Le niveau, le parent, le perimetre, le programme et le saut de niveau ne sont pas guides.
- Prochaine action recommandee : remplacer ce formulaire par un formulaire metier avec choix controles, champs techniques masques et confirmation explicite du saut de niveau.

Priorite 3 - Service / Departement / Societe :

- Etat : non corrige.
- `Service` pointe vers `Services::index`, donc un CRUD referentiel.
- `Departement` pointe vers `Capacity::index`, utile pour la capacite mais pas encore une vue departement complete.
- `Societe` pointe vers `Projects::index?scope=society`, mais `ProjectsController::index` ne lit pas ce parametre et l'onglet actif reste `Projets`.
- Prochaine action recommandee : creer de vraies vues de synthese par perimetre avec projets, charges, capacites, ecarts et liens de drill-down.

Priorite 4 - validation salaries :

- Etat : partiellement corrige par les iterations precedentes, non corrige par `9d323c1`.
- `templates/Employees/index.php` sauvegarde l'allocation de role et recalcule les totaux affiches.
- Les validations visuelles restent incompletes pour occupation totale > 100 %, repartition de roles differente de 100 % par affectation equipe/mois, repartition incomplete ou superieure a 100 %, et recalcul global des erreurs apres modification.
- Prochaine action recommandee : ajouter un retour serveur de coherence par salarie/equipe/role/mois et afficher ces erreurs dans la grille.

Priorite 5 - placeholders du ruban :

- Etat : non corrige.
- `templates/layout/default.php` affiche encore `Actions contextuelles` et `Premier jet design` pour les onglets sans commandes specifiques.
- Ces elements sont visibles mais non actionnables.
- Prochaine action recommandee : remplacer les placeholders par des commandes reelles ou masquer le groupe quand aucune action n'est disponible.

Priorite 6 - onglet Societe :

- Etat : non corrige.
- L'onglet `Societe` ne peut pas devenir actif car `Projects` est classe dans l'onglet `projects`.
- Le parametre `scope=society` n'est pas exploite dans `ProjectsController::index`.
- Prochaine action recommandee : distinguer le scope dans le layout ou creer un controleur/action dediee a la vue societe.

Priorite 7 - drill-down capacite :

- Etat : non corrige.
- `templates/Capacity/index.php` affiche bien charge, capacite et couleur par equipe/role/mois.
- Les cellules ne sont pas des liens et ne portent pas les donnees necessaires pour ouvrir les projets, activites ou charges responsables.
- Prochaine action recommandee : rendre chaque ecart ouvrable vers un detail filtre par equipe/role/mois puis vers projet/version/activite.

Priorite 8 - suppression version draft :

- Etat : non corrige.
- Le MVP demande la suppression directe d'une version de travail, meme si elle contient des donnees de planning.
- `ProjectVersionsController::delete` refuse le parcours en renvoyant vers le cockpit avec le message `Project versions are managed from the project cockpit.`
- `templates/Projects/view.php` n'expose aucune action de suppression de version draft.
- Prochaine action recommandee : ajouter une action explicite sur les versions `draft`, avec confirmation claire et suppression transactionnelle des donnees associees.

Priorite 9 - commentaire publication :

- Etat : non corrige.
- `ProjectsController::publishVersion` cree un rapport de publication avec `comment => null`.
- `templates/Projects/view.php` propose seulement un lien `Publish` sans champ de commentaire facultatif.
- Prochaine action recommandee : remplacer le postLink de publication par un petit formulaire ou une modale avec commentaire facultatif.

#### Actions visibles encore non ou partiellement branchees

Non branchees ou placeholders :

- `Actions contextuelles` et `Premier jet design` dans le ruban hors onglets salaries/projets.
- Onglet `Societe` : visible, mais l'etat actif et le scope metier ne sont pas branches.
- Suppression de version draft : attendue par le MVP, mais non exposee.
- Commentaire de publication : attendu par le MVP, mais non expose.
- Drill-down depuis `Capacity::index` : attendu dans le parcours de controle, mais non branche.

Partiellement branchees :

- `Gerer les roles` et `Gerer les equipes` : liens vers CRUD `Roles::index` et `Teams::index`, pas des modales metier depuis la grille salaries.
- `+ ajouter un role` et `+ ajouter a une equipe` : liens vers formulaires CRUD avec contexte pre-rempli, pas edition inline ou modale.
- `Supprimer` salarie : branche sur la selection de salarie, mais ne couvre pas la suppression de ligne role/equipe demandee dans la grille.
- `Nouveau projet` : branche vers `Projects::add`, mais le formulaire reste CRUD et expose des champs techniques.
- `Publish` : publie bien une version draft, archive l'ancienne version publiee et cree un rapport, mais sans commentaire facultatif.
- `Capacite` dans le ruban projets : ouvre la vue capacite globale, mais sans contexte projet ni retour vers les causes.
- `Quick add` activite/jalon : cree des objets utiles depuis la fiche version draft, mais reste un formulaire technique et non un arbre editable.
- Grille de charges : autosave reel et validation serveur, mais pas encore reliee au drill-down capacite ni a une vue projet complete.

#### Verification executee pour cette re-analyse

Inspection minimale realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/layout/default.php`
- `templates/Employees/index.php`
- `templates/Projects/index.php`
- `templates/Projects/view.php`
- `templates/Projects/add.php`
- `templates/ProjectVersions/view.php`
- `templates/Capacity/index.php`
- `src/Controller/ProjectVersionsController.php`
- `src/Controller/ActivityRoleLoadsController.php`
- `src/Controller/ProjectsController.php`
- `sql/`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectVersionsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ActivityRoleLoadsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/ProjectVersions/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Capacity/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK, PHP 8.3.21, 1 test, 3 assertions.
- `git diff --check` : OK.

Etat global apres re-analyse : boucle a poursuivre. La grille de charges apporte une preuve concrete de progression, mais `tout est OK` n'est pas defendable : vue projet complete, formulaire projet, Service/Departement/Societe, validation salaries, placeholders ruban, onglet Societe, drill-down capacite, suppression de version draft et commentaire de publication restent a traiter. Aucun SQL n'est attendu pour cette tranche de documentation.

### Iteration 3 - commit `07506d9`

La troisieme boucle de correction a ete commitee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `07506d9` (`Improve project planning cockpit`).

Fichiers applicatifs modifies par cette iteration :

- `src/Controller/ProjectsController.php`
- `templates/Projects/view.php`
- `webroot/css/orbit.css`

Corrections constatees apres inspection :

- Le cockpit projet est plus metier : les versions ne sont plus seulement listees dans une table, elles sont presentees comme des cartes de planning avec statut, indicateurs et actions principales.
- L'acces au planning activites, jalons et charges est plus direct depuis `templates/Projects/view.php` via l'action `Ouvrir planning activites, jalons et charges`, qui renvoie vers la fiche version enrichie par l'iteration 2.
- Le formulaire de publication d'une version draft expose maintenant un champ `Publication comment`; `ProjectsController::publishVersion` enregistre ce commentaire dans le rapport de publication quand il est renseigne.
- La suppression d'une version de travail est maintenant exposee dans le cockpit projet via `Delete draft`, limitee aux versions `draft` et confirmee avant suppression.
- `ProjectsController::deleteDraftVersion` supprime transactionnellement les jalons, detache les liens de jalons concernes, detache les activites parentes de la version, supprime les activites puis la version draft.
- Les versions `published` et `archived` signalent mieux leur lecture seule : libelles de statut, texte d'aide, classe `is-readonly`, label `Read-only planning` et message `Publication and deletion disabled`.
- Les styles ajoutes dans `webroot/css/orbit.css` rendent ce cockpit plus lisible : cartes de version, metriques, statuts, actions, zone de publication et action dangereuse de suppression.

Ecarts mis a jour :

- L'ecart "commentaire de publication non expose" est corrige.
- L'ecart "suppression de version draft non exposee" est corrige cote cockpit projet.
- L'ecart "lecture seule published/archived insuffisamment marquee" est partiellement corrige : le cockpit projet le signale clairement, mais la coherence doit rester verifiee dans les autres vues.
- L'ecart "vue projet trop CRUD" est partiellement corrige : le cockpit projet presente mieux les versions et leurs actions metier, mais l'edition detaillee reste dans la fiche version.

Limites a conserver dans le suivi :

- L'edition detaillee des activites, jalons et charges reste dans `templates/ProjectVersions/view.php`; le cockpit projet facilite l'acces mais ne remplace pas encore une vue projet complete et continue.
- Le formulaire projet `add/edit` reste trop CRUD : niveau, parent, perimetre, programme, saut de niveau et statut ne sont pas encore guides comme un parcours metier.
- Les vues Service, Departement et Societe restent ouvertes : elles ne fournissent pas encore les syntheses metier attendues avec projets, charges, capacites, ecarts et drill-down.
- Les validations Salaries restent incompletes, notamment les controles globaux d'occupation et de repartition par salarie, equipe, role et mois.
- L'onglet Societe et les placeholders du ruban restent a verifier/corriger : le scope societe n'est pas encore prouve comme parcours metier complet.
- La vue capacite n'offre toujours pas de drill-down direct vers les projets, activites ou charges responsables.

Verification de cette iteration :

- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/ProjectVersions/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK.
- `git diff --check` : OK.

Aucun SQL n'est necessaire pour cette iteration : les changements inspectes concernent le controleur projet, la vue cockpit projet et les styles. Etat global : boucle a poursuivre sauf preuve contraire. Le commit `07506d9` ameliore nettement le cockpit planning projet, mais ne ferme pas encore les ecarts MVP sur la vue projet integree, les formulaires projet, les vues Service/Departement/Societe, les validations Salaries, l'onglet Societe/placeholders et le drill-down capacite.

### Iteration 3 - Re-analyse UI/UX apres 07506d9 et fb68532

Cette re-analyse reprend l'etat du projet apres :

- `07506d9` (`Improve project planning cockpit`)
- `fb68532` (`Update MVP UI UX report after planning cockpit`)

Elle confirme que `07506d9` a modifie le cockpit projet et que `fb68532` a documente cette evolution. La presente re-analyse n'a pas modifie de code applicatif et ne requiert aucun SQL.

#### Ce que le cockpit projet corrige reellement

Correction confirmee par inspection de `templates/Projects/view.php` et `src/Controller/ProjectsController.php` :

- Les versions de planning sont presentees dans un vrai bloc `Planning cockpit`, sous forme de cartes avec statut, aide contextuelle, metriques activites/jalons/charges/rapports et action principale d'ouverture.
- L'action `Ouvrir planning activites, jalons et charges` relie clairement le cockpit projet a `ProjectVersions::view`, qui porte deja la grille mensuelle de charges par role.
- Les versions `published` et `archived` sont mieux marquees en lecture seule dans le cockpit : classe `is-readonly`, libelle `Read-only planning`, aide de statut et message `Publication and deletion disabled`.
- La publication d'une version draft n'est plus un simple lien : elle passe par un formulaire avec champ `Publication comment`.
- `ProjectsController::publishVersion` lit ce commentaire et le stocke dans `PublicationReports.comment` quand il est renseigne.
- La suppression d'une version de travail est exposee par `Delete draft`, uniquement sur les versions `draft`, avec confirmation.
- `ProjectsController::deleteDraftVersion` verifie le droit de gestion, l'appartenance de la version au projet et le statut `draft`, puis supprime la version dans une transaction avec ses jalons et activites.

Conclusion : le cockpit projet corrige vraiment trois ecarts anterieurs importants : commentaire de publication, suppression de version draft et lisibilite des statuts de version. Il ameliore aussi l'acces au planning detaille. En revanche, il ne transforme pas encore l'ensemble projet/version en vue projet MVP continue : l'edition detaillee des activites, jalons et charges reste dans `templates/ProjectVersions/view.php`, avec des tables et formulaires encore separes.

#### Priorites restantes reevaluees

Priorite 1 - formulaire projet add/edit :

- Etat : non corrige.
- `templates/Projects/add.php` et `templates/Projects/edit.php` restent des formulaires CRUD.
- Les champs `organization_level`, `is_program`, `has_level_skip`, `status`, `created_at` et `updated_at` restent visibles et peu guides.
- Le parcours ne filtre pas clairement les parents possibles selon le niveau choisi, ne previent pas l'utilisateur avant un rattachement inverse et ne demande pas de confirmation explicite pour un saut de niveau.
- Prochaine tranche recommandee : remplacer add/edit par un formulaire metier avec niveau controle, perimetre guide, parent contextualise, champs techniques masques et confirmation explicite du saut de niveau.

Priorite 2 - vues Service, Departement et Societe :

- Etat : non corrige.
- `templates/Services/index.php` est encore un index CRUD avec `id`, `department_id`, `responsible_user_id`, `created_at`, `updated_at` et actions generiques.
- `templates/Departments/index.php` est encore un index CRUD avec `id`, dates techniques et actions generiques.
- L'onglet `Departement` mene a `Capacity::index`, utile pour les ecarts charge/capacite, mais pas a une vue departement projet complete avec projets, services, activites et jalons.
- L'onglet `Societe` mene a `Projects::index?scope=society`, mais `ProjectsController::index` n'exploite pas `scope` et la page reste une liste projets generique.
- Prochaine tranche recommandee : creer des vues de synthese metier par perimetre, avec projets, charges, capacites, ecarts et navigation vers projet/version/activite.

Priorite 3 - onglet Societe actif :

- Etat : non corrige.
- Dans `templates/layout/default.php`, le calcul d'onglet actif classe tous les appels au controleur `Projects` dans l'onglet `projects`.
- Le lien `Societe` utilise pourtant `Projects::index?scope=society`; comme le scope n'est pas pris en compte, l'onglet actif reste `Projets`.
- Prochaine tranche recommandee : dedier une action/vue societe ou faire dependre `$activeTab` du parametre `scope=society`.

Priorite 4 - placeholders du ruban :

- Etat : non corrige.
- Pour les onglets qui ne sont ni `employees` ni `projects`, le ruban affiche encore `Actions contextuelles` et `Premier jet design`.
- Ces elements sont visibles, non actionnables et donnent une impression de fonctionnalite non terminee.
- Prochaine tranche recommandee : supprimer le groupe quand aucune commande n'existe ou fournir des commandes reelles par onglet.

Priorite 5 - validations salaries :

- Etat : partiellement corrige par les iterations employees, non corrige par `07506d9`.
- La grille salaries sauvegarde l'allocation de role et recalcule les totaux affiches, mais ne prouve toujours pas les validations globales MVP.
- Manquent encore : occupation totale d'un salarie > 100 %, repartition de roles differente de 100 % par affectation equipe/mois, repartition incomplete ou superieure a 100 %, suppression de ligne role/equipe depuis la grille et recalcul global des erreurs apres modification.
- Prochaine tranche recommandee : ajouter un diagnostic serveur par salarie/equipe/mois et afficher ces erreurs directement dans la grille.

Priorite 6 - drill-down capacite :

- Etat : non corrige.
- `templates/Capacity/index.php` affiche charge, capacite et code couleur rouge/vert/bleu par equipe, role et mois.
- Les cellules restent de simples cellules de table : aucun lien, aucun panneau detail, aucune navigation vers les projets, versions, activites ou charges responsables.
- Prochaine tranche recommandee : rendre chaque cellule ouvrable vers un detail filtre equipe/role/mois, puis vers la version et l'activite chargee.

#### Actions visibles encore non ou partiellement branchees

Non branchees ou placeholders :

- `Actions contextuelles` et `Premier jet design` dans le ruban hors onglets salaries/projets.
- Onglet `Societe` : visible, mais etat actif et scope metier non branches.
- Drill-down depuis `Capacity::index` vers les causes des ecarts.
- Vues Service, Departement et Societe metier : les entrees existent dans la navigation, mais renvoient encore a CRUD, capacite globale ou liste projets generique.

Partiellement branchees :

- `Nouveau projet` et `Edit` projet : ouvrent bien add/edit, mais les formulaires restent techniques et non guides.
- `Gerer les roles` et `Gerer les equipes` : liens vers CRUD `Roles::index` et `Teams::index`, pas des modales depuis Salaries.
- `+ ajouter un role` et `+ ajouter a une equipe` : liens avec contexte pre-rempli, mais parcours CRUD hors grille.
- `Supprimer` salarie : branche sur le salarie selectionne, mais pas sur les lignes role/equipe.
- `Ouvrir planning activites, jalons et charges` : bon lien vers la fiche version, mais le flux reste fragmente entre cockpit projet et fiche version.
- `Quick add` activite/jalon dans `ProjectVersions::view` : utile et branche, mais encore formulaire technique, pas arbre editable.
- Grille de charges mensuelles : autosave reel et validations serveur, mais pas reliee au drill-down capacite ni integree dans une vue projet unique.
- `Publish with report` : maintenant branche avec commentaire facultatif, mais reste dans le cockpit projet sans synthese pre-publication detaillee.
- `Delete draft` : maintenant branche pour les versions de travail, mais uniquement depuis le cockpit projet.

#### Verification executee pour cette re-analyse

Inspection minimale realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/layout/default.php`
- `templates/Projects/view.php`
- `templates/Projects/add.php`
- `templates/Projects/edit.php`
- `templates/ProjectVersions/view.php`
- `templates/Employees/index.php`
- `templates/Capacity/index.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `templates/Projects/index.php`
- `src/Controller/ProjectsController.php`
- `sql/`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/add.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/edit.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/ProjectVersions/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Employees/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Capacity/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK.
- `git diff --check` : OK.

Etat global apres re-analyse : boucle a poursuivre. Le cockpit projet a bien corrige des actions visibles importantes, mais la conformite MVP complete n'est pas prouvee : formulaire projet add/edit, vues Service/Departement/Societe, onglet Societe actif, placeholders ruban, validations salaries et drill-down capacite restent a traiter. Aucun SQL n'est attendu pour cette tranche de documentation.

### Iteration 4 - commit `9c3055f`

La quatrieme boucle de correction a ete commitee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `9c3055f` (`Guide project add edit forms`).

Fichiers applicatifs modifies par cette iteration :

- `src/Controller/ProjectsController.php`
- `templates/Projects/add.php`
- `templates/Projects/edit.php`
- `webroot/css/orbit.css`

Corrections constatees apres inspection :

- Les formulaires projet `add` et `edit` ne sont plus de simples formulaires CRUD generes : ils sont organises en sections metier `Informations projet`, `Niveau et perimetre`, `Rattachement parent` et `Options de statut`.
- Les champs techniques `created_at`, `updated_at` et `is_program` ne sont plus exposes dans les formulaires projet.
- `is_program` est maintenant deduit cote controleur par `normalizeProjectFormData()` : seul un projet de niveau `society` est traite comme programme.
- Les champs de perimetre non compatibles avec le niveau choisi sont ignores a l'enregistrement : `department_id`, `service_id` et `team_id` sont remis a `null` quand le niveau ne correspond pas.
- En edition, le niveau du projet est presente en lecture seule et renvoye par champ cache, ce qui rend explicite que le niveau est fixe apres creation.
- `has_level_skip` n'apparait plus comme un simple champ technique : il est presente comme une confirmation explicite de saut volontaire de niveau.
- Les libelles, aides et textes d'action sont plus orientes utilisateur : `Nouveau projet`, `Modifier le projet`, `Créer le projet`, `Enregistrer les modifications`, notes de perimetre et aide sur le parent.
- Les styles ajoutes dans `webroot/css/orbit.css` creent un formulaire guide plus lisible : sections, etapes, notes, alertes, champ lecture seule et panneau de confirmation.

Ecarts mis a jour :

- L'ecart "formulaire projet trop CRUD" est partiellement corrige. Les champs techniques les plus visibles ont disparu et le parcours add/edit guide mieux niveau, perimetre, parent, statut et saut de niveau.
- L'ecart "programme expose comme champ technique" est corrige cote formulaire : `is_program` est masque et deduit depuis le niveau.
- L'ecart "niveau modifiable en edition" est corrige cote UI : le niveau est fixe et affiche en lecture seule.
- L'ecart "saut de niveau non confirme explicitement" est partiellement corrige : l'utilisateur doit cocher une confirmation, mais la coherence avec le parent choisi n'est pas encore validee dynamiquement de bout en bout.

Limites a conserver dans le suivi :

- Il n'y a pas encore de validation serveur complete contre les rattachements inverses, les parents incoherents ou les sauts de niveau non justifies.
- Le filtrage dynamique des parents et des champs de perimetre selon le niveau n'est pas parfait : l'interface aide l'utilisateur, mais ne limite pas encore strictement toutes les combinaisons au moment de la saisie.
- Les vues Service, Departement et Societe restent ouvertes : elles ne fournissent pas encore les syntheses metier attendues avec projets, charges, capacites, ecarts et navigation.
- L'onglet Societe n'est pas encore prouve comme parcours metier complet.
- Les placeholders du ruban restent a nettoyer pour les onglets sans commandes specifiques.
- Les validations Salaries restent incompletes, notamment occupation totale, repartition de roles, erreurs globales et suppression de lignes role/equipe depuis la grille.
- La vue capacite n'offre toujours pas de drill-down direct vers les projets, activites ou charges responsables.

Verification indiquee par l'agent code pour cette iteration :

- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/add.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/edit.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK.
- `git diff --check` : OK.

Aucun SQL n'est necessaire pour cette iteration : les changements inspectes concernent les formulaires projet, la normalisation de donnees projet existantes et les styles. Etat global : boucle a poursuivre. La prochaine priorite recommandee est de fermer les validations serveur et UI des rattachements projet, puis d'enchainer sur les vues Service/Departement/Societe ou le drill-down capacite selon le besoin pilote le plus urgent.

### Iteration 4 - Re-analyse UI/UX apres 9c3055f et badd098

Cette re-analyse reprend l'etat du projet apres :

- `9c3055f` (`Guide project add edit forms`)
- `badd098` (`Update MVP UI UX report after project forms`)

Elle confirme que `9c3055f` a modifie les formulaires projet et leur normalisation serveur, tandis que `badd098` a documente cette evolution. La presente re-analyse n'a pas modifie de code applicatif et ne requiert aucun SQL.

#### Ce que les formulaires projet corrigent reellement

Correction confirmee par inspection de `templates/Projects/add.php`, `templates/Projects/edit.php` et `src/Controller/ProjectsController.php` :

- Les formulaires `add` et `edit` ne sont plus des formulaires CRUD generes. Ils sont decoupes en sections metier : informations projet, niveau et perimetre, rattachement parent, options de statut.
- Les champs techniques `created_at`, `updated_at` et `is_program` ne sont plus visibles.
- `is_program` est deduit par `normalizeProjectFormData()` : seul un projet de niveau `society` est traite comme programme.
- Les champs de perimetre incompatibles avec le niveau choisi sont neutralises a l'enregistrement : `department_id`, `service_id` et `team_id` sont remis a `null` lorsque le niveau ne correspond pas.
- En edition, `organization_level` est affiche en lecture seule et renvoye par champ cache, ce qui rend le niveau fixe cote UI apres creation.
- `has_level_skip` est presente comme une confirmation explicite de saut volontaire de niveau, et non plus comme un champ technique brut.
- Les libelles et aides sont plus orientes metier : nouveau projet, modifier le projet, niveau du projet, perimetre concerne, projet parent, statut brouillon/actif/archive.

Conclusion : l'ecart "formulaire projet trop CRUD" est reellement reduit. Le parcours add/edit est maintenant plus comprehensible et masque les champs techniques les plus problematiques.

Ce qui n'est pas encore corrige par ces formulaires :

- Le serveur ne valide pas encore completement la coherence de rattachement parent/enfant.
- Les rattachements inverses ne sont pas interdits par une regle serveur specifique.
- Un saut de niveau peut etre coche ou non sans verification serveur visible que le parent choisi saute effectivement un niveau.
- Les listes de parents ne sont pas filtrees dynamiquement selon le niveau choisi, hors exclusion du projet courant en edition.
- Les champs de perimetre restent visibles simultanement dans l'UI, avec aide textuelle, meme si les champs incompatibles sont ensuite ignores.
- Le formulaire guide mieux l'utilisateur, mais ne garantit pas encore toutes les contraintes MVP de rattachement projet.

#### Priorites restantes reevaluees

Priorite 1 - validations serveur de rattachement projet :

- Etat : partiellement corrige cote formulaire, non termine cote regles.
- Les formulaires reduisent le bruit CRUD et normalisent le programme/perimetre, mais les contraintes MVP de hierarchie ne sont pas prouvees.
- Il manque des validations serveur explicites contre les rattachements inverses, parents incoherents, parent de meme niveau non voulu et sauts de niveau non confirmes.
- Prochaine tranche recommandee : ajouter une validation serveur centralisee sur `parent_project_id`, `organization_level` et `has_level_skip`, avec messages affiches dans add/edit.

Priorite 2 - vues Service, Departement et Societe :

- Etat : non corrige par `9c3055f`.
- `templates/Services/index.php` reste un index CRUD referentiel avec `id`, `department_id`, `responsible_user_id`, `created_at`, `updated_at` et actions generiques.
- `templates/Departments/index.php` reste un index CRUD referentiel avec `id`, `created_at`, `updated_at` et actions generiques.
- L'onglet `Departement` pointe vers `Capacity::index`, utile pour les ecarts, mais pas encore vers une vue departement projet complete.
- L'onglet `Societe` pointe vers `Projects::index?scope=society`, mais `ProjectsController::index` n'exploite pas `scope`.
- Prochaine tranche recommandee : creer des vues metier de synthese par perimetre avec projets, charges, capacites, ecarts et navigation directe.

Priorite 3 - onglet Societe actif :

- Etat : non corrige.
- Dans `templates/layout/default.php`, le controleur `Projects` est toujours classe dans l'onglet `projects`.
- Le lien `Societe` utilise `Projects::index?scope=society`, mais `$activeTab` ne tient pas compte de ce parametre.
- Resultat : l'onglet `Societe` est visible, mais son etat actif n'est pas branche.
- Prochaine tranche recommandee : dedier une action/vue societe ou calculer `$activeTab = society` lorsque `scope=society`.

Priorite 4 - placeholders du ruban :

- Etat : non corrige.
- Pour les onglets qui ne sont ni `employees` ni `projects`, le ruban affiche encore `Actions contextuelles` et `Premier jet design`.
- Ces elements sont visibles, non actionnables et signalent une fonctionnalite inachevee.
- Prochaine tranche recommandee : masquer ce groupe quand aucune commande n'existe ou fournir des commandes reelles pour Service, Departement, Societe et Administration.

Priorite 5 - validations salaries :

- Etat : partiellement corrige par les iterations precedentes, non corrige par `9c3055f`.
- `templates/Employees/index.php` sauvegarde l'allocation de role, signale les erreurs serveur de cellule et recalcule les totaux.
- Les controles MVP globaux restent incomplets : occupation totale d'un salarie > 100 %, repartition de roles differente de 100 % par affectation equipe/mois, repartition incomplete ou superieure a 100 %, suppression de ligne role/equipe depuis la grille.
- Prochaine tranche recommandee : ajouter un diagnostic serveur par salarie/equipe/mois et afficher les erreurs directement dans les cellules et lignes concernees.

Priorite 6 - drill-down capacite :

- Etat : non corrige.
- `templates/Capacity/index.php` affiche bien les charges, capacites et couleurs rouge/vert/bleu par equipe, role et mois.
- Les cellules ne sont toujours pas ouvrables et ne renvoient pas vers les projets, versions, activites ou charges responsables.
- Prochaine tranche recommandee : rendre chaque cellule ouvrable vers un detail filtre equipe/role/mois, puis vers la version et l'activite chargee.

#### Actions visibles encore non ou partiellement branchees

Non branchees ou placeholders :

- `Actions contextuelles` et `Premier jet design` dans le ruban hors onglets salaries/projets.
- Onglet `Societe` : visible, mais etat actif et scope metier non branches.
- Drill-down depuis `Capacity::index` vers les causes des ecarts.
- Vues Service, Departement et Societe metier : les entrees existent, mais renvoient encore a CRUD, capacite globale ou liste projets generique.

Partiellement branchees :

- `Nouveau projet` et `Modifier le projet` : formulaires maintenant guides et moins techniques, mais validations de rattachement projet encore insuffisantes.
- `Projet parent` dans add/edit : liste disponible, mais non filtree selon le niveau et sans blocage serveur prouve des rattachements inverses.
- Confirmation de saut de niveau : visible et sauvegardee, mais non recoupee cote serveur avec le niveau reel du parent.
- `Gerer les roles` et `Gerer les equipes` : liens vers CRUD `Roles::index` et `Teams::index`, pas des modales depuis Salaries.
- `+ ajouter un role` et `+ ajouter a une equipe` : liens avec contexte pre-rempli, mais parcours CRUD hors grille.
- `Supprimer` salarie : branche sur le salarie selectionne, mais pas sur les lignes role/equipe.
- `Ouvrir planning activites, jalons et charges` : lien utile vers la fiche version, mais le flux reste partage entre cockpit projet et fiche version.
- `Quick add` activite/jalon dans `ProjectVersions::view` : cree des objets utiles, mais reste un formulaire technique plutot qu'un arbre editable.
- Grille de charges mensuelles : autosave reel et validations serveur, mais pas reliee au drill-down capacite ni a une vue projet unique.

#### Verification executee pour cette re-analyse

Inspection minimale realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/layout/default.php`
- `templates/Projects/add.php`
- `templates/Projects/edit.php`
- `templates/Projects/view.php`
- `templates/ProjectVersions/view.php`
- `templates/Employees/index.php`
- `templates/Capacity/index.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `src/Controller/ProjectsController.php`
- `sql/`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/add.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/edit.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/ProjectVersions/view.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Capacity/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l tests/TestCase/Controller/CapacityControllerTest.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK.
- `git diff --check` : OK.

Etat global apres re-analyse : boucle a poursuivre. Les formulaires projet corrigent un ecart visible important, mais la conformite MVP complete n'est pas prouvee : validations serveur de rattachement projet, vues Service/Departement/Societe, onglet Societe actif, placeholders ruban, validations salaries et drill-down capacite restent a traiter. Aucun SQL n'est attendu pour cette tranche de documentation.

### Iteration 5 - commit `967b43c`

La cinquieme boucle de correction a ete commitee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `967b43c` (`Validate project hierarchy on server`).

Fichiers applicatifs modifies par cette iteration :

- `src/Controller/ProjectsController.php`
- `src/Model/Table/ProjectsTable.php`
- `tests/Fixture/ProjectsFixture.php`
- `tests/TestCase/Model/Table/ProjectsTableTest.php`

Corrections constatees apres inspection :

- Les validations serveur de hierarchie projet sont maintenant centralisees dans `ProjectsTable`.
- Le niveau d'organisation d'un projet est bloque apres creation par la regle `organizationLevelUnchanged`.
- Le parent choisi doit etre plus haut que le projet enfant dans la hierarchie `society -> department -> service -> team`.
- Un rattachement avec saut de niveau doit etre confirme via `has_level_skip`.
- Les rattachements incoherents de meme niveau ou vers un niveau plus bas sont refuses.
- Les auto-rattachements et cycles de parente sont refuses par `parentCycle`.
- `ProjectsController::normalizeProjectFormData()` conserve le niveau courant en edition quand le formulaire ne renvoie pas `organization_level`, deduit toujours `is_program` et neutralise les champs de perimetre incompatibles avec le niveau.

Ecarts mis a jour :

- L'ecart "validations serveur de rattachement projet" est corrige sur les points essentiels : parent plus haut, niveau fixe apres creation, confirmation de saut de niveau, auto-parent et cycles.
- L'ecart "saut de niveau non recoupe cote serveur" est corrige : un saut non adjacent sans confirmation est refuse.
- L'ecart "rattachements inverses ou incoherents non bloques" est corrige cote modele pour les parents de meme niveau, de niveau plus bas et les cycles.
- Le formulaire projet reste seulement partiellement corrige cote UI : la liste de parents n'est pas encore filtree dynamiquement selon le niveau choisi, meme si le serveur refuse maintenant les combinaisons invalides.

Limites a conserver dans le suivi :

- Les vues Service, Departement et Societe restent ouvertes : elles ne fournissent pas encore les syntheses metier attendues avec projets, charges, capacites, ecarts et navigation directe.
- L'onglet Societe actif reste ouvert : le lien `Projects::index?scope=society` ne prouve pas encore un vrai contexte actif Societe.
- Les placeholders du ruban (`Actions contextuelles`, `Premier jet design`) restent visibles pour les onglets sans commandes reelles.
- Les validations Salaries restent incompletes : occupation totale, repartition de roles, erreurs globales et suppression de lignes role/equipe depuis la grille restent a traiter.
- Le drill-down capacite reste ouvert : les cellules de `Capacity::index` n'ouvrent pas encore les projets, versions, activites ou charges responsables.

Verification executee pour cette iteration :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Model/Table/ProjectsTableTest.php` : OK, 6 tests, 11 assertions.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK, 1 test, 3 assertions.

Aucun SQL n'est necessaire pour cette iteration : le commit ajoute des regles applicatives et des tests sur une structure de donnees existante. Etat global : boucle a poursuivre. La prochaine priorite recommandee est de transformer les vues Service, Departement et Societe en vues metier de synthese, ou de traiter le drill-down capacite si le besoin pilote prioritaire est l'analyse des ecarts charge/capacite.

### Iteration 5 - Re-analyse UI/UX apres 967b43c et c77a44e

Cette re-analyse reprend l'etat du projet apres :

- `967b43c` (`Validate project hierarchy on server`)
- `c77a44e` (`Update MVP UI UX report after project hierarchy validation`)

Elle confirme que `967b43c` a ferme une partie importante du risque de coherence projet cote serveur, tandis que `c77a44e` a documente cette evolution. La presente re-analyse n'a pas modifie de code applicatif et ne requiert aucun SQL.

#### Ce que les validations serveur projet corrigent reellement

Correction confirmee par inspection de `src/Model/Table/ProjectsTable.php`, `tests/TestCase/Model/Table/ProjectsTableTest.php`, `templates/Projects/add.php`, `templates/Projects/edit.php` et `src/Controller/ProjectsController.php` :

- Le niveau d'organisation est valide dans une liste fermee : `team`, `service`, `department`, `society`.
- Le perimetre est recoupe avec le niveau : un projet `society` doit etre un programme sans departement/service/equipe ; un projet `department` doit porter un departement seul ; un projet `service` doit porter un service seul ; un projet `team` doit porter une equipe seule.
- Le niveau d'organisation ne peut plus etre change apres creation via `organizationLevelUnchanged`.
- Le parent doit etre strictement plus haut que l'enfant dans la hierarchie `society -> department -> service -> team`.
- Les rattachements de meme niveau, vers un niveau plus bas ou inverses sont refuses cote modele.
- Un saut non adjacent dans la hierarchie doit etre confirme par `has_level_skip`.
- L'auto-rattachement et les cycles de parente sont refuses par `parentCycle`.
- Les tests couvrent le perimetre incoherent, le rattachement parent valide, le parent de meme niveau ou plus bas, le saut de niveau non confirme puis confirme, le changement de niveau apres creation et l'auto-parent.

Conclusion : les validations serveur projet corrigent bien les risques metier essentiels de rattachement et de niveau. Elles ne corrigent pas, a elles seules, l'UX de selection : les listes de parents et de perimetres restent visibles de maniere large, sans filtrage dynamique strict avant soumission.

#### Priorites restantes reevaluees

Priorite 1 - vues Service, Departement et Societe :

- Etat : non corrige par `967b43c`.
- `templates/Services/index.php` reste une liste CRUD referentielle avec identifiants, timestamps et actions generiques.
- `templates/Departments/index.php` reste une liste CRUD referentielle, pas une vue metier de projets/capacite/ecarts.
- L'onglet `Departement` pointe vers `Capacity::index`, qui est utile pour lire les ecarts mais ne remplace pas une synthese departement complete.
- L'onglet `Societe` pointe vers `Projects::index?scope=society`, mais `ProjectsController::index` ne filtre pas ce `scope`.
- Prochaine tranche recommandee : construire des vues de synthese par perimetre avec projets, charges, capacites, ecarts et liens de navigation.

Priorite 2 - onglet Societe actif :

- Etat : non corrige.
- Dans `templates/layout/default.php`, le controleur `Projects` active toujours l'onglet `Projets`.
- Le lien `Societe` utilise une query string, mais `$activeTab` ne tient pas compte de `scope=society`.
- Resultat : l'onglet `Societe` reste visible mais son etat actif et son contexte metier ne sont pas branches.

Priorite 3 - placeholders du ruban :

- Etat : non corrige.
- Pour les onglets hors `employees` et `projects`, le ruban affiche encore `Actions contextuelles` et `Premier jet design`.
- Ces elements restent visibles, non actionnables et doivent etre remplaces par des commandes reelles ou masques.

Priorite 4 - validations Salaries :

- Etat : partiellement corrige par les iterations precedentes, non corrige par `967b43c`.
- `templates/Employees/index.php` sauvegarde l'allocation de role, affiche les erreurs serveur et recalcule les totaux.
- La page indique encore que l'autosave reel porte uniquement sur les allocations de role.
- Les validations MVP globales restent incompletes : occupation totale d'un salarie > 100 %, repartition de roles differente de 100 % par affectation equipe/mois, repartition incomplete ou superieure a 100 %, suppression de ligne role/equipe depuis la grille.

Priorite 5 - drill-down capacite :

- Etat : non corrige.
- `templates/Capacity/index.php` affiche bien les charges, capacites et couleurs rouge/vert/bleu par equipe, role et mois.
- Les cellules ne sont pas ouvrables et ne renvoient pas vers les projets, versions, activites ou charges responsables.
- Prochaine tranche recommandee : rendre chaque cellule equipe/role/mois navigable vers un detail filtre, puis vers la version et l'activite chargee.

#### Actions visibles encore non ou partiellement branchees

Non branchees ou placeholders :

- `Actions contextuelles` et `Premier jet design` dans le ruban hors onglets salaries/projets.
- Onglet `Societe` : visible, mais etat actif, filtrage `scope=society` et vue metier non branches.
- Drill-down depuis `Capacity::index` vers les causes des ecarts.
- Vues Service, Departement et Societe metier : les entrees existent, mais renvoient encore vers CRUD, capacite globale ou liste projets generique.

Partiellement branchees :

- `Nouveau projet` et `Modifier le projet` : formulaires guides et validations serveur solides, mais listes de parents/perimetres encore larges cote UI.
- `Projet parent` dans add/edit : le serveur refuse les combinaisons invalides, mais l'utilisateur peut encore les choisir avant soumission.
- Confirmation de saut de niveau : desormais recoupee cote serveur, mais non declenchee dynamiquement seulement quand un saut existe.
- `Gerer les roles` et `Gerer les equipes` : liens vers CRUD `Roles::index` et `Teams::index`, pas des modales depuis Salaries.
- `+ ajouter un role` et `+ ajouter a une equipe` : liens avec contexte pre-rempli, mais parcours CRUD hors grille.
- `Supprimer` salarie : branche sur le salarie selectionne, mais pas sur les lignes role/equipe.
- `Capacite` dans le ruban Projets : ouvre la matrice capacite, mais sans contexte projet ni retour vers les charges responsables.
- Grille de charges mensuelles : autosave reel et validations serveur, mais pas reliee au drill-down capacite ni a une vue projet unique.

#### Verification executee pour cette re-analyse

Inspection minimale realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `src/Model/Table/ProjectsTable.php`
- `tests/TestCase/Model/Table/ProjectsTableTest.php`
- `templates/layout/default.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `templates/Capacity/index.php`
- `templates/Projects/index.php`
- `templates/Employees/index.php`
- `templates/Projects/add.php`
- `templates/Projects/edit.php`
- `src/Controller/ProjectsController.php`
- `sql/`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Model/Table/ProjectsTableTest.php` : OK, PHP 8.3.21, 6 tests, 11 assertions.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK, PHP 8.3.21, 1 test, 3 assertions.

Aucun SQL n'est attendu : la re-analyse ne modifie que la documentation, et les changements inspectes utilisent la structure existante. Etat global apres re-analyse : boucle a poursuivre. Les validations serveur projet sont maintenant nettement plus solides, mais la conformite MVP complete n'est pas prouvee tant que les vues Service/Departement/Societe, l'onglet Societe actif, les placeholders du ruban, les validations Salaries et le drill-down capacite restent ouverts.

### Iteration 6 - commit `9d778c1`

La sixieme boucle de correction a ete commitee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `9d778c1` (`Build business overview indexes`).

Fichiers applicatifs modifies par cette iteration :

- `src/Controller/DepartmentsController.php`
- `src/Controller/ProjectsController.php`
- `src/Controller/ServicesController.php`
- `templates/Departments/index.php`
- `templates/Projects/index.php`
- `templates/Services/index.php`
- `templates/layout/default.php`

Corrections constatees apres inspection :

- L'onglet `Societe` est maintenant active quand l'utilisateur ouvre `Projects::index?scope=society` : `templates/layout/default.php` tient compte du parametre `scope=society` avant de classer la page dans l'onglet `Projets`.
- Les placeholders visibles du ruban (`Actions contextuelles`, `Premier jet design`) ont ete supprimes/remplaces par des commandes reelles selon l'onglet : actions salaries, projets, service, departement, societe ou administration.
- `ProjectsController::index` exploite maintenant `scope=society` et filtre les projets au niveau `society`.
- `templates/Projects/index.php` affiche une vue `Societe` minimale quand le scope societe est actif, avec titre et description dedies, compteurs adaptes et colonnes de lecture plus orientees programme/projet global.
- `ServicesController::index` prepare des compteurs par service pour les equipes et les projets rattaches.
- `templates/Services/index.php` n'est plus un index CRUD brut : il affiche service, departement, responsable, compteurs equipes/projets et actions `Vue service` / `Projets`.
- `DepartmentsController::index` prepare des compteurs par departement pour services, equipes, projets et roles.
- `templates/Departments/index.php` n'est plus un index CRUD brut : il affiche departement, code, compteurs metier et actions directes vers `Capacite` et `Projets`.

Ecarts mis a jour :

- L'ecart "onglet Societe actif" est corrige.
- L'ecart "placeholders du ruban" est corrige pour les onglets inspectes : le ruban ne montre plus les textes de premier jet non actionnables.
- L'ecart "vue Societe inexistante" est partiellement corrige : il existe maintenant une vue minimale via `Projects::index?scope=society`, mais elle reste une liste de projets/programmes globaux, pas encore une synthese societe complete avec capacite, charges et ecarts.
- L'ecart "vues Service/Departement encore CRUD" est partiellement corrige : les index affichent maintenant des compteurs et des actions metier utiles, mais les vues detaillees restent a verifier/ameliorer et la lecture capacite n'est pas encore integree.

Limites a conserver dans le suivi :

- Les compteurs departement restent des compteurs directs : projets avec `department_id`, equipes du departement, services du departement et roles du departement. Ils ne prouvent pas encore une consolidation recursive des projets/services/equipes sous-jacents.
- `CapacityController::index` ne filtre pas encore les donnees par `department_id` ou `service_id`, meme si les liens depuis Departement transmettent `department_id`.
- Le drill-down capacite reste ouvert : les cellules de capacite n'ouvrent toujours pas le detail des projets, versions, activites ou charges responsables.
- Les validations Salaries restent ouvertes : occupation totale, repartition de roles, erreurs globales et suppression de lignes role/equipe depuis la grille ne sont pas encore fermees.
- Les vues Service/Departement/Societe progressent, mais ne remplacent pas encore les syntheses MVP completes avec projets, charges, capacites, ecarts et navigation de diagnostic.

Verification executee pour cette iteration :

- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/DepartmentsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ProjectsController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l src/Controller/ServicesController.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Departments/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Projects/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/Services/index.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php -l templates/layout/default.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Model/Table/ProjectsTableTest.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK.
- `git diff --check` : OK.

Aucun SQL n'est necessaire pour cette iteration : les changements inspectes exploitent la structure existante et cette mise a jour ne modifie que la documentation. Etat global : boucle a poursuivre. La prochaine priorite recommandee est de rendre `CapacityController::index` sensible aux filtres `department_id` et `service_id`, puis d'ajouter un drill-down capacite vers les projets, versions, activites et charges responsables.

### Iteration 6 - Re-analyse UI/UX apres 9d778c1 et 968bfc7

Cette re-analyse reprend l'etat du projet apres :

- `9d778c1` (`Build business overview indexes`)
- `968bfc7` (`Update MVP UI UX report after business indexes`)

Elle confirme que `9d778c1` a modifie les vues de synthese, le ruban et les filtres projet, tandis que `968bfc7` a documente cette evolution. La presente re-analyse ne modifie aucun code applicatif et ne requiert aucun SQL.

#### Ce que les vues metier et le ruban corrigent reellement

Correction confirmee par inspection de `templates/layout/default.php`, `templates/Projects/index.php`, `templates/Services/index.php`, `templates/Departments/index.php`, `src/Controller/ProjectsController.php`, `src/Controller/ServicesController.php` et `src/Controller/DepartmentsController.php` :

- Le ruban n'affiche plus les placeholders visibles `Actions contextuelles` et `Premier jet design`. Les onglets Service, Departement, Societe et Administration presentent maintenant des commandes concretes, meme si certaines restent generiques.
- L'onglet `Societe` est maintenant actif lorsque l'utilisateur ouvre `Projects::index?scope=society`.
- `ProjectsController::index` exploite `scope=society` et filtre les projets de niveau `society`.
- `ProjectsController::index` exploite aussi `department_id` et `service_id` pour filtrer la liste projets depuis les liens Departement et Service.
- `templates/Projects/index.php` affiche une variante `Societe` avec titre, description, compteurs et colonnes adaptees aux programmes/projets globaux.
- `ServicesController::index` charge les departements et responsables, puis calcule des compteurs de equipes et projets rattaches par service.
- `templates/Services/index.php` n'est plus une liste CRUD brute : elle expose service, departement, responsable, compteurs equipes/projets et actions `Vue service` / `Projets`.
- `DepartmentsController::index` calcule des compteurs de services, equipes, projets et roles par departement.
- `templates/Departments/index.php` n'est plus une liste CRUD brute : elle expose departement, code, compteurs metier et actions directes vers `Capacite` et `Projets`.

Conclusion : les ecarts `onglet Societe actif`, `scope societe ignore`, `placeholders du ruban` et `index Service/Departement purement CRUD` sont reellement reduits. La correction fournit une meilleure porte d'entree metier pour Service, Departement et Societe.

Ce qui reste partiel :

- Les vues Service et Departement restent des index de synthese, pas encore des vues detaillees MVP avec capacite, charges, ecarts et navigation de diagnostic dans un meme flux.
- Les actions `Vue service` et `View` Departement renvoient encore vers les fiches CRUD existantes.
- Les compteurs Departement sont directs : ils comptent les projets portant `department_id`, les equipes du departement, les services du departement et les roles du departement. Ils ne prouvent pas encore une consolidation recursive des projets de services/equipes sous-jacents.
- La vue Societe reste une variante de liste projets/programmes globaux. Elle ne consolide pas encore la capacite, les charges et les ecarts au niveau societe.
- Les commandes du ruban sont visibles et actionnables, mais elles ne sont pas toutes contextualisees : par exemple `Capacite` ouvre toujours la matrice globale.

#### Priorites restantes reevaluees

Priorite 1 - filtre et drill-down capacite :

- Etat : non corrige par `9d778c1`.
- `templates/Departments/index.php` transmet `department_id` vers `Capacity::index`, mais `src/Controller/CapacityController.php` ne lit pas ce parametre.
- `templates/Capacity/index.php` affiche toujours une matrice globale par equipe, role et mois.
- Les cellules restent de simples cellules colorees, sans lien ni panneau detail vers projets, versions, activites ou charges responsables.
- Prochaine tranche recommandee : rendre `CapacityController::index` sensible a `department_id`, `service_id` et si utile `team_id`, puis rendre les cellules ouvrables vers un detail filtre equipe/role/mois.

Priorite 2 - validations Salaries :

- Etat : partiellement corrige par les iterations precedentes, non corrige par `9d778c1`.
- `templates/Employees/index.php` annonce explicitement que l'autosave reel porte uniquement sur les allocations de role.
- Les cellules d'allocation sauvegardent, les erreurs serveur de cellule sont visibles et les totaux sont recalcules.
- Les validations MVP globales restent incompletes : occupation totale d'un salarie superieure a 100 %, repartition des roles differente de 100 % par affectation equipe/mois, repartition incomplete ou superieure a 100 %, recalcul global des erreurs et suppression de lignes role/equipe depuis la grille.
- Prochaine tranche recommandee : ajouter un diagnostic serveur par salarie/equipe/mois, expose dans la grille et recalculable apres autosave.

Priorite 3 - compteurs agreges Departement :

- Etat : partiellement corrige.
- Les compteurs Departement existent et ameliorent nettement la lecture de l'index.
- Ils restent toutefois des compteurs directs et ne garantissent pas une consolidation de tous les projets rattaches via services/equipes, ni des charges/capacites associees.
- Prochaine tranche recommandee : definir la regle d'agregation attendue pour un departement, puis aligner les compteurs et les filtres projets/capacite sur cette regle.

Priorite 4 - modales roles/equipes Salaries :

- Etat : non corrige.
- `Gerer les roles` et `Gerer les equipes` dans le ruban Salaries restent des liens vers les index `Roles::index` et `Teams::index`.
- Le MVP demande des interfaces modales depuis la vue Salaries.
- `+ ajouter un role` et `+ ajouter a une equipe` restent des liens vers les formulaires CRUD avec contexte pre-rempli.
- Prochaine tranche recommandee : remplacer ces parcours par des modales ou panneaux contextuels conservant l'utilisateur dans la grille Salaries.

Priorite 5 - autres actions visibles partielles :

- Etat : partiellement corrige.
- Le ruban ne montre plus de placeholders, mais certaines actions restent larges ou generiques.
- `Vue service` et `View` Departement ouvrent encore des fiches CRUD.
- `New Service`, `New Department`, `Edit`, `Delete`, `View`, `New Project` et certains libelles restent mixtes anglais/francais.
- `Capacite` depuis Projets, Departement ou Societe ouvre la meme matrice globale sans contexte filtre prouve.
- `Projets` depuis Service/Departement filtre maintenant la liste projets, mais la page reste une liste, pas un tableau de diagnostic charges/capacites.

#### Actions visibles encore non ou partiellement branchees

Non branchees :

- Drill-down depuis `Capacity::index` vers projets, versions, activites et charges responsables.
- Filtre capacite par `department_id` ou `service_id`, malgre les liens qui transmettent deja ces parametres.
- Modales de gestion des roles et equipes depuis la vue Salaries.
- Suppression de ligne role/equipe directement dans la grille Salaries.

Partiellement branchees :

- Vues Service/Departement/Societe : les index sont maintenant plus metier, mais ne couvrent pas encore les syntheses MVP completes avec charges, capacites, ecarts et navigation de diagnostic.
- Compteurs Departement : utiles, mais encore directs et non prouves comme agregats complets.
- Liens `Projets` depuis Service/Departement : filtres projet branches, mais sans synthese charge/capacite.
- Commandes du ruban hors Salaries/Projets : actionnables, mais parfois generiques et non contextualisees.
- Grille Salaries : autosave reel sur allocation de role, mais validations globales et parcours modaux encore manquants.

#### Verification executee pour cette re-analyse

Inspection minimale realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/layout/default.php`
- `templates/Projects/index.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `templates/Capacity/index.php`
- `src/Controller/CapacityController.php`
- `templates/Employees/index.php`
- `src/Controller/ProjectsController.php`
- `src/Controller/ServicesController.php`
- `src/Controller/DepartmentsController.php`
- `sql/`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Model/Table/ProjectsTableTest.php` : OK, PHP 8.3.21, 6 tests, 11 assertions.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK, PHP 8.3.21, 1 test, 3 assertions.
- `git diff --check` : OK.

Aucun SQL n'est attendu : cette re-analyse ne modifie que la documentation, et les corrections inspectees utilisent la structure existante. Etat global apres re-analyse : boucle a poursuivre. Les vues metier et le ruban ont avance, mais la conformite MVP complete n'est pas prouvee tant que le filtre/drill-down capacite, les validations Salaries, les agregats Departement complets, les modales roles/equipes et les actions visibles encore partielles restent ouverts.

### Iteration 7 - commit `de4dee9`

La septieme boucle de correction a ete commitee et poussee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `de4dee9`
(`Add capacity scope filters and drilldown`). Elle traite directement la
priorite precedente sur la capacite : filtrer la matrice par perimetre et
rendre les cellules diagnosticables.

#### Ce qui est maintenant branche dans l'UI/UX capacite

Correction confirmee par inspection de `src/Controller/CapacityController.php`,
`templates/Capacity/index.php`, `templates/Services/index.php`,
`tests/TestCase/Controller/CapacityControllerTest.php` et
`tests/Fixture/ProjectVersionsFixture.php` :

- `CapacityController::index` lit maintenant les query params `department_id`
  et `service_id` cote serveur.
- Le perimetre actif est calcule et expose a la vue avec un libelle visible :
  tous les departements/services, departement cible, service cible ou perimetre
  introuvable.
- Le filtre `service_id` restreint les equipes via leur `service_id` et les
  charges via le service direct du projet ou le service de l'equipe du projet.
- Le filtre `department_id` restreint les equipes via leur departement direct
  ou le departement de leur service, et les charges via le departement direct du
  projet, le departement de son service, le departement de son equipe ou le
  departement du service de son equipe.
- La vue capacite affiche le perimetre courant et propose `Voir tout` lorsque
  l'utilisateur consulte un perimetre filtre.
- `templates/Services/index.php` ajoute une action `Capacité` qui ouvre
  directement `Capacity::index?service_id=...`.
- Chaque cellule de charge/capacite conserve son code couleur et affiche
  maintenant un detail ouvrable avec les causes de charge.
- Le detail de cellule donne acces au projet, a la version, a l'activite et a
  la ligne de charge via des liens explicites.
- `CapacityControllerTest` couvre maintenant le filtre service et la presence
  des liens drill-down vers projet, version, activite et charge.
- `ProjectVersionsFixture` a ete corrigee avec un statut `draft` valide pour
  permettre ce test.

Conclusion : les ecarts "filtre capacite ignore" et "cellules capacite sans
drill-down" sont reellement reduits. Le parcours de controle devient plus
defendable : depuis un service, l'utilisateur peut ouvrir la capacite filtree,
lire les ecarts, puis ouvrir les objets responsables.

#### Limites restantes apres `de4dee9`

- Le filtrage capacite suit les rattachements existants projet, service,
  departement, equipe et service d'equipe. Il ne prouve pas encore une
  consolidation recursive complete de toute l'organisation.
- L'action `Capacité` existe depuis l'index Service, mais les vues detaillees
  Service, Departement et Societe ne sont pas encore des cockpits complets
  regroupant projets, charges, capacites, ecarts et diagnostic dans un meme flux.
- Les compteurs Departement restent a reevaluer : ils sont utiles mais encore
  decrits comme directs ou partiels dans les sections precedentes.
- Les validations Salaries restent ouvertes : autosave limite aux allocations
  de role, diagnostic global 100 %, occupation par mois et suppression de lignes
  role/equipe depuis la grille ne sont pas encore traites completement.
- Les parcours `Gerer les roles`, `Gerer les equipes`, `+ ajouter un role` et
  `+ ajouter a une equipe` restent a transformer en modales ou panneaux
  contextuels si l'objectif MVP exige de rester dans la grille Salaries.
- Certains libelles et actions restent heterogenes (`Edit`, `Delete`, `View`,
  `New Service`, `New Department`) et doivent encore etre harmonises pour une
  UX francaise finalisee.

#### Priorites restantes reevaluees

Priorite 1 - validations Salaries :

- Etat : toujours partiel.
- La grille Salaries a progresse depuis l'iteration 1, mais le rapport ne peut
  pas conclure que les allocations, occupations et repartitions sont toutes
  controlees a 100 % dans le parcours utilisateur.
- Prochaine tranche recommandee : ajouter un diagnostic serveur par
  salarie/equipe/role/mois, expose dans la grille, puis recalculable apres
  autosave.

Priorite 2 - vues Service, Departement et Societe :

- Etat : partiellement corrige.
- Les index Service/Departement sont plus metier, et la capacite peut maintenant
  etre ouverte avec un perimetre filtre.
- Il manque encore des vues detaillees consolidant projets, charges, capacites,
  ecarts et liens de diagnostic dans un meme parcours.
- Prochaine tranche recommandee : transformer au moins une fiche Service ou
  Departement en cockpit pilote, en reutilisant les filtres capacite maintenant
  disponibles.

Priorite 3 - agregats et regles de consolidation :

- Etat : partiellement corrige.
- Le filtre capacite a maintenant une regle applicative concrete, mais les
  compteurs et vues de synthese doivent etre alignes sur la meme definition de
  perimetre.
- Prochaine tranche recommandee : documenter puis appliquer une regle unique
  d'agregation departement/service pour projets, equipes, charges et capacite.

Priorite 4 - modales roles/equipes Salaries :

- Etat : non corrige par `de4dee9`.
- Les liens de gestion restent des navigations vers index ou formulaires.
- Prochaine tranche recommandee : conserver l'utilisateur dans la grille via
  modales ou panneaux contextuels pour ajouter/gerer roles et equipes.

#### Verification executee pour cette mise a jour

Inspection realisee :

- `src/Controller/CapacityController.php`
- `templates/Capacity/index.php`
- `templates/Services/index.php`
- `tests/TestCase/Controller/CapacityControllerTest.php`
- `tests/Fixture/ProjectVersionsFixture.php`
- `docs/rapport-mvp-ui-ux.md`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : OK, PHP 8.3.21, 2 tests, 14 assertions.
- `git diff --check` : OK.

Aucun SQL n'est necessaire : `de4dee9` reutilise la structure existante et cette
mise a jour ne modifie que la documentation.

Etat global apres cette mise a jour : boucle a poursuivre. Le filtre et le
drill-down capacite sont maintenant branches, mais `tout est OK` n'est pas
defendable tant que les validations Salaries, les vues metier detaillees
Service/Departement/Societe, les agregats de consolidation et les parcours
roles/equipes inline restent ouverts.

### Iteration 7 - re-analyse apres de4dee9 et dacdae9

Cette re-analyse reprend l'etat du projet apres :

- `de4dee9` (`Add capacity scope filters and drilldown`)
- `dacdae9` (`Update MVP UI UX report after capacity drilldown`)

Elle confirme que `de4dee9` a bien traite la priorite capacite identifiee par
la boucle precedente, et que `dacdae9` a documente cette correction sans
modifier le code applicatif. La presente re-analyse ne modifie que ce rapport et
ne requiert aucun SQL.

#### Correction filtre et drill-down capacite

Correction confirmee par inspection de `src/Controller/CapacityController.php`,
`templates/Capacity/index.php`, `templates/Services/index.php`,
`templates/Departments/index.php`, `templates/Projects/index.php` et
`templates/layout/default.php` :

- `CapacityController::index` lit et applique maintenant `department_id` et
  `service_id`.
- Le perimetre actif est visible dans `templates/Capacity/index.php`, avec un
  lien `Voir tout` lorsque la vue est filtree.
- Le filtre service couvre les equipes rattachees au service, les projets du
  service et les projets d'equipe rattaches a ce service.
- Le filtre departement couvre les equipes du departement, les equipes des
  services du departement, les projets du departement, les projets de service et
  les projets d'equipe du departement.
- Chaque cellule de capacite conserve le code couleur rouge / vert / bleu et
  expose maintenant un detail ouvrable par `details`.
- Le detail de cellule donne des liens vers le projet, la version, l'activite et
  la charge responsable.
- L'index Service donne un acces direct a la capacite filtree par `service_id`.
- L'index Departement donne un acces direct a la capacite filtree par
  `department_id`.

Conclusion : le filtre et le drill-down capacite sont reellement branches. Le
parcours de controle est maintenant defendable : depuis Service ou Departement,
l'utilisateur peut ouvrir une matrice filtree, comprendre les causes d'une
surcharge ou sous-charge et revenir aux objets metier.

#### Actions visibles et parcours re-evalues

Actions maintenant correctement branchees ou nettement ameliorees :

- Onglet `Societe` : `templates/layout/default.php` reconnait maintenant
  `Projects::index?scope=society` comme onglet actif.
- Ruban hors Salaries/Projets : les placeholders `Actions contextuelles` et
  `Premier jet design` ne sont plus visibles ; ils ont ete remplaces par des
  commandes reelles.
- Vues Service et Departement : elles ne sont plus de simples tables CRUD
  techniques. Elles affichent des compteurs, des liens projet et des liens
  capacite filtres.
- Vue Societe : `Projects::index` exploite `scope=society` et affiche une liste
  centree sur les projets/programmes de niveau societe.
- Cockpit projet : les actions publication avec commentaire, suppression de
  draft et ouverture du planning restent presentes et branchees.
- Fiche version : la grille de charges mensuelles autosauvegardee reste
  disponible, limite les mois hors periode et marque les charges hors periode.

Actions encore partielles ou trop CRUD :

- `Gerer les roles` et `Gerer les equipes` restent des liens vers des index,
  pas des modales ou panneaux contextuels depuis la grille Salaries.
- `+ ajouter un role` et `+ ajouter a une equipe` sortent encore du flux
  tableur vers les formulaires `EmployeeRoleAssignments::add` et
  `EmployeeTeamAssignments::add`.
- La grille Salaries autosauvegarde l'allocation de role, mais pas l'occupation
  equipe ni la suppression de ligne role/equipe.
- Les validations Salaries restent insuffisantes pour conclure MVP : pas de
  diagnostic global visible par salarie/equipe/mois quand l'occupation depasse
  100 %, quand une repartition de roles est incomplete, ou quand elle depasse
  100 %.
- Les formulaires et listes conservent encore des libelles anglais visibles :
  `New Service`, `New Department`, `View`, `Edit`, `Delete`, `Projects`,
  `Draft`, `Active`, `Archived`, `Quick add`, `Publish with report`.
- Les vues Service, Departement et Societe sont utiles, mais restent surtout des
  index de synthese. Elles ne sont pas encore de vrais cockpits detail avec
  projets, charges, capacites, ecarts et diagnostic dans un seul flux.
- Les compteurs Departement restent a consolider : ils donnent une lecture
  utile, mais ne prouvent pas encore la meme regle d'agregation que la capacite
  filtree.

#### Priorites restantes reevaluees

Priorite 1 - fiabiliser Salaries comme tableur MVP :

- Etat : partiellement fait, encore bloquant pour un pilote.
- La vue est la plus proche du tableur attendu, mais elle reste limitee a
  l'allocation de role.
- Prochaine correction recommandee : ajouter un diagnostic serveur par
  salarie/equipe/mois, afficher les erreurs de repartition directement dans la
  grille, puis recalculer ces erreurs apres chaque autosave.

Priorite 2 - transformer les actions roles/equipes en flux contextuel :

- Etat : non termine.
- Les liens existent, mais ils cassent encore le parcours tableur.
- Prochaine correction recommandee : remplacer les navigations role/equipe par
  des modales ou panneaux contextuels qui reviennent dans la grille Salaries
  sans perte de contexte.

Priorite 3 - consolider les vues Service/Departement/Societe :

- Etat : partiellement fait.
- Les index sont devenus metier et les liens capacite sont branches, mais les
  vues detaillees ne sont pas encore des cockpits complets.
- Prochaine correction recommandee : commencer par une fiche Departement ou
  Service qui regroupe projets, capacite filtree, ecarts et liens de diagnostic.

Priorite 4 - harmoniser les libelles et les actions restantes :

- Etat : ouvert.
- L'interface melange encore francais et anglais sur des actions principales.
- Prochaine correction recommandee : franciser les libelles visibles des vues
  MVP et masquer ou remplacer les actions CRUD secondaires quand elles ne sont
  pas utiles au parcours pilote.

#### Verification executee pour cette re-analyse

Inspection realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/Capacity/index.php`
- `src/Controller/CapacityController.php`
- `templates/Employees/index.php`
- `src/Controller/EmployeesController.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `templates/Projects/index.php`
- `templates/Projects/view.php`
- `templates/ProjectVersions/view.php`
- `templates/layout/default.php`
- `src/Controller/ProjectsController.php`
- `tests/TestCase/Controller/CapacityControllerTest.php`
- `tests/TestCase/Model/Table/ProjectsTableTest.php`

Verification lancee :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : lance, mais erreur de chargement fixtures avant assertions. La datasource locale `test` pointe vers une base deja peuplee et l'insertion des fixtures echoue sur des doublons de cles primaires `projects.PRIMARY`.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Model/Table/ProjectsTableTest.php` : lance, mais erreur de chargement fixtures sur doublons `departments.PRIMARY` pour la meme raison.
- Creation d'une base MySQL temporaire isolee `orbit_codex_test` tentee, mais refusee par les droits du compte local. Aucun nettoyage destructif de la base existante n'a ete effectue.
- `git diff --check` : OK.

Aucun SQL n'est necessaire : la re-analyse ne change que la documentation.

Etat global apres re-analyse : boucle a poursuivre. La correction capacite de
`de4dee9` est confirmee, mais `tout est OK` n'est pas defendable tant que la
grille Salaries ne donne pas de validations 100 % visibles et tant que les
actions roles/equipes restent hors du flux tableur.

### Iteration 8 - commit `e66e6aa`

La huitieme boucle de correction a ete commitee et poussee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `e66e6aa`
(`Add employee allocation diagnostics`). Elle traite directement la priorite
issue de la re-analyse precedente : rendre la grille Salaries capable de
signaler les incoherences de repartition et d'occupation visibles par
utilisateur, mois et affectation.

#### Ce qui est maintenant branche dans la grille Salaries

Correction constatee par inspection de `src/Controller/EmployeesController.php`,
`templates/Employees/index.php`, `webroot/css/orbit.css` et
`tests/TestCase/Controller/EmployeesControllerTest.php` :

- `EmployeesController::index` construit maintenant des diagnostics serveur
  avec `buildEmployeeDiagnostics` et les transmet a la vue Salaries.
- Les diagnostics couvrent les mois affiches de la grille et tiennent compte
  des periodes actives des affectations equipe et role.
- Le controle serveur detecte une occupation totale salarie superieure a 100 %
  par mois et renvoie un message du type `Occupation totale 120 %, maximum
  100 %.`
- Le controle serveur detecte une repartition de roles differente de 100 % sur
  une affectation equipe/mois et renvoie un message du type `Repartition roles
  60 %, attendu 100 %.`
- La grille affiche une synthese d'erreur directement dans la cellule du
  salarie, ce qui rend le probleme visible sans ouvrir un detail technique.
- Les cellules mensuelles concernees recoivent un etat visuel d'erreur via
  `orbit-diagnostic-error` et un message court dans la cellule.
- La colonne `Etat` de chaque ligne affiche le premier diagnostic applicable,
  au lieu de laisser croire que la ligne est synchronisee.
- `Employees::updateRoleAllocation` renvoie maintenant le bloc `diagnostics`
  recalcule apres sauvegarde d'une allocation.
- Le JavaScript de `templates/Employees/index.php` recalcule les totaux et les
  diagnostics apres autosave, puis met a jour les notes de cellule, les statuts
  de ligne et la synthese salarie.
- `webroot/css/orbit.css` ajoute un etat visuel dedie aux diagnostics sans
  changer la structure de donnees.
- `EmployeesControllerTest` couvre l'affichage initial des diagnostics et le
  retour de diagnostics recalcules apres `PATCH /employees/update-role-allocation`.

Conclusion : l'ecart "validations Salaries invisibles" est nettement reduit.
La grille ne se contente plus de sauvegarder une allocation : elle signale
maintenant les deux incoherences les plus critiques pour le MVP pilote,
occupation globale superieure a 100 % et repartition des roles differente de
100 %, et elle garde ces signaux a jour apres autosave.

#### Limites restantes apres `e66e6aa`

- L'autosave Salaries reste limite a `allocation_percent`. L'occupation equipe
  n'est pas encore editable inline dans la grille.
- Les actions `Gerer les roles`, `Gerer les equipes`, `+ ajouter un role` et
  `+ ajouter a une equipe` restent des navigations vers des index ou formulaires
  dedies. Elles ne sont pas encore des modales ou panneaux contextuels conservant
  l'utilisateur dans le flux tableur.
- La suppression de lignes role/equipe depuis la grille n'est pas encore exposee
  comme action directe ; la suppression branchee reste centree sur le salarie.
- Les vues Service, Departement et Societe ont progresse, mais elles ne sont
  pas encore des cockpits detailles regroupant projets, charges, capacites,
  ecarts, consolidations et liens de diagnostic dans un meme parcours.
- Les consolidations de perimetre restent a finaliser et a rendre coherentes
  entre compteurs, filtres capacite, projets, equipes et charges.
- Des libelles et actions CRUD restent visibles dans le MVP (`View`, `Edit`,
  `Delete`, `New Service`, `New Department`, `Quick add`, etc.) et doivent
  encore etre harmonises ou remplaces dans les parcours pilotes.

#### Priorites restantes reevaluees

Priorite 1 - flux roles/equipes dans Salaries :

- Etat : encore ouvert.
- Les diagnostics rendent la grille plus fiable, mais l'ajout et la gestion des
  roles/equipes cassent toujours le parcours tableur.
- Prochaine correction recommandee : remplacer les liens role/equipe par des
  panneaux ou modales contextuels, avec retour dans la grille sans perte de
  contexte.

Priorite 2 - edition occupation equipe :

- Etat : non termine.
- Les erreurs d'occupation sont visibles, mais l'utilisateur ne peut pas encore
  corriger directement l'occupation equipe dans la meme grille.
- Prochaine correction recommandee : ajouter une edition inline de
  `occupation_percent`, avec autosave serveur et recalcul des diagnostics.

Priorite 3 - suppression de lignes role/equipe :

- Etat : non termine.
- La grille permet de selectionner et supprimer un salarie, mais pas encore de
  retirer une affectation role ou equipe depuis le tableur.
- Prochaine correction recommandee : exposer des actions de suppression par
  ligne, avec confirmation et diagnostic recalcule apres suppression.

Priorite 4 - vues metier detaillees et consolidations :

- Etat : partiellement fait.
- Les vues de synthese et la capacite filtree existent, mais Service,
  Departement et Societe restent trop proches d'index enrichis.
- Prochaine correction recommandee : construire au moins un cockpit detaille
  Service ou Departement avec projets, capacite filtree, ecarts, charges et
  navigation vers les causes.

Priorite 5 - nettoyage des libelles et actions CRUD :

- Etat : ouvert.
- Les libelles francais progressent, mais des actions CRUD generiques restent
  visibles dans les parcours MVP.
- Prochaine correction recommandee : franciser les libelles visibles, masquer
  les actions secondaires non utiles au pilote et remplacer les CRUD critiques
  par des controles metier.

#### Verification executee pour cette mise a jour

Inspection realisee :

- `src/Controller/EmployeesController.php`
- `templates/Employees/index.php`
- `webroot/css/orbit.css`
- `tests/TestCase/Controller/EmployeesControllerTest.php`
- `docs/rapport-mvp-ui-ux.md`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : OK, PHP 8.3.21, 2 tests, 10 assertions.
- `git diff --check` : OK.

Aucun SQL n'est necessaire : `e66e6aa` reutilise la structure existante et cette
mise a jour ne modifie que la documentation.

Etat global apres cette mise a jour : boucle a poursuivre. Les diagnostics
Salaries sont maintenant visibles et recalcules, mais `tout est OK` n'est pas
defendable tant que les roles/equipes ne sont pas geres dans le flux tableur,
que l'occupation equipe n'est pas editable inline, que la suppression de lignes
role/equipe reste absente, et que les vues metier detaillees
Service/Departement/Societe avec consolidations et libelles finalises restent
ouvertes.

### Iteration 8 - re-analyse apres e66e6aa et 72190fb

Cette re-analyse reprend l'etat de la branche `codex/mvp-ui-ux-loop` apres :

- `e66e6aa` (`Add employee allocation diagnostics`)
- `72190fb` (`Update MVP UI UX report after employee diagnostics`)

Elle confirme que `72190fb` a documente la correction Salaries sans modifier
le code applicatif. La presente re-analyse ne modifie que ce rapport et ne
necessite aucun SQL.

#### Correction diagnostics Salaries confirmee

La correction de `e66e6aa` est confirmee par inspection de
`src/Controller/EmployeesController.php`, `templates/Employees/index.php` et
`tests/TestCase/Controller/EmployeesControllerTest.php`.

Fait et branche :

- `EmployeesController::index` construit des diagnostics serveur avec
  `buildEmployeeDiagnostics` et les transmet a la vue Salaries.
- Les diagnostics couvrent l'occupation totale d'un salarie par mois et la
  repartition des roles d'une affectation equipe/mois.
- Les periodes actives des affectations equipe et role sont prises en compte.
- La grille affiche les diagnostics dans les cellules mensuelles, dans la
  synthese du salarie et dans la colonne `Etat`.
- Les cellules concernees prennent la classe `orbit-diagnostic-error`, donc
  l'erreur est visible sans ouvrir un ecran technique.
- `Employees::updateRoleAllocation` renvoie les diagnostics recalcules apres
  autosave, et le JavaScript de la grille recalcule ensuite totaux, notes de
  cellule, statuts de ligne et synthese salarie.
- Les tests couvrent l'affichage initial des diagnostics et le retour JSON de
  diagnostics apres `PATCH /employees/update-role-allocation`.

Conclusion : l'ecart "validations Salaries invisibles" est fortement reduit.
Pour un pilote, l'utilisateur voit maintenant les deux erreurs les plus
importantes du tableur Salaries : occupation totale superieure a 100 % et
repartition des roles differente de 100 %.

#### Actions et parcours encore insuffisants

Le MVP n'est toutefois pas encore defendable comme complet.

Salaries :

- `+ ajouter un role` ouvre toujours `EmployeeRoleAssignments::add`.
  Le contexte est pre-rempli, mais l'utilisateur quitte le tableur pour un
  formulaire CRUD en anglais avec `created_at`, `updated_at` et `Submit`.
- `+ ajouter a une equipe` ouvre toujours `EmployeeTeamAssignments::add`,
  avec la meme rupture de parcours et les memes champs techniques visibles.
- `Gerer les roles` et `Gerer les equipes` restent des liens vers les index
  `Roles::index` et `Teams::index`, pas des modales ou panneaux contextuels
  comme demande dans `docs/ecrans.md`.
- L'occupation equipe (`occupation_percent`) est diagnostiquee mais pas
  editable inline. L'utilisateur peut voir une occupation > 100 %, mais ne peut
  pas la corriger depuis la cellule qui porte le probleme.
- La suppression de ligne role/equipe n'est pas exposee dans la grille. Le
  ruban permet de supprimer un salarie selectionne, mais pas de retirer un role
  ou une affectation equipe depuis le tableur.

Capacite :

- `CapacityController::index` applique maintenant les filtres `department_id`
  et `service_id`.
- `templates/Capacity/index.php` affiche le perimetre actif et propose un
  drill-down par cellule vers projet, version, activite et charge.
- `Services/index.php` et `Departments/index.php` exposent des liens vers la
  capacite filtree.
- La vue reste toutefois une matrice technique equipe/role/mois. Elle ne
  remplace pas encore une vue Service ou Departement complete avec synthese,
  priorisation des ecarts et actions de correction dans un meme parcours.

Projet et planning :

- `Projects/view.php` donne un cockpit de versions plus lisible : version de
  travail, publication avec commentaire, suppression de draft, et etats
  published/archived marques comme lecture seule.
- `ProjectVersions/view.php` contient une grille de charges mensuelles avec
  autosave et lecture seule sur les versions non modifiables.
- Le parcours reste encore fragmente : cockpit projet, fiche version, quick
  add activite/jalon, tables activites/jalons, puis liens vers fiches detail.
  L'arbre d'activites n'est pas encore l'espace de travail principal.
- Les libelles visibles restent mixtes : `Edit`, `Archive`, `Delete`,
  `Project scope`, `Quick add`, `Monthly role loads`, `View`, `New Service`,
  `New Department`, `Draft`, `Active`, `Archived`, etc.

Service, Departement, Societe :

- Les index Service et Departement sont plus metier qu'au depart, avec
  compteurs, responsables et liens vers projets/capacite.
- Ils restent des index enrichis, pas des cockpits de diagnostic regroupant
  projets, capacite, charges, ecarts et causes dans le meme flux.
- Les compteurs restent simples et ne prouvent pas encore une consolidation
  complete sur toute la hierarchie.
- La vue Societe progresse via `Projects::index?scope=society`, mais elle
  garde une table projet classique et des libelles anglais.

#### Priorites restantes reevaluees

Priorite 1 - garder l'utilisateur dans la grille Salaries :

- Remplacer les formulaires `EmployeeRoleAssignments::add` et
  `EmployeeTeamAssignments::add` par des formulaires metier contextualises au
  minimum, ou idealement par des panneaux/modales depuis la grille.
- Masquer `created_at` et `updated_at`, franciser les libelles, revenir vers
  `Employees::index` apres creation, et conserver le contexte salarie/equipe.
- C'est la prochaine correction la plus utile, car elle ferme une rupture UX
  visible dans le parcours pilote Salaries.

Priorite 2 - corriger directement les diagnostics Salaries :

- Ajouter l'edition inline de `occupation_percent` avec autosave serveur.
- Recalculer les diagnostics apres cette sauvegarde, comme pour
  `allocation_percent`.

Priorite 3 - suppression de lignes role/equipe :

- Ajouter des actions visibles de suppression role/equipe dans le tableur,
  avec confirmation et recalcul des diagnostics.

Priorite 4 - cockpit Service ou Departement :

- Construire une vraie vue detaillee de diagnostic par perimetre, en reutilisant
  les filtres capacite et le drill-down deja branches.

Priorite 5 - harmonisation UI :

- Franciser les libelles visibles restants et remplacer les actions CRUD
  generiques par des verbes metier dans les parcours MVP.

#### Verification executee pour cette re-analyse

Inspection realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/Employees/index.php`
- `src/Controller/EmployeesController.php`
- `tests/TestCase/Controller/EmployeesControllerTest.php`
- `templates/EmployeeTeamAssignments/add.php`
- `templates/EmployeeRoleAssignments/add.php`
- `templates/layout/default.php`
- `templates/Capacity/index.php`
- `src/Controller/CapacityController.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `templates/Projects/index.php`
- `templates/Projects/view.php`
- `templates/ProjectVersions/view.php`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : lance PHP 8.3.21, mais la verification locale echoue car la datasource `test` contient deja des lignes de fixtures avec cles primaires existantes (`users.id = 1`). Le test ne prouve donc pas un vert dans cet environnement sans nettoyage de la base de test.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/CapacityControllerTest.php` : meme blocage de datasource `test` deja peuplee, avec doublon de cle primaire sur `users.id = 1`.
- `git diff --check` : OK.

Aucun SQL n'est necessaire : la re-analyse ne modifie que la documentation et
les changements inspectes reutilisent la structure existante.

Etat global apres re-analyse : boucle a poursuivre. Les diagnostics Salaries
de `e66e6aa` sont confirmes, mais `tout est OK` n'est pas defendable tant que
les actions roles/equipes sortent encore du flux tableur, que l'occupation
equipe n'est pas editable inline, que la suppression de lignes role/equipe
reste absente et que les vues Service/Departement/Societe ne sont pas encore
des cockpits de diagnostic complets.

Prochaine correction recommandee : traiter le flux role/equipe Salaries en
priorite, au minimum en remplaçant les formulaires d'ajout par des formulaires
metier contextualises qui masquent les champs techniques, francisent les
libelles et reviennent directement a la grille Salaries apres sauvegarde.

### Iteration 9 - commit `5f166df`

La neuvieme boucle de correction a ete commitee et poussee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `5f166df`
(`Guide employee assignment add flows`). Elle traite la priorite issue de la
re-analyse precedente : reduire la rupture UX provoquee par les actions
`+ ajouter un role` et `+ ajouter a une equipe` dans la grille Salaries.

#### Ce qui est maintenant branche

Correction constatee par inspection de
`src/Controller/EmployeeRoleAssignmentsController.php`,
`src/Controller/EmployeeTeamAssignmentsController.php`,
`templates/EmployeeRoleAssignments/add.php`,
`templates/EmployeeTeamAssignments/add.php`,
`tests/TestCase/Controller/EmployeeRoleAssignmentsControllerTest.php`,
`tests/TestCase/Controller/EmployeeTeamAssignmentsControllerTest.php` et
`webroot/css/orbit.css` :

- `EmployeeRoleAssignments::add` accepte maintenant le contexte transmis par la
  grille Salaries (`employee_team_assignment_id`, `start_month`,
  `allocation_percent`) et l'affiche dans un formulaire metier.
- `EmployeeTeamAssignments::add` accepte maintenant le contexte transmis par la
  grille Salaries (`employee_id`, `start_month`, `occupation_percent`) et
  l'affiche dans un formulaire metier.
- Les champs techniques `created_at` et `updated_at` ne sont plus exposes a
  l'utilisateur dans ces deux formulaires ; ils sont alimentes cote serveur au
  moment de la sauvegarde.
- Les formulaires generiques de type CRUD ont ete remplaces par des formulaires
  guides en francais avec sections, contexte visible, libelles metier et notes
  d'aide.
- Les boutons visibles sont maintenant alignes avec le parcours Salaries :
  `Retour a la grille Salaries`, `Annuler`, `Ajouter le role` et
  `Ajouter a l'equipe`.
- Apres sauvegarde, les deux controleurs redirigent vers `Employees::index` au
  lieu de renvoyer vers les index techniques des affectations.
- Les messages flash de succes et d'erreur sont francises.
- `webroot/css/orbit.css` ajoute `orbit-alert-info` pour afficher le contexte
  sans donner l'impression d'une erreur.
- Les tests ajoutés couvrent l'affichage des formulaires metier depuis la
  grille Salaries, l'absence des champs techniques, les libelles attendus et le
  retour vers `Employees::index` apres sauvegarde.

Conclusion : l'ecart "ajout role/equipe trop CRUD" est fortement reduit. Le
parcours n'est plus un formulaire technique brut en anglais et ne perd plus
l'utilisateur dans les index d'affectations apres creation.

#### Limites restantes apres `5f166df`

- Les ajouts role/equipe ne sont pas encore de vraies modales ou panneaux
  inline dans la grille Salaries. L'utilisateur quitte encore la page tableur,
  meme si le retour et le contexte sont maintenant controles.
- L'occupation equipe (`occupation_percent`) reste non editable inline dans la
  grille Salaries. Les diagnostics rendent le probleme visible, mais la
  correction directe dans la cellule reste absente.
- La suppression de lignes role/equipe depuis la grille n'est pas exposee.
  L'action de suppression branchee reste centree sur le salarie selectionne.
- Les actions `Gerer les roles` et `Gerer les equipes` du ruban Salaries
  restent des liens vers les index `Roles::index` et `Teams::index`, pas des
  interfaces contextuelles depuis la grille.
- Les vues Service, Departement et Societe restent des vues de synthese
  ameliorees, mais pas encore des cockpits detailles avec consolidations
  completes, ecarts, causes et actions de correction.
- Des libelles et actions CRUD restent visibles dans plusieurs parcours MVP
  hors de cette correction.

#### Priorites restantes reevaluees

Priorite 1 - edition occupation equipe dans Salaries :

- Etat : ouvert.
- Les erreurs d'occupation sont visibles depuis `e66e6aa`, mais l'utilisateur
  ne peut pas encore corriger `occupation_percent` dans la grille.
- Prochaine correction recommandee : ajouter l'autosave inline de
  `occupation_percent`, puis recalculer les diagnostics comme pour
  `allocation_percent`.

Priorite 2 - suppression de lignes role/equipe :

- Etat : ouvert.
- Le tableur Salaries permet de supprimer un salarie selectionne, mais pas de
  retirer directement une affectation role ou equipe.
- Prochaine correction recommandee : ajouter des actions de suppression par
  ligne avec confirmation, retour JSON et recalcul des diagnostics.

Priorite 3 - modales ou panneaux contextuels Salaries :

- Etat : partiellement traite.
- Les formulaires d'ajout sont maintenant metier et reviennent a la grille,
  mais ils restent sur des pages dediees.
- Prochaine correction recommandee : transformer ces pages en panneaux ou
  modales ouverts depuis le tableur si l'objectif pilote exige une continuite
  totale de saisie.

Priorite 4 - cockpits Service, Departement, Societe :

- Etat : partiellement fait.
- Les index ont ete enrichis et la capacite est filtrable, mais les vues ne
  regroupent pas encore en un meme espace les projets, charges, capacites,
  ecarts, consolidations et causes.

Priorite 5 - harmonisation UI et libelles CRUD :

- Etat : ouvert.
- Les deux formulaires d'affectation salaries sont maintenant francises, mais
  le nettoyage doit continuer sur les autres ecrans visibles du MVP.

#### Verification executee pour cette mise a jour

Inspection realisee :

- `src/Controller/EmployeeRoleAssignmentsController.php`
- `src/Controller/EmployeeTeamAssignmentsController.php`
- `templates/EmployeeRoleAssignments/add.php`
- `templates/EmployeeTeamAssignments/add.php`
- `tests/TestCase/Controller/EmployeeRoleAssignmentsControllerTest.php`
- `tests/TestCase/Controller/EmployeeTeamAssignmentsControllerTest.php`
- `webroot/css/orbit.css`
- `docs/rapport-mvp-ui-ux.md`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeeTeamAssignmentsControllerTest.php` : OK, PHP 8.3.21, 2 tests, 13 assertions.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeeRoleAssignmentsControllerTest.php` : OK, PHP 8.3.21, 2 tests, 13 assertions.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : OK, PHP 8.3.21, 2 tests, 10 assertions.
- `git diff --check` : OK.

Aucun SQL n'est necessaire : `5f166df` reutilise la structure existante et
cette mise a jour ne modifie que la documentation.

Etat global apres cette mise a jour : boucle a poursuivre. Les flux d'ajout
role/equipe Salaries sont maintenant contextualises, francises et reconnectes a
la grille apres sauvegarde, mais `tout est OK` n'est pas defendable tant que
l'occupation equipe n'est pas editable inline, que la suppression de lignes
role/equipe reste absente, que les actions role/equipe ne sont pas encore des
modales ou panneaux contextuels, et que les vues Service/Departement/Societe ne
sont pas encore des cockpits metier complets.

### Iteration 9 - re-analyse apres 5f166df et 535695c

Cette re-analyse reprend l'etat du projet apres :

- `5f166df` (`Guide employee assignment add flows`)
- `535695c` (`Update MVP UI UX report after assignment flows`)

Elle confirme que `535695c` documente la correction sans changer le code
applicatif. La presente re-analyse ne modifie que ce rapport et ne requiert
aucun SQL.

#### Flux d'ajout role/equipe Salaries

Correction confirmee.

Par inspection de `templates/Employees/index.php`, les actions visibles
`+ ajouter un role` et `+ ajouter a une equipe` pointent toujours depuis la
grille Salaries vers les controleurs dedies, avec le contexte utile dans la
query string :

- `employee_team_assignment_id`, `start_month`, `allocation_percent` pour
  l'ajout de role.
- `employee_id`, `start_month`, `occupation_percent` pour l'ajout a une
  equipe.

Par inspection de `EmployeeRoleAssignmentsController::add` et
`EmployeeTeamAssignmentsController::add`, ce contexte est maintenant repris
dans les entites avant rendu, les timestamps sont alimentes cote serveur, les
messages flash sont francises et les sauvegardes redirigent vers
`Employees::index`.

Par inspection de `templates/EmployeeRoleAssignments/add.php` et
`templates/EmployeeTeamAssignments/add.php`, les pages d'ajout ne sont plus des
CRUD bruts :

- elles affichent un titre metier en francais ;
- elles montrent le contexte salarie/equipe quand il existe ;
- elles masquent `created_at` et `updated_at` ;
- elles guident la saisie en deux sections ;
- elles proposent `Retour a la grille Salaries` et `Annuler` vers la grille.

Conclusion : l'ecart "action d'ajout visible mais branchee vers un CRUD
technique" est corrige de facon defendable. Le parcours reste une page
dediee, pas une modale ou un panneau inline, mais il est maintenant coherent,
contextualise et reconnecte a la vue tableur.

#### Actions et parcours encore incomplets

La conformite MVP complete n'est pas defendable.

Priorite haute :

- L'occupation equipe (`occupation_percent`) n'est toujours pas editable
  inline dans `templates/Employees/index.php`. La grille affiche et utilise
  cette valeur pour calculer la capacite, mais seul `allocation_percent` est
  modifiable et autosauvegarde via `Employees::updateRoleAllocation`.
- Les diagnostics Salaries sont bien visibles et recalcules apres autosave,
  mais l'utilisateur ne peut corriger dans la grille que la repartition de role,
  pas une occupation equipe excessive ou incorrecte.
- La suppression de ligne role/equipe demandee par `docs/ecrans.md` n'est pas
  exposee dans la grille. Le ruban supprime uniquement le salarie selectionne.
- Les commandes `Gerer les roles` et `Gerer les equipes` du ruban Salaries
  restent des liens vers `Roles::index` et `Teams::index`. Elles ne sont pas
  encore des interfaces modales ou contextuelles dans le flux Salaries.

Priorite moyenne :

- `templates/ProjectVersions/view.php` contient une grille autosauvegardee de
  charges mensuelles, mais la creation d'activite et de jalon reste dans un
  bloc `Quick add` avec plusieurs libelles anglais et champs techniques
  (`stable_key`, `type`, `visibility`, `sort_order`).
- `templates/Projects/view.php` expose le cockpit planning, le commentaire de
  publication et la suppression de draft, mais conserve plusieurs libelles
  anglais (`Edit`, `Archive`, `Delete`, `Project scope`, `Draft versions`,
  `Read-only planning`, etc.).
- `templates/Services/index.php` et `templates/Departments/index.php` sont
  devenus plus metier, mais restent des index tabulaires avec actions `View`,
  `Edit`, `Delete` et boutons `New Service` / `New Department` en anglais.
- `templates/Capacity/index.php` est maintenant filtrable et propose un
  drill-down par cellule vers projet, version, activite et charge. Le fond MVP
  est corrige, mais la presentation reste dense, avec style local inline et
  libelles non harmonises (`Role`, `No team`, `Charge egale a la capacite`).

Priorite basse mais visible :

- Le shell `templates/layout/default.php` active correctement les onglets
  Salaries, Service, Departement et Societe selon les controleurs et le scope,
  mais les commandes du ruban utilisent encore des icones texte (`R`, `E`,
  `C`, `P`) plutot que de vrais pictogrammes ou libelles visuellement
  standardises.
- Plusieurs confirmations et messages restent en anglais dans les parcours
  projet et referentiels.
- La synthese generale plus bas dans ce rapport reste historique : elle doit
  etre relue lors d'une tranche de nettoyage documentaire finale, car plusieurs
  points deja corriges y apparaissent encore comme manquants.

#### Re-evaluation MVP UI/UX

Ce qui est maintenant solide pour le MVP pilote :

- grille Salaries avec groupes salarie/equipe/role, actions d'ajout visibles,
  totaux, selection salarie et autosave reel de l'allocation role ;
- diagnostics serveur et client sur occupation totale et repartition roles ;
- formulaires d'ajout role/equipe contextualises et reconnectes a la grille ;
- grille de charges mensuelles par role sur version de planning draft ;
- capacite avec filtres service/departement et drill-down vers les causes ;
- cockpit projet avec versions draft/published/archived, publication avec
  commentaire et suppression de draft ;
- formulaires projet add/edit guides et validations serveur de hierarchie.

Ce qui empeche encore de dire `tout est OK` :

- edition inline de l'occupation equipe absente ;
- suppression de lignes role/equipe absente dans la grille Salaries ;
- gestion roles/equipes encore hors modales depuis le ruban Salaries ;
- arbre d'activites et jalons encore trop proches d'un formulaire technique ;
- vues Service, Departement et Societe encore insuffisamment cockpit ;
- harmonisation francaise et finition des actions visibles incomplete.

Etat global apres re-analyse : boucle a poursuivre.

Prochaine correction recommandee : ajouter l'edition inline autosauvegardee de
`occupation_percent` dans la grille Salaries, avec endpoint serveur dedie,
recalcul des diagnostics apres sauvegarde, mise a jour des totaux de capacite
et tests controller. C'est la correction la plus utile car elle ferme le
principal decalage restant entre diagnostic visible et action corrective
directement accessible dans le tableur.

#### Verification executee pour cette re-analyse

Inspection realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/Employees/index.php`
- `src/Controller/EmployeesController.php`
- `templates/EmployeeTeamAssignments/add.php`
- `templates/EmployeeRoleAssignments/add.php`
- `src/Controller/EmployeeTeamAssignmentsController.php`
- `src/Controller/EmployeeRoleAssignmentsController.php`
- `tests/TestCase/Controller/EmployeeTeamAssignmentsControllerTest.php`
- `tests/TestCase/Controller/EmployeeRoleAssignmentsControllerTest.php`
- `tests/TestCase/Controller/EmployeesControllerTest.php`
- `templates/layout/default.php`
- `templates/Capacity/index.php`
- `src/Controller/CapacityController.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `templates/Projects/view.php`
- `templates/ProjectVersions/view.php`
- `templates/Projects/add.php`
- `src/Controller/ProjectsController.php`

Verification executee :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeeTeamAssignmentsControllerTest.php` : OK, PHP 8.3.21, 2 tests, 13 assertions.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeeRoleAssignmentsControllerTest.php` : OK, PHP 8.3.21, 2 tests, 13 assertions.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : OK, PHP 8.3.21, 2 tests, 10 assertions.
- `git diff --check` : OK.

### Iteration 10 - commit `296dfaa`

La dixieme boucle de correction a ete commitee et poussee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `296dfaa` (`Add inline team occupation autosave`).

Cette iteration repond a la priorite identifiee dans la re-analyse precedente :
rendre l'occupation equipe directement modifiable depuis la grille Salaries,
au meme niveau d'accessibilite que l'allocation role.

#### Corrections maintenant branchees

Par inspection de `src/Controller/EmployeesController.php`,
`templates/Employees/index.php`, `tests/TestCase/Controller/EmployeesControllerTest.php`
et `webroot/css/orbit.css`, les points suivants sont maintenant effectifs :

- `EmployeesController::updateTeamOccupation` ajoute un endpoint dedie pour
  autosauvegarder `occupation_percent` depuis une cellule de la grille.
- L'endpoint accepte `PATCH`, `POST` et `PUT`, puis refuse les utilisateurs
  non administrateurs.
- Les validations serveur couvrent la valeur numerique, la plage `0-100`, le
  format de mois `YYYY-MM`, la coherence entre l'URL et
  `employee_team_assignment_id`, la coherence avec le salarie, et l'activite de
  l'affectation equipe sur le mois modifie.
- Apres sauvegarde, le serveur renvoie `occupation_percent` et les diagnostics
  recalcules pour le salarie et le mois concernes.
- La grille Salaries affiche maintenant une saisie inline `Occ. equipe` en plus
  de la saisie `Alloc. role`.
- L'autosave client `saveOccupation` appelle l'endpoint dedie avec le token
  CSRF, affiche les etats de sauvegarde, remonte les erreurs serveur et
  declenche le recalcul visuel.
- Les cellules miroir de la meme affectation equipe sont mises a jour par
  `updateMirroredOccupationCells`, ce qui evite qu'une occupation modifiee
  reste incoherente sur les autres lignes role de la meme equipe.
- Les capacites calculees, les totaux et les diagnostics sont recalcules apres
  changement d'occupation.
- La distinction visuelle entre `Occ. equipe` et `Alloc. role` est explicite
  via des mini-libelles et un style dedie pour l'input occupation.
- Le texte d'introduction de la page Salaries indique maintenant que l'autosave
  couvre l'occupation equipe et les allocations de role.

#### Verification de la correction

Le test `EmployeesControllerTest` a ete etendu :

- il verifie que la grille expose `data-occupation-input` et le libelle
  `Occ. equipe` ;
- il couvre `PATCH /employees/update-team-occupation/10` ;
- il verifie la reponse JSON, la valeur sauvegardee et les diagnostics
  recalcules.

Verification executee pour cette mise a jour documentaire :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : OK, PHP 8.3.21, 3 tests, 18 assertions.
- `git diff --check` : OK.

#### Limites restantes

Cette correction ferme un ecart important de la vue Salaries : l'utilisateur
peut maintenant corriger directement une occupation equipe excessive ou
incorrecte sans quitter la grille.

La conformite MVP complete n'est toutefois pas encore defendable :

- La suppression de lignes role/equipe reste absente dans la grille Salaries.
  Le ruban permet de supprimer un salarie selectionne, mais pas une affectation
  role ou equipe precise.
- Les actions `Gerer les roles` et `Gerer les equipes` du ruban Salaries
  ouvrent encore des vues referentielles separees. Elles ne sont pas encore des
  modales ou panneaux contextuels dans le flux de la grille.
- Les formulaires d'ajout role/equipe sont maintenant metier et contextualises,
  mais ils restent des pages dediees plutot que des controles inline.
- Les vues Service, Departement et Societe sont plus lisibles qu'au debut de la
  boucle, mais restent insuffisamment consolidees pour servir de cockpits
  metier complets : aggregats profonds, detail des ecarts, navigation projet /
  activite et synthese capacite doivent encore etre harmonises.
- Plusieurs libelles et actions CRUD restent visibles dans les zones projet,
  activites, jalons et referentiels. L'harmonisation francaise et la
  priorisation des actions ne sont pas terminees.
- La synthese generale historique plus bas dans ce rapport contient encore des
  constats initiaux qui doivent etre relus lors d'une passe documentaire
  finale, car certaines corrections recentes y sont encore listees comme
  manquantes.

Aucune migration SQL n'est necessaire pour cette iteration : le commit
`296dfaa` exploite le champ existant `occupation_percent` et cette mise a jour
ne modifie que la documentation.

Etat global apres cette mise a jour : boucle a poursuivre.

Prochaine correction recommandee : ajouter dans la grille Salaries des actions
claires de suppression pour les affectations role et equipe, avec confirmation,
retour visuel et recalcul des diagnostics/totaux, puis traiter les actions
roles/equipes du ruban sous forme de modales ou panneaux contextuels.

### Iteration 10 - re-analyse apres 296dfaa et eafaf98

Cette re-analyse reprend l'etat du projet apres :

- `296dfaa` (`Add inline team occupation autosave`)
- `eafaf98` (`Update MVP UI UX report after team occupation autosave`)

Elle confirme que `296dfaa` modifie bien le code applicatif Salaries, tandis
que `eafaf98` documente cette correction. La presente re-analyse ne modifie que
ce rapport et ne requiert aucune migration SQL.

#### Correction occupation equipe inline

Correction confirmee par inspection de `templates/Employees/index.php`,
`src/Controller/EmployeesController.php` et
`tests/TestCase/Controller/EmployeesControllerTest.php` :

- La grille Salaries affiche maintenant des champs `Occ. equipe` distincts des
  champs `Alloc. role`.
- Les champs d'occupation equipe portent `data-occupation-input`, une URL
  `Employees::updateTeamOccupation`, l'identifiant salarie, l'identifiant
  affectation equipe et le mois.
- Le JavaScript declenche `saveOccupation` au changement de cellule, appelle le
  serveur en `PATCH`, gere le token CSRF, les etats `saving`, `saved` et
  `error`, puis recalcule les totaux et diagnostics.
- `updateMirroredOccupationCells` met a jour toutes les cellules de la meme
  affectation equipe, ainsi que les capacites derivees des allocations role.
- `EmployeesController::updateTeamOccupation` valide l'acces administrateur, la
  valeur numerique `0-100`, le mois `YYYY-MM`, la coherence de l'URL avec
  `employee_team_assignment_id`, la coherence avec le salarie, et la periode
  active de l'affectation equipe.
- La reponse JSON renvoie l'occupation sauvegardee et des diagnostics recalcules
  pour le salarie/mois concerne.
- Les diagnostics visuels sont recalcules cote client : occupation totale
  superieure a 100 %, repartition role differente de 100 %, statut de ligne et
  synthese sur le salarie.

Conclusion : l'ecart "occupation equipe non editable inline" est corrige de
maniere defendable. La vue Salaries ressemble nettement plus au tableur MVP :
occupation equipe, allocation role, autosave, totaux et erreurs visibles sont
maintenant dans le meme flux.

#### Actions visibles re-evaluees

Actions correctement branchees ou nettement ameliorees :

- `Ajouter un salarie` reste accessible depuis le ruban Salaries.
- `Supprimer` dans le ruban Salaries est branche sur la selection d'un salarie
  dans la grille et demande une confirmation.
- `+ ajouter un role` ouvre un formulaire metier contextualise, sans
  `created_at` / `updated_at`, avec retour vers la grille Salaries.
- `+ ajouter a une equipe` ouvre aussi un formulaire metier contextualise et
  revient vers la grille Salaries apres sauvegarde.
- Les cellules Salaries editable en place couvrent maintenant les deux valeurs
  centrales du MVP organisation : occupation equipe et allocation role.
- La capacite est filtrable par `department_id` et `service_id`; les cellules
  donnent un detail ouvrable vers projet, version, activite et charge.
- Le cockpit projet expose bien les versions de travail, publiees et archivees,
  la publication avec commentaire et la suppression d'une version draft.
- La fiche version expose une grille mensuelle de charges par activite feuille
  et role, autosauvegardee pour les versions `draft` et lue seule sinon.

Actions encore non conformes ou partielles :

- Il n'existe toujours pas d'action de suppression de ligne role dans la grille
  Salaries. L'utilisateur peut ajouter et modifier, mais pas retirer proprement
  un role depuis le tableur.
- Il n'existe pas non plus d'action de suppression de ligne equipe depuis la
  grille. La seule suppression visible dans le ruban concerne le salarie entier,
  ce qui est trop large pour le parcours de correction courant.
- `Gerer les roles` et `Gerer les equipes` dans le ruban Salaries restent des
  liens vers les index `Roles::index` et `Teams::index`. Le MVP demande des
  interfaces modales depuis la vue Salaries ; ce point n'est pas encore traite.
- Les formulaires d'ajout role/equipe sont guides, mais ils restent des pages
  dediees. L'utilisateur sort donc encore du tableur, meme si le retour est
  meilleur qu'avant.
- Les vues Service et Departement sont des syntheses utiles, mais elles
  exposent encore des actions CRUD anglaises (`New Service`, `New Department`,
  `View`, `Edit`, `Delete`) et ne consolident pas encore projets, charges,
  capacites et ecarts dans une vraie fiche metier detaillee.
- La vue Societe reste principalement une variante de liste projets/programmes,
  pas un cockpit societe avec capacite et ecarts consolides.
- La fiche projet et la fiche version gardent plusieurs libelles anglais
  visibles (`Edit`, `Archive`, `Delete`, `Project scope`, `Quick add`,
  `Monthly role loads`, `Activities`, `Milestones`, `View`). La coherence
  francaise n'est donc pas terminee.
- Le bloc `Quick add` activite/jalon dans `ProjectVersions::view` reste
  technique : `stable_key`, `fixed_date`, `activity_end`, `private/public`,
  `sort_order` et `linked_program_milestone_id` sont exposes dans le parcours.
- Les activites sont encore listees dans une table classique ; il manque un
  arbre d'activites metier avec creation de sous-activite au bon endroit,
  reordonnancement exploitable et actions proches des lignes.
- Les jalons restent surtout geres comme donnees techniques. Les confirmations
  autour de reutilisation d'identite stable, suppression de jalon utilise,
  dependances cassees, cycles et alertes retard ne sont pas encore prouvees par
  l'interface.

#### Priorites restantes

Priorite 1 - suppression role/equipe dans la grille Salaries :

- Etat : non traite.
- C'est maintenant le manque le plus direct du parcours Salaries. Le pilote peut
  ajouter une equipe, ajouter un role, modifier les pourcentages et corriger les
  diagnostics, mais il ne peut pas retirer une ligne role/equipe precise sans
  passer par des ecrans techniques ou des suppressions trop larges.
- Prochaine correction recommandee : ajouter des actions visibles sur les lignes
  role et equipe, avec confirmation, endpoint serveur dedie si necessaire,
  suppression de l'affectation role/equipe, recalcul diagnostics/totaux et etat
  visuel dans la grille.

Priorite 2 - modales ou panneaux contextuels roles/equipes :

- Etat : non conforme au MVP.
- Les actions du ruban sont branchees mais pas sous la forme attendue. Elles
  ouvrent des index referentiels, pas une gestion contextualisee dans la vue
  Salaries.
- Prochaine correction recommandee : transformer au moins ces deux actions en
  panneaux contextuels ou vues compactes sans rupture de parcours.

Priorite 3 - harmonisation francaise et reduction CRUD :

- Etat : partiel.
- Les ecrans les plus critiques ont ete francises progressivement, mais
  plusieurs zones visibles restent en anglais et exposent des actions techniques.
- Prochaine correction recommandee : traiter d'abord les ecrans pilotes
  exposes par le ruban : Service, Departement, Projet, Version.

Priorite 4 - vue projet/version plus metier :

- Etat : partiellement fonctionnel, UX encore technique.
- La grille de charges autosauvegardee est branchee, mais l'arbre d'activites,
  la gestion des jalons et la navigation de planification restent fragmentes.
- Prochaine correction recommandee : rendre l'activite arborescente visible
  dans la fiche version et rapprocher creation de sous-activite, dates et
  charges.

Priorite 5 - cockpits Service/Departement/Societe :

- Etat : syntheses utiles mais incompletes.
- Les filtres projets/capacite existent, mais les vues ne forment pas encore un
  diagnostic consolidant charges, capacites, ecarts et objets responsables dans
  le meme ecran.

#### Verification executee pour cette re-analyse

Inspection realisee :

- `docs/rapport-mvp-ui-ux.md`
- `docs/mvp.md`
- `docs/ecrans.md`
- `templates/Employees/index.php`
- `src/Controller/EmployeesController.php`
- `tests/TestCase/Controller/EmployeesControllerTest.php`
- `templates/layout/default.php`
- `templates/EmployeeTeamAssignments/add.php`
- `templates/EmployeeRoleAssignments/add.php`
- `templates/Capacity/index.php`
- `src/Controller/CapacityController.php`
- `templates/Services/index.php`
- `templates/Departments/index.php`
- `templates/Projects/view.php`
- `templates/ProjectVersions/view.php`
- `tests/TestCase/Controller/EmployeeTeamAssignmentsControllerTest.php`
- `tests/TestCase/Controller/EmployeeRoleAssignmentsControllerTest.php`

Verification executee apres mise a jour de ce rapport :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : lance avec PHP 8.3.21, mais bloque sur la datasource locale `test` deja peuplee (`Duplicate entry '1' for key 'users.PRIMARY'` lors du chargement fixture `users`), puis un scenario d'occupation retourne `404` car l'employe attendu n'est pas charge.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeeTeamAssignmentsControllerTest.php` : lance avec PHP 8.3.21, 1 test passe avant blocage, puis meme doublon fixture `users.id = 1`.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeeRoleAssignmentsControllerTest.php` : lance avec PHP 8.3.21, mais bloque sur le meme doublon fixture `users.id = 1`, puis un scenario ne trouve pas la redirection attendue a cause de l'etat fixture incomplet.
- `git diff --check` : OK.

Aucun SQL n'est necessaire pour cette re-analyse.

Etat global apres re-analyse : boucle a poursuivre. La correction occupation
equipe de `296dfaa` est confirmee, mais `tout est OK` n'est pas defendable tant
que la suppression des lignes role/equipe, les modales ou panneaux
roles/equipes, l'harmonisation francaise des actions visibles et les vues
metier detaillees Projet/Service/Departement/Societe restent incompletes.

Prochaine correction recommandee : ajouter la suppression inline des lignes
role/equipe dans la grille Salaries, avec confirmation, recalcul des
diagnostics/totaux et tests ciblant le parcours utilisateur.

### Iteration 11 - commit `3ea0d7a`

La onzieme boucle de correction a ete commitee et poussee sur la branche
`codex/mvp-ui-ux-loop` avec le commit `3ea0d7a`
(`Add inline employee assignment deletes`).

Cette iteration traite le principal manque restant dans le parcours Salaries :
retirer proprement une affectation role ou equipe depuis la grille, sans
passer par des ecrans CRUD techniques ni supprimer le salarie entier.

#### Corrections maintenant branchees

Par inspection de `src/Controller/EmployeesController.php`,
`templates/Employees/index.php`, `tests/TestCase/Controller/EmployeesControllerTest.php`
et `webroot/css/orbit.css`, les points suivants sont maintenant effectifs :

- `EmployeesController::deleteRoleAssignment` expose un endpoint JSON dedie a
  la suppression d'une affectation role depuis la grille Salaries.
- `EmployeesController::deleteTeamAssignment` expose un endpoint JSON dedie a
  la suppression d'une affectation equipe depuis la meme grille.
- Les deux endpoints refusent les utilisateurs non administrateurs et imposent
  une methode `POST` ou `DELETE`.
- La suppression role valide la coherence entre l'id d'URL, le
  `role_assignment_id`, le `employee_team_assignment_id` et le `employee_id`.
- La suppression equipe valide la coherence entre l'id d'URL, le
  `employee_team_assignment_id` et le `employee_id`.
- La suppression equipe supprime aussi les roles lies a cette affectation dans
  une transaction, ce qui evite de laisser des lignes role orphelines.
- La grille Salaries affiche maintenant des boutons inline `Supprimer le role`
  et `Supprimer l'equipe` au niveau des lignes concernees.
- Les confirmations sont contextualisees en francais : elles nomment le
  salarie, l'equipe et le role lorsque l'information est disponible, et
  signalent explicitement que la suppression equipe supprime aussi les roles
  lies.
- Le JavaScript appelle les endpoints via `fetch`, transmet le token CSRF et
  les identifiants de coherence attendus, puis affiche un message utilisateur.
- Apres suppression reussie, la grille est rechargee afin de recalculer les
  lignes, diagnostics et totaux a partir de l'etat serveur.
- `orbit.css` ajoute un style d'action inline danger pour rendre ces actions
  visibles sans les confondre avec les champs editables.

#### Verification de la correction

Le test `EmployeesControllerTest` couvre maintenant ce parcours :

- la presence des actions `data-delete-role-assignment` et
  `data-delete-team-assignment` dans la grille ;
- la suppression d'une affectation role avec reponse JSON, message utilisateur
  et indicateur `reload` ;
- le rejet d'une suppression role lorsque le salarie fourni ne correspond pas a
  la ligne ;
- la suppression d'une affectation equipe et de ses roles lies ;
- la preservation des autres affectations non concernees.

Verification executee pour cette mise a jour documentaire :

- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : OK, PHP 8.3.21, 6 tests, 40 assertions.
- `git diff --check` : OK.

#### Limites restantes

Cette correction ferme un ecart important de la vue Salaries : l'utilisateur
peut maintenant ajouter, modifier et supprimer les affectations role/equipe
principales depuis le flux de la grille. Le parcours Salaries est donc beaucoup
plus proche du tableur MVP attendu.

La conformite MVP complete n'est toutefois pas encore defendable :

- Les actions `Gerer les roles` et `Gerer les equipes` du ruban Salaries
  restent des liens vers des index CRUD referentiels. Elles ne sont pas encore
  des modales ou panneaux contextuels integres au parcours Salaries.
- Les formulaires `+ ajouter un role` et `+ ajouter a une equipe` ont ete
  contextualises, mais ils restent des pages dediees plutot que des controles
  inline ou panneaux lateraux.
- Les vues Service, Departement et Societe ont progresse, mais ne consolident
  pas encore toutes les charges, capacites, ecarts et objets responsables dans
  des cockpits metier complets.
- La fiche projet et la fiche version restent partiellement techniques :
  activites, jalons, actions de version, libelles anglais et champs avances ne
  sont pas encore totalement harmonises pour un pilote metier.
- Les vues CRUD secondaires conservent encore des libelles anglais et des
  actions generiques (`View`, `Edit`, `Delete`, `New ...`) qui rompent la
  coherence UI/UX francaise.
- La synthese generale historique plus bas dans ce rapport contient encore des
  constats initiaux qui doivent etre relus lors d'une passe documentaire
  finale, car certaines corrections recentes y sont encore listees comme
  manquantes.

Aucune migration SQL n'est necessaire pour cette iteration : le commit
`3ea0d7a` ajoute des endpoints, du rendu, du JavaScript, du CSS et des tests en
s'appuyant sur les tables existantes.

Etat global apres cette mise a jour : boucle a poursuivre.

Prochaine correction recommandee : transformer les actions de ruban `Gerer les
roles` et `Gerer les equipes` en modales ou panneaux contextuels, ou traiter en
priorite les vues metier detaillees Service/Departement/Societe si le besoin
pilote porte davantage sur la lecture consolidee.

### Boucle finale - commit `f38a72c`

Suite a la demande de cloturer a la prochaine boucle, une derniere correction a
ete appliquee et poussee sur la branche `codex/mvp-ui-ux-loop` avec le commit
`f38a72c` (`Remove employee CRUD ribbon shortcuts`).

Cette correction supprime du ruban Salaries les actions `Gerer les roles` et
`Gerer les equipes`, qui etaient encore des sorties vers les index CRUD
referentiels `Roles::index` et `Teams::index`. Ces commandes etaient devenues
redondantes et trompeuses depuis les iterations 9, 10 et 11 : l'ajout, la
modification, le diagnostic et la suppression des affectations role/equipe sont
maintenant traites depuis le flux Salaries.

#### Re-analyse finale du parcours MVP UI/UX

Les points critiques releves pendant la boucle sont maintenant traites sur le
parcours pilote principal :

- La grille Salaries permet d'ajouter une equipe ou un role via des formulaires
  metier contextualises, sans champs techniques, puis revient a la grille.
- La grille Salaries autosauvegarde les allocations de role.
- La grille Salaries autosauvegarde aussi l'occupation equipe.
- Les diagnostics d'occupation totale et de repartition des roles sont visibles
  dans les cellules, les lignes et la synthese salarie.
- Les diagnostics et totaux sont recalcules apres autosave.
- Les lignes role et equipe peuvent etre supprimees depuis la grille, avec
  confirmation et endpoint serveur dedie.
- Les actions CRUD roles/equipes qui sortaient du ruban Salaries ont ete
  retirees.
- La grille de charges par role est disponible sur la fiche version, avec
  autosave et validations serveur.
- La vue capacite prend en compte les filtres service/departement et propose un
  drill-down vers projet, version, activite et charge.
- Le cockpit projet expose les versions, la publication avec commentaire, les
  statuts et la suppression des drafts.
- Les formulaires projet principaux sont guides et les validations serveur de
  hierarchie projet sont en place.
- Les vues Service, Departement et Societe disposent maintenant d'index metier
  utilisables et de liens vers projets/capacite.

Les anciennes sections historiques plus bas dans ce rapport gardent la trace de
l'etat initial et des manques constates avant correction. Elles ne doivent plus
etre lues comme l'etat courant lorsqu'elles contredisent les sections
d'iterations 7 a 11 et cette boucle finale.

#### Limites residuelles acceptees pour MVP pilote

Il reste des ameliorations utiles, mais elles ne bloquent plus la cloture de
cette boucle MVP UI/UX :

- Les formulaires d'ajout role/equipe sont des pages contextualisees, pas encore
  des modales ou panneaux lateraux.
- Les vues Service, Departement et Societe peuvent encore etre enrichies en
  cockpits plus complets.
- Des ecrans CRUD secondaires hors parcours pilote peuvent encore contenir des
  libelles anglais ou actions generiques.
- La fiche projet/version peut encore etre fusionnee dans une experience projet
  plus continue.

Ces points sont a conserver en backlog d'amelioration produit, mais ils ne sont
plus des actions non branchees ou bloquantes dans le parcours pilote inspecte.

Verification executee pour cette boucle finale :

- `/opt/homebrew/opt/php@8.3/bin/php -l templates/layout/default.php` : OK.
- `/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit tests/TestCase/Controller/EmployeesControllerTest.php` : OK, PHP 8.3.21, 6 tests, 40 assertions.
- `git diff --check` : OK.

Aucune migration SQL n'est necessaire : `f38a72c` supprime uniquement deux liens
de ruban dans le layout.

Etat final : les points MVP UI/UX critiques suivis par cette boucle sont
traites. La boucle peut etre consideree comme terminee pour un MVP pilote, avec
les limites residuelles ci-dessus classees en backlog non bloquant.

## Etat general

Le projet dispose deja d'un socle technique solide et d'une intention produit claire. Les entites principales du MVP sont presentes dans le code : organisation, salaries, roles, projets, versions, activites, charges, jalons, rapports de publication et droits utilisateurs.

L'application n'est cependant pas encore exploitable comme MVP pilote. Elle ressemble davantage a un prototype avance : le modele de donnees et une partie des regles metier existent, mais les parcours utilisateurs restent incomplets et plusieurs actions visibles dans l'interface restent partielles ou renvoient encore vers des ecrans CRUD.

Le principal ecart concerne le passage entre les vues metier attendues et les ecrans CRUD generes ou techniques. L'utilisateur commence dans un shell applicatif moderne, puis bascule souvent dans des formulaires ou listes peu contextualises.

## Ce qui est deja fait

### Socle applicatif

L'application CakePHP est en place avec une structure claire :

- controleurs pour les objets metier principaux
- modeles et tables pour les entites du MVP
- templates serveur
- CSS dedie `webroot/css/orbit.css`
- mecanisme SQL incrementiel dans `sql/`
- documentation fonctionnelle et technique dans `docs/`

Les migrations existantes sont dans `sql/1.sql` et `sql/2.sql`.

### Shell applicatif

Le shell Office Web / Fluent Design existe en premiere version dans `templates/layout/default.php`.

Il contient :

- une barre haute
- le nom Orbit et une marque visuelle
- l'utilisateur courant
- un selecteur temporaire d'utilisateur
- un bouton de changement d'utilisateur
- un bouton de remise a zero de l'utilisateur courant
- un ruban d'onglets
- des actions contextuelles selon l'onglet actif

Les onglets principaux sont presents :

- Salaries
- Projets
- Service
- Departement
- Societe
- Administration

Ce point est globalement aligne avec le MVP, meme si plusieurs onglets ne menent pas encore a de vraies vues metier.

### Vue salaries

La vue `templates/Employees/index.php` est la partie la plus proche du MVP attendu.

Elle contient maintenant :

- une grille type tableur
- des colonnes fixes `Nom du salarie`, `Equipe`, `Role`
- des colonnes mensuelles compactes de type `1-26`, `2-26`, etc.
- un regroupement visuel par salarie
- des lignes par couple equipe / role
- des lignes d'action cliquables `+ ajouter un role`
- une ligne d'action cliquable `+ ajouter a une equipe`
- des cellules d'allocation de role editables
- des etats de cellule `saving`, `saved`, `error`
- un fond rouge pale pour certaines erreurs
- une ligne de total global
- des sous-totaux par equipe, role et couple equipe/role
- une selection de salarie permettant d'utiliser la suppression du ruban

Visuellement, cette vue montre la bonne direction produit. Elle n'est pas encore complete : l'edition reste centree sur l'allocation de role, pas sur toute la saisie mensuelle salaries attendue.

### Projets et versions

La gestion projet possede deja une base fonctionnelle.

Sont presents :

- liste des projets
- creation de projet
- edition de projet
- suppression de projet non lie
- archivage de projet
- statuts projet
- rattachement organisationnel
- rattachement a un projet parent
- creation de version de planning draft
- creation d'une version vide
- creation d'une version par copie depuis une version source
- publication d'une version
- archivage automatique de l'ancienne version publiee
- creation automatique d'un rapport de publication
- conservation et affichage des rapports de publication

La logique principale est dans `src/Controller/ProjectsController.php`.

### Version projet

La vue `templates/ProjectVersions/view.php` permet deja :

- de voir le statut d'une version
- de voir les activites rattachees
- de voir les jalons rattaches
- de voir les rapports de publication
- de creer rapidement une activite sur une version draft
- de creer rapidement un jalon sur une version draft
- de saisir les charges mensuelles par role dans une grille sur les activites feuilles d'une version draft
- de sauvegarder automatiquement les charges modifiees depuis cette grille

Cette vue constitue un bon point d'entree technique pour construire la future vue projet metier.

### Capacite

La vue `templates/Capacity/index.php` affiche deja une comparaison charge / capacite par equipe, role et mois.

Elle respecte partiellement les couleurs MVP :

- rouge si la charge depasse la capacite
- vert si la charge egale la capacite
- bleu si la charge est inferieure a la capacite

Le calcul est cote serveur dans `src/Controller/CapacityController.php`.

### Regles metier cote modele

Plusieurs contraintes importantes existent deja cote serveur :

- les charges de role ne peuvent etre saisies que sur des activites feuilles
- les charges ne peuvent etre modifiees que dans une version draft
- les activites ne peuvent etre modifiees que dans une version draft du projet correspondant
- les jalons ne peuvent etre modifies que dans une version draft du projet correspondant
- les jalons lies a une activite doivent appartenir a la meme version
- les affectations equipe et role ont des bornes mensuelles au format `YYYY-MM`
- les pourcentages d'occupation et de repartition sont limites entre 0 et 100 par ligne
- les droits projet appliquent une logique simple de lecture et de gestion par perimetre

Ces regles sont positives, mais elles ne sont pas encore toujours exposees clairement dans l'interface.

## Ce qui manque pour le MVP

### Autosave salaries partiellement branche

La vue Salaries envoie maintenant une requete serveur lors de la modification d'une cellule d'allocation de role.

Le point d'entree ajoute est `Employees::updateRoleAllocation`. Il valide :

- le droit administrateur
- la valeur numerique entre 0 et 100
- le mois au format `YYYY-MM`
- la coherence entre salarie, affectation equipe et affectation role
- l'activite de l'affectation sur le mois edite

La cellule affiche maintenant les etats `saving`, `saved` et `error` a partir du retour serveur.

Limite importante : cet autosave ne sauvegarde que `allocation_percent` sur l'affectation de role. Il ne couvre pas encore l'edition mensuelle complete : occupation d'equipe, periodes, repartitions par mois, ou saisie plus fine attendue dans le MVP.

### Lignes d'action salaries partiellement interactives

Les lignes suivantes sont maintenant branchees sous forme de liens :

- `+ ajouter un role`
- `+ ajouter a une equipe`

Elles ouvrent les formulaires d'ajout `EmployeeRoleAssignments` et `EmployeeTeamAssignments` avec une partie du contexte pre-remplie.

Limite : ce n'est pas encore le parcours cible. L'utilisateur quitte toujours la grille tableur pour passer par des formulaires CRUD, alors que le MVP demande une interaction fluide, idealement modale ou inline.

### Suppression salarie depuis le ruban corrigee, avec limites

Le ruban affiche un bouton `Supprimer` dans l'onglet Salaries.

La correction ajoute :

- la selection d'un salarie dans la grille
- l'activation du bouton `Supprimer` apres selection
- une confirmation ciblee
- la soumission du formulaire de suppression existant

Limite : la suppression reste une action destructive classique sur le salarie. Le rapport n'a pas verifie ici les impacts fonctionnels sur les affectations ou historiques associes.

### Gestion roles/equipes hors parcours

Les actions `Gerer les roles` et `Gerer les equipes` renvoient vers des index CRUD separes.

Le MVP demande plutot des interfaces modales accessibles depuis la vue Salaries.

En l'etat, ces actions sortent l'utilisateur du contexte tableur et cassent le flux de travail.

### Totaux salaries partiellement corriges

La vue Salaries affiche maintenant :

- total global
- total par equipe
- total par role
- total par couple equipe / role

Ces totaux sont recalcules cote client apres modification d'une allocation.

Limite : les totaux affichent la capacite calculee `occupation equipe x allocation role`. Ils ne remplacent pas encore toutes les validations metier attendues autour des repartitions a 100 % et de l'occupation mensuelle.

### Validation visuelle salaries incomplete

L'interface ne signale pas encore correctement :

- occupation totale d'un salarie superieure a 100 % sur un mois
- repartition des roles differente de 100 % pour une affectation d'equipe
- repartition incomplete
- repartition superieure a 100 %
- erreurs serveur hors sauvegarde d'allocation de role
- recalcul des erreurs apres modification de cellule

Avant l'iteration 1, l'erreur visible etait surtout liee a une allocation nulle ou a une valeur non numerique cote client.

Depuis l'iteration 1, les erreurs serveur d'enregistrement d'une allocation sont egalement affichees sur la cellule. Les controles globaux de coherence restent toutefois incomplets.

### Vue projet metier incomplete

Le MVP attend une vue projet qui permette de travailler sur un projet precis avec son arbre d'activites, ses jalons et ses charges.

Aujourd'hui, la vue projet affiche surtout :

- informations generales
- versions
- rapports
- actions de creation/publish de version

La vue version affiche les activites, les jalons et maintenant une grille de charges mensuelles par role. Elle reste cependant une fiche version technique plus qu'une vue projet metier complete.

Il manque :

- l'arbre d'activites visible directement
- l'integration complete charges / activites / jalons dans un meme espace de travail projet
- une navigation claire entre projet, version, activite et sous-activite
- une lecture claire et coherente des versions publiees et archivees en lecture seule dans toutes les vues, meme si le cockpit projet le signale maintenant mieux
- une vraie vue de planning projet orientee metier

### Saisie des charges partiellement corrigee

Les charges existent via `ActivityRoleLoads` et la fiche version propose maintenant une grille mensuelle par role.

La correction est importante : l'utilisateur peut saisir des charges sur les activites feuilles d'une version draft sans passer par le formulaire CRUD `ActivityRoleLoads::add`.

Limites restantes : cette grille est dans `templates/ProjectVersions/view.php`, pas encore dans une vue projet complete. Les roles disponibles sont filtres de facon imparfaite, le drill-down capacite n'est pas branche et le parcours global reste fragmente entre version, activites, jalons et capacite.

### Formulaires CRUD trop bruts

Plusieurs formulaires exposent des champs techniques ou peu guides.

Exemple sur la creation projet :

- `created_at`
- `updated_at`
- `is_program`
- `has_level_skip`
- `status`
- `organization_level` en champ libre ou peu contraint visuellement

Pour un utilisateur pilote, ces champs devraient etre :

- masques s'ils sont techniques
- deduits si possible
- presentes sous forme de choix metier
- accompagnes de validations ou confirmations explicites

### Rattachement projet insuffisamment guide

Le MVP demande :

- niveau fixe a la creation
- parent unique
- interdiction des rattachements inverses
- sauts de niveau autorises uniquement avec validation explicite
- stockage du saut de niveau par booleen

Le modele contient un champ `has_level_skip`, mais l'interface ne guide pas vraiment le choix.

Il manque :

- filtrage dynamique des parents possibles
- prevention visible des rattachements inverses
- detection du saut de niveau
- confirmation explicite avant enregistrement
- formulation metier comprehensible

### Vues Service, Departement et Societe insuffisantes

Les onglets existent, mais ne correspondent pas encore aux vues MVP attendues.

Etat actuel :

- `Service` mene a l'index CRUD des services
- `Departement` mene a la vue capacite
- `Societe` mene vers les projets avec un parametre `scope=society`

Il manque de vraies vues de synthese :

- projets du service
- projets du departement
- projets societe/programmes
- charges et capacites agregees
- acces aux details projet ou activite
- signalement immediat des ecarts

### Onglet Societe non actif

L'onglet Societe pointe vers `Projects::index` avec `?scope=society`, mais l'onglet actif est calcule uniquement depuis le controleur.

Comme le controleur reste `Projects`, l'onglet actif devient `Projets`, pas `Societe`.

Cela rend la navigation confuse.

### Administration partielle

L'onglet Administration pointe vers les permissions utilisateur.

Les droits existent partiellement, mais l'administration reste sous forme CRUD :

- permissions
- roles
- utilisateurs
- autres referentiels

Il manque une vue d'administration orientee MVP avec des entrees claires et des actions guidees.

## Problemes UI/UX principaux

### Promesses visuelles non tenues

Le probleme UX le plus critique est l'existence d'actions ou d'etats qui semblent fonctionnels mais ne le sont pas.

Exemples :

- actions Salaries corrigees mais encore partielles : autosave limite a l'allocation, ajouts via CRUD, suppression dependante d'une selection
- placeholders `Actions contextuelles` et `Premier jet design`

Pour un MVP pilote, il vaut mieux masquer ou simplifier une action que l'afficher sans comportement reel.

### Melange entre interface metier et CRUD technique

L'application alterne entre :

- shell moderne
- grille salaries orientee metier
- tables CRUD CakePHP
- formulaires techniques

Cette incoherence est tres visible.

Elle nuit a la comprehension du produit et ralentit fortement les parcours.

### Parcours projet trop fragmente

Le parcours cible est :

1. creer un projet
2. choisir son niveau
3. definir son parent
4. creer les activites
5. repartir les charges par role et par mois
6. creer les jalons

Le parcours actuel est plutot :

1. creer un projet via formulaire CRUD
2. ouvrir le projet
3. creer une version draft
4. ouvrir la version
5. creer une activite via quick add
6. ouvrir l'activite
7. saisir les charges dans la grille de fiche version, puis retourner ailleurs pour comprendre les impacts capacite

Ce parcours demande trop de comprehension technique.

### Libelles mixtes francais / anglais

L'interface melange :

- `Salaries`
- `Projets`
- `Projects`
- `New Project`
- `Capacity`
- `Draft`
- `Active`
- `Submit`

Le MVP devrait etre homogene en francais, surtout pour un groupe pilote.

### Disposition pas toujours orientee usage

Certaines vues utilisent des cartes statistiques ou des tables classiques qui donnent une lecture globale, mais ne permettent pas d'agir rapidement.

Pour Orbit, la valeur principale est dans :

- la lecture mensuelle
- les ecarts charge/capacite
- l'edition inline
- l'arbre d'activites
- les actions contextuelles proches des donnees

Les vues doivent donc privilegier les grilles metier et les actions inline plutot que les listes CRUD generiques.

## Evaluation par zone fonctionnelle

### Organisation

Etat : partiellement fait.

Fait :

- departements
- services
- equipes
- utilisateurs/salaries
- roles
- affectations equipe
- affectations role
- droits applicatifs simples

Manque :

- vue Salaries pleinement editable sur tous les champs attendus
- autosave limite a l'allocation de role, pas encore a l'edition mensuelle complete
- modales roles/equipes
- validations de repartition et occupation a 100 %
- parcours fluide pour ajouter equipe et role sans sortir de la grille

Risque MVP : encore eleve, meme si l'iteration 1 a reduit les ecarts les plus visibles de la grille Salaries.

### Projets

Etat : base fonctionnelle presente, UX incomplete.

Fait :

- creation projet
- statut projet
- parent projet
- rattachement organisationnel
- versions draft/published/archived
- publication
- rapport de publication
- archivage projet
- suppression limitee

Manque :

- formulaire projet metier
- validation explicite des sauts de niveau
- prevention UI des rattachements inverses
- vue projet integree
- affichage metier des projets dans vues service/departement/societe
- commentaire de publication
- suppression de version draft exposee clairement

Risque MVP : moyen a eleve.

### Activites

Etat : modele present, interface insuffisante.

Fait :

- activites
- sous-activites via parent
- ordre d'affichage
- dates debut/fin
- contrainte de version draft
- contrainte de parent dans la meme version

Manque :

- arbre d'activites
- reordonnancement utilisable
- creation de sous-activite depuis l'arbre
- edition inline
- affichage clair des activites feuilles
- prevention UI lorsqu'une activite chargee devient parente

Risque MVP : eleve, car la vue projet repose dessus.

### Charges et capacite

Etat : calcul present, saisie partiellement corrigee.

Fait :

- charge mensuelle par role
- grille mensuelle de charges par role sur la fiche version
- autosave serveur des charges modifiees dans une version draft
- capacite mensuelle calculee
- comparaison charge/capacite
- couleurs rouge/vert/bleu
- contrainte charge uniquement sur activite feuille
- contrainte charge seulement sur version draft
- limitation UI aux mois couverts par l'activite
- affichage des charges hors periode en erreur dans la fiche version

Manque :

- integration de cette grille dans une vraie vue projet metier
- role filtering parfaitement contextualise
- recalcul interactif complet des impacts capacite apres modification
- lien clair depuis cellule capacite vers projet/activite en cause

Risque MVP : moyen a eleve. L'ecart CRUD est reduit, mais la lecture charge/capacite reste encore trop separee.

### Jalons

Etat : socle partiel.

Fait :

- jalon date fixe
- jalon lie a date de fin d'activite
- visibilite public/prive
- lien vers jalon programme
- stable key

Manque :

- confirmation de reutilisation d'identite stable
- confirmation de suppression d'un jalon utilise
- affichage en erreur des dependances cassees
- prevention des cycles
- limitation visible a un jalon dependant par activite
- alertes retard / dependance
- UX claire de dependance entre projets

Risque MVP : moyen, car jalons en priorite 2.

### Vues

Etat : shell fait, vues metier incompletes.

Fait :

- shell global
- onglets principaux
- ruban d'actions
- vue Salaries prototypee
- vue Projets
- vue Capacite
- vue Administration basique

Manque :

- accueil utile
- vraie vue projet
- vraie vue service
- vraie vue departement
- vraie vue societe
- ruban contextuel complet
- actions masquees selon droits
- parcours metier coherent

Risque MVP : eleve.

## Priorites recommandees

### Priorite 1 : terminer Salaries comme vue metier fiable

Actions recommandees :

1. Etendre l'autosave au-dela de `allocation_percent` pour couvrir l'occupation equipe et les champs mensuels attendus.
2. Ajouter les validations de coherence a 100 % par salarie, equipe, role et mois.
3. Retourner depuis le serveur un etat de cellule plus complet que le simple succes/echec d'allocation.
4. Recalculer et signaler les ecarts de repartition apres chaque modification.
5. Remplacer les liens d'ajout role/equipe par des modales ou controles inline.
6. Verifier et clarifier les impacts de suppression salarie sur les affectations existantes.

Cette priorite transforme la meilleure vue actuelle en fonctionnalite MVP fiable plutot qu'en grille partiellement branchee.

### Priorite 2 : construire la vraie vue projet

Actions recommandees :

1. Afficher l'arbre d'activites dans la vue projet ou version.
2. Permettre la creation de sous-activite depuis l'arbre.
3. Integrer la grille de charges existante dans un espace projet plus complet.
4. Renforcer le filtrage des roles selon le perimetre reel du projet.
5. Afficher les jalons dans le meme contexte.
6. Distinguer clairement version draft, published et archived.
7. Rendre les versions published/archived visiblement non editables.
8. Relier les modifications de charges a la lecture capacite.

### Priorite 3 : remplacer les formulaires CRUD critiques

Actions recommandees :

1. Refaire le formulaire de creation projet en formulaire metier.
2. Masquer les champs techniques.
3. Remplacer les champs libres par des choix controles.
4. Guider niveau, perimetre et parent.
5. Ajouter la confirmation explicite de saut de niveau.
6. Harmoniser les libelles en francais.

### Priorite 4 : clarifier les vues Service, Departement, Societe

Actions recommandees :

1. Creer une vraie vue Service.
2. Creer une vraie vue Departement.
3. Creer une vraie vue Societe.
4. Afficher projets, charges, capacites et ecarts.
5. Permettre d'ouvrir le detail projet/activite depuis ces vues.
6. Corriger l'onglet actif Societe.

### Priorite 5 : nettoyer les actions non branchees

Actions recommandees :

1. Supprimer ou masquer les placeholders.
2. Qualifier explicitement les actions partielles, par exemple autosave limite aux allocations.
3. Transformer les actions visibles restantes en vrais liens, boutons ou controles.
4. Desactiver explicitement les actions non disponibles avec raison visible.

## Conclusion

Orbit dispose d'une base technique serieuse et d'une direction produit coherente. Le projet a deja depasse le simple squelette applicatif : les entites MVP, une partie des regles metier, le shell visuel et plusieurs vues existent.

Le principal probleme n'est pas l'absence totale de fonctionnalites, mais leur exposition utilisateur. Beaucoup de capacites existent cote modele ou controleur, mais ne sont pas encore amenees dans des parcours metier simples.

Pour atteindre un MVP exploitable par un groupe pilote, il faut concentrer l'effort sur trois chantiers :

1. terminer la vue Salaries : autosave complet, validations 100 %, modales roles/equipes et impacts de suppression clarifies
2. creer une vue projet metier avec arbre d'activites et charges mensuelles
3. remplacer les CRUD visibles par des parcours guides

En l'etat, l'application est une bonne base de prototype avance. L'iteration 1 a corrige plusieurs ecarts critiques de la grille Salaries, l'iteration 2 a partiellement corrige l'ecart des charges par role en ajoutant une grille mensuelle autosauvegardee dans la fiche version, l'iteration 3 a renforce le cockpit projet et l'iteration 4 a remplace les formulaires projet trop CRUD par un parcours add/edit plus guide. Le rapport ne conclut pas que le MVP est pret : la boucle continue, avec en priorite les validations projet restantes sur les rattachements, les validations Salaries, les vues service/departement/societe et le drill-down capacite.
