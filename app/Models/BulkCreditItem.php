<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BulkCreditItem extends Model
{
    protected $table = 'bulk_credit_item';
    protected $primaryKey = 'credit_id';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'credit_id',
        'batch_id',
        'user_id',
        'username',
        'amount',
        'status',
        'error_message',
        'idempotency_key',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
