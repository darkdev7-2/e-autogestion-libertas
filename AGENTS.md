# E-Auto Gestion Libertas

Application de gestion des démarches et des échéances automobiles au Bénin. Travail courant sur `develop`. Le dépôt utilise Laravel, Vue 3, Inertia 2, Tailwind et Vite. Les versions installables se vérifient dans `composer.lock` et `package-lock.json`.

## Repères

- `routes/web.php` et `routes/auth.php` exposent les parcours actuels. Vérifier les routes, les contrôleurs et les vues avant de considérer une fonctionnalité évoquée dans le README comme disponible.
- `app/Models/` et `database/migrations/` décrivent les données existantes. Utiliser `CHECKLIST_CLIENT_FRONTEND.md` comme point de départ pour les priorités du MVP.
- Préserver l'accès aux comptes et aux données déjà créés. Autoriser chaque opération sensible côté serveur en fonction du rôle et du propriétaire de la ressource.
- Travailler avec des comptes et des données fictifs pour les tests. Utiliser les environnements de test des prestataires pour les essais externes autorisés.

## Routage automatique des tâches Codex

À chaque nouvelle tâche sur le projet, le pilote choisit le rôle principal d'après le résultat demandé et lance automatiquement le sous-agent correspondant. La demande de travail suffit pour activer ce routage. Une question sur l'utilisation de Codex ou une demande de statut se traite directement.

| Demande | Agent | Compétence à charger |
| --- | --- | --- |
| Prioriser le MVP, cadrer un parcours, préciser les critères d'acceptation | `libertas_produit` | `libertas-cadrage-mvp` |
| Développer les comptes, véhicules, échéances métier, demandes de service, routes, migrations ou règles d'accès | `libertas_backend` | `libertas-parcours-laravel` |
| Concevoir un parcours, une maquette, une direction visuelle ou des composants partagés | `libertas_design_ux` | `libertas-conception-ux-ui`, `impeccable` (`shape`) |
| Implémenter ou corriger les écrans, formulaires et interactions en Vue/Inertia | `libertas_interface` | `libertas-interface-client` |
| Évaluer l'ergonomie, l'accessibilité, le responsive ou la cohérence visuelle | `libertas_revue_ui` | `libertas-revue-ux-ui`, `impeccable` (`critique` ou `audit`) |
| Intégrer KkiaPay ou FedaPay, traiter un webhook de paiement ou rapprocher des transactions | `libertas_integrations` | `libertas-paiements` |
| Planifier les rappels, envoyer des SMS, e-mails ou messages WhatsApp, suivre leur livraison | `libertas_integrations` | `libertas-rappels-notifications` |
| Relire les contrôles d'accès, les données personnelles ou les contrôles des prestataires | `libertas_securite` | `libertas-revue-securite` |
| Tester un parcours, préparer une livraison ou une mise à niveau, configurer la CI ou l'outillage du projet | `libertas_recette` | `libertas-validation-livraison` |

1. Sélectionner selon le travail à réaliser. Si aucun rôle spécialisé ne correspond, confier la tâche à un sous-agent généraliste et lui transmettre les skills applicables. Pour un parcours complet qui touche Laravel et Vue, solliciter le backend et l'interface avec des périmètres distincts. Ajouter une revue de sécurité en lecture seule si le changement touche les droits d'accès, l'exposition de données personnelles ou la confirmation de paiements. Solliciter la recette lorsqu'une validation indépendante ou une préparation de livraison fait partie du travail.
2. Pour chaque délégation, transmettre le résultat attendu, les fichiers attribués et le chemin exact de chaque skill utile sous `.agents/skills/<nom>/SKILL.md`. Demander au sous-agent de lire et d'appliquer ces fichiers avant d'agir. Quand un travail d'intégration couvre à la fois les paiements et les rappels, transmettre les deux skills au même agent si le périmètre est commun. La sélection explicite d'un agent ou d'un skill par l'utilisateur reste prioritaire.
3. Si le client Codex n'expose pas le rôle nommé, lire sa fiche dans `.codex/agents/` et transmettre ses `developer_instructions` à un sous-agent standard disponible avec les mêmes skills. Si la délégation est indisponible, le pilote lit les skills sélectionnés, poursuit le travail et indique le recours à ce mode dans son bilan.
4. Le pilote du chat principal déclenche les délégations, coordonne les dépendances, évite les écritures concurrentes sur les mêmes fichiers et vérifie le résultat intégré. Chaque sous-agent exécute le périmètre reçu et rend compte au pilote. Indiquer les agents effectivement sollicités et les skills appliqués dans le bilan de la tâche.

Les définitions sont dans [`.codex/agents/`](.codex/agents/) et les skills dans [`.agents/skills/`](.agents/skills/).

### Tâches d'interface

- Pour un nouveau parcours ou une refonte qui change la structure des écrans, confier la conception à `libertas_design_ux` avant l'implémentation par `libertas_interface`. Pour une correction ciblée avec un comportement attendu clair, solliciter directement `libertas_interface`. Une revue seule relève de `libertas_revue_ui`.
- Transmettre [PRODUCT.md](PRODUCT.md) et [DESIGN.md](DESIGN.md) pour les choix d'expérience et de présentation. Quand le travail porte sur une finition visuelle, transmettre aussi `impeccable` en mode `polish` à `libertas_interface`. À l'issue d'un nouveau parcours ou d'une refonte substantielle, solliciter `libertas_revue_ui` pour examiner le résultat avant le bilan.
- Utiliser [l'édition documentaire d'Impeccable](.agents/skills/impeccable/SKILL.md) avec les outils de navigateur disponibles. Sa provenance est décrite dans [NOTICE.md](.agents/skills/impeccable/NOTICE.md).

## Vérification

Appliquer les contrôles pertinents pour la tâche et les fichiers modifiés.

- PHP et routes : `php artisan test` sur une base isolée, et `php artisan route:list` quand les routes changent.
- Interface : `npm run build`, puis vérifier le parcours concerné dans le navigateur lorsque l'application est disponible.
- Planification : `php artisan schedule:list` lorsque les tâches planifiées changent.
- Indiquer les vérifications effectuées et les éventuels blocages. Pour la préparation d'une mise en service ou d'une mise à niveau, utiliser `libertas-validation-livraison`.
