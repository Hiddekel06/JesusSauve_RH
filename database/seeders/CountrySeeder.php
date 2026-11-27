<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $countries = [
            ['name' => 'Congo', 'code' => 'CG'],
            ['name' => 'France', 'code' => 'FR'],
            ['name' => 'Belgique', 'code' => 'BE'],
            ['name' => 'Suisse', 'code' => 'CH'],
            ['name' => 'Canada', 'code' => 'CA'],
            ['name' => 'Côte d\'Ivoire', 'code' => 'CI'],
            ['name' => 'Sénégal', 'code' => 'SN'],
            ['name' => 'Maroc', 'code' => 'MA'],
            ['name' => 'Algérie', 'code' => 'DZ'],
            ['name' => 'Tunisie', 'code' => 'TN'],
            ['name' => 'Cameroun', 'code' => 'CM'],
            ['name' => 'Gabon', 'code' => 'GA'],
            ['name' => 'Madagascar', 'code' => 'MG'],
            ['name' => 'Nigeria', 'code' => 'NG'],
            ['name' => 'Ghana', 'code' => 'GH'],
            ['name' => 'États-Unis', 'code' => 'US'],
            ['name' => 'Royaume-Uni', 'code' => 'GB'],
            ['name' => 'Allemagne', 'code' => 'DE'],
            ['name' => 'Espagne', 'code' => 'ES'],
            ['name' => 'Italie', 'code' => 'IT'],
            ['name' => 'Portugal', 'code' => 'PT'],
            ['name' => 'Pays-Bas', 'code' => 'NL'],
            ['name' => 'Luxembourg', 'code' => 'LU'],
            ['name' => 'Émirats arabes unis', 'code' => 'AE'],
            ['name' => 'Arabie saoudite', 'code' => 'SA'],
            ['name' => 'Inde', 'code' => 'IN'],
            ['name' => 'Chine', 'code' => 'CN'],
            ['name' => 'Japon', 'code' => 'JP'],
            ['name' => 'Australie', 'code' => 'AU'],
            ['name' => 'Nouvelle-Zélande', 'code' => 'NZ'],
            ['name' => 'Mexique', 'code' => 'MX'],
            ['name' => 'Brésil', 'code' => 'BR'],
            ['name' => 'Argentine', 'code' => 'AR'],
            ['name' => 'Colombie', 'code' => 'CO'],
            ['name' => 'Pérou', 'code' => 'PE'],
            ['name' => 'Chili', 'code' => 'CL'],
            ['name' => 'Russie', 'code' => 'RU'],
        ];

        foreach ($countries as $country) {
            Country::firstOrCreate(['name' => $country['name']], $country);
        }
    }
}
