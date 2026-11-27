<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /** GET /api/v1/subjects — public listing */
    public function publicIndex(): JsonResponse
    {
        return response()->json([
            'data' => Subject::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id','name_en','name_fr','slug','education_system','applicable_levels','color','icon']),
        ]);
    }

    /** GET /api/v1/subjects — authenticated student listing */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json([
            'data' => Subject::where('is_active', true)
                ->where(fn ($q) =>
                    $q->where('education_system', $user->education_system)
                      ->orWhere('education_system', 'Both')
                )->orderBy('sort_order')->get(),
        ]);
    }

    /** GET /api/v1/subjects/{id} — subject with chapters and topics */
    public function show(int $id): JsonResponse
    {
        $subject = Subject::where('is_active', true)
            ->with(['chapters' => fn ($q) => $q->orderBy('sort_order')
                ->with(['topics' => fn ($q) => $q->orderBy('sort_order')])
            ])->findOrFail($id);
        return response()->json(['data' => $subject]);
    }

    /** GET /api/v1/academic/subjects */
    public function adminIndex(): JsonResponse
    {
        return response()->json(['data' => Subject::withCount(['chapters','pastPapers'])->orderBy('sort_order')->get()]);
    }

    /** POST /api/v1/academic/subjects */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name_en'           => 'required|string|max:100',
            'name_fr'           => 'required|string|max:100',
            'slug'              => 'required|string|unique:subjects,slug',
            'education_system'  => 'required|in:Anglophone,Francophone,Both',
            'applicable_levels' => 'required|array',
            'color'             => 'nullable|string|max:7',
            'icon'              => 'nullable|string|max:255',
            'is_active'         => 'sometimes|boolean',
            'sort_order'        => 'sometimes|integer',
        ]);
        $subject = Subject::create($data);
        return response()->json(['message' => 'Subject created.', 'data' => $subject], 201);
    }

    /** PUT /api/v1/academic/subjects/{id} */
    public function update(Request $request, int $id): JsonResponse
    {
        $subject = Subject::findOrFail($id);
        $data = $request->validate([
            'name_en'           => 'sometimes|required|string|max:100',
            'name_fr'           => 'sometimes|required|string|max:100',
            'slug'              => ['sometimes', 'required', 'string', Rule::unique('subjects', 'slug')->ignore($subject->id)],
            'education_system'  => 'sometimes|required|in:Anglophone,Francophone,Both',
            'applicable_levels' => 'sometimes|required|array',
            'color'             => 'sometimes|nullable|string|max:7',
            'icon'              => 'sometimes|nullable|string|max:255',
            'is_active'         => 'sometimes|boolean',
            'sort_order'        => 'sometimes|integer',
        ]);
        $subject->update($data);
        return response()->json(['message' => 'Subject updated.', 'data' => $subject]);
    }
}
