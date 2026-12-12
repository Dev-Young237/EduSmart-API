<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\StudentTopicMastery;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExamSessionController extends Controller
{
    /**
     * GET /api/v1/exams/history
     */
    public function history(): JsonResponse
    {
        $sessions = Auth::user()->examSessions()
            ->with('subject')
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (ExamSession $s) => [
                'id'                 => $s->id,
                'subject'            => $s->subject?->name_en ?? 'General',
                'subject_fr'         => $s->subject?->name_fr ?? 'Général',
                'exam_system'        => $s->exam_system,
                'status'             => $s->status,
                'total_questions'    => $s->total_questions,
                'answered'           => $s->answered,
                'correct'            => $s->correct,
                'score_percent'      => $s->score_percent,
                'time_taken_seconds' => $s->time_taken_seconds,
                'completed_at'       => $s->completed_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $sessions]);
    }

    /**
     * POST /api/v1/exams/submit
     * Saves a completed exam session and updates topic mastery for that subject.
     */
    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_slug'       => 'nullable|string|max:100',
            'subject_name'       => 'nullable|string|max:120',
            'exam_system'        => 'required|in:GCE O Level,GCE A Level,BEPC,Probatoire,Baccalauréat',
            'total_questions'    => 'required|integer|min:1|max:200',
            'answered'           => 'required|integer|min:0|max:200',
            'correct'            => 'required|integer|min:0|max:200',
            'score_percent'      => 'required|numeric|min:0|max:100',
            'time_taken_seconds' => 'nullable|integer|min:0',
            'time_limit_seconds' => 'nullable|integer|min:0',
        ]);

        $user = Auth::user();

        $subject = null;
        if (!empty($data['subject_slug'])) {
            $subject = Subject::where('slug', $data['subject_slug'])->first();
        }
        if (!$subject && !empty($data['subject_name'])) {
            $subject = Subject::where('name_en', 'like', '%' . $data['subject_name'] . '%')
                ->orWhere('name_fr', 'like', '%' . $data['subject_name'] . '%')
                ->first();
        }
        if (!$subject) {
            $subject = Subject::orderBy('sort_order')->firstOrFail();
        }

        $timeTaken = (int) ($data['time_taken_seconds'] ?? 0);
        $session = ExamSession::create([
            'user_id'            => $user->id,
            'subject_id'         => $subject->id,
            'exam_system'        => $data['exam_system'],
            'status'             => 'completed',
            'total_questions'    => $data['total_questions'],
            'answered'           => $data['answered'],
            'correct'            => $data['correct'],
            'score_percent'      => round((float) $data['score_percent'], 2),
            'time_taken_seconds' => $timeTaken,
            'time_limit_seconds' => $data['time_limit_seconds'] ?? null,
            'started_at'         => now()->subSeconds($timeTaken),
            'completed_at'       => now(),
        ]);

        // Update mastery for topics in this subject (weighted blend with latest exam score)
        $scoreInt = (int) round((float) $data['score_percent']);
        $subject->load('chapters.topics');
        $updatedTopics = 0;

        foreach ($subject->chapters as $chapter) {
            foreach ($chapter->topics as $topic) {
                $record = StudentTopicMastery::firstOrNew([
                    'user_id'  => $user->id,
                    'topic_id' => $topic->id,
                ]);
                $prevAttempts = (int) ($record->attempts ?? 0);
                $prevScore    = (int) ($record->mastery_score ?? 0);
                $blendedScore = $prevAttempts > 0
                    ? (int) round(($prevScore * 0.6) + ($scoreInt * 0.4))
                    : $scoreInt;

                $attempts = $prevAttempts + 1;
                $level    = StudentTopicMastery::levelFromScore($blendedScore, $attempts);

                $record->fill([
                    'mastery_score'   => $blendedScore,
                    'mastery_level'   => $level,
                    'attempts'        => $attempts,
                    'correct_answers' => (int) ($record->correct_answers ?? 0) + ($scoreInt >= 50 ? 1 : 0),
                    'last_studied_at' => now(),
                    'mastered_at'     => $level === 'mastered' ? ($record->mastered_at ?? now()) : null,
                ]);
                $record->save();
                $updatedTopics++;
            }
        }

        return response()->json([
            'message' => 'Exam session saved and mastery updated.',
            'data'    => [
                'session_id'     => $session->id,
                'score_percent'  => $session->score_percent,
                'topics_updated' => $updatedTopics,
            ],
        ], 201);
    }
}
