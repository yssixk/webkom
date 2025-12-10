<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Revision extends Model
{
    protected $fillable = [
        'submission_id',
        'professor_id',
        'comments',
        'annotated_file_path'
    ];

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }

    public function professor()
    {
        return $this->belongsTo(User::class, 'professor_id');
    }
}
