<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A record of each order handed to ResellersPanel. The API sends no payment
 * notification, so "returned" means the customer came back, not that they paid.
 */
class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['domains' => 'array', 'is_test' => 'boolean', 'estimated_total' => 'decimal:2'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
