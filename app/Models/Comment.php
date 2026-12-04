<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class Comment extends Model
{
    /** @use HasFactory<\Database\Factories\CommentFactory> */
    use HasFactory,HasApiTokens,HasFactory;

    protected $table = 'comments';
    protected $fillable = ['task_id','user_id','body'];

    public function task(): BelongsTo{
        return $this->belongsTo(Task::class);
    }
}
