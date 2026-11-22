<?php

namespace Database\Seeders;

use App\Domains\Campus\Models\Campus;
use Illuminate\Database\Seeder;

class CampusSeeder extends Seeder
{
    public function run(): void
    {
        $knust = Campus::updateOrCreate(['slug' => 'knust'], [
            'name' => 'Kwame Nkrumah University of Science and Technology',
            'short_name' => 'KNUST',
            'city' => 'Kumasi',
            'is_active' => true,
        ]);

        // Assumed student domain; staff can correct it in the admin panel.
        $knust->emailDomains()->firstOrCreate(['domain' => 'st.knust.edu.gh']);
    }
}
