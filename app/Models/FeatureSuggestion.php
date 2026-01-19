<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureSuggestion extends Model
{
    protected $fillable = ['title', 'description', 'improvement', 'email'];
}
