<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class MembersExport implements FromQuery, WithHeadings, WithMapping
{
    use Exportable;

    protected $filters;
    protected $user;

    public function __construct($filters = [], $user = null)
    {
        $this->filters = $filters;
        $this->user = $user;
    }

    public function query(): Builder
    {
        $query = User::query()->with('site', 'departments', 'roleModel');

        // Limité au périmètre du rôle de la personne qui exporte.
        if ($this->user) {
            $query = $this->user->limitUsers($query);
        }

        // Filtre de recherche
        if (!empty($this->filters['search'])) {
            $search = $this->filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filtre par site (uniquement pour super_admin)
        if ($this->user && $this->user->hasChurchScope() && !empty($this->filters['site_id'])) {
            $query->where('site_id', $this->filters['site_id']);
        }

        // Filtre par rôle
        if (!empty($this->filters['role'])) {
            $query->where('role', $this->filters['role']);
        }

        return $query->latest();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Prénom',
            'Nom',
            'Email',
            'Téléphone',
            'Genre',
            'Site',
            'Rôle',
            'Départements',
            'Date d\'inscription',
        ];
    }

    public function map(mixed $member): array
    {
        return [
            $member->id,
            $member->first_name,
            $member->last_name,
            $member->email,
            $member->phone,
            $member->gender === 'M' ? 'Homme' : 'Femme',
            $member->site->name ?? 'N/A',
            $member->roleLabel(),
            $member->departments->pluck('name')->implode(', '),
            $member->created_at->format('d/m/Y'),
        ];
    }
}
