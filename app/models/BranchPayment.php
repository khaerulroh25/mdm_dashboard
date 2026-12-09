<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchPayment extends Model
{
    protected $fillable = [
        'branch_id',
        'recorded_by_user_id',
        'invoice_number',
        'billing_type',
        'billable_devices_count',
        'unit_price',
        'total_amount',
        'period_start',
        'period_end',
        'payment_method',
        'notes',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'billable_devices_count' => 'integer',
            'unit_price'             => 'integer',
            'total_amount'           => 'integer',
            'period_start'           => 'datetime',
            'period_end'             => 'datetime',
            'paid_at'                => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public static function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->timezone('Asia/Jakarta')->format('Ym') . '-';
        $latest = self::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $nextSeq = 1;
        if ($latest) {
            $num = (int) substr($latest, strlen($prefix));
            $nextSeq = $num + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }
}
