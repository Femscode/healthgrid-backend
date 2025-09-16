<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ChatMessage extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'chat_messages';

    /**
     * Indicates if the model should be timestamped.
     */
    public $timestamps = true;

    /**
     * The primary key for the model.
     */
    protected $primaryKey = 'id';

    /**
     * The "type" of the primary key ID.
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'id',
        'session_id',
        'content',
        'sender',
        'timestamp',
        'language',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'timestamp' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = 'msg_' . time() . '_' . Str::random(6);
            }
            if (empty($model->timestamp)) {
                $model->timestamp = now();
            }
        });
    }

    /**
     * Get the chat session that owns the message.
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class, 'session_id', 'id');
    }

    /**
     * Check if the message is from a patient.
     */
    public function isFromPatient(): bool
    {
        return $this->sender === 'patient';
    }

    /**
     * Check if the message is from a doctor.
     */
    public function isFromDoctor(): bool
    {
        return $this->sender === 'doctor';
    }

    /**
     * Check if the message is from AI.
     */
    public function isFromAI(): bool
    {
        return $this->sender === 'ai';
    }

    /**
     * Scope a query to only include messages from a specific sender.
     */
    public function scopeFromSender($query, $sender)
    {
        return $query->where('sender', $sender);
    }

    /**
     * Scope a query to only include messages after a specific timestamp.
     */
    public function scopeAfter($query, $timestamp)
    {
        return $query->where('timestamp', '>', $timestamp);
    }
}