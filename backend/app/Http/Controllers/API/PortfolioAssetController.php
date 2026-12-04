<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCertificateRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Certificate;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PortfolioAssetController extends Controller
{
    public function projects(Request $request): JsonResponse
    {
        $projects = $request->user()->projects()->with('technologies')->latest()->get();

        return response()->json(['data' => ProjectResource::collection($projects)]);
    }

    public function storeProject(StoreProjectRequest $request): JsonResponse
    {
        $project = $request->user()->projects()->create($request->safe()->except(['technologies']));

        foreach ($request->input('technologies', []) as $tech) {
            $project->technologies()->create(['technology_name' => $tech]);
        }

        return response()->json(['data' => new ProjectResource($project->load('technologies'))], 201);
    }

    public function destroyProject(Project $project): JsonResponse
    {
        Gate::authorize('delete', $project);
        $project->delete();

        return response()->json(['message' => 'Project deleted.']);
    }

    public function certificates(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->certificates()->with('evidenceFile')->latest('issue_date')->get(),
        ]);
    }

    public function storeCertificate(StoreCertificateRequest $request): JsonResponse
    {
        $cert = $request->user()->certificates()->create($request->validated());

        return response()->json(['data' => $cert], 201);
    }

    public function destroyCertificate(Certificate $certificate): JsonResponse
    {
        Gate::authorize('delete', $certificate);
        $certificate->delete();

        return response()->json(['message' => 'Certificate deleted.']);
    }

    public function achievements(Request $request): JsonResponse
    {
        return response()->json([
            'achievements' => $request->user()->achievements()->latest('achieved_at')->get(),
            'research' => $request->user()->researchActivities()->latest('published_at')->get(),
        ]);
    }

    public function storeAchievement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'issuer' => ['nullable', 'string', 'max:255'],
            'achieved_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $request->user()->achievements()->create($validated);

        return response()->json(['data' => $record], 201);
    }
}
