<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;

class SubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            // ── Shared (both systems) ────────────────────────────────────────
            [
                'name_en' => 'Mathematics',
                'name_fr' => 'Mathématiques',
                'slug' => 'mathematics',
                'education_system' => 'Both',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#3478f6',
                'sort_order' => 1,
            ],
            [
                'name_en' => 'Physics',
                'name_fr' => 'Physique',
                'slug' => 'physics',
                'education_system' => 'Both',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#8b5cf6',
                'sort_order' => 2,
            ],
            [
                'name_en' => 'Chemistry',
                'name_fr' => 'Chimie',
                'slug' => 'chemistry',
                'education_system' => 'Both',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#10b981',
                'sort_order' => 3,
            ],
            [
                'name_en' => 'Biology',
                'name_fr' => 'Biologie',
                'slug' => 'biology',
                'education_system' => 'Both',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#f59e0b',
                'sort_order' => 4,
            ],
            [
                'name_en' => 'Geography',
                'name_fr' => 'Géographie',
                'slug' => 'geography',
                'education_system' => 'Both',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#06b6d4',
                'sort_order' => 5,
            ],
            [
                'name_en' => 'History',
                'name_fr' => 'Histoire',
                'slug' => 'history',
                'education_system' => 'Both',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#ef4444',
                'sort_order' => 6,
            ],

            // ── Anglophone only ────────────────────────────────────────────────
            [
                'name_en' => 'English Language',
                'name_fr' => 'Langue Anglaise',
                'slug' => 'english-language',
                'education_system' => 'Anglophone',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level']),
                'color' => '#6366f1',
                'sort_order' => 7,
            ],
            [
                'name_en' => 'Literature in English',
                'name_fr' => 'Littérature Anglaise',
                'slug' => 'literature-english',
                'education_system' => 'Anglophone',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level']),
                'color' => '#ec4899',
                'sort_order' => 8,
            ],
            [
                'name_en' => 'Computer Science',
                'name_fr' => 'Informatique',
                'slug' => 'computer-science',
                'education_system' => 'Anglophone',
                'applicable_levels' => json_encode(['GCE O Level', 'GCE A Level']),
                'color' => '#0ea5e9',
                'sort_order' => 9,
            ],

            // ── Francophone only ───────────────────────────────────────────────
            [
                'name_en' => 'French Language',
                'name_fr' => 'Langue Française',
                'slug' => 'french-language',
                'education_system' => 'Francophone',
                'applicable_levels' => json_encode(['BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#2563eb',
                'sort_order' => 10,
            ],
            [
                'name_en' => 'Philosophy',
                'name_fr' => 'Philosophie',
                'slug' => 'philosophy',
                'education_system' => 'Francophone',
                'applicable_levels' => json_encode(['Baccalauréat']),
                'color' => '#7c3aed',
                'sort_order' => 11,
            ],
            [
                'name_en' => 'Economics',
                'name_fr' => 'Économie',
                'slug' => 'economics',
                'education_system' => 'Francophone',
                'applicable_levels' => json_encode(['BEPC', 'Probatoire', 'Baccalauréat']),
                'color' => '#d97706',
                'sort_order' => 12,
            ],
        ];

        foreach ($subjects as $subject) {
            Subject::updateOrCreate(
                ['slug' => $subject['slug']],
                $subject
            );
        }

        $this->command->info('✅ ' . count($subjects) . ' subjects seeded.');
    }
}
