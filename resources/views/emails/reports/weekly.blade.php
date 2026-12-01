<!DOCTYPE html>
<html>

<head>
    <title>{{ __('Rapport Hebdomadaire') }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 20px;
            text-align: center;
            border-radius: 8px 8px 0 0;
        }

        .content {
            padding: 20px;
            color: #333333;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-box {
            background-color: #f8fafc;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
            border: 1px solid #e2e8f0;
        }

        .stat-number {
            display: block;
            font-size: 24px;
            font-weight: bold;
            color: #1e3a8a;
        }

        .stat-label {
            font-size: 12px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #1e293b;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 5px;
            margin-top: 20px;
            margin-bottom: 15px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .table th {
            text-align: left;
            padding: 8px;
            border-bottom: 1px solid #cbd5e1;
            color: #64748b;
        }

        .table td {
            padding: 8px;
            border-bottom: 1px solid #f1f5f9;
        }

        .alert {
            color: #dc2626;
            font-weight: bold;
        }

        .warning {
            color: #d97706;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #94a3b8;
        }

        .btn {
            display: inline-block;
            background-color: #1e3a8a;
            color: #ffffff;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1 style="margin:0; font-size: 24px;">{{ __('Rapport Hebdomadaire') }}</h1>
            <p style="margin:5px 0 0; opacity: 0.8;">{{ now()->format('d/m/Y') }}</p>
        </div>

        <div class="content">
            <p>{{ __('Bonjour Admin,') }}</p>
            <p>{{ __('Voici le résumé de l\'activité sur la plateforme <strong>Autosûr</strong> pour cette semaine.') }}</p>

            <div class="stat-grid">
                <div class="stat-box">
                    <span class="stat-number">{{ $stats['new_clients'] }}</span>
                    <span class="stat-label">{{ __('Nouveaux Clients') }}</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number">{{ $stats['new_vehicles'] }}</span>
                    <span class="stat-label">{{ __('Nouveaux Véhicules') }}</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number"
                        style="color: {{ $stats['expiring_docs_count'] > 0 ? '#dc2626' : '#1e3a8a' }}">{{ $stats['expiring_docs_count'] }}</span>
                    <span class="stat-label">{{ __('Docs Urgents') }}</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number">{{ $stats['open_tickets'] }}</span>
                    <span class="stat-label">{{ __('Tickets Ouverts') }}</span>
                </div>
            </div>

            @if(count($stats['expiring_docs']) > 0)
                <div class="section-title">{{ __('Documents à surveiller (7 prochains jours)') }}</div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Document') }}</th>
                            <th>{{ __('Véhicule') }}</th>
                            <th>{{ __('Expire le') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['expiring_docs'] as $doc)
                            <tr>
                                <td>{{ $doc['title'] }}</td>
                                <td>{{ $doc['vehicle'] }}</td>
                                <td class="alert">{{ $doc['date'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div style="text-align: center;">
                <a href="{{ route('admin.dashboard') }}" class="btn">{{ __('Accéder au Tableau de Bord') }}</a>
            </div>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} {{ __('Autosûr Admin.') }}
        </div>
    </div>
</body>

</html>
