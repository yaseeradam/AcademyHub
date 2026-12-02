<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Support\WhatsAppService;
use Illuminate\Support\Facades\URL;

class TransactionObserver
{
    /**
     * Listen to the saved event of Transaction.
     *
     * @param Transaction $transaction
     * @return void
     */
    public function saved(Transaction $transaction): void
    {
        // Automated outbound WhatsApp payment pushes are intentionally disabled to protect
        // the school's WhatsApp number from anti-spam bans. Parents can request official
        // PDF receipts anytime on-demand via WhatsApp chat.
        return;
    }
}
