<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $table = 'user_group';

    protected $fillable = ['name'];

    public function user()
    {
        return $this->belongsTo(User::class); // Elke groep hoort bij één docent (user)
    }

}