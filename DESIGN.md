# Design d'E-Auto Gestion Libertas

Ces repères de travail décrivent le socle observé. Les choix d'une nouvelle identité visuelle se cadrent avec le parcours concerné.

## Surfaces

| Surface | Priorité de design |
| --- | --- |
| Accueil public | Expliquer le service, montrer un bénéfice vérifiable et donner une action principale claire. |
| Espace authentifié | Rendre le véhicule, sa prochaine échéance et les actions autorisées faciles à repérer. Utiliser des listes ou des tableaux quand ils facilitent la comparaison. |
| Aide et pages d'information | Mettre la question du lecteur et sa réponse en premier. Garder une hiérarchie de titres et une largeur de lecture confortable. |

## Couleurs, typographie et composants

- **Typographie.** Figtree avec une pile système de secours est le socle existant. La taille, le poids et l'espacement doivent marquer la hiérarchie des titres, des libellés et des informations de dossier. [Tailwind](tailwind.config.js)
- **Couleurs.** Le site public s'appuie sur des surfaces claires, des gris et des accents `green-700` et `green-800`. Le vert `#2E8B57` figure dans la checklist. Combiné au blanc, son contraste de 4,25:1 est inférieur au seuil AA de 4,5:1 pour le texte courant. Mesurer les paires réellement utilisées et associer une étiquette à chaque couleur de statut. [Layout public](resources/js/Layouts/PublicLayout.vue) · [WCAG 2.2](https://www.w3.org/TR/WCAG22/#contrast-minimum)
- **Composants.** Partir des layouts public, invité et authentifié ainsi que des contrôles Vue existants. Partager les variantes de boutons, champs, alertes ou statuts quand plusieurs écrans utilisent réellement le même motif. [Layouts](resources/js/Layouts/) · [Composants](resources/js/Components/)

## Interaction

Sur mobile et au clavier, garder l'action principale identifiable et les retours d'erreur associés aux champs. Prévoir les états vide, chargement, succès et indisponibilité selon le parcours. Après une erreur récupérable, conserver la saisie et indiquer la prochaine action. Utiliser les états métier effectivement retournés pour les paiements et les rappels.
