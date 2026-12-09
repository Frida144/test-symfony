# TP EasyAdmin : tableau de bord statistique

Branche : `feat/admin-dashboard-stats`. EasyAdmin v5.10.4, Symfony 8.

## Étape 1 — Analyse du besoin

1. **Un livre réservé par trois utilisateurs** compte pour 1 livre réservé et 3 réservations.
2. **Somme des livres par catégorie ≠ total des livres** : un livre peut appartenir à plusieurs catégories (relation `ManyToMany`), il est alors compté une fois dans chacune. La somme peut donc dépasser le total. À l'inverse, un livre sans catégorie n'apparaît dans aucune ligne.
3. **Aucun livre en base** : le taux de réservation vaut `0` (0 %). Il faut traiter ce cas explicitement, car le calcul `réservés / total × 100` provoquerait une division par zéro (`DivisionByZeroError` en PHP).

## Étape 3 — Requêtes d'agrégation

**`getSingleScalarResult()`** exécute la requête et renvoie **une seule valeur scalaire** (ici le résultat du `COUNT`), et non des entités hydratées. Elle lève une exception si la requête renvoie zéro ligne (`NoResultException`) ou plusieurs (`NonUniqueResultException`). Un `COUNT` sans `GROUP BY` renvoie toujours exactement une ligne.

**Le cast `(int)`** : selon le pilote de base de données, la valeur remontée peut être une chaîne (`"4"`) plutôt qu'un entier. Le cast garantit que la méthode respecte son type de retour `: int`.

**Pourquoi `COUNT(DISTINCT u.id)` ne donne pas le nombre de réservations ?** Il compte les **utilisateurs distincts** ayant au moins une réservation, pas les associations.

**Pourquoi un `INNER JOIN` exclut-il les livres sans utilisateur ?** Une jointure interne ne conserve que les lignes qui ont une correspondance des deux côtés. Un livre absent de la table d'association `book_user` n'a aucune ligne correspondante : il disparaît du résultat.