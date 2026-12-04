<?php

namespace Tests\Feature;

use App\Models\Career;
use App\Models\CareerMemory;
use App\Models\EvidenceFile;
use App\Models\Job;
use App\Models\SkillAssessment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiCareerPlatformTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_reports_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', 'connected');
    }

    public function test_authentication_logout_inactive_and_password_reset(): void
    {
        $reg = $this->postJson('/api/auth/register', [
            'name' => 'Student Auth',
            'email' => 'auth@example.edu',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);
        $reg->assertCreated()->assertJsonStructure(['user', 'token']);
        $token = $reg->json('token');

        $this->getJson('/api/dashboard')->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => 'auth@example.edu',
            'password' => 'WrongPassword',
        ])->assertUnauthorized();

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $user = User::where('email', 'auth@example.edu')->firstOrFail();
        $user->update(['is_active' => false]);
        $this->postJson('/api/auth/login', [
            'email' => 'auth@example.edu',
            'password' => 'Password123!',
        ])->assertForbidden();

        $user->update(['is_active' => true]);
        $this->postJson('/api/auth/forgot-password', ['email' => 'auth@example.edu'])->assertOk();
        DB::table('password_reset_tokens')->where('email', 'auth@example.edu')->update([
            'token' => Hash::make('valid-reset-token-123'),
        ]);
        $this->postJson('/api/auth/reset-password', [
            'email' => 'auth@example.edu',
            'token' => 'valid-reset-token-123',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'auth@example.edu',
            'password' => 'NewPassword123!',
        ])->assertOk();
    }

    public function test_student_data_isolation_and_idor_protection(): void
    {
        Storage::fake('local');
        $studentA = User::factory()->create(['role' => 'student']);
        $studentB = User::factory()->create(['role' => 'student']);

        $fileRes = $this->actingAs($studentB, 'sanctum')->postJson('/api/evidence-files', [
            'file' => UploadedFile::fake()->create('secret.pdf', 100, 'application/pdf'),
            'category' => 'certificate',
        ]);
        $fileRes->assertCreated();
        $fileBId = $fileRes->json('data.id');

        $this->actingAs($studentA, 'sanctum')->postJson('/api/projects', [
            'title' => 'IDOR Test',
            'description' => 'Attempting to reference another student file.',
            'evidence_file_id' => $fileBId,
        ])->assertUnprocessable();

        $this->actingAs($studentA, 'sanctum')->postJson('/api/certificates', [
            'title' => 'IDOR Cert',
            'issuer' => 'Test',
            'issue_date' => '2026-01-01',
            'evidence_file_id' => $fileBId,
        ])->assertUnprocessable();

        $this->actingAs($studentA, 'sanctum')->get("/api/evidence-files/{$fileBId}/download")->assertForbidden();
        $this->actingAs($studentA, 'sanctum')->deleteJson("/api/evidence-files/{$fileBId}")->assertForbidden();
    }

    public function test_file_upload_validation_and_missing_file_handling(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student, 'sanctum')->postJson('/api/evidence-files', [
            'file' => UploadedFile::fake()->create('malware.php', 10, 'application/x-php'),
            'category' => 'other',
        ])->assertUnprocessable();

        $this->actingAs($student, 'sanctum')->postJson('/api/evidence-files', [
            'file' => UploadedFile::fake()->create('huge.pdf', 11000, 'application/pdf'),
            'category' => 'cv',
        ])->assertUnprocessable();

        $up = $this->actingAs($student, 'sanctum')->postJson('/api/evidence-files', [
            'file' => UploadedFile::fake()->create('resume.pdf', 150, 'application/pdf'),
            'category' => 'cv',
        ])->assertCreated();

        $fileId = $up->json('data.id');
        $this->actingAs($student, 'sanctum')->get("/api/evidence-files/{$fileId}/download")->assertOk();

        $record = EvidenceFile::findOrFail($fileId);
        Storage::disk('local')->delete($record->file_path);
        $this->actingAs($student, 'sanctum')->getJson("/api/evidence-files/{$fileId}/download")->assertNotFound();
    }

    public function test_real_ai_career_memory_extraction_and_confirmation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = User::where('email', 'student@aicareer.edu')->firstOrFail();

        Http::fake([
            '*/chat/completions' => Http::response([
                'model' => 'gpt-4o-mini',
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'items' => [[
                                'memory_type' => 'skill',
                                'title' => 'Docker',
                                'summary' => 'Containerized Laravel services using Docker.',
                                'confidence_score' => 0.92,
                                'structured_data' => ['skill_name' => 'Docker', 'proficiency_level' => 75],
                            ]],
                        ]),
                    ],
                ]],
            ], 200),
        ]);

        $extract = $this->actingAs($student, 'sanctum')
            ->postJson('/api/career-memories/extract', [
                'input' => 'I containerized my Laravel application using Docker.',
            ]);

        $extract->assertCreated();
        $draftId = $extract->json('drafts.0.id');
        $this->assertEquals('draft', $extract->json('drafts.0.status'));

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/career-memories/{$draftId}/confirm", ['action' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_real_ai_chat_persistence_context_isolation_and_error_handling(): void
    {
        $this->seed(DatabaseSeeder::class);
        $studentA = User::where('email', 'student@aicareer.edu')->firstOrFail();
        $studentB = User::factory()->create(['role' => 'student']);
        $admin = User::where('email', 'admin@aicareer.edu')->firstOrFail();

        // Unauthenticated blocked
        $this->getJson('/api/conversations')->assertUnauthorized();

        // Add one CONFIRMED memory and one PENDING (draft) memory for Student A
        CareerMemory::create([
            'user_id' => $studentA->id,
            'memory_type' => 'goal',
            'title' => 'Backend Laravel Specialist',
            'summary' => 'Wants to specialize in Laravel backend architecture.',
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
        CareerMemory::create([
            'user_id' => $studentA->id,
            'memory_type' => 'skill',
            'title' => 'UnconfirmedDraftSkillXYZ',
            'summary' => 'Draft skill not yet confirmed by student.',
            'status' => 'draft',
        ]);

        Http::fake([
            '*/chat/completions' => Http::response([
                'model' => 'gpt-4o-mini',
                'choices' => [[
                    'message' => [
                        'content' => 'Focus on mastering Eloquent optimization and API rate limiting.',
                    ],
                ]],
            ], 200),
        ]);

        // 1. Create conversation
        $convRes = $this->actingAs($studentA, 'sanctum')
            ->postJson('/api/conversations', ['title' => 'New Chat'])
            ->assertCreated();
        $convId = $convRes->json('data.id');

        // 2. Send first user message & persist assistant reply
        $msg1 = $this->actingAs($studentA, 'sanctum')
            ->postJson("/api/conversations/{$convId}/messages", [
                'content' => 'My name is Alex. How can I become a good backend engineer?',
            ])
            ->assertCreated();

        $msg1->assertJsonPath('user_message.sender_role', 'user');
        $msg1->assertJsonPath('assistant_message.sender_role', 'assistant');
        $msg1->assertJsonPath('assistant_message.content', 'Focus on mastering Eloquent optimization and API rate limiting.');

        // Verify confirmed memory WAS included in system prompt and draft memory WAS NOT
        Http::assertSent(function ($request) {
            $systemMsg = $request['messages'][0]['content'] ?? '';

            return str_contains($systemMsg, 'Backend Laravel Specialist')
                && ! str_contains($systemMsg, 'UnconfirmedDraftSkillXYZ');
        });

        // 3. Continue old conversation & verify prior turn is sent in context
        $this->actingAs($studentA, 'sanctum')
            ->postJson("/api/conversations/{$convId}/messages", [
                'content' => 'What should I learn next?',
            ])
            ->assertCreated();

        Http::assertSent(function ($request) {
            $msgs = collect($request['messages']);

            return $msgs->contains(fn ($m) => $m['role'] === 'user' && str_contains($m['content'], 'My name is Alex'))
                && $msgs->contains(fn ($m) => $m['role'] === 'assistant' && str_contains($m['content'], 'Eloquent optimization'))
                && $msgs->last()['content'] === 'What should I learn next?';
        });

        // 4. Retrieve conversation & messages (survives refresh)
        $this->actingAs($studentA, 'sanctum')->getJson("/api/conversations/{$convId}")->assertOk();
        $history = $this->actingAs($studentA, 'sanctum')->getJson("/api/conversations/{$convId}/messages")->assertOk();
        $this->assertCount(4, $history->json('data'));

        // 5. Cross-user & Admin privacy isolation
        $this->actingAs($studentB, 'sanctum')->getJson("/api/conversations/{$convId}")->assertForbidden();
        $this->actingAs($studentB, 'sanctum')->postJson("/api/conversations/{$convId}/messages", ['content' => 'Hi'])->assertForbidden();
        $this->actingAs($studentB, 'sanctum')->deleteJson("/api/conversations/{$convId}")->assertForbidden();
        $this->actingAs($admin, 'sanctum')->getJson("/api/conversations/{$convId}")->assertForbidden();

        // 6. Missing AI_API_KEY returns 503 configured error
        config(['services.ai.api_key' => null]);
        $this->actingAs($studentA, 'sanctum')
            ->postJson("/api/conversations/{$convId}/messages", ['content' => 'Test no key'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'AI service is not configured. Please contact the administrator.');

        // 7. Delete conversation
        $this->actingAs($studentA, 'sanctum')->deleteJson("/api/conversations/{$convId}")->assertOk();
    }

    public function test_real_ai_chat_upstream_failure_and_timeout_handling(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $convId = $this->actingAs($student, 'sanctum')
            ->postJson('/api/conversations', ['title' => 'Error Handling Chat'])
            ->json('data.id');

        Http::fake([
            '*/chat/completions' => Http::response(['error' => 'upstream down'], 500),
        ]);

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/conversations/{$convId}/messages", ['content' => 'Test failure'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'AI service is temporarily unavailable. Please try again later.');
    }

    public function test_real_ai_chat_timeout_handling(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $convId = $this->actingAs($student, 'sanctum')
            ->postJson('/api/conversations', ['title' => 'Timeout Chat'])
            ->json('data.id');

        Http::fake([
            '*/chat/completions' => fn () => throw new ConnectionException('Connection timed out'),
        ]);

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/conversations/{$convId}/messages", ['content' => 'Test timeout'])
            ->assertStatus(504)
            ->assertJsonPath('message', 'AI is taking too long to respond. Please try again.');
    }

    public function test_assessments_roadmaps_jobs_and_admin_security(): void
    {
        $this->seed(DatabaseSeeder::class);
        $student = User::where('email', 'student@aicareer.edu')->firstOrFail();
        $otherStudent = User::factory()->create(['role' => 'student']);
        $admin = User::where('email', 'admin@aicareer.edu')->firstOrFail();

        $assessment = SkillAssessment::with('questions.options')->firstOrFail();
        $answers = $assessment->questions->map(fn ($q) => [
            'question_id' => $q->id,
            'option_id' => $q->options->firstWhere('is_correct', true)->id,
        ])->all();

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/assessments/{$assessment->id}/submit", ['answers' => $answers])
            ->assertCreated()
            ->assertJsonPath('data.percentage', '100.00');

        $career = Career::firstOrFail();
        $roadmapRes = $this->actingAs($student, 'sanctum')
            ->postJson('/api/roadmaps/generate', ['career_id' => $career->id])
            ->assertCreated();

        $stepId = $roadmapRes->json('data.steps.0.id');
        if ($stepId) {
            $this->actingAs($otherStudent, 'sanctum')
                ->patchJson("/api/roadmap-steps/{$stepId}", ['status' => 'completed'])
                ->assertForbidden();

            $this->actingAs($student, 'sanctum')
                ->patchJson("/api/roadmap-steps/{$stepId}", ['status' => 'completed'])
                ->assertOk();
        }

        $job = Job::firstOrFail();
        $this->actingAs($student, 'sanctum')->getJson('/api/opportunities')->assertOk();
        $this->actingAs($student, 'sanctum')->postJson('/api/opportunities/apply', ['job_id' => $job->id])->assertCreated();
        $this->actingAs($student, 'sanctum')->postJson('/api/opportunities/apply', ['job_id' => $job->id])->assertUnprocessable();

        $this->actingAs($student, 'sanctum')->getJson('/api/admin/overview')->assertForbidden();
        $this->actingAs($student, 'sanctum')->postJson('/api/admin/jobs', [
            'title' => 'Unauthorized', 'company' => 'X', 'location' => 'Y', 'employment_type' => 'full_time', 'description' => 'Z',
        ])->assertForbidden();

        $newJob = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/jobs', [
            'title' => 'Production Laravel Engineer',
            'company' => 'CloudScale Inc.',
            'location' => 'Remote',
            'employment_type' => 'full_time',
            'description' => 'Build scalable APIs.',
        ])->assertCreated();

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/overview')->assertOk();
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/admin/jobs/'.$newJob->json('data.id'))->assertOk();
    }
}
