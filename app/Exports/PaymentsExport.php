<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class PaymentsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'Client',
            'Objet (Véhicule/Doc)',
            'Montant',
            'Provider',
            'Transaction Ref',
            'Statut',
            'Date'
        ];
    }

    public function map($payment): array
    {
        $objet = 'N/A';
        if ($payment->payable) {
            if ($payment->payable_type === \App\Models\Document::class) {
                $objet = 'Document ' . $payment->payable->type_document;
            } else {
                $objet = class_basename($payment->payable_type) . " #" . $payment->payable_id;
            }
        }

        return [
            $payment->user->name ?? 'N/A',
            $objet,
            $payment->amount,
            $payment->provider,
            $payment->transaction_ref,
            $payment->status,
            $payment->created_at->format('d/m/Y H:i')
        ];
    }
}
