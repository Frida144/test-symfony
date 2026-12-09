# TP EasyAdmin : modifier le mot de passe d'un utilisateur

Branche : `feat/admin-change-password`. EasyAdmin v5.10.4, Symfony 8.

## Fichiers livrés

| Fichier | Rôle |
| --- | --- |
| `src/Controller/Admin/UserCrudController.php` | Action `changePassword` dans `configureActions()` et méthode `changePassword()` avec `#[AdminRoute]` |
| `src/Form/ChangePasswordType.php` | Formulaire indépendant de l'entité : champ `plainPassword` (`RepeatedType` + `PasswordType`) |
| `src/Service/UserService.php` | Méthode `changePassword(User, string)` : hachage puis `flush()` |
| `templates/admin/user/change_password.html.twig` | Page dans le layout EasyAdmin, avec le thème de formulaire du bundle |
| `tests/Controller/Admin/ChangePasswordControllerTest.php` | Recette automatisée (13 tests) |

## Répartition des responsabilités

- **Contrôleur (`UserCrudController::changePassword`)** : point d'entrée HTTP.
  - Récupère le compte ciblé (`MapEntity`, 404 si absent) et vérifie l'autorisation (`#[IsGranted('ROLE_ADMIN')]`).
  - Crée et traite le formulaire. Si le formulaire est valide, il délègue au service, ajoute le message flash et redirige.
  - Il ne hache rien et n'accède pas directement à Doctrine.
- **Formulaire (`ChangePasswordType`)** : saisie et validation.
  - Deux champs password identiques, `NotBlank` et `Length(min: 12)`.
  - Protection CSRF avec un identifiant de jeton dédié (`admin_change_password`).
  - `data_class: null` : la valeur en clair n'est jamais écrite dans l'entité.
- **Service (`UserService::changePassword`)** : logique métier.
  - Hache avec `UserPasswordHasherInterface`, affecte le hash et enregistre.
  - Reçoit une valeur déjà validée et un utilisateur managé ; l'autorisation reste à la charge du point d'entrée.
- **Template** : affichage uniquement. Titre, e-mail du compte ciblé, formulaire, bouton Enregistrer, lien Annuler. Aucun mot de passe ni hash affiché.

## Règle de longueur retenue

Les règles fonctionnelles du sujet indiquent 6 caractères minimum, l'étape 4 demande `Length(min: 12)`. La version livrée applique **12 caractères** (valeur de l'étape 4, plus sûre). La valeur se modifie à un seul endroit : `ChangePasswordType`.

## Recette

Exécution : `php bin/phpunit tests/Controller/Admin/ChangePasswordControllerTest.php` sur la base de test `app_test`, avec des comptes créés par le test (`admin@test.local`, `cible@test.local`, `temoin@test.local`). Résultat : **13 tests, 46 assertions, OK**.

La vérification « aucune modification » utilise le hasher (`isPasswordValid` avec l'ancien mot de passe), sans afficher de hash.

| Test | Résultat attendu | OK / KO | Vérification |
| --- | --- | --- | --- |
| Ouverture depuis la liste | Page personnalisée et compte correct | OK | Test automatisé + manipulation dans le navigateur |
| Navigation Annuler | Retour à la liste sans modification | OK | Test automatisé |
| GET direct sur la page | Aucun changement de mot de passe | OK | Test automatisé |
| Soumission vide | Erreur de validation, aucune modification | OK | Test automatisé (réponse 422) |
| Confirmation différente | Erreur, aucune modification | OK | Test automatisé (réponse 422) |
| Mot de passe trop court | Erreur, aucune modification | OK | Test automatisé (réponse 422) |
| Jeton CSRF absent ou altéré | Soumission rejetée, aucune modification | OK | Test automatisé (réponse 422) ; le test échoue si la protection CSRF est désactivée |
| Soumission valide | Redirection et message de succès | OK | Test automatisé + manipulation dans le navigateur |
| Connexion du compte cible avec le nouveau mot de passe | Connexion réussie | OK | Test automatisé via le hasher ; à confirmer par une connexion en fenêtre privée |
| Connexion du compte cible avec l'ancien mot de passe | Connexion refusée | OK | Test automatisé via le hasher ; à confirmer par une connexion en fenêtre privée |
| Vérification du compte témoin et des autres attributs | Aucune modification inattendue | OK | Test automatisé (témoin, admin, e-mail et rôles de la cible) |
| Accès GET direct avec ROLE_USER | Accès refusé (403) | OK | Test automatisé |
| Tentative POST directe avec ROLE_USER | Accès refusé, aucune modification | OK | Test automatisé |
| Accès sans authentification | Redirection vers la connexion, aucune modification | OK | Test automatisé (GET et POST) |
| Identifiant inexistant (admin connecté) | 404 | OK | Test automatisé + manipulation dans le navigateur |
| Création et édition standard d'un utilisateur | Fonctionnement initial conservé | OK | Test automatisé (2 champs password en création, aucun en édition) |

## Réponses aux questions

### Analyse de l'existant

- **Pourquoi le champ password n'apparaît-il pas dans le formulaire d'édition ?** Il est configuré avec `onlyWhenCreating()`. La base ne contient que le hash : le réafficher n'aurait pas de sens, et chaque enregistrement de l'édition risquerait d'écraser le mot de passe.
- **La contrainte Length sur l'attribut qui contient le hash garantit-elle la longueur du mot de passe saisi ?** Non. Elle porte sur le hash, dont la longueur est fixe (60 caractères en bcrypt) quel que soit le mot de passe. La règle doit s'appliquer au champ du formulaire, sur la valeur en clair, avant hachage.

### Étape 1

- **Différence entre `linkToCrudAction()` et `linkToRoute()` ?** `linkToCrudAction()` vise une méthode du CrudController courant : EasyAdmin génère l'URL et y ajoute l'identifiant de la ligne. `linkToRoute()` vise n'importe quelle route Symfony, les paramètres sont à fournir soi-même.
- En EasyAdmin 5, `setPermission()` est une méthode de `Actions` (et non de `Action`) : `->setPermission('changePassword', 'ROLE_ADMIN')`.

### Étape 2

- **Qui génère la route ?** EasyAdmin, via le loader `easyadmin.routes` déclaré dans `config/routes/easyadmin.yaml`. Il lit `#[AdminRoute]` et préfixe le chemin et le nom par ceux du dashboard et du CRUD : `/admin/user/{id}/change-password`, `admin_user_change_password`.
- **Rôle de `MapEntity` ?** Il charge l'entité `User` à partir du paramètre `{id}` et renvoie automatiquement une 404 si elle n'existe pas.
- **Pourquoi le GET ne doit-il modifier aucune donnée ?** GET est une méthode « sûre » : elle peut être déclenchée par un lien, un préchargement, un robot ou une ressource piégée sur un autre site (CSRF), et elle ne transporte pas de jeton CSRF. Les modifications passent uniquement par un POST validé.

### Étape 3

- **Pourquoi utiliser le layout du bundle plutôt que `base.html.twig` ?** La page reste intégrée à l'administration : menu, en-tête, thème, CSS et JavaScript d'EasyAdmin. `base.html.twig` est le layout du site public.
- **Intérêt de conserver le contexte EasyAdmin ?** La route créée par `#[AdminRoute]` porte le dashboard et le CRUD courants : le menu reste actif sur « Utilisateurs », les messages flash, le thème et les traductions sont disponibles. La navigation ne présente aucune rupture.

### Étape 6

- **Pourquoi ne pas utiliser `md5()` ou `sha256()` ?** Ces fonctions sont rapides (des milliards d'essais par seconde) et n'ajoutent pas de sel : deux mots de passe identiques ont le même hash, ce qui permet les attaques par tables précalculées. L'algorithme `auto` (bcrypt ou argon2id) est volontairement lent, paramétrable et salé automatiquement.
- **Pourquoi `persist()` n'est-il pas nécessaire ?** L'utilisateur a été chargé par Doctrine : il est déjà managé. `flush()` détecte la modification et exécute l'`UPDATE`. `persist()` sert à faire suivre une nouvelle entité.
- **Intérêt de réutiliser ce service depuis une commande Symfony ?** Une seule implémentation du hachage et de l'enregistrement, quel que soit le point d'entrée (administration web ou terminal, par exemple pour débloquer un compte). La commande devra appliquer ses propres contrôles d'accès et de validation.

### Étape 7

- **Quel problème le pattern Post/Redirect/Get évite-t-il ?** Sans redirection, actualiser la page après un envoi réussi renvoie le POST : le navigateur propose de soumettre à nouveau le formulaire, ce qui referait la modification et dupliquerait le message. Avec la redirection, la page affichée est un GET sur la liste, qu'on peut actualiser sans effet.

### Synthèse sécurité

- **Masquer une action dans l'interface suffit-il à empêcher l'accès direct à son URL ?** Non. Le bouton masqué ne protège que l'affichage ; l'URL reste appelable directement. La protection doit être appliquée côté serveur :
  - `access_control` (`^/admin` exige `ROLE_ADMIN`) filtre toutes les URL de l'administration avant d'atteindre le contrôleur ;
  - `#[IsGranted('ROLE_ADMIN')]` protège la méthode elle-même, même si la règle d'URL change.

  Les deux se complètent (défense en profondeur). `setPermission()` ne gère que l'affichage de l'action.
- **Pourquoi un jeton CSRF est-il nécessaire même lorsque l'utilisateur est connecté ?** C'est justement parce qu'il est connecté. Le navigateur envoie automatiquement le cookie de session : un site tiers peut faire soumettre un formulaire à l'administrateur sans qu'il le sache. Le jeton, inconnu du site tiers, prouve que l'envoi vient bien du formulaire de l'application.
- **Pourquoi `RepeatedType` et `PasswordType` ne hachent-ils pas automatiquement le mot de passe ?** Ce sont des types de saisie : ils affichent des champs masqués et comparent les deux valeurs, sans logique de hachage. Le formulaire n'étant pas lié à `User` (`data_class: null`), l'option `hash_property_path` ne s'applique pas non plus. Le hachage est confié au service, qui seul écrit le hash dans l'entité.
- **Un administrateur devrait-il pouvoir changer le mot de passe d'un autre administrateur ? Comment un Voter pourrait-il affiner cette autorisation ?** En production, non sans contrôle supplémentaire : cela permettrait à un administrateur de prendre le contrôle d'un compte de même niveau. Un Voter `USER_CHANGE_PASSWORD` appliqué à l'entité cible (`#[IsGranted('USER_CHANGE_PASSWORD', subject: 'user')]`) pourrait :
  - refuser si la cible a `ROLE_ADMIN` et que l'utilisateur courant n'a pas `ROLE_SUPER_ADMIN` ;
  - refuser la modification de son propre compte par cette voie (qui doit passer par le profil avec l'ancien mot de passe).
- **Que journaliser lors d'une modification administrative ? Que ne jamais journaliser ?**
  - À journaliser : date, identifiant de l'administrateur, identifiant du compte ciblé, action, résultat, adresse IP.
  - À ne jamais journaliser : le mot de passe en clair, son hash, le jeton CSRF, les cookies de session.


