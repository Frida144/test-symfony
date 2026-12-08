# test-symfony
Questions : pourquoi le champ password n'apparaît-il pas dans le formulaire d'édition ? La contrainte Length appliquée à l'attribut qui contient un hash garantit-elle la longueur du mot de passe saisi ?

Reponse: Parce qu'il est configuré avec ->onlyWhenCreating() dans UserCrudController.php. Non, la contrainte s'applique à ce qui est stocké dans le User::$password

Question: quelle est la différence entre linkToCrudAction() et linkToRoute() ?

Reponse : linkToCrudAction() appelle un méthode du CrudController et permet de pointer que dans le easyadmin alors que linkToRoute() pointe vers une route symfony classique

Questions : qui génère la route ? Quel est le rôle de MapEntity ? Pourquoi le GET ne doit-il modifier aucune donnée ?

Reponses : la route est générée par easyAdmin via le loader easyadmin.route et #[AdminRoute]. Le MapEntity charge le User à ârtir de {id} et renvoie une erreur 404. Le GET ne modifie rien car il sert uniquement à afficher le formulaire

Questions : pourquoi utiliser le layout du bundle plutôt que base.html.twig ? Quel est l'intérêt de conserver le contexte EasyAdmin ?

Reponse : permet d'adapter le layout existant coté admin au lieu de tout remodifier 

Questions : pourquoi ne pas utiliser md5() ou sha256() ? Pourquoi persist() n'est-il pas nécessaire pour une entité existante déjà managée ? Quel serait l'intérêt de réutiliser ce service depuis une commande Symfony ?

Reponses : Pas de md5() ni sha256() : ces fonctions sont trop rapides, donc faciles à casser par force brute et le persist() n'est pas adapter au entité existante chargée depuis la base est déjà suivie par Doctrine, et flush() suffit pour générer l'UPDATE. 

Question : quel problème le pattern Post/Redirect/Get permet-il d'éviter lorsque l'utilisateur actualise la page après une modification réussie ?

Reponse : il evite la double soumission du formulaire