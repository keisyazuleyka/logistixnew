<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $table = 'notifications';

    public const TYPE_LOW_STOCK = 'LOW_STOCK';
    public const TYPE_OUT_OF_STOCK = 'OUT_OF_STOCK';
    public const TYPE_INBOUND_COMPLETED = 'INBOUND_COMPLETED';
    public const TYPE_OUTBOUND_COMPLETED = 'OUTBOUND_COMPLETED';
    public const TYPE_STOCK_ADJUSTMENT_REQUEST = 'STOCK_ADJUSTMENT_REQUEST';
    public const TYPE_STOCK_ADJUSTMENT_APPROVED = 'STOCK_ADJUSTMENT_APPROVED';
    public const TYPE_STOCK_ADJUSTMENT_REJECTED = 'STOCK_ADJUSTMENT_REJECTED';

    protected $fillable = [
        'recipient_id',
        'type',
        'title',
        'message',
        'category',
        'related_type',
        'related_id',
        'action_url',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}

