<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppChatLog extends Model
{
    use BelongsToTenant;

    public $timestamps = false;
    protected $table = 'whatsapp_chat_logs';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'phone',
        'direction',
        'message',
        'is_sensitive',
        'created_at',
    ];

    protected $casts = [
        'tenant_id'    => 'integer',
        'user_id'      => 'integer',
        'is_sensitive' => 'boolean',
        'created_at'   => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
