# Modules Autosûr

Ce lot reprend les besoins du document « Modifications Autosûr » et les décisions métier confirmées ensuite sur le pack Starter, le renouvellement et l’accès courtier.

| Module | Parcours retenu |
| --- | --- |
| Tarifs | Afficher les quatre frais de service en F CFA. Présenter le montant de la prime séparément pour l’assurance. Pour les formalités TVM, distinguer les frais Libertas de la taxe elle-même. [TVM, Direction générale des impôts du Bénin](https://tvm.impots.bj/) |
| Starter | Deux véhicules inclus dans le pack. Le prix et la durée restent à définir avant d’ouvrir la souscription et de faire respecter cette limite pour les abonnés. |
| Tableau de bord | À la connexion, présenter le nom du client, la marque, le modèle, l’immatriculation et les dates disponibles pour l’assurance, la TVM et la visite technique. Afficher les véhicules du compte et indiquer les dates manquantes. |
| Mes véhicules | Un client actif peut ajouter un véhicule ou modifier ses propres fiches. Le premier ajout crée le profil client si nécessaire. Les trois dates sont facultatives et peuvent être renseignées ou effacées. Le tableau de bord et les notifications lisent les dates enregistrées. |
| Renouvellement | Dans les notifications internes, une échéance dépassée donne accès à une demande préremplie. La soumission associe le véhicule, le type de démarche et la date d’échéance à une demande unique. Le déplacement pour une visite technique reste une prestation distincte du rendez-vous. |
| Attribution | L’admin affecte une demande à un profil entreprise courtier. Le courtier consulte les demandes qui lui sont affectées et met à jour leur état opérationnel. Ce lot représente une entreprise par un compte courtier. |
| Paiement | Un administrateur valide le montant de la demande. Le client consulte le détail séparant les frais de service et le montant externe, comme la prime. L’encaissement à l’acte demande l’intégration du prestataire retenu. La souscription Starter dépend aussi du prix et de la durée du pack. |

## Suite du paiement

Relier chaque transaction à une demande et à une version du montant validé, avec référence unique et montant calculé côté serveur. Avant confirmation, le client doit voir les frais, le montant externe et le total en F CFA. La confirmation de paiement dépend d’un retour authentifié du prestataire, rapproché de la référence et du montant attendus. Prévoir une reprise sans double débit et un état lisible pour les paiements en attente ou en échec. [Webhooks KkiaPay](https://docs.kkiapay.me/v1/en-1.0.0/tableau-de-bord/webhook) · [Webhooks FedaPay](https://docs.fedapay.com/fr/integration-api/webhooks)
