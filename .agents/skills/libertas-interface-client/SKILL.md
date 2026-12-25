---
name: libertas-interface-client
description: "Concevoir et implémenter une page ou un parcours client Libertas en Vue 3 et Inertia 2, avec formulaires et navigation accessibles."
---

# Réaliser une interface client

- Commencer par `resources/js/Layouts/AuthenticatedLayout.vue`, les composants existants et les pages associées. Identifier la route nommée, les props réelles, les actions autorisées et les erreurs de validation avant de brancher l'écran.
- Utiliser les formulaires Inertia pour garder les valeurs saisies, prévenir un double envoi pendant le traitement et afficher les erreurs serveur aux champs concernés. Afficher une action claire lorsque le client n'a encore aucun véhicule, rappel ou paiement. Conditionner les états de succès aux résultats du serveur.
- Utiliser un français cohérent avec le parcours. Afficher les dates, heures et montants avec la locale et la devise attendues par les règles métier. La navigation et les actions doivent rester utilisables sur mobile, au clavier et avec un focus visible. Vérifier les libellés et le texte des erreurs.
- Exécuter `npm run build`. Quand l'application peut tourner, parcourir l'écran depuis le menu ou la route d'origine et vérifier une saisie valide, une erreur et un état vide. Inclure un contrôle mobile pour le parcours concerné.

Sources de travail. [Formulaires Inertia 2](https://inertiajs.com/docs/v2/the-basics/forms) · [WCAG 2.2](https://www.w3.org/TR/WCAG22/)
