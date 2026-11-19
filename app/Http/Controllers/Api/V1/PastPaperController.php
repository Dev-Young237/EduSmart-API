<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PastPaper;
use App\Models\Subject;
use App\Services\Storage\R2StorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PastPaperController extends Controller
{
    public function __construct(private readonly R2StorageService $storage) {}

    /**
     * GET /api/v1/past-papers — Student: list published papers
     */
    public function index(Request $request): JsonResponse
    {
        $papers = PastPaper::where('is_published', true)
            ->with('subject')
            ->when($request->exam_system, fn ($q, $s) => $q->where('exam_system', $s))
            ->when($request->subject_id,  fn ($q, $s) => $q->where('subject_id', $s))
            ->when($request->year,        fn ($q, $y) => $q->where('year', $y))
            ->when($request->language,    fn ($q, $l) => $q->where('language', $l))
            ->orderByDesc('year')
            ->orderBy('subject_id')
            ->paginate(20);

        return response()->json($papers);
    }

    /**
     * GET /api/v1/past-papers/{id} — Student: view paper metadata
     */
    public function show(int $id): JsonResponse
    {
        $paper = PastPaper::where('is_published', true)->with('subject')->findOrFail($id);
        $paper->increment('view_count');
        return response()->json(['data' => $paper]);
    }

    /**
     * GET /api/v1/past-papers/{id}/download — Student: get presigned download URL
     */
    public function download(int $id): JsonResponse
    {
        $paper = PastPaper::where('is_published', true)->findOrFail($id);
        $url   = $this->storage->presignedUrl($paper->file_path);
        $paper->increment('download_count');

        return response()->json([
            'data' => [
                'url'        => $url,
                'expires_in' => config('filesystems.disks.r2.url_expiry', 3600),
                'filename'   => $paper->file_original_name,
            ]
        ]);
    }

    // ── Academic Admin ─────────────────────────────────────────────────────────

    /**
     * GET /api/v1/academic/past-papers — Admin: list all (including unpublished)
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $papers = PastPaper::withTrashed()
            ->with('subject', 'uploader')
            ->when($request->exam_system, fn ($q, $s) => $q->where('exam_system', $s))
            ->when($request->subject_id,  fn ($q, $s) => $q->where('subject_id', $s))
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json($papers);
    }

    /**
     * POST /api/v1/academic/past-papers — Upload a new past paper
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'subject_id'   => 'required|exists:subjects,id',
            'title'        => 'required|string|max:255',
            'exam_system'  => 'required|in:GCE O Level,GCE A Level,BEPC,Probatoire,Baccalauréat',
            'year'         => 'required|integer|min:1980|max:' . (date('Y') + 1),
            'paper_number' => 'required|in:1,2,3,Single',
            'language'     => 'required|in:en,fr,both',
            'description'  => 'nullable|string|max:1000',
            'file'         => 'required|file|mimes:pdf|max:51200',
        ]);

        $subject = Subject::findOrFail($request->subject_id);
        $folder  = R2StorageService::pastPaperPath(
            $request->exam_system,
            $subject->slug,
            $request->year
        );

        $fileInfo = $this->storage->upload($request->file('file'), $folder);

        $paper = PastPaper::create([
            'subject_id'         => $request->subject_id,
            'uploaded_by'        => Auth::id(),
            'title'              => $request->title,
            'exam_system'        => $request->exam_system,
            'year'               => $request->year,
            'paper_number'       => $request->paper_number,
            'language'           => $request->language,
            'description'        => $request->description,
            'file_path'          => $fileInfo['path'],
            'file_original_name' => $fileInfo['original_name'],
            'file_size_bytes'    => $fileInfo['size'],
            'file_mime_type'     => $fileInfo['mime_type'],
            'file_disk'          => $fileInfo['disk'],
        ]);

        return response()->json([
            'message' => 'Past paper uploaded successfully.',
            'data'    => $paper->load('subject'),
        ], 201);
    }

    /**
     * PUT /api/v1/academic/past-papers/{id}
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $paper = PastPaper::findOrFail($id);
        $request->validate([
            'title'       => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:1000',
            'language'    => 'sometimes|in:en,fr,both',
        ]);
        $paper->update($request->only('title', 'description', 'language'));
        return response()->json(['message' => 'Paper updated.', 'data' => $paper]);
    }

    /**
     * PATCH /api/v1/academic/past-papers/{id}/publish
     */
    public function togglePublish(int $id): JsonResponse
    {
        $paper = PastPaper::findOrFail($id);
        $paper->update([
            'is_published' => !$paper->is_published,
            'published_at' => !$paper->is_published ? now() : null,
        ]);
        $status = $paper->is_published ? 'published' : 'unpublished';
        return response()->json(['message' => "Paper {$status}.", 'data' => $paper]);
    }

    /**
     * DELETE /api/v1/academic/past-papers/{id}
     */
    public function destroy(int $id): JsonResponse
    {
        $paper = PastPaper::findOrFail($id);
        // Delete from R2 storage
        $this->storage->delete($paper->file_path);
        $paper->forceDelete();
        return response()->json(['message' => 'Paper deleted from storage and database.']);
    }
}
