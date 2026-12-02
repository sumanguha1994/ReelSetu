<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCaptionJobRequest;
use App\Jobs\ProcessCaptionJob;
use App\Models\CaptionJob;
use App\Models\CaptionSegment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CaptionController extends Controller
{
    public function store(StoreCaptionJobRequest $request)
    {
        $user = Auth::user();

        // Daily generation limit
        $limit = (int) config('media.max_caption_generations_per_day', 10);
        $used = CaptionJob::where('user_id', $user->id)->whereDate('created_at', now()->toDateString())->count();
        if ($used >= $limit) {
            return response()->json(['error' => 'daily_limit', 'limit' => $limit], 429);
        }

        $videoPath = null;
        $postId = $request->input('post_id');
        if ($postId) {
            $post = Post::where('user_id', $user->id)->find($postId);
            if (!$post) {
                return response()->json(['error' => 'not_found'], 404);
            }
            $videoPath = Storage::disk('local')->path($post->video_path);
        } elseif ($request->hasFile('video')) {
            $relative = $request->file('video')->store('media-uploads/' . $user->id, 'local');
            $videoPath = Storage::disk('local')->path($relative);
        }

        $job = CaptionJob::create([
            'user_id' => $user->id,
            'post_id' => $postId,
            'video_path' => $videoPath,
            'language' => $request->input('language'),
            'status' => 'queued',
            'consent' => $user->ai_consent_at !== null,
        ]);

        ProcessCaptionJob::dispatch($job->id);

        return response()->json(['job_id' => $job->id, 'status' => $job->status]);
    }

    public function status(CaptionJob $job)
    {
        $this->authorizeJob($job);
        return response()->json([
            'id' => $job->id,
            'status' => $job->status,
            'stage' => $job->stage,
            'error' => $job->error,
            'provider_used' => $job->provider_used,
            'language' => $job->language,
            'duration_seconds' => $job->duration_seconds,
            'segments_count' => $job->segments()->count(),
        ]);
    }

    public function segments(CaptionJob $job)
    {
        $this->authorizeJob($job);
        return response()->json([
            'segments' => $job->segments()->get(['id', 'idx', 'start_ms', 'end_ms', 'text', 'edited']),
        ]);
    }

    public function updateSegment(Request $request, CaptionJob $job, CaptionSegment $segment)
    {
        $this->authorizeJob($job);
        abort_unless($segment->job_id === $job->id, 404);
        $data = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'start_ms' => ['nullable', 'integer', 'min:0'],
            'end_ms' => ['nullable', 'integer', 'min:0'],
        ]);
        $segment->update([
            'text' => $data['text'],
            'start_ms' => $data['start_ms'] ?? $segment->start_ms,
            'end_ms' => $data['end_ms'] ?? $segment->end_ms,
            'edited' => true,
        ]);
        return response()->json(['ok' => true]);
    }

    public function splitSegment(CaptionJob $job, CaptionSegment $segment)
    {
        $this->authorizeJob($job);
        abort_unless($segment->job_id === $job->id, 404);

        $words = preg_split('/\s+/', trim($segment->text));
        if (count($words) < 2) {
            return response()->json(['error' => 'too_short'], 422);
        }
        $mid = (int) floor(count($words) / 2);
        $first = implode(' ', array_slice($words, 0, $mid));
        $second = implode(' ', array_slice($words, $mid));
        $midMs = (int) (($segment->start_ms + $segment->end_ms) / 2);

        $segment->update(['text' => $first, 'end_ms' => $midMs, 'edited' => true]);
        $new = CaptionSegment::create([
            'job_id' => $job->id,
            'idx' => $segment->idx + 1,
            'start_ms' => $midMs + 1,
            'end_ms' => $segment->end_ms,
            'text' => $second,
            'edited' => true,
        ]);
        $this->resequence($job);

        return response()->json(['ok' => true, 'id' => $new->id]);
    }

    public function mergeSegment(CaptionJob $job, CaptionSegment $segment)
    {
        $this->authorizeJob($job);
        abort_unless($segment->job_id === $job->id, 404);

        $next = CaptionSegment::where('job_id', $job->id)->where('idx', $segment->idx + 1)->first();
        if (!$next) {
            return response()->json(['error' => 'no_next'], 422);
        }
        $segment->update([
            'text' => trim($segment->text . ' ' . $next->text),
            'end_ms' => $next->end_ms,
            'edited' => true,
        ]);
        $next->delete();
        $this->resequence($job);

        return response()->json(['ok' => true]);
    }

    public function deleteSegment(CaptionJob $job, CaptionSegment $segment)
    {
        $this->authorizeJob($job);
        abort_unless($segment->job_id === $job->id, 404);
        $segment->delete();
        $this->resequence($job);
        return response()->json(['ok' => true]);
    }

    public function consent(Request $request)
    {
        $user = Auth::user();
        $user->update(['ai_consent_at' => now()]);
        return response()->json(['ok' => true, 'ai_consent_at' => $user->ai_consent_at]);
    }

    protected function authorizeJob(CaptionJob $job): void
    {
        abort_unless($job->user_id === Auth::id(), 404);
    }

    protected function resequence(CaptionJob $job): void
    {
        $i = 0;
        foreach (CaptionSegment::where('job_id', $job->id)->orderBy('start_ms')->orderBy('id')->get() as $s) {
            $s->update(['idx' => $i++]);
        }
    }
}
