---
name: libertas-validation-livraison
description: "Vérifier un changement Libertas, préparer la recette du MVP ou contrôler les prérequis d’une livraison et d’une mise à niveau Laravel."
---

# Vérifier une livraison Libertas

- La recette démarre sur une base jetable et des comptes fictifs. `phpunit.xml` laisse les réglages SQLite en mémoire commentés. Confirmer la connexion effective du processus de test avant tout test qui réinitialise la base. Couvrir sous MySQL les migrations, contraintes ou comportements SQL qui dépendent du moteur.
- Exécuter `php artisan test` et les filtres pertinents. Vérifier `php artisan route:list` et `php artisan schedule:list` si les routes ou le planificateur changent. Pour le frontend, compiler avec `npm run build` et tester les parcours modifiés dans un navigateur. Consigner les échecs et les scénarios bloqués.
- Pour une livraison du MVP, dérouler les parcours inclus dans le lot à partir des points d'entrée réels. Vérifier l'isolation entre deux comptes, les états vides, la gestion des erreurs et, si inclus, un rappel rejoué ou un retour de paiement répété sur données de test.
- Pour une mise à niveau, vérifier la politique de support et les contraintes PHP, Spatie, Horizon, Sanctum et Inertia. Le projet part de Laravel 11, dont le support de sécurité a pris fin le 12 mars 2026. Choisir une version prise en charge d'après la compatibilité observée et lire les guides de chaque saut de version.
- Pour une préparation de mise en service, vérifier les migrations et la restauration, l'accès aux journaux, les files, le planificateur et le contrôle de santé dans l'environnement prévu. Documenter ce que les tests locaux et le sandbox confirment, puis les contrôles qui restent à effectuer sur l'environnement de livraison.

Sources de travail. [Politique de support Laravel](https://laravel.com/framework/docs/master/releases#support-policy) · [Guide de mise à niveau](https://laravel.com/docs/13.x/upgrade)
