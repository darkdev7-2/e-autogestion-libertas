<!DOCTYPE html>
<html>

<head>
    <title>{{ __('Reçu de Paiement') }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .header {
            background: #f8f9fa;
            padding: 10px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        .content {
            padding: 20px;
        }

        .details {
            background: #f1f5f9;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            color: #666;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h2>{{ __('Reçu de Paiement') }}</h2>
        </div>
        <div class="content">
            <p>{{ __('Bonjour :name,', ['name' => $user->name]) }}</p>
            <p>{{ __('Nous confirmons la bonne réception de votre paiement.') }}</p>

            <div class="details">
                <p><strong>{{ __('Référence :') }}</strong> {{ $payment->reference }}</p>
                <p><strong>{{ __('Date :') }}</strong> {{ $payment->created_at->format('d/m/Y H:i') }}</p>
                <p><strong>{{ __('Montant :') }}</strong> {{ number_format($payment->amount, 0, ',', ' ') }} FCFA</p>
                <p><strong>{{ __('Moyen de paiement :') }}</strong> {{ ucfirst($payment->provider) }}</p>
                @if($payment->payable_type)
                    <p><strong>{{ __('Objet :') }}</strong> {{ class_basename($payment->payable_type) }} #{{ $payment->payable_id }}</p>
                @endif
            </div>

            <p>{{ __('Merci de votre confiance.') }}</p>
        </div>
        <div class="footer">
            <p>{{ __('Autosûr Admin - Cité des Administratifs, Cotonou') }}</p>
        </div>
    </div>
</body>

</html>
