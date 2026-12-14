<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'site_id',
        'department_type_id',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(DepartmentType::class, 'department_type_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withTimestamps();
    }

    /** Le type du département active-t-il cette fonctionnalité (ex. "testimonies") ? */
    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->type?->features ?? [], true);
    }

    public function testimonies(): HasMany
    {
        return $this->hasMany(Testimony::class);
    }

    public function testimonyCategories(): HasMany
    {
        return $this->hasMany(TestimonyCategory::class)->orderBy('position')->orderBy('name');
    }

    public function whatsappImports(): HasMany
    {
        return $this->hasMany(WhatsappImport::class);
    }
}
