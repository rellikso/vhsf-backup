<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TagsAggregate extends Model
{
    use HasFactory;

    protected $fillable = ['tag_id', 'creation_interval', 'duration_id', 'resolution'];
}
