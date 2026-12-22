<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Site;
use Illuminate\Database\Seeder;

/**
 * Sites d'exemple placés sur la carte (Dakar, Sénégal, Afrique, Europe, Amérique du Nord),
 * pour voir le globe et la carte de Dakar remplis.
 *
 * Non appelé par DatabaseSeeder : à lancer à la main.
 *   php artisan db:seed --class=ExampleSitesSeeder
 * Pour les retirer :
 *   php artisan tinker --execute="App\Models\Site::whereIn('name', Database\Seeders\ExampleSitesSeeder::names())->delete();"
 */
class ExampleSitesSeeder extends Seeder
{
    /** [nom, code pays, nom du pays, adresse, latitude, longitude] */
    public const SITES = [
        // Région de Dakar
        ['Jésus Sauve Yoff', 'SN', 'Sénégal', 'Yoff, Dakar', 14.7586, -17.4706],
        ['Jésus Sauve Parcelles Assainies', 'SN', 'Sénégal', 'Parcelles Assainies, Dakar', 14.7636, -17.4419],
        ['Jésus Sauve Pikine', 'SN', 'Sénégal', 'Pikine, Dakar', 14.7546, -17.3963],
        ['Jésus Sauve Guédiawaye', 'SN', 'Sénégal', 'Guédiawaye, Dakar', 14.7768, -17.3946],
        ['Jésus Sauve Keur Massar', 'SN', 'Sénégal', 'Keur Massar, Dakar', 14.7810, -17.3190],
        ['Jésus Sauve Rufisque', 'SN', 'Sénégal', 'Rufisque, Dakar', 14.7166, -17.2733],
        // Reste du Sénégal
        ['Jésus Sauve Thiès', 'SN', 'Sénégal', 'Thiès', 14.7910, -16.9359],
        ['Jésus Sauve Saint-Louis', 'SN', 'Sénégal', 'Saint-Louis', 16.0179, -16.4896],
        ['Jésus Sauve Ziguinchor', 'SN', 'Sénégal', 'Ziguinchor', 12.5681, -16.2719],
        // Afrique
        ['Jésus Sauve Abidjan', 'CI', "Côte d'Ivoire", 'Cocody, Abidjan', 5.3600, -4.0083],
        ['Jésus Sauve Bamako', 'ML', 'Mali', 'Bamako', 12.6392, -8.0029],
        ['Jésus Sauve Douala', 'CM', 'Cameroun', 'Akwa, Douala', 4.0511, 9.7679],
        ['Jésus Sauve Libreville', 'GA', 'Gabon', 'Libreville', 0.4162, 9.4673],
        // Europe
        ['Jésus Sauve Paris', 'FR', 'France', 'Paris', 48.8566, 2.3522],
        ['Jésus Sauve Bruxelles', 'BE', 'Belgique', 'Bruxelles', 50.8503, 4.3517],
        ['Jésus Sauve Londres', 'GB', 'Royaume-Uni', 'Londres', 51.5074, -0.1278],
        // Amérique du Nord
        ['Jésus Sauve Montréal', 'CA', 'Canada', 'Montréal, Québec', 45.5019, -73.5674],
        ['Jésus Sauve New York', 'US', 'États-Unis', 'New York', 40.7128, -74.0060],
    ];

    public static function names(): array
    {
        return array_column(self::SITES, 0);
    }

    public function run(): void
    {
        foreach (self::SITES as [$name, $code, $countryName, $address, $lat, $lng]) {
            $country = Country::where('code', $code)->first()
                ?? Country::firstOrCreate(['name' => $countryName], ['code' => $code]);

            Site::updateOrCreate(['name' => $name], [
                'country_id' => $country->id,
                'address' => $address,
                'latitude' => $lat,
                'longitude' => $lng,
                'is_headquarters' => false,
            ]);
        }
    }
}
