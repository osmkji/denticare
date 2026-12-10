<?php

namespace Database\Seeders;

use App\Models\Medication;
use Illuminate\Database\Seeder;

class MoroccanMedicationSeeder extends Seeder
{
    /**
     * Seed le répertoire standard des médicaments dentaires au Maroc dans la base du tenant actif.
     */
    public function run(): void
    {
        $medications = [
            [
                'name' => 'Amoxicilline 1g',
                'dosage' => '1g',
                'form' => 'Comprimé dispersible',
                'default_posology' => '1 comprimé matin et soir pendant 6 jours au cours des repas',
                'duration' => '6 jours',
                'instructions' => 'Prendre de préférence au milieu du repas.',
                'category' => 'Antibiotique',
            ],
            [
                'name' => 'Augmentin (Amoxicilline / Acide Clavulanique) 1g',
                'dosage' => '1g / 125mg',
                'form' => 'Sachet / Comprimé',
                'default_posology' => '1 sachet matin et soir pendant 7 jours',
                'duration' => '7 jours',
                'instructions' => 'En cas d infection aiguë ou abcès.',
                'category' => 'Antibiotique',
            ],
            [
                'name' => 'Birodogyl (Spiramycine / Métronidazole)',
                'dosage' => '1,5 MUI / 250mg',
                'form' => 'Comprimé pelliculé',
                'default_posology' => '1 comprimé 2 à 3 fois par jour pendant 6 jours',
                'duration' => '6 jours',
                'instructions' => 'Antibiotique bucco-dentaire de référence.',
                'category' => 'Antibiotique',
            ],
            [
                'name' => 'Clamoxyl 500mg',
                'dosage' => '500mg',
                'form' => 'Gélule',
                'default_posology' => '1 gélule 3 fois par jour pendant 6 jours',
                'duration' => '6 jours',
                'instructions' => null,
                'category' => 'Antibiotique',
            ],
            [
                'name' => 'Doliprane 1000mg',
                'dosage' => '1000mg',
                'form' => 'Comprimé',
                'default_posology' => '1 comprimé toutes les 6 heures en cas de douleur (max 3/jour)',
                'duration' => '4 jours',
                'instructions' => 'Ne pas dépasser 3g par jour.',
                'category' => 'Antalgique',
            ],
            [
                'name' => 'Codoliprane (Paracétamol / Codéine)',
                'dosage' => '500mg / 30mg',
                'form' => 'Comprimé',
                'default_posology' => '1 comprimé toutes les 6 heures si douleurs intenses',
                'duration' => '3 jours',
                'instructions' => 'Prudence lors de la conduite automobile.',
                'category' => 'Antalgique',
            ],
            [
                'name' => 'Brufen (Ibuprofène) 400mg',
                'dosage' => '400mg',
                'form' => 'Comprimé',
                'default_posology' => '1 comprimé 3 fois par jour au milieu des repas',
                'duration' => '4 jours',
                'instructions' => 'Éviter en cas d ulcère gastrique ou grossesse.',
                'category' => 'Anti-inflammatoire',
            ],
            [
                'name' => 'Solupred (Prednisolone) 20mg',
                'dosage' => '20mg',
                'form' => 'Comprimé orodispersible',
                'default_posology' => '2 comprimés le matin au petit-déjeuner pendant 3 jours',
                'duration' => '3 jours',
                'instructions' => 'Anti-inflammatoire post-extraction chirurgicale.',
                'category' => 'Corticoïde',
            ],
            [
                'name' => 'Eludril Classic Bain de Bouche',
                'dosage' => '0,10% Chlorhexidine',
                'form' => 'Solution buccale',
                'default_posology' => '1 bain de bouche dilué matin et soir après le brossage',
                'duration' => '7 jours',
                'instructions' => 'Ne pas rincer à l eau après utilisation.',
                'category' => 'Bain de bouche',
            ],
            [
                'name' => 'Paroex 0,12% Bain de Bouche',
                'dosage' => '0,12% Chlorhexidine',
                'form' => 'Solution prête à l emploi',
                'default_posology' => '10 ml pur 2 fois par jour pendant 30 secondes',
                'duration' => '10 jours',
                'instructions' => 'Soins parodontaux et post-chirurgie.',
                'category' => 'Bain de bouche',
            ],
            [
                'name' => 'Givalex Solution Buccale',
                'dosage' => 'Flacon 125ml',
                'form' => 'Bain de bouche',
                'default_posology' => '1 bain de bouche 3 fois par jour',
                'duration' => '5 jours',
                'instructions' => 'Antiseptique et apaisant des muqueuses.',
                'category' => 'Bain de bouche',
            ],
            [
                'name' => 'Sensodyne Répare & Protège',
                'dosage' => 'Tube 75ml',
                'form' => 'Dentifrice',
                'default_posology' => 'Brossage 3 fois par jour pendant 2 minutes',
                'duration' => '30 jours',
                'instructions' => 'Pour hypersensibilité dentinaire.',
                'category' => 'Hygiène',
            ],
        ];

        foreach ($medications as $med) {
            Medication::withoutGlobalScopes()->firstOrCreate(
                ['name' => $med['name']],
                array_merge($med, ['cabinet_id' => null])
            );
        }
    }
}
