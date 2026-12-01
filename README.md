# Libertas / Autosûr

Cette base provient du code applicatif de `libertas-projet.zip`. Elle utilise Laravel 11, Blade et MySQL. L’archive fournit les assets compilés dans `public/build` et les bibliothèques statiques dans `public/vendor`. Ces fichiers sont versionnés pour permettre le démarrage de l’interface à partir de l’archive.

## Démarrer la recette locale

```sh
sh docker/dev-up.sh
```

Docker démarre l’application sur [localhost:8075](http://localhost:8075) et crée une base MySQL dédiée avec un véhicule de démonstration. Le script génère les secrets locaux dans `.docker-local/`. Les courriels restent dans le transport Laravel `array`. Le démarrage exécute uniquement le jeu de données de recette.

| Espace | Connexion | Identifiant de test |
| --- | --- | --- |
| Client | [Connexion client](http://localhost:8075/client/login) | `client@libertas.test` |
| Administration | [Connexion admin](http://localhost:8075/admin/login) | `admin@libertas.test` |
| Partenaire | [Connexion partenaire](http://localhost:8075/partner/login) | `partenaire@libertas.test` |

Le mot de passe de démonstration commun est `LibertasDemo!2026`.
