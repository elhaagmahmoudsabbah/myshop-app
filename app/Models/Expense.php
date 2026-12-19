<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use BelongsToTenant;

    protected $fillable = ['description', 'category', 'payment_method', 'amount', 'spent_at', 'tenant_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'spent_at' => 'date'];
    }
}
