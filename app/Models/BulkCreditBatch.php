<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BulkCreditBatch extends Model
{
    protected $table = 'bulk_credit_batch';
    protected $primaryKey = 'batch_id';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'batch_id',
        'campaign_name',
        'total_records',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'total_records' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
