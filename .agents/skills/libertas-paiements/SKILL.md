---
name: libertas-paiements
description: "Concevoir, intégrer ou vérifier les paiements Libertas, les webhooks et le rapprochement KkiaPay ou FedaPay."
---

# Intégrer un paiement

1. Tracer l'initiation, la référence locale et le retour fournisseur à partir de `Payment`, `PaymentService`, `config/services.php` et des routes existantes. Déterminer le montant, la devise et l'objet à payer côté serveur. Vérifier les unités attendues par le fournisseur et conserver une représentation exacte du montant.
2. Définir une correspondance persistante et non ambiguë entre paiement local et transaction externe. Utiliser un retour navigateur pour afficher l'état connu. Autoriser le statut payé à partir d'une confirmation serveur authentifiée, corrélée à la bonne référence, au bon montant et à la bonne devise selon le contrat du fournisseur.
3. Vérifier la signature et le secret d'environnement avec la méthode du fournisseur. Enregistrer le résultat et appliquer les transitions avec des garanties d'idempotence et d'atomicité adaptées à la base. Traiter les événements répétés, tardifs et inconnus. Délivrer un reçu une fois le paiement confirmé.
4. Couvrir sur données fictives la transaction acceptée ou refusée, la signature invalide, le montant incohérent, la répétition et les délais réseau. Si une recette prestataire est autorisée, utiliser son sandbox et consigner le scénario effectivement exécuté.

Sources de travail. [Webhooks KkiaPay](https://docs.kkiapay.me/v1/en-1.0.0/tableau-de-bord/webhook) · [Webhooks et événements FedaPay](https://docs.fedapay.com/fr/integration-api/webhooks)
