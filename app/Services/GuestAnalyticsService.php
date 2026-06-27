<?php

namespace App\Services;

use App\Models\GuestActivityLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Provides analytics data for the admin dashboard.
 * Covers guest users, Tier 1 users, and subscribed users.
 */
class GuestAnalyticsService
{
    /* ------------------------------------------------------------------
     * Overview Stats
     * ----------------------------------------------------------------*/

    /**
     * Get high-level overview statistics.
     */
    public function getOverviewStats(): array
    {
        $today     = now()->startOfDay();
        $weekStart = now()->startOfWeek();
        $monthStart = now()->startOfMonth();

        // Single aggregation query for all activity log stats (replaces 7 queries)
        $stats = DB::selectOne("
            SELECT
                COUNT(DISTINCT CASE WHEN created_at >= ? AND is_authenticated = 0 THEN session_id END) as guest_today,
                COUNT(DISTINCT CASE WHEN created_at >= ? AND is_authenticated = 0 THEN session_id END) as guest_week,
                COUNT(DISTINCT CASE WHEN created_at >= ? AND is_authenticated = 0 THEN session_id END) as guest_month,
                COUNT(CASE WHEN created_at >= ? THEN 1 END) as total_today,
                COUNT(DISTINCT CASE WHEN created_at >= ? THEN session_id END) as unique_today,
                COUNT(CASE WHEN created_at >= ? AND is_authenticated = 0 THEN 1 END) as guest_requests_month,
                COUNT(CASE WHEN created_at >= ? AND is_authenticated = 0 AND was_locked = 1 THEN 1 END) as locked_month
            FROM guest_activity_logs
            WHERE created_at >= ?
        ", [$today, $weekStart, $monthStart, $today, $today, $monthStart, $monthStart, $monthStart]);

        $avgPagesPerSession = $stats->unique_today > 0
            ? round($stats->total_today / $stats->unique_today, 1)
            : 0;

        $lockHitRate = $stats->guest_requests_month > 0
            ? round(($stats->locked_month / $stats->guest_requests_month) * 100, 1)
            : 0;

        return [
            'guest_sessions_today'  => (int) $stats->guest_today,
            'guest_sessions_week'   => (int) $stats->guest_week,
            'guest_sessions_month'  => (int) $stats->guest_month,
            'unique_visitors_today' => (int) $stats->unique_today,
            'avg_pages_per_session' => $avgPagesPerSession,
            'lock_hit_rate'         => $lockHitRate,
            'total_requests_today'  => (int) $stats->total_today,
        ];
    }

    /* ------------------------------------------------------------------
     * User Tier Distribution
     * ----------------------------------------------------------------*/

    /**
     * Get user counts grouped by subscription tier.
     */
    public function getUserTierDistribution(): array
    {
        $users = User::where('role', '!=', 'Admin')
            ->select('subscription_tier', DB::raw('count(*) as count'))
            ->groupBy('subscription_tier')
            ->pluck('count', 'subscription_tier')
            ->toArray();

        return [
            'tier_1' => ($users['tier_1'] ?? 0) + ($users[''] ?? 0), // null normalized to tier_1
            'tier_2' => $users['tier_2'] ?? 0,
            'tier_3' => $users['tier_3'] ?? 0,
        ];
    }

    /* ------------------------------------------------------------------
     * Daily Sessions Chart (30-day trend)
     * ----------------------------------------------------------------*/

    /**
     * Get daily unique session counts for the last N days.
     *
     * @param  int $days
     * @return array{dates: string[], guest_sessions: int[], auth_sessions: int[], total_sessions: int[]}
     */
    public function getDailySessionsChart(int $days = 30): array
    {
        $startDate = Carbon::today()->subDays($days - 1);

        $rawData = GuestActivityLog::where('created_at', '>=', $startDate)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(DISTINCT CASE WHEN is_authenticated = 0 THEN session_id END) as guest_sessions'),
                DB::raw('COUNT(DISTINCT CASE WHEN is_authenticated = 1 THEN session_id END) as auth_sessions'),
                DB::raw('COUNT(DISTINCT session_id) as total_sessions')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $dates = [];
        $guestSessions = [];
        $authSessions  = [];
        $totalSessions = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i)->format('Y-m-d');
            $dates[]         = $date;
            $guestSessions[] = (int) ($rawData[$date]->guest_sessions ?? 0);
            $authSessions[]  = (int) ($rawData[$date]->auth_sessions ?? 0);
            $totalSessions[] = (int) ($rawData[$date]->total_sessions ?? 0);
        }

        return [
            'dates'          => $dates,
            'guest_sessions' => $guestSessions,
            'auth_sessions'  => $authSessions,
            'total_sessions' => $totalSessions,
        ];
    }

    /* ------------------------------------------------------------------
     * Conversion Funnel
     * ----------------------------------------------------------------*/

    /**
     * Get conversion funnel: Guests → Registered Tier 1 → Subscribed.
     */
    public function getConversionFunnel(): array
    {
        // Unique guest sessions in the last 30 days
        $guestSessions = GuestActivityLog::where('created_at', '>=', now()->subDays(30))
            ->guests()
            ->distinct('session_id')
            ->count('session_id');

        // Single aggregation query for all user counts (replaces 4 queries)
        $userStats = DB::selectOne("
            SELECT
                COUNT(*) as total_users,
                SUM(CASE WHEN subscription_tier IS NULL OR subscription_tier = 'tier_1' THEN 1 ELSE 0 END) as tier1_users,
                SUM(CASE WHEN subscription_tier IS NOT NULL AND subscription_tier != 'tier_1' THEN 1 ELSE 0 END) as subscribed_users,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_registrations
            FROM users
            WHERE role != 'Admin'
        ", [now()->subDays(30)]);

        $totalUsers       = (int) $userStats->total_users;
        $tier1Users       = (int) $userStats->tier1_users;
        $subscribedUsers  = (int) $userStats->subscribed_users;
        $newRegistrations = (int) $userStats->new_registrations;

        // Conversion rate
        $conversionRate = $guestSessions > 0
            ? round(($newRegistrations / $guestSessions) * 100, 1)
            : 0;

        return [
            'guest_sessions'      => $guestSessions,
            'total_registered'    => $totalUsers,
            'tier1_users'         => $tier1Users,
            'subscribed_users'    => $subscribedUsers,
            'new_registrations'   => $newRegistrations,
            'conversion_rate'     => $conversionRate,
        ];
    }

    /* ------------------------------------------------------------------
     * Registration Trend (30-day)
     * ----------------------------------------------------------------*/

    /**
     * Get daily new registration counts.
     */
    public function getRegistrationTrend(int $days = 30): array
    {
        $startDate = Carbon::today()->subDays($days - 1);

        $rawData = User::where('role', '!=', 'Admin')
            ->where('created_at', '>=', $startDate)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        $dates  = [];
        $counts = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i)->format('Y-m-d');
            $dates[]  = $date;
            $counts[] = (int) ($rawData[$date] ?? 0);
        }

        return [
            'dates'  => $dates,
            'counts' => $counts,
        ];
    }

    /* ------------------------------------------------------------------
     * Content Engagement
     * ----------------------------------------------------------------*/

    /**
     * Get most-viewed content by all users (guests + authenticated).
     */
    public function getContentEngagement(int $days = 30, int $limit = 15): array
    {
        return GuestActivityLog::where('created_at', '>=', now()->subDays($days))
            ->whereNotNull('content_type')
            ->whereNotNull('content_id')
            ->select(
                'content_type',
                'content_id',
                DB::raw('COUNT(*) as total_views'),
                DB::raw('COUNT(DISTINCT session_id) as unique_viewers'),
                DB::raw('SUM(CASE WHEN is_authenticated = 0 THEN 1 ELSE 0 END) as guest_views'),
                DB::raw('SUM(CASE WHEN is_authenticated = 1 THEN 1 ELSE 0 END) as auth_views'),
                DB::raw('SUM(was_locked) as locked_hits')
            )
            ->groupBy('content_type', 'content_id')
            ->orderByDesc('total_views')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get top locked content — content guests tried to access but were locked out of.
     */
    public function getTopLockedContent(int $days = 30, int $limit = 10): array
    {
        return GuestActivityLog::where('created_at', '>=', now()->subDays($days))
            ->where('was_locked', true)
            ->whereNotNull('content_type')
            ->whereNotNull('content_id')
            ->select(
                'content_type',
                'content_id',
                DB::raw('COUNT(*) as locked_attempts'),
                DB::raw('COUNT(DISTINCT session_id) as unique_users')
            )
            ->groupBy('content_type', 'content_id')
            ->orderByDesc('locked_attempts')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /* ------------------------------------------------------------------
     * User Activity Breakdown
     * ----------------------------------------------------------------*/

    /**
     * Get activity breakdown by subscription tier.
     */
    public function getActivityByTier(int $days = 30): array
    {
        return GuestActivityLog::where('created_at', '>=', now()->subDays($days))
            ->select(
                DB::raw("COALESCE(user_subscription_tier, 'guest') as tier"),
                DB::raw('COUNT(*) as total_requests'),
                DB::raw('COUNT(DISTINCT session_id) as unique_sessions')
            )
            ->groupBy(DB::raw("COALESCE(user_subscription_tier, 'guest')"))
            ->orderByDesc('total_requests')
            ->get()
            ->toArray();
    }
}
