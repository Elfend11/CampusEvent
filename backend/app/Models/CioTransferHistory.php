<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CioTransferHistory extends Model
{
    protected $table = 'cio_transfer_history';

    public $timestamps = false;

    protected $fillable = [
        'cio_transfer_request_id',
        'actor_id',
        'action',
        'from_status',
        'to_status',
        'reason',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(CioTransferRequest::class, 'cio_transfer_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }
}
