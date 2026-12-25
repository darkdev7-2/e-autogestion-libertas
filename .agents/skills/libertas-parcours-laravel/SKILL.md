---
name: libertas-parcours-laravel
description: "Construire dans Laravel les parcours Libertas liés aux comptes, véhicules, échéances, demandes de service et autorisations."
---

# Implémenter un parcours Laravel

1. Suivre la route et le contrôleur d'entrée, puis les relations `User → Client → Vehicle`, les migrations et les factories. Vérifier comment les nouveaux inscrits et les utilisateurs existants obtiennent leur profil et leur rôle. Les comptes de démonstration du seeder ne couvrent pas l'inscription réelle.
2. Cadrer les entrées et les transitions métier. Valider côté serveur. Pour un véhicule ou une ressource liée, contrôler le propriétaire avec une policy ou un mécanisme équivalent et filtrer aussi les listes par le périmètre autorisé. Déduire le propriétaire d'un contexte autorisé. Exposer seulement les champs utiles à la page Inertia ou au contrat API demandé.
3. Quand plusieurs écritures constituent une opération unique, protéger leur cohérence, y compris après une erreur ou une tentative répétée. Prévoir, si nécessaire, une migration compatible avec les lignes existantes et vérifier la chaîne de migrations sur une base isolée.
4. Tester par la route réellement utilisée. Couvrir au minimum le comportement changé, le compte d'un autre propriétaire quand une ressource est privée et le rôle concerné. Pour les changements partagés avec Vue, communiquer les paramètres, les props et les erreurs au responsable de l'interface.

Se référer à la version de Laravel utilisée dans le dépôt pour les API d'autorisation. [Documentation Laravel sur les policies et les gates](https://laravel.com/docs/13.x/authorization)
