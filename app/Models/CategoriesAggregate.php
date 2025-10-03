<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategoriesAggregate extends Model
{
    use HasFactory;

    protected $fillable = ['category_id', 'creation_interval', 'duration_id', 'resolution'];
}
