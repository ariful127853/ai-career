<?php

namespace App\Http\Controllers\API;

use App\Exceptions\AiServiceException;
use App\Http\Controllers\Controller;
use App\Models\CareerMemory;
use App\Services\AiCareerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CareerMemoryController extends Controller
{
    public function __construct(private readonly AiCareerService $aiService) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $perPage = min(50, max(5, (int) $request->query('per_page', 25)));
        $query = $request->user()->careerMemories()->with('evidenceFile')->latest();
        if ($status) {
            $query->where('status', $status);
        }

        $memories = $query->paginate($perPage);

        return response()->json([
            'data' => $memories->items(),
            'meta' => [
                'current_page' => $memories->currentPage(),
                'last_page' => $memories->lastPage(),
                'total' => $memories->total(),
            ],
            'timeline' => $request->user()->careerTimeline()->orderByDesc('event_date')->take(30)->get(),
        ]);
    }

    public function extract(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'input' => ['required', 'string', 'min:10', 'max:5000'],
            'source_type' => ['sometimes', 'in:chat,document,manual_input'],
        ]);

        try {
            $result = $this->aiService->extractAndCreateDrafts(
                $request->user(),
                $validated['input'],
                $validated['source_type'] ?? 'manual_input'
            );
        } catch (AiServiceException $e) {
            return response()->json(['message' => $e->getMessage()], $e->statusCode);
        }

        return response()->json($result, 201);
    }

    public function confirm(Request $request, CareerMemory $careerMemory): JsonResponse
    {
        Gate::authorize('update', $careerMemory);

        $validated = $request->validate([
            'action' => ['required', 'in:confirmed,edited_and_confirmed,rejected'],
            'title' => ['sometimes', 'string', 'max:255'],
            'summary' => ['sometimes', 'string', 'max:2000'],
            'memory_type' => ['sometimes', 'in:skill,project,certificate,experience,achievement,goal'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->aiService->confirmMemory(
            $request->user(),
            $careerMemory,
            $validated['action'],
            $validated,
            $validated['notes'] ?? null
        );

        return response()->json(['data' => $updated]);
    }

    public function destroy(CareerMemory $careerMemory): JsonResponse
    {
        Gate::authorize('delete', $careerMemory);
        $careerMemory->delete();

        return response()->json(['message' => 'Career memory deleted.']);
    }
}
