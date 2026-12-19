<?php

namespace App\Models;

use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory;

    protected $table = 'tasks';
    protected $fillable = ['title', 'status', 'description','priority','due_date','assigned_to','created_by'];

    protected $attributes = [
        'status' => 'todo',
        'priority' => 'low',
    ];

    public function project(): BelongsTo{
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo{
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo{
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function comments(): HasMany{
        return $this->hasMany(Comment::class);
    }

    protected function casts(): array{
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'due_date' => 'date',
            ];
    }

}
