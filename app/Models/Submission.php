<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    protected $fillable = [
        'thesis_id',
        'file_path',
        'version',
        'status'
    ];

    public function thesis()
    {
        return $this->belongsTo(Thesis::class);
    }

    public function revisions()
    {
        return $this->hasMany(Revision::class);
    }
}
