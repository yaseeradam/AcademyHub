@php
    $ctx = $receiptContext ?? \App\Support\ReceiptContext::build(
        $transaction,
        $ledger ?? null,
        $receiptOverrides ?? []
    );
@endphp
@include($ctx['view'], $ctx)
