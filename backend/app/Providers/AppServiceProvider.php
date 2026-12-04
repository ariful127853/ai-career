<?php

namespace App\Providers;

use App\Models\CareerMemory;
use App\Models\Certificate;
use App\Models\ChatConversation;
use App\Models\CvProfile;
use App\Models\EvidenceFile;
use App\Models\Portfolio;
use App\Models\Project;
use App\Models\Roadmap;
use App\Policies\ChatConversationPolicy;
use App\Policies\OwnedResourcePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(ChatConversation::class, ChatConversationPolicy::class);

        foreach ([
            Project::class,
            Certificate::class,
            CareerMemory::class,
            Roadmap::class,
            CvProfile::class,
            Portfolio::class,
            EvidenceFile::class,
        ] as $model) {
            Gate::policy($model, OwnedResourcePolicy::class);
        }
    }
}
