<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class Team extends Model
{
    /** @use HasFactory<\Database\Factories\TeamFactory> */
    use HasFactory,HasApiTokens;
    protected $table = 'teams';
    protected $fillable = ['owner', 'name'];


    public function user() : BelongsTo{
        return $this->belongsTo(User::class);
    }

}


