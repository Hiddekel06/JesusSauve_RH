<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PtaCategory extends Model
{
    protected $fillable = ['name', 'color', 'position'];

    public function activities(): HasMany
    {
        return $this->hasMany(PtaActivity::class);
    }

    public function hex(): string
    {
        return config("pta.colors.{$this->color}.hex") ?? config('pta.colors.slate.hex');
    }
}
