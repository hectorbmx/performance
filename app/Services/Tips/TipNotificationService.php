<?php

namespace App\Services\Tips;

use App\Enums\TipScope;
use App\Enums\TipStatus;
use App\Models\Tip;
use App\Models\UserApp;
use App\Services\AppNotificationService;
use Illuminate\Support\Str;

class TipNotificationService
{
    public function __construct(
        private readonly TipVisibilityService $visibility,
        private readonly AppNotificationService $notifications,
    ) {
    }

    public function notifyPublished(Tip $tip): void
    {
        if ($tip->scope !== TipScope::TENANT || $tip->status !== TipStatus::PUBLISHED || ! $tip->coach_id) {
            return;
        }

        UserApp::query()
            ->where('is_active', true)
            ->whereHas('client', fn ($query) => $query
                ->where('coach_id', $tip->coach_id)
                ->where('is_active', true))
            ->chunkById(100, function ($athletes) use ($tip): void {
                foreach ($athletes as $athlete) {
                    if (! $this->visibility->visibleQuery($athlete)->whereKey($tip->id)->exists()) {
                        continue;
                    }

                    $this->notifications->sendToUserApp(
                        $athlete,
                        'tip_published',
                        'Nuevo tip de tu coach',
                        Str::limit($tip->title, 255),
                        ['action' => 'open_tip', 'tip_id' => $tip->id],
                    );
                }
            });
    }
}
