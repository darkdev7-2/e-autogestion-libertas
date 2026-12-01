<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>{{ __('Rapport des Échéances') }}</title>
    <style>
        @page {
            margin: 100px 25px;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 11px;
            color: #333;
        }

        header {
            position: fixed;
            top: -60px;
            left: 0px;
            right: 0px;
            height: 50px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }

        footer {
            position: fixed;
            bottom: -60px;
            left: 0px;
            right: 0px;
            height: 30px;
            border-top: 1px solid #ddd;
            text-align: center;
            line-height: 30px;
            font-size: 9px;
            color: #777;
        }

        .logo {
            float: left;
            width: 150px;
        }

        .logo img {
            max-width: 100%;
            height: auto;
        }

        .report-info {
            float: right;
            text-align: right;
        }

        .report-title {
            font-size: 20px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            color: #2c3e50;
        }

        .report-meta {
            font-size: 10px;
            margin-top: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #eee;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f8f9fa;
            color: #2c3e50;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 10px;
        }

        tr:nth-child(even) {
            background-color: #fcfcfc;
        }

        .badge {
            padding: 3px 6px;
            border-radius: 4px;
            font-size: 9px;
            color: white;
            display: inline-block;
        }

        .bg-green {
            background-color: #28a745;
        }

        .bg-red {
            background-color: #dc3545;
        }

        .bg-gray {
            background-color: #6c757d;
        }
    </style>
</head>

<body>
    <header>
        <div class="logo">
            <img src="{{ public_path('assets/brand/autosur-logo-horizontal.png') }}" alt="AUTO SUR">
        </div>
        <div class="report-info">
            <h1 class="report-title">{{ __('Rapport des Échéances') }}</h1>
            <div class="report-meta">
                {{ __('Généré le : :date', ['date' => now()->format('d/m/Y H:i')]) }}<br>
                {{ __('Par : :name', ['name' => auth()->user()->name]) }}
            </div>
        </div>
    </header>

    <footer>
        {{ __('Autosûr Admin – Rapport généré automatiquement | Page') }} <span class="page-number"></span>
    </footer>

    <!-- Wrap table content -->
    <main>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Client') }}</th>
                    <th>{{ __('Véhicule') }}</th>
                    <th>{{ __('Document') }}</th>
                    <th>{{ __('Expiration') }}</th>
                    <th>{{ __('Jours Restants') }}</th>
                    <th>{{ __('Statut') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($documents as $doc)
                    <tr>
                        <td>
                            <strong>{{ $doc->user->name ?? 'N/A' }}</strong><br>
                            <span style="color:#777;">{{ $doc->user->email ?? '' }}</span>
                        </td>
                        <td>{{ $doc->vehicle->immatriculation ?? 'N/A' }}</td>
                        <td>{{ $doc->type_document }}</td>
                        <td>{{ $doc->expiry_date ? $doc->expiry_date->format('d/m/Y') : '-' }}</td>
                        <td>
                            @php $days = $doc->expiry_date ? now()->diffInDays($doc->expiry_date, false) : 0; @endphp
                            {{ __(':count jours', ['count' => $days]) }}
                        </td>
                        <td>
                            @if($days > 0)
                                <span class="badge bg-green">{{ __('Valide') }}</span>
                            @else
                                <span class="badge bg-red">{{ __('Expiré') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </main>

    <script type="text/php">
        // Add page numbers
        if (isset($pdf)) {
            $text = "Page {PAGE_NUM} / {PAGE_COUNT}";
            $size = 9;
            $font = $fontMetrics->getFont("Helvetica");
            $width = $fontMetrics->get_text_width($text, $font, $size) / 2;
            $x = ($pdf->get_width() - $width) / 2;
            $y = $pdf->get_height() - 35;
            $pdf->page_text($x, $y, $text, $font, $size);
        }
    </script>
</body>

</html>
