<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Subject;
use App\Models\Topic;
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
                'applicable_levels' => ['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'],
                'color' => '#3478f6',
                'sort_order' => 1,
            ],
            [
                'name_en' => 'Physics',
                'name_fr' => 'Physique',
                'slug' => 'physics',
                'education_system' => 'Both',
                'applicable_levels' => ['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'],
                'color' => '#8b5cf6',
                'sort_order' => 2,
            ],
            [
                'name_en' => 'Chemistry',
                'name_fr' => 'Chimie',
                'slug' => 'chemistry',
                'education_system' => 'Both',
                'applicable_levels' => ['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'],
                'color' => '#10b981',
                'sort_order' => 3,
            ],
            [
                'name_en' => 'Biology',
                'name_fr' => 'Biologie',
                'slug' => 'biology',
                'education_system' => 'Both',
                'applicable_levels' => ['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'],
                'color' => '#f59e0b',
                'sort_order' => 4,
            ],
            [
                'name_en' => 'Geography',
                'name_fr' => 'Géographie',
                'slug' => 'geography',
                'education_system' => 'Both',
                'applicable_levels' => ['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'],
                'color' => '#06b6d4',
                'sort_order' => 5,
            ],
            [
                'name_en' => 'History',
                'name_fr' => 'Histoire',
                'slug' => 'history',
                'education_system' => 'Both',
                'applicable_levels' => ['GCE O Level', 'GCE A Level', 'BEPC', 'Probatoire', 'Baccalauréat'],
                'color' => '#ef4444',
                'sort_order' => 6,
            ],

            // ── Anglophone only ────────────────────────────────────────────────
            [
                'name_en' => 'English Language',
                'name_fr' => 'Langue Anglaise',
                'slug' => 'english-language',
                'education_system' => 'Anglophone',
                'applicable_levels' => ['GCE O Level', 'GCE A Level'],
                'color' => '#6366f1',
                'sort_order' => 7,
            ],
            [
                'name_en' => 'Literature in English',
                'name_fr' => 'Littérature Anglaise',
                'slug' => 'literature-english',
                'education_system' => 'Anglophone',
                'applicable_levels' => ['GCE O Level', 'GCE A Level'],
                'color' => '#ec4899',
                'sort_order' => 8,
            ],
            [
                'name_en' => 'Computer Science',
                'name_fr' => 'Informatique',
                'slug' => 'computer-science',
                'education_system' => 'Anglophone',
                'applicable_levels' => ['GCE O Level', 'GCE A Level'],
                'color' => '#0ea5e9',
                'sort_order' => 9,
            ],

            // ── Francophone only ───────────────────────────────────────────────
            [
                'name_en' => 'French Language',
                'name_fr' => 'Langue Française',
                'slug' => 'french-language',
                'education_system' => 'Francophone',
                'applicable_levels' => ['BEPC', 'Probatoire', 'Baccalauréat'],
                'color' => '#2563eb',
                'sort_order' => 10,
            ],
            [
                'name_en' => 'Philosophy',
                'name_fr' => 'Philosophie',
                'slug' => 'philosophy',
                'education_system' => 'Francophone',
                'applicable_levels' => ['Baccalauréat'],
                'color' => '#7c3aed',
                'sort_order' => 11,
            ],
            [
                'name_en' => 'Economics',
                'name_fr' => 'Économie',
                'slug' => 'economics',
                'education_system' => 'Francophone',
                'applicable_levels' => ['BEPC', 'Probatoire', 'Baccalauréat'],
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

        // ── Seed core chapters & topics for Mastery Map ───────────────────────
        $curriculum = [
            'mathematics' => [
                [
                    'name_en' => 'Algebra & Polynomials',
                    'name_fr' => 'Algèbre & Polynômes',
                    'slug'    => 'algebra-polynomials',
                    'topics'  => [
                        ['name_en' => 'Factorization of Quadratic Trinomials', 'name_fr' => 'Factorisation des Trinômes du Second Degré', 'slug' => 'factorization-quadratic'],
                        ['name_en' => 'Quadratic Formula & Discriminant Analysis', 'name_fr' => 'Formule Quadratique & Discriminant', 'slug' => 'quadratic-formula-discriminant'],
                        ['name_en' => 'Quadratic Word Problems & Optimization', 'name_fr' => 'Problèmes du Second Degré & Optimisation', 'slug' => 'quadratic-word-problems'],
                        ['name_en' => 'Linear Elimination & Substitution', 'name_fr' => 'Systèmes Linéaires (Élimination & Substitution)', 'slug' => 'linear-simultaneous'],
                    ],
                ],
                [
                    'name_en' => 'Trigonometry & Geometry',
                    'name_fr' => 'Trigonométrie & Géométrie',
                    'slug'    => 'trigonometry-geometry',
                    'topics'  => [
                        ['name_en' => "Pythagoras' Theorem in Plane Figures", 'name_fr' => 'Théorème de Pythagore', 'slug' => 'pythagoras-theorem'],
                        ['name_en' => 'SOH CAH TOA & Angles of Elevation', 'name_fr' => 'Rapports Trigonométriques dans le Triangle Rectangle', 'slug' => 'soh-cah-toa'],
                        ['name_en' => 'Sine and Cosine Rules', 'name_fr' => 'Lois des Sinus et des Cosinus', 'slug' => 'sine-cosine-rules'],
                    ],
                ],
            ],
            'physics' => [
                [
                    'name_en' => 'Mechanics & Kinematics',
                    'name_fr' => 'Mécanique & Cinématique',
                    'slug'    => 'mechanics-kinematics',
                    'topics'  => [
                        ['name_en' => 'Linear Kinematic Equations (SUVAT)', 'name_fr' => 'Équations Horaires du Mouvement Rectiligne', 'slug' => 'linear-kinematics'],
                        ['name_en' => 'Free Fall & Gravity Acceleration', 'name_fr' => 'Chute Libre & Accélération de la Pesanteur', 'slug' => 'free-fall-gravity'],
                        ['name_en' => 'Projectile Motion in 2D', 'name_fr' => 'Mouvement des Projectiles dans le Plan', 'slug' => 'projectile-motion'],
                    ],
                ],
            ],
            'biology' => [
                [
                    'name_en' => 'Cell Biology & Physiology',
                    'name_fr' => 'Biologie Cellulaire & Physiologie',
                    'slug'    => 'cell-biology-physiology',
                    'topics'  => [
                        ['name_en' => 'Plant vs Animal Organelles', 'name_fr' => 'Cellule Végétale vs Cellule Animale', 'slug' => 'plant-animal-organelles'],
                        ['name_en' => 'Photosynthesis Biochemistry', 'name_fr' => 'Biochimie de la Photosynthèse', 'slug' => 'photosynthesis-biochemistry'],
                        ['name_en' => 'Cellular Respiration & ATP Yield', 'name_fr' => 'Respiration Cellulaire & Bilan en ATP', 'slug' => 'cellular-respiration'],
                    ],
                ],
            ],
            'chemistry' => [
                [
                    'name_en' => 'Stoichiometry & Chemical Reactions',
                    'name_fr' => 'Stœchiométrie & Réactions Chimiques',
                    'slug'    => 'stoichiometry-reactions',
                    'topics'  => [
                        ['name_en' => 'Mole Concept & Molar Mass', 'name_fr' => 'Notion de Mole & Masse Molaire', 'slug' => 'mole-concept'],
                        ['name_en' => 'Balancing Redox & Acid-Base Equations', 'name_fr' => 'Équilibrage des Équations Acide-Base & Redox', 'slug' => 'balancing-equations'],
                    ],
                ],
            ],
        ];

        foreach ($curriculum as $subjectSlug => $chapters) {
            $subjectModel = Subject::where('slug', $subjectSlug)->first();
            if (!$subjectModel) continue;

            foreach ($chapters as $chapIdx => $chapData) {
                $chapterModel = Chapter::updateOrCreate(
                    ['subject_id' => $subjectModel->id, 'slug' => $chapData['slug']],
                    [
                        'name_en'           => $chapData['name_en'],
                        'name_fr'           => $chapData['name_fr'],
                        'applicable_levels' => $subjectModel->applicable_levels,
                        'sort_order'        => $chapIdx + 1,
                        'is_active'         => true,
                    ]
                );

                foreach ($chapData['topics'] as $topIdx => $topData) {
                    Topic::updateOrCreate(
                        ['chapter_id' => $chapterModel->id, 'slug' => $topData['slug']],
                        [
                            'name_en'    => $topData['name_en'],
                            'name_fr'    => $topData['name_fr'],
                            'sort_order' => $topIdx + 1,
                            'is_active'  => true,
                        ]
                    );
                }
            }
        }

        $this->command->info('✅ ' . count($subjects) . ' subjects and curriculum topics seeded.');
    }
}
