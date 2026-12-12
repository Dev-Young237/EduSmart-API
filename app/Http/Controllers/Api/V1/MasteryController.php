<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\StudentTopicMastery;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MasteryController extends Controller
{
    /**
     * Map DB mastery_level enum to UI state ('mastered' | 'learning' | 'needs_work' | 'not_started').
     */
    private function toUiState(string $level, int $score, int $attempts): string
    {
        if ($attempts === 0 && $level === 'not_started') {
            return 'not_started';
        }
        if ($score >= 80 || $level === 'mastered') {
            return 'mastered';
        }
        if ($score >= 50 || in_array($level, ['proficient', 'developing'], true)) {
            return 'learning';
        }
        return 'needs_work';
    }

    /**
     * GET /api/v1/mastery
     * Returns curriculum subjects -> chapters -> topics merged with the student's mastery records.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();

        $masteryByTopic = StudentTopicMastery::where('user_id', $user->id)
            ->get()
            ->keyBy('topic_id');

        $subjects = Subject::where('is_active', true)
            ->whereHas('chapters.topics')
            ->with(['chapters' => function ($q) {
                $q->where('is_active', true)->orderBy('sort_order')
                  ->with(['topics' => function ($tq) {
                      $tq->where('is_active', true)->orderBy('sort_order');
                  }]);
            }])
            ->orderBy('sort_order')
            ->get();

        $payload = $subjects->map(function (Subject $subject) use ($masteryByTopic) {
            $topicScores = [];

            $chapters = $subject->chapters->map(function ($chapter) use ($masteryByTopic, &$topicScores) {
                $topics = $chapter->topics->map(function ($topic) use ($masteryByTopic, &$topicScores) {
                    $record   = $masteryByTopic->get($topic->id);
                    $score    = $record ? (int) $record->mastery_score : 0;
                    $attempts = $record ? (int) $record->attempts : 0;
                    $level    = $record ? $record->mastery_level : 'not_started';

                    if ($attempts > 0 || $score > 0) {
                        $topicScores[] = $score;
                    }

                    return [
                        'id'             => $topic->id,
                        'slug'           => $topic->slug,
                        'name_en'        => $topic->name_en,
                        'name_fr'        => $topic->name_fr,
                        'description_en' => $topic->description_en,
                        'description_fr' => $topic->description_fr,
                        'mastery_score'  => $score,
                        'mastery_level'  => $level,
                        'ui_state'       => $this->toUiState($level, $score, $attempts),
                        'attempts'       => $attempts,
                        'correct_answers'=> $record ? (int) $record->correct_answers : 0,
                        'last_studied_at'=> $record?->last_studied_at?->toIso8601String(),
                    ];
                })->values();

                return [
                    'id'      => $chapter->id,
                    'slug'    => $chapter->slug,
                    'name_en' => $chapter->name_en,
                    'name_fr' => $chapter->name_fr,
                    'topics'  => $topics,
                ];
            })->values();

            $overall = count($topicScores) > 0
                ? (int) round(array_sum($topicScores) / count($topicScores))
                : 0;

            return [
                'id'              => $subject->id,
                'slug'            => $subject->slug,
                'name_en'         => $subject->name_en,
                'name_fr'         => $subject->name_fr,
                'color'           => $subject->color,
                'overall_mastery' => $overall,
                'chapters'        => $chapters,
            ];
        })->values();

        $weakTopics = StudentTopicMastery::where('user_id', $user->id)
            ->where('mastery_score', '<', 50)
            ->where('attempts', '>', 0)
            ->with('topic')
            ->orderBy('mastery_score')
            ->limit(10)
            ->get()
            ->map(fn ($m) => [
                'topic_id'      => $m->topic_id,
                'name_en'       => $m->topic?->name_en,
                'name_fr'       => $m->topic?->name_fr,
                'mastery_score' => $m->mastery_score,
            ])
            ->values();

        return response()->json([
            'data' => [
                'subjects'    => $payload,
                'weak_topics' => $weakTopics,
            ],
        ]);
    }

    /**
     * GET /api/v1/mastery/weak-topics
     */
    public function weakTopics(): JsonResponse
    {
        $user = Auth::user();

        $weak = StudentTopicMastery::where('user_id', $user->id)
            ->where('mastery_score', '<', 50)
            ->where('attempts', '>', 0)
            ->with('topic.chapter.subject')
            ->orderBy('mastery_score')
            ->limit(10)
            ->get()
            ->map(fn ($m) => [
                'topic_id'      => $m->topic_id,
                'name_en'       => $m->topic?->name_en,
                'name_fr'       => $m->topic?->name_fr,
                'subject'       => $m->topic?->chapter?->subject?->name_en,
                'mastery_score' => $m->mastery_score,
                'mastery_level' => $m->mastery_level,
            ]);

        return response()->json(['data' => $weak]);
    }

    /**
     * POST /api/v1/mastery/{topicId}
     * Record a practice attempt or explicit score update on a topic.
     */
    public function updateTopic(Request $request, int $topicId): JsonResponse
    {
        $data = $request->validate([
            'score'      => 'nullable|integer|min:0|max:100',
            'is_correct' => 'nullable|boolean',
        ]);

        $topic = Topic::findOrFail($topicId);
        $user  = Auth::user();

        $record = StudentTopicMastery::firstOrNew([
            'user_id'  => $user->id,
            'topic_id' => $topic->id,
        ]);

        $attempts = (int) ($record->attempts ?? 0) + 1;
        $correct  = (int) ($record->correct_answers ?? 0);

        if (array_key_exists('score', $data) && $data['score'] !== null) {
            $newScore = (int) $data['score'];
            if ($newScore >= 50) {
                $correct += 1;
            }
        } elseif (array_key_exists('is_correct', $data) && $data['is_correct'] !== null) {
            if ($data['is_correct']) {
                $correct += 1;
            }
            $newScore = (int) round(($correct / $attempts) * 100);
        } else {
            return response()->json(['message' => 'Provide either score or is_correct.'], 422);
        }

        $level = StudentTopicMastery::levelFromScore($newScore, $attempts);

        $record->fill([
            'mastery_score'   => $newScore,
            'mastery_level'   => $level,
            'attempts'        => $attempts,
            'correct_answers' => $correct,
            'last_studied_at' => now(),
            'mastered_at'     => $level === 'mastered' ? ($record->mastered_at ?? now()) : null,
        ]);
        $record->save();

        return response()->json([
            'message' => 'Topic mastery updated.',
            'data'    => [
                'topic_id'       => $record->topic_id,
                'mastery_score'  => $record->mastery_score,
                'mastery_level'  => $record->mastery_level,
                'ui_state'       => $this->toUiState($record->mastery_level, $record->mastery_score, $record->attempts),
                'attempts'       => $record->attempts,
                'correct_answers'=> $record->correct_answers,
            ],
        ]);
    }
}
