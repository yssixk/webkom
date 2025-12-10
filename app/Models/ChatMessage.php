<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $fillable = [
        'thesis_id',
        'sender_id',
        'message',
        'is_read'
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    /**
     * Relasi ke Thesis
     */
    public function thesis()
    {
        return $this->belongsTo(Thesis::class);
    }

    /**
     * Relasi ke User (pengirim pesan)
     */
    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Scope untuk mendapatkan pesan yang belum dibaca
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope untuk mendapatkan pesan berdasarkan thesis
     */
    public function scopeForThesis($query, $thesisId)
    {
        return $query->where('thesis_id', $thesisId);
    }
}
