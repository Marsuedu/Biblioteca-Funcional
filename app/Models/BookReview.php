<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_id',
        'user_id',
        'rating',
        'comment',
    ];

    /**
     * Usuario autor de la reseña
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
