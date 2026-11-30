<?php

namespace App\Models;

use App\Models\Concerns\PreventsPhysicalDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payer extends Model
{
    use PreventsPhysicalDeletion;

    protected $fillable = [
        'payer_type',
        'full_name',
        'identification_number',
        'email',
        'phone',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function sponsoredStudents(): HasMany
    {
        return $this->hasMany(Student::class, 'sponsor_payer_id');
    }

    public function scholarships(): HasMany
    {
        return $this->hasMany(Scholarship::class, 'payer_id');
    }

    public function feeCharges(): HasMany
    {
        return $this->hasMany(FeeCharge::class, 'payer_id');
    }

    public function paymentReceipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class, 'payer_id');
    }
}
