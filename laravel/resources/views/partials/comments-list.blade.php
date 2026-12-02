{{-- resources/views/partials/comments-list.blade.php --}}
@props([
    'comments' => [],
    'pagination' => null,
    'filters' => ['all' => 'All', 'unanswered' => 'Unanswered', 'replied' => 'Replied'],
    'currentFilter' => 'all',
    'loadMoreUrl' => null,
    'containerId' => 'comments-list',
    'showFilters' => true,
    'showVideoIcon' => true,
    'maxDepth' => 1,
    'currentUser' => null,
])

<div id="{{ $containerId }}" class="comments-container">
    @if ($showFilters)
        <div class="comments-toolbar" style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:16px;align-items:center;">
            <select id="{{ $containerId }}-filter" class="studio-select" style="min-width:180px;padding:8px 10px;border:1px solid var(--line);border-radius:10px;background:var(--surface);font-size:13px;">
                @foreach ($filters as $key => $label)
                    <option value="{{ $key }}" {{ $currentFilter === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="comments-list" id="{{ $containerId }}-list" style="display:flex;flex-direction:column;gap:12px;max-height:70vh;overflow-y:auto;">
        @if (count($comments) === 0)
            <div class="comments-empty" style="text-align:center;color:var(--muted);padding:40px 12px;">
                No comments found.
            </div>
        @else
            @foreach ($comments as $comment)
                @include('partials.comment-thread', [
                    'comment' => $comment,
                    'depth' => 0,
                    'maxDepth' => $maxDepth ?? 1,
                    'currentUser' => $currentUser ?? null,
                    'videoId' => $comment['video_id'] ?? null,
                    'showVideoIcon' => $showVideoIcon ?? true,
                ])
            @endforeach
        @endif
    </div>

    @if ($pagination && $pagination['last_page'] > 1)
        <div class="comments-pagination" id="{{ $containerId }}-pagination" style="display:flex;justify-content:center;gap:8px;margin-top:16px;">
            @if ($pagination['current_page'] > 1)
                <button type="button" class="pagination-btn" data-page="{{ $pagination['current_page'] - 1 }}" style="padding:6px 12px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font-size:12px;cursor:pointer;">
                    Previous
                </button>
            @endif
            @for ($i = 1; $i <= $pagination['last_page']; $i++)
                @if ($i === 1 || $i === $pagination['last_page'] || ($i >= $pagination['current_page'] - 1 && $i <= $pagination['current_page'] + 1))
                    <button type="button" class="pagination-btn {{ $i === $pagination['current_page'] ? 'active' : '' }}" data-page="{{ $i }}" style="padding:6px 12px;border:1px solid {{ $i === $pagination['current_page'] ? 'var(--blue)' : 'var(--line)' }};border-radius:8px;background:{{ $i === $pagination['current_page'] ? 'var(--blue)' : 'var(--surface)' }};color:{{ $i === $pagination['current_page'] ? '#fff' : 'var(--ink)' }};font-size:12px;cursor:pointer;">
                        {{ $i }}
                    </button>
                @elseif ($i === $pagination['current_page'] - 2 || $i === $pagination['current_page'] + 2)
                    <span style="padding:6px 8px;color:var(--muted);">...</span>
                @endif
            @endfor
            @if ($pagination['current_page'] < $pagination['last_page'])
                <button type="button" class="pagination-btn" data-page="{{ $pagination['current_page'] + 1 }}" style="padding:6px 12px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font-size:12px;cursor:pointer;">
                    Next
                </button>
            @endif
        </div>
    @endif
</div>