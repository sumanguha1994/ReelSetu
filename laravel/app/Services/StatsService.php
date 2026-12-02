<?php

namespace App\Services;

use App\Models\YouTubeChannel;
use App\Models\YouTubeChannelAnalytics;
use App\Models\YouTubeComment;
use App\Models\YouTubeVideo;

/**
 * Single source of truth for displayed numbers.
 *
 * - lifetime_views : YouTube Data API statistics.viewCount stored on the channel record.
 * - range_views    : YouTube Analytics API daily sums stored in youtube_channel_analytics.
 * - comments       : top-level threads + replies (one query).
 * - videos         : count of the active channel's YouTubeVideo rows (equals list length).
 */
class StatsService
{
    public function format(int $n): string
    {
        if ($n >= 1_000_000) {
            return rtrim(rtrim(number_format($n / 1_000_000, 1), '0'), '.') . 'M';
        }
        if ($n >= 1_000) {
            return rtrim(rtrim(number_format($n / 1_000, 1), '0'), '.') . 'K';
        }
        return (string) $n;
    }

    public function commentCount(?string $channelId): int
    {
        if (!$channelId) {
            return 0;
        }
        // Threads + replies — the same query used everywhere.
        return YouTubeComment::where('channel_id', $channelId)->count();
    }

    public function videoCount(?string $channelId): int
    {
        if (!$channelId) {
            return 0;
        }
        return YouTubeVideo::where('channel_id', $channelId)->count();
    }

    public function lifetimeViews(YouTubeChannel $channel): array
    {
        return [
            'value' => (int) $channel->view_count,
            'label' => 'Lifetime',
            'source' => 'data_api',
            'as_of' => $channel->last_synced_at?->toIso8601String(),
        ];
    }

    public function subscribers(YouTubeChannel $channel): array
    {
        return [
            'value' => (int) $channel->subscriber_count,
            'hidden' => (bool) $channel->subscriber_count_hidden,
            'as_of' => $channel->last_synced_at?->toIso8601String(),
        ];
    }

    public function rangeViews(YouTubeChannel $channel, int $days): array
    {
        $from = now()->subDays($days)->toDateString();
        $rows = YouTubeChannelAnalytics::where('channel_id', $channel->id)
            ->where('date', '>=', $from)
            ->get();

        return [
            'value' => (int) $rows->sum('views'),
            'watch_time' => (int) $rows->sum('estimated_minutes_watched'),
            'avg_duration' => $rows->count() ? (int) round($rows->avg('average_view_duration_seconds')) : null,
            'label' => 'Last ' . $days . ' days',
            'source' => 'analytics',
            'from' => $from,
            'to' => now()->toDateString(),
            'as_of' => $channel->last_synced_at?->toIso8601String(),
            'available' => $rows->isNotEmpty(),
        ];
    }

    public function channelSummary(YouTubeChannel $channel): array
    {
        return [
            'lifetime_views' => $this->lifetimeViews($channel),
            'subscribers' => $this->subscribers($channel),
            'videos' => $this->videoCount((string) $channel->id),
            'comments' => $this->commentCount($channel->id),
            'range_28d' => $this->rangeViews($channel, 28),
            'as_of' => $channel->last_synced_at?->toIso8601String(),
        ];
    }
}
