{{-- resources/views/partials/comment-thread.blade.php --}}
@props([
    'comment' => null,
    'depth' => 0,
    'maxDepth' => 1,
    'currentUser' => null,
    'videoId' => null,
    'showVideoIcon' => true,
])

<?php
$isOwn = !empty($comment['is_own']);
$replyToName = $comment['reply_to_name'] ?? null;

$publishedAt = $comment['published_at'] ?? null;
$timeAgo = $comment['time'] ?? ($publishedAt ? \Carbon\Carbon::parse($publishedAt)->diffForHumans() : 'Recently');
$likeCount = $comment['like_count'] ?? 0;
$canReply = $comment['can_reply'] ?? true;
$videoId = $comment['video_id'] ?? null;

$commentId = $comment['comment_id'] ?? $comment['id'] ?? null;
$authorName = $comment['author'] ?? $comment['author_name'] ?? 'YouTube Viewer';
$textDisplay = $comment['text_display'] ?? $comment['text'] ?? '';
$textOriginal = $comment['text_original'] ?? $comment['text'] ?? '';
$authorAvatarUrl = $comment['author_avatar_url'] ?? null;

$initialsOf = function ($name) {
    $parts = array_filter(explode(' ', trim((string) $name)));
    if (count($parts) >= 2) {
        return strtoupper(mb_substr(reset($parts), 0, 1) . mb_substr(end($parts), 0, 1));
    }
    return strtoupper(mb_substr($parts[0] ?? 'U', 0, 2));
};
?>

<article class="comment-thread depth-{{ $depth }} {{ $isOwn ? 'is-own' : '' }}"
         data-comment-id="{{ $commentId }}"
         data-parent-id="{{ $comment['parent_id'] ?? '' }}"
         data-video-id="{{ $videoId }}">
    <div class="comment-main">
        <div class="comment-avatar-wrapper">
            <div class="comment-avatar {{ $isOwn ? 'is-own' : '' }}">
                @if (!empty($authorAvatarUrl))
                    <img src="{{ $authorAvatarUrl }}" alt="" class="comment-avatar-img" loading="lazy"
                         onerror="this.style.display='none'; this.parentNode.classList.add('no-img');">
                @else
                    <span class="comment-avatar-initials">{{ $initialsOf($authorName) }}</span>
                @endif
            </div>
        </div>
        <div class="comment-body">
            <div class="comment-toprow">
                <strong class="author-name">{{ $authorName }}</strong>
                <time class="comment-time" datetime="{{ $publishedAt }}" data-tooltip="{{ $publishedAt }}">{{ $timeAgo }}</time>
                @if ($replyToName)
                    <span class="reply-to-label" data-tooltip="Replying to @{{ $replyToName }}">@ {{ $replyToName }}</span>
                @endif
                @if ($isOwn)<span class="own-badge">You</span>@endif

                <div class="comment-actions">
                    <button type="button" class="comment-action like-btn" data-comment-id="{{ $commentId }}" data-tooltip="Like">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                        <span class="like-count">{{ $likeCount }}</span>
                    </button>
                    @if ($canReply && $depth < $maxDepth)
                        <button type="button" class="comment-action reply-btn" data-comment-id="{{ $commentId }}" data-tooltip="Reply">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            <span>Reply</span>
                        </button>
                    @endif
                    @if ($showVideoIcon && $videoId)
                        <button type="button" class="comment-action open-video-btn" data-video-id="{{ $videoId }}" data-comment-id="{{ $commentId }}" data-tooltip="Open video">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="#FF0000"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8zM9.6 15.6V8.4l6.2 3.6-6.2 3.6z"/></svg>
                        </button>
                    @endif
                </div>
            </div>

            <div class="comment-text" data-text-original="{{ e($textOriginal) }}">{{ $textDisplay }}</div>

            @if ($canReply && $depth < $maxDepth)
                <div class="reply-box" hidden>
                    <div class="reply-input-wrapper">
                        <div class="reply-avatar-wrapper">
                            <div class="reply-avatar is-own">{{ $initialsOf($currentUser?->name ?? 'U') }}</div>
                        </div>
                        <div class="reply-input-container">
                            <textarea class="reply-textarea" placeholder="Write a reply..." rows="2" maxlength="2000"></textarea>
                            <div class="reply-actions">
                                <span class="char-count">0/2000</span>
                                <button type="button" class="reply-cancel-btn">Cancel</button>
                                <button type="button" class="reply-submit-btn" data-comment-id="{{ $commentId }}">Reply</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if (!empty($comment['replies']))
        @php $replies = $comment['replies']; $initialReplies = 2; $extraCount = max(0, count($replies) - $initialReplies); @endphp
        <div class="comment-replies" data-parent-id="{{ $commentId }}">
            <div class="replies-list">
                @foreach ($replies as $idx => $reply)
                    <div class="reply-item {{ $idx >= $initialReplies ? 'reply-extra' : '' }}" @if ($idx >= $initialReplies) hidden @endif>
                        @include('partials.comment-thread', [
                            'comment' => $reply,
                            'depth' => $depth + 1,
                            'maxDepth' => $maxDepth,
                            'currentUser' => $currentUser,
                            'videoId' => $videoId,
                            'showVideoIcon' => $showVideoIcon,
                        ])
                    </div>
                @endforeach
            </div>
            @if ($extraCount > 0)
                <button type="button" class="show-more-replies" data-count="{{ $extraCount }}" data-expanded="0">
                    View {{ $extraCount }} more {{ $extraCount === 1 ? 'reply' : 'replies' }}
                </button>
            @endif
        </div>
    @endif
</article>
