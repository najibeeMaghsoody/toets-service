<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentGroup extends Model
{
   
    use HasFactory;

    protected $table = 'studentGroup';

    protected $fillable = ['group_id', 'user_id']; 

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relatie met groepen
    public function group()
    {
        return $this->belongsTo(Group::class, 'group_id');
    }
}