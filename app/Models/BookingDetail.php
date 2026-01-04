<?php

namespace App\Models;

use Illuminate\Database\Eloquent\{Model, SoftDeletes};

class BookingDetail extends Model
{
    use SoftDeletes; // Enable soft deletes

    protected $table = 'booking_details';

    protected $fillable = [
        'booking_id',
        'package_id',
        'type',
        'title',
        'price',
        'quantity',
        'date',
        'start_time',
        'bokun_raw_data',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'bokun_raw_data' => 'array',
    ];

    /**
     * Relationships
     */
    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
