<!DOCTYPE html>
<html>

<head>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f4f4;
            padding: 20px;
            line-height: 1.6;
            color: #333;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            color: #888;
            margin-top: 30px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #3b82f6;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
        }

        .alert {
            color: #d97706;
            font-weight: bold;
        }

        h1 {
            color: #1e3a8a;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h2>{{ __('Autosûr Admin') }}</h2>
        </div>

        <p>{{ __('Bonjour :name,', ['name' => $document->user->name]) }}</p>

        <p>{{ __('Ceci est un rappel automatique concernant votre document :') }}</p>

        <h3>{{ $document->title }}</h3>

        @if($document->vehicle)
            <p>{{ __('Concerne le véhicule :') }} <strong>{{ $document->vehicle->brand }} {{ $document->vehicle->model }}
                    ({{ $document->vehicle->registration_number }})</strong></p>
        @endif

        <p>{{ __('Ce document expire dans') }} <span class="alert">{{ __(':count jour(s)', ['count' => $daysRemaining]) }}</span>, {{ __('le') }}
            <strong>{{ \Carbon\Carbon::parse($document->expiry_date)->format('d/m/Y') }}</strong>.</p>

        <p>{{ __('Merci de prendre les dispositions nécessaires pour son renouvellement.') }}</p>

        <center>
            <a href="{{ route('client.login') }}" class="button">{{ __('Accéder à mon espace') }}</a>
        </center>

        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ __('Autosûr. Tous droits réservés.') }}</p>
            <p>{{ __('Ceci est un email automatique, merci de ne pas y répondre.') }}</p>
        </div>
    </div>
</body>

</html>
