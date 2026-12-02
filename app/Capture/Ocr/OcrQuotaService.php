<?php

namespace App\Capture\Ocr;

use App\Models\CaptureUsage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class OcrQuotaService
{
    public function consume(User $user): bool
    {
        $limit = (int) config('capture.limits.ocr_per_user_per_day', 30);
        if ($limit <= 0) {
            return false;
        }

        $today = now()->toDateString();

        return DB::transaction(function () use ($user, $today, $limit): bool {
            $usage = CaptureUsage::query()
                ->where('user_id', $user->id)
                ->whereDate('usage_date', $today)
                ->lockForUpdate()
                ->first();

            if ($usage === null) {
                CaptureUsage::query()->create([
                    'user_id' => $user->id,
                    'usage_date' => $today,
                    'ocr_count' => 1,
                ]);

                return true;
            }

            if ($usage->ocr_count >= $limit) {
                return false;
            }

            $usage->increment('ocr_count');

            return true;
        });
    }
}
