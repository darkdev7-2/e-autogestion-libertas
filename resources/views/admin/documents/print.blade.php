<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Rapport des Documents - Autosûr') }}</title>
    <x-brand.outfit-font />
    <style>
        body {
            font-size: 12px;
            margin: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }

        .header {
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .logo {
            display: inline-block;
        }

        .logo img {
            height: 48px;
            width: auto;
        }

        .date {
            float: right;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body class="autosur-outfit" onload="window.print()">
    <div class="header">
        <span class="logo">
            <img src="{{ asset('assets/brand/autosur-logo-horizontal.png') }}" alt="AUTO SUR">
        </span>
        <span class="date">{{ __('Généré le : :date', ['date' => now()->format('d/m/Y H:i')]) }}</span>
    </div>

    <div class="no-print" style="margin-bottom: 10px;">
        <button onclick="window.print()" style="padding: 5px 10px; cursor: pointer;">{{ __('Imprimer / Sauvegarder en PDF') }}</button>
        <button onclick="window.close()" style="padding: 5px 10px; cursor: pointer;">{{ __('Fermer') }}</button>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('Date Ajout') }}</th>
                <th>{{ __('Véhicule') }}</th>
                <th>{{ __('Type') }}</th>
                <th>{{ __('Titre / Réf') }}</th>
                <th>{{ __('Début') }}</th>
                <th>{{ __('Expiration') }}</th>
                <th>{{ __('Statut') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($documents as $doc)
                @php
                    $statusLabel = match ($doc->computed_status) {
                        'archived' => __('Archivé'),
                        'expired' => __('Expiré'),
                        'expiring_soon' => __('Bientôt expiré'),
                        default => __('Valide'),
                    };
                @endphp
                <tr>
                    <td>{{ $doc->created_at->format('d/m/Y') }}</td>
                    <td>
                        @if ($doc->vehicle)
                            {{ $doc->vehicle->immatriculation }}<br>
                            <small>{{ $doc->vehicle->make }} {{ $doc->vehicle->model }}</small>
                        @else
                            —
                        @endif
                    </td>
                    <td style="text-transform: capitalize;">{{ __($doc->type) }}</td>
                    <td>{{ $doc->title }}</td>
                    <td>{{ $doc->start_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $doc->expiry_date?->format('d/m/Y') ?? __('Permanent') }}
                    </td>
                    <td>{{ $statusLabel }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
