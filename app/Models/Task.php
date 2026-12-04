<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory, HasApiTokens;

    protected $table = 'tasks';
    protected $fillable = ['title', 'status', 'description','priority','due_date','assigned_to'];


    public function project(): BelongsTo{
        return $this->belongsTo(Project::class);
    }

    public function comments(): HasMany{
        return $this->hasMany(Comment::class);
    }

}
