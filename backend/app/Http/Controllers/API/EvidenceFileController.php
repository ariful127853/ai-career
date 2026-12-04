<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadEvidenceRequest;
use App\Models\EvidenceFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceFileController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->evidenceFiles()->latest()->paginate(20),
        ]);
    }

    public function store(UploadEvidenceRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $category = $request->string('category')->toString();
        $userId = $request->user()->id;

        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $safeFilename = Str::uuid()->toString().'.'.$extension;
        $directory = "private/evidence/{$userId}/{$category}";
        $path = $file->storeAs($directory, $safeFilename, 'local');

        $originalName = Str::limit(preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file->getClientOriginalName())), 180, '');

        $record = EvidenceFile::create([
            'user_id' => $userId,
            'category' => $category,
            'original_name' => $originalName ?: $safeFilename,
            'disk' => 'local',
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize(),
        ]);

        return response()->json(['data' => $record], 201);
    }

    public function download(EvidenceFile $evidenceFile): StreamedResponse|JsonResponse
    {
        Gate::authorize('view', $evidenceFile);

        if (! Storage::disk($evidenceFile->disk)->exists($evidenceFile->file_path)) {
            return response()->json(['message' => 'File not found in storage.'], 404);
        }

        $downloadName = basename($evidenceFile->original_name);

        return Storage::disk($evidenceFile->disk)->download(
            $evidenceFile->file_path,
            $downloadName
        );
    }

    public function destroy(EvidenceFile $evidenceFile): JsonResponse
    {
        Gate::authorize('delete', $evidenceFile);
        if (Storage::disk($evidenceFile->disk)->exists($evidenceFile->file_path)) {
            Storage::disk($evidenceFile->disk)->delete($evidenceFile->file_path);
        }
        $evidenceFile->delete();

        return response()->json(['message' => 'File deleted.']);
    }
}
