<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AIConversation;
use App\Models\AIMessage;
use App\Models\ExamSession;
use App\Models\PastPaper;
use App\Models\RevisionPlanItem;
use App\Models\StudentTopicMastery;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AnalyticsController extends Controller
{
    /**
     * GET /api/v1/analytics/dashboard
     * Returns live student dashboard + analytics metrics from the database.
     */
    public function studentDashboard(): JsonResponse
    {
        $user = Auth::user();

        $sessions = ExamSession::where('user_id', $user->id)
            ->where('status', 'completed')
            ->with('subject')
            ->orderByDesc('completed_at')
            ->get();

        $masteryRecords = StudentTopicMastery::where('user_id', $user->id)
            ->with('topic.chapter.subject')
            ->get();

        $tasks = RevisionPlanItem::where('user_id', $user->id)->get();
        $aiConversationsCount = AIConversation::where('user_id', $user->id)->count();

        // Overall score: average of completed exams, or average mastery if no exams yet
        $overallScore = $sessions->count() > 0
            ? (int) round($sessions->avg('score_percent'))
            : ($masteryRecords->count() > 0 ? (int) round($masteryRecords->avg('mastery_score')) : 0);

        // Exam readiness: weighted combination of mastery & exam count
        $avgMastery = $masteryRecords->count() > 0 ? $masteryRecords->avg('mastery_score') : 0;
        $examReadiness = $sessions->count() > 0 || $masteryRecords->count() > 0
            ? (int) min(100, round(($overallScore * 0.55) + ($avgMastery * 0.45)))
            : 0;

        // Study streak: distinct active days across exams, mastery updates, completed tasks, AI chats
        $activeDates = collect()
            ->merge($sessions->pluck('completed_at')->filter()->map->toDateString())
            ->merge($masteryRecords->pluck('last_studied_at')->filter()->map->toDateString())
            ->merge($tasks->where('is_completed', true)->pluck('completed_at')->filter()->map->toDateString())
            ->unique();

        $studyStreak = $activeDates->count();
        $completedTasks = $tasks->where('is_completed', true)->count();

        // Learning points: 100 per completed exam + 25 per mastered topic + 15 per task + 10 per AI chat
        $masteredCount = $masteryRecords->where('mastery_level', 'mastered')->count();
        $learningPoints = ($sessions->count() * 100)
            + ($masteredCount * 25)
            + ($completedTasks * 15)
            + ($aiConversationsCount * 10);

        $totalStudySeconds = (int) $sessions->sum('time_taken_seconds');
        $studyHours = round($totalStudySeconds / 3600, 1);

        // Subject progress breakdown from active curriculum subjects
        $subjects = Subject::where('is_active', true)->orderBy('sort_order')->take(6)->get();
        $subjectProgress = $subjects->map(function (Subject $subj) use ($masteryRecords, $sessions) {
            $subjMastery = $masteryRecords->filter(
                fn ($m) => $m->topic?->chapter?->subject_id === $subj->id
            );
            $subjExams = $sessions->where('subject_id', $subj->id);

            $value = $subjMastery->count() > 0
                ? (int) round($subjMastery->avg('mastery_score'))
                : ($subjExams->count() > 0 ? (int) round($subjExams->avg('score_percent')) : 0);

            return [
                'id'      => $subj->id,
                'slug'    => $subj->slug,
                'name_en' => $subj->name_en,
                'name_fr' => $subj->name_fr,
                'color'   => $subj->color,
                'value'   => $value,
            ];
        })->values();

        $weakTopics = $masteryRecords
            ->filter(fn ($m) => $m->mastery_score < 50 && $m->attempts > 0)
            ->sortBy('mastery_score')
            ->take(5)
            ->map(fn ($m) => [
                'topic_id'      => $m->topic_id,
                'name_en'       => $m->topic?->name_en,
                'name_fr'       => $m->topic?->name_fr,
                'subject'       => $m->topic?->chapter?->subject?->name_en,
                'mastery_score' => $m->mastery_score,
            ])
            ->values();

        return response()->json([
            'data' => [
                'overall_score'         => $overallScore,
                'exam_readiness'        => $examReadiness,
                'study_streak'          => $studyStreak,
                'learning_points'       => $learningPoints,
                'completed_exams_count' => $sessions->count(),
                'study_hours'           => $studyHours,
                'ai_conversations_count'=> $aiConversationsCount,
                'subject_progress'      => $subjectProgress,
                'weak_topics'           => $weakTopics,
                'recent_exams'          => $sessions->take(10)->map(fn ($s) => [
                    'id'            => $s->id,
                    'title'         => ($s->subject?->name_en ?? 'Subject') . ' (' . $s->exam_system . ')',
                    'score'         => (float) $s->score_percent,
                    'total'         => 100,
                    'date'          => $s->completed_at?->format('Y-m-d') ?? $s->created_at->format('Y-m-d'),
                    'duration'      => gmdate('H:i:s', (int) ($s->time_taken_seconds ?? 0)),
                    'grade'         => $s->score_percent >= 80 ? 'A (Distinction)' : ($s->score_percent >= 60 ? 'B / Credit' : 'Needs Review'),
                ])->values(),
            ],
        ]);
    }

    /**
     * GET /api/v1/admin/stats — Super Admin live KPIs
     */
    public function adminStats(): JsonResponse
    {
        $totalUsers = User::count();
        $activeStudents = User::role('student')->where('is_suspended', false)->count();
        $verifiedUsers = User::whereNotNull('email_verified_at')->count();
        $aiMessages = AIMessage::where('role', 'user')->count();
        $totalTokens = (int) AIConversation::sum('total_tokens');
        $examsCompleted = ExamSession::where('status', 'completed')->count();
        $pastPapers = PastPaper::count();

        $recentUsers = User::with('roles')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn (User $u) => [
                'id'         => $u->id,
                'name'       => $u->name,
                'email'      => $u->email,
                'role'       => $u->roles->first()?->name ?? 'student',
                'verified'   => (bool) $u->email_verified_at,
                'created_at' => $u->created_at?->diffForHumans(),
            ]);

        return response()->json([
            'data' => [
                'total_users'     => $totalUsers,
                'active_students' => $activeStudents,
                'verified_users'  => $verifiedUsers,
                'ai_requests'     => $aiMessages,
                'total_tokens'    => $totalTokens,
                'exams_completed' => $examsCompleted,
                'past_papers'     => $pastPapers,
                'recent_users'    => $recentUsers,
            ],
        ]);
    }
}
