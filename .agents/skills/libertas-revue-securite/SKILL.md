---
name: libertas-revue-securite
description: "Relire les accès, l’exposition des données personnelles et les contrôles serveur d’un changement Libertas."
---

# Relire la sécurité d'un changement

- Suivre les entrées réelles vers les actions sensibles et les sorties de données. Vérifier rôle, propriété et périmètre des requêtes. Examiner l'accès aux véhicules, paiements, notifications et demandes en utilisant les contrôles serveur et les tests défensifs existants.
- Relire les données dans les props Inertia, réponses, journaux et payloads stockés. Porter une attention particulière aux plaques, coordonnées et informations de transaction. Vérifier la finalité, la minimisation, la durée de conservation et les accès configurés. Pour une obligation juridique précise, vérifier les textes applicables et relever la décision métier à faire valider.
- Selon le changement, contrôler les credentials, l'authenticité des callbacks, les permissions d'administration et d'Horizon, ou la couverture de sécurité des dépendances verrouillées. Utiliser des données de test fictives et des assertions qui vérifient que les contrôles attendus refusent les accès non autorisés.
- Rendre chaque constat avec son niveau de priorité, le code concerné, l'impact et une correction ciblée. Indiquer la couverture des vérifications et les points qui nécessitent un environnement configuré.

Sources de travail. [OWASP ASVS](https://asvs.owasp.org/) · [Principes de protection des données de l'APDP du Bénin](https://archive.apdp.bj/proteger/)
