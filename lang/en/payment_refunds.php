<?php

return [
    'title' => 'FedaPay refund reconciliation',
    'help' => 'Enter the total already refunded and confirmed in FedaPay for this transaction. This updates the net amount recorded in AutoSûr.',
    'provider_partial' => 'FedaPay reports a partial refund. Check the recorded total against the confirmed refunds.',
    'recorded' => 'Reconciled total',
    'net' => 'Recorded net amount',
    'net_preview' => 'Net amount after this entry',
    'amount' => 'Confirmed refund total (XOF)',
    'evidence' => 'FedaPay reference and reason for the entry',
    'save' => 'Record refunded total',
    'saved' => 'Refund total recorded.',
    'check' => 'Check FedaPay status',
    'checked' => 'The transaction status was checked with FedaPay.',
    'check_failed' => 'The status could not be verified. Check this transaction in the FedaPay dashboard.',
    'history' => 'Reconciliation history',
    'unknown_recorder' => 'Deleted account',
    'ineligible' => 'This payment is no longer eligible for partial refund reconciliation.',
    'stale' => 'Another entry was saved. Check the latest total before trying again.',
    'invalid_amount' => 'The refunded total must be between zero and the paid amount.',
];
