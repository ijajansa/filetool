<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class BusinessApi
{
    public static function period(): string
    {
        return now()->startOfMonth()->toDateString();
    }

    public static function reserve(User $user): string
    {
        $period = self::period();

        DB::transaction(function () use ($user, $period): void {
            $plan = DB::table('api_plans')->where('id', $user->api_plan_id)->where('is_active', true)->first();
            abort_unless($plan, 403, 'An active business API plan is required.');

            DB::table('api_usage')->insertOrIgnore(['user_id' => $user->id, 'period' => $period]);
            $reserved = DB::table('api_usage')->where(['user_id' => $user->id, 'period' => $period])
                ->where('jobs', '<', $plan->monthly_quota)->increment('jobs');
            abort_unless($reserved === 1, 429, 'The monthly API quota has been reached.');
        });

        return $period;
    }

    public static function release(User $user, string $period): void
    {
        DB::table('api_usage')->where(['user_id' => $user->id, 'period' => $period])->where('jobs', '>', 0)->decrement('jobs');
    }
}
