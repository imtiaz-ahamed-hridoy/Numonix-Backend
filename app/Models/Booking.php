<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class Booking extends Model
{
    use SoftDeletes; // Enable soft deletes

    protected $table = 'booking_products';

    protected $fillable = [
        'booking_reference',
        'customer_name',
        'customer_email',
        'status',
        'total_price',
        'currency',
        'bokun_raw_data',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'bokun_raw_data' => 'array',
    ];

    /**
     * Relationships
     */

    // Booking has many details
    public function details()
    {
        return $this->hasMany(BookingDetail::class, 'booking_id');
    }

    // Optional: If booking is linked to a product
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
