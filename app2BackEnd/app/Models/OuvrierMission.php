<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasFrenchDates;

class OuvrierMission extends Model
{
    use HasFrenchDates;

    protected $fillable = [
        'ouvrier_id',
        'partner_id',
        'terrain_id',
        'bien_id',
        'type',
        'start_date',
        'end_date',
        'payment_due_date',
        'quantity',
        'days_absent',
        'daily_rate',
        'unit_price',
        'total_amount',
        'description',
        'partner_name',
        'partner_share',
        'is_recurring_15j',
        'cycle_number',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'payment_due_date' => 'date',
        'quantity' => 'decimal:2',
        'days_absent' => 'decimal:2',
        'daily_rate' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'partner_share' => 'decimal:2',
        'is_recurring_15j' => 'boolean',
        'cycle_number' => 'integer',
    ];

    public function ouvrier()
    {
        return $this->belongsTo(Ouvrier::class);
    }

    public function partner()
    {
        return $this->belongsTo(Ouvrier::class, 'partner_id');
    }

    public function terrain()
    {
        return $this->belongsTo(Terrain::class);
    }

    public function bien()
    {
        return $this->belongsTo(Bien::class);
    }

    protected static function booted()
    {
        static::saving(function ($mission) {
            if ($mission->daily_rate && empty($mission->unit_price)) {
                $mission->unit_price = $mission->daily_rate;
            }
            if ((float)$mission->days_absent > 0) {
                $effectiveQty = max(0, (float)$mission->quantity - (float)$mission->days_absent);
                $rate = (float)($mission->daily_rate ?: $mission->unit_price);
                $mission->total_amount = round($effectiveQty * $rate, 2);
            } else {
                $mission->total_amount = round((float)$mission->quantity * (float)$mission->unit_price, 2);
            }
        });

        static::saved(function ($mission) {
            static::updateBalances($mission);
        });

        static::deleted(function ($mission) {
            static::updateBalances($mission);
        });
    }

    public static function updateBalances($mission)
    {
        if ($mission->ouvrier_id) {
            static::calculateOuvrierEarned($mission->ouvrier_id);
        }
        if ($mission->partner_id) {
            static::calculateOuvrierEarned($mission->partner_id);
        }
    }

    public static function calculateOuvrierEarned($ouvrierId)
    {
        $ouvrier = \App\Models\Ouvrier::find($ouvrierId);
        if (!$ouvrier) return;

        $asMain = static::where('ouvrier_id', $ouvrierId)->get()->sum(function($m) {
            return $m->total_amount - $m->partner_share;
        });
        
        $asPartner = static::where('partner_id', $ouvrierId)->sum('partner_share');

        $ouvrier->update([
            'total_earned' => $asMain + $asPartner
        ]);
    }
}
