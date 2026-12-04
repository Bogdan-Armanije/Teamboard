<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class Project extends Model
{
    /** @use HasFactory<\Database\Factories\ProjectFactory> */
    use HasFactory;

    protected $table = 'projects';
    protected $fillable = ['description', 'name'];

    public function creator() : BelongsTo{
        return $this->belongsTo(User::class, 'created_by');
    }

    public function team() : BelongsTo {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function tasks(): HasMany{
        return $this->hasMany(Task::class);
    }

}
