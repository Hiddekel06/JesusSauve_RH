<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DepartmentType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'features',
    ];

    protected $casts = [
        'features' => 'array',
    ];

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }
}
