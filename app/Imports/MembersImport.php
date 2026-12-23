<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Illuminate\Support\Str;
use App\Models\Site;
use App\Models\User;

class MembersImport implements ToArray, WithHeadingRow, WithMultipleSheets
{
    /** Lignes normalisées, disponibles après Excel::import(). */
    public array $rows = [];

    /** Seul le premier onglet est lu (le modèle contient aussi un mode d'emploi). */
    public function sheets(): array
    {
        return [0 => $this];
    }

    public function array(array $rows): void
    {
        $data = [];
        $seen = [];
        $sites = Site::all();

        foreach ($rows as $row) {
            // Lignes vides (ex. lignes mises en forme du modèle) : ignorées.
            if (collect($row)->filter(fn ($value) => trim((string) $value) !== '')->isEmpty()) {
                continue;
            }

            // Normalisation du site
            $siteName = $row['site'] ?? $row['eglise'] ?? null;
            $matchedSite = null;
            
            if ($siteName) {
                $siteNameNormalized = $this->normalizeString($siteName);
                $matchedSite = $sites->first(function($site) use ($siteNameNormalized) {
                    return $this->normalizeString($site->name) === $siteNameNormalized;
                });
            }

            // Normalisation de l'email
            $email = $row['email'] ?? null;
            if (strtolower(trim($email)) === 'null' || empty(trim($email))) {
                $email = null;
            }

            // Normalisation du téléphone
            $phone = $row['phone'] ?? $row['telephone'] ?? null;
            if ($phone) {
                $phone = preg_replace('/[^0-9+]/', '', $phone);
            }

            $email = $email !== null ? mb_strtolower(trim($email)) : null;
            $status = match (true) {
                ! $matchedSite => 'missing_site',
                $email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL) => 'invalid_email',
                $email !== null && (isset($seen[$email]) || User::where('email', $email)->exists()) => 'duplicate',
                default => 'ready',
            };
            if ($email !== null) {
                $seen[$email] = true;
            }

            $data[] = [
                'first_name' => $row['prenom'] ?? $row['first_name'] ?? 'Inconnu',
                'last_name' => $row['nom'] ?? $row['last_name'] ?? 'Inconnu',
                'email' => $email,
                'phone' => $phone,
                'site_name' => $siteName,
                'site_id' => $matchedSite ? $matchedSite->id : null,
                'site_found' => !is_null($matchedSite),
                'status' => $status,
                'gender' => (isset($row['genre']) && strtoupper($row['genre'][0]) === 'F') ? 'F' : 'M',
            ];
        }

        $this->rows = $data;
    }

    private function normalizeString($string)
    {
        return Str::slug($string); // Utilise slug pour ignorer accents, majuscules et espaces
    }
}
