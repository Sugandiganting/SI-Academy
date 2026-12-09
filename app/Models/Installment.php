<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Installment extends Model
{
    protected $guarded = [];

    protected $casts = ['due_date' => 'date'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
