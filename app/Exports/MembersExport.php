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
        $query = User::query()->with('site', 'departments');

        // Isolation par site si pas super_admin
        if ($this->user && $this->user->role !== 'super_admin') {
            $query->where('site_id', $this->user->site_id);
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
        if ($this->user && $this->user->role === 'super_admin' && !empty($this->filters['site_id'])) {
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
            $member->role,
            $member->departments->pluck('name')->implode(', '),
            $member->created_at->format('d/m/Y'),
        ];
    }
}
