<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $table = 'exam'; // Ensure the table name is correct

    protected $fillable = [
        'title',
        'description',
        'teacher_id',
    ];

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function sections()
    {
        return $this->hasMany(Section::class, 'exam_id')->orderBy('id');
    }
}
