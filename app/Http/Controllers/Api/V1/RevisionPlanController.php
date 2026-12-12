<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\RevisionPlanItem;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RevisionPlanController extends Controller
{
    /**
     * GET /api/v1/revision-plan
     */
    public function index(): JsonResponse
    {
        $items = Auth::user()->revisionPlan()
            ->with('subject')
            ->orderBy('is_completed')
            ->orderBy('scheduled_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (RevisionPlanItem $item) => [
                'id'               => $item->id,
                'title'            => $item->title,
                'notes'            => $item->notes,
                'subject'          => $item->subject?->name_en ?? 'General',
                'scheduled_date'   => $item->scheduled_date?->format('Y-m-d'),
                'duration_minutes' => $item->duration_minutes,
                'done'             => (bool) $item->is_completed,
                'completed_at'     => $item->completed_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $items]);
    }

    /**
     * POST /api/v1/revision-plan
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'            => 'required|string|min:2|max:255',
            'subject'          => 'nullable|string|max:120',
            'notes'            => 'nullable|string|max:1000',
            'scheduled_date'   => 'nullable|date',
            'duration_minutes' => 'nullable|integer|min:10|max:480',
        ]);

        $subjectId = null;
        if (!empty($data['subject'])) {
            $subject = Subject::where('name_en', $data['subject'])
                ->orWhere('name_fr', $data['subject'])
                ->first();
            $subjectId = $subject?->id;
        }

        $item = RevisionPlanItem::create([
            'user_id'          => Auth::id(),
            'subject_id'       => $subjectId,
            'title'            => $data['title'],
            'notes'            => $data['notes'] ?? null,
            'scheduled_date'   => $data['scheduled_date'] ?? now()->toDateString(),
            'duration_minutes' => $data['duration_minutes'] ?? 60,
            'is_completed'     => false,
        ]);

        $item->load('subject');

        return response()->json([
            'message' => 'Revision task created.',
            'data'    => [
                'id'               => $item->id,
                'title'            => $item->title,
                'notes'            => $item->notes,
                'subject'          => $item->subject?->name_en ?? ($data['subject'] ?? 'General'),
                'scheduled_date'   => $item->scheduled_date?->format('Y-m-d'),
                'duration_minutes' => $item->duration_minutes,
                'done'             => false,
            ],
        ], 201);
    }

    /**
     * PATCH /api/v1/revision-plan/{id}/toggle
     */
    public function toggle(int $id): JsonResponse
    {
        $item = Auth::user()->revisionPlan()->findOrFail($id);
        $next = !$item->is_completed;

        $item->update([
            'is_completed' => $next,
            'completed_at' => $next ? now() : null,
        ]);

        return response()->json([
            'message' => 'Task updated.',
            'data'    => [
                'id'   => $item->id,
                'done' => (bool) $item->is_completed,
            ],
        ]);
    }

    /**
     * DELETE /api/v1/revision-plan/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $item = Auth::user()->revisionPlan()->findOrFail($id);
        $item->delete();

        return response()->json(['message' => 'Task deleted.']);
    }
}
