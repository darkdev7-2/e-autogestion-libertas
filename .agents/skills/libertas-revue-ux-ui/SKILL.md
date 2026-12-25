---
name: libertas-revue-ux-ui
description: "Évaluer une interface Libertas pour son ergonomie, son accessibilité WCAG 2.2 AA, sa cohérence visuelle et son usage mobile."
---

# Relire l'expérience et l'interface

- Choisir le parcours, la route et la tâche à accomplir d'après [PRODUCT.md](../../../PRODUCT.md) et [DESIGN.md](../../../DESIGN.md). Charger [Impeccable](../impeccable/SKILL.md) en mode `critique` pour l'ergonomie et `audit` pour les problèmes techniques. Combiner les deux si la demande couvre les deux aspects.
- Vérifier que les libellés, l'ordre de lecture, l'action principale et les retours permettent d'agir. Exercer les états utiles, dont la première visite, une saisie invalide et un paiement en attente si le parcours les inclut.
- Sur le rendu accessible, vérifier sur téléphone et grand écran, avec le clavier et le zoom si le parcours s'y prête. Contrôler les noms accessibles, le focus visible et dégagé, les contrastes, les états annoncés, la taille des cibles et l'absence d'obligation de distinguer des couleurs. Examiner le reflow à 320 pixels CSS lorsque le sujet le justifie.
- Pour chaque constat, indiquer la page ou le composant, le scénario, la preuve, l'impact et la correction à vérifier. Prioriser ce qui empêche de terminer la tâche, comprendre un statut ou reprendre après une erreur. Faire apparaître les vérifications limitées au code et les interactions encore à observer.

Références. [WCAG 2.2](https://www.w3.org/TR/WCAG22/) · [Heuristiques de Jakob Nielsen](https://www.nngroup.com/articles/ten-usability-heuristics/)
