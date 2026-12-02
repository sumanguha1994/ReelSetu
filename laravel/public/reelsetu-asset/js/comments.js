// resources/js/comments.js
// Reusable comments module for ReelSetu

class CommentsManager {
    constructor(options = {}) {
        this.containerId = options.containerId || 'comments-list';
        this.listId = `${this.containerId}-list`;
        this.filterId = `${this.containerId}-filter`;
        this.paginationId = `${this.containerId}-pagination`;
        this.currentFilter = options.currentFilter || 'all';
        this.currentPage = 1;
        this.isLoading = false;
        this.hasMore = true;
        this.maxDepth = options.maxDepth || 1;
        this.showVideoIcon = options.showVideoIcon !== false;
        this.baseUrl = options.baseUrl || '/reelsetu';
        this.csrfToken = options.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
        
        this.init();
    }

    init() {
        this.bindFilter();
        this.bindPagination();
        this.bindInfiniteScroll();
        this.bindReplyButtons();
        this.bindLikeButtons();
        this.bindOpenVideoButtons();
    }

    bindFilter() {
        const filterEl = document.getElementById(this.filterId);
        if (filterEl) {
            filterEl.addEventListener('change', (e) => {
                this.currentFilter = e.target.value;
                this.currentPage = 1;
                this.loadComments();
            });
        }
    }

    bindPagination() {
        const paginationEl = document.getElementById(this.paginationId);
        if (paginationEl) {
            paginationEl.addEventListener('click', (e) => {
                const btn = e.target.closest('.pagination-btn');
                if (btn && btn.dataset.page) {
                    this.currentPage = parseInt(btn.dataset.page);
                    this.loadComments();
                }
            });
        }
    }

    bindInfiniteScroll() {
        const listEl = document.getElementById(this.listId);
        if (listEl) {
            listEl.addEventListener('scroll', () => {
                if (listEl.scrollTop + listEl.clientHeight >= listEl.scrollHeight - 200) {
                    this.loadMore();
                }
            });
        }
    }

    bindReplyButtons() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.reply-btn');
            if (btn) {
                this.openReplyBox(btn);
            }
        });
    }

    bindLikeButtons() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.like-btn');
            if (btn) {
                this.toggleLike(btn);
            }
        });
    }

    bindOpenVideoButtons() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.open-video-btn');
            if (btn) {
                const videoId = btn.dataset.videoId;
                const commentId = btn.dataset.commentId;
                this.openVideoDrawer(videoId, commentId);
            }
        });
    }

    async loadComments(page = 1, append = false) {
        if (this.isLoading) return;
        this.isLoading = true;

        const listEl = document.getElementById(this.listId);
        if (!listEl) return;

        if (!append) {
            listEl.innerHTML = '<div class="comments-loading">Loading comments...</div>';
        } else {
            this.showLoadingIndicator(listEl);
        }

        try {
            const params = new URLSearchParams({
                page: page,
                filter: this.currentFilter,
            });

            const res = await fetch(`${this.baseUrl}/studio/comments?${params}`, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });

            const data = await res.json();

            if (data.error) {
                throw new Error(data.error);
            }

            this.hasMore = data.pagination && page < data.pagination.last_page;
            this.currentPage = page;

            const html = data.comments.map(c => this.renderCommentThread(c)).join('');

            if (append) {
                this.removeLoadingIndicator(listEl);
                listEl.insertAdjacentHTML('beforeend', html);
            } else {
                listEl.innerHTML = html;
            }

            this.updatePagination(data.pagination);
            this.bindNewElements();

        } catch (e) {
            console.error('Failed to load comments', e);
            if (!append) {
                listEl.innerHTML = '<div class="comments-error">Failed to load comments. <button class="retry-btn" onclick="window.commentsManager?.loadComments()">Retry</button></div>';
            }
        } finally {
            this.isLoading = false;
        }
    }

    loadMore() {
        if (this.hasMore && !this.isLoading) {
            this.loadComments(this.currentPage + 1, true);
        }
    }

    renderCommentThread(comment) {
        return `<div class="comment-thread${comment.is_own ? ' is-own' : ''}" data-comment-id="${comment.id}" data-video-id="${comment.video_id || ''}">
            <div class="comment-main">
                <div class="comment-avatar-wrapper">
                    <div class="comment-avatar${comment.is_own ? ' is-own' : ''}">
                        ${comment.author_avatar_url 
                            ? `<img src="${this.escapeHtml(comment.author_avatar_url)}" alt="" class="comment-avatar-img" loading="lazy">`
                            : `<span class="comment-avatar-initials">${this.getInitials(comment.author_name)}</span>`
                        }
                    </div>
                </div>
                <div class="comment-body">
                    <div class="comment-header">
                        <div class="comment-author">
                            <strong class="author-name">${this.escapeHtml(comment.author_name)}</strong>
                            ${comment.is_own ? '<span class="own-badge" title="Your comment">You</span>' : ''}
                        </div>
                        <div class="comment-meta">
                            <time class="comment-time" datetime="${comment.published_at || ''}" title="${comment.published_at || ''}">${comment.time || 'Recently'}</time>
                            ${comment.reply_to_name ? `<span class="reply-to-label" title="Replying to @${this.escapeHtml(comment.reply_to_name)}">@${this.escapeHtml(comment.reply_to_name)}</span>` : ''}
                        </div>
                    </div>
                    <div class="comment-text" data-text-original="${this.escapeHtml(comment.text_original || '')}">
                        ${comment.text_display || ''}
                    </div>
                    <div class="comment-actions">
                        <button type="button" class="comment-action like-btn" data-comment-id="${comment.id}" title="Like (${comment.like_count || 0})">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                            <span class="like-count">${comment.like_count || 0}</span>
                        </button>
                        <button type="button" class="comment-action reply-btn" data-comment-id="${comment.id}" data-platform="youtube" title="Reply">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            <span>Reply</span>
                        </button>
                        ${comment.video_id ? `<button type="button" class="comment-action open-video-btn" data-video-id="${comment.video_id}" data-comment-id="${comment.id}" title="Open video on YouTube">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="#FF0000"><path d="M19.615 3.184c-3.604-.246-11.631-.245-15.23 0-3.897.266-4.356 2.62-4.385 8.816.029 6.185.484 8.549 4.385 8.816 3.6.245 11.626.246 15.23 0 3.897-.266 4.356-2.62 4.385-8.816-.029-6.185-.484-8.549-4.385-8.816zm-10.615 12.816v-8l8 3.993-8 4.007z"/></svg>
                        </button>` : ''}
                    </div>
                </div>
            </div>
            ${comment.replies && comment.replies.length > 0 ? this.renderReplies(comment.replies) : ''}
        </div>`;
    }

    renderReplies(replies) {
        return `<div class="comment-replies">
            <div class="replies-connector"></div>
            <div class="replies-list">
                ${replies.map(r => this.renderReply(r)).join('')}
            </div>
        </div>`;
    }

    renderReply(reply) {
        return `<div class="comment-thread is-reply${reply.is_own ? ' is-own' : ''}" data-comment-id="${reply.id}" data-parent-id="${reply.parent_id || ''}" data-video-id="${reply.video_id || ''}">
            <div class="comment-main">
                <div class="comment-avatar-wrapper">
                    <div class="comment-avatar${reply.is_own ? ' is-own' : ''}">
                        ${reply.author_avatar_url 
                            ? `<img src="${this.escapeHtml(reply.author_avatar_url)}" alt="" class="comment-avatar-img" loading="lazy">`
                            : `<span class="comment-avatar-initials">${this.getInitials(reply.author_name)}</span>`
                        }
                    </div>
                </div>
                <div class="comment-body">
                    <div class="comment-header">
                        <div class="comment-author">
                            <strong class="author-name">${this.escapeHtml(reply.author_name)}</strong>
                            ${reply.is_own ? '<span class="own-badge" title="Your reply">You</span>' : ''}
                        </div>
                        <div class="comment-meta">
                            <time class="comment-time" datetime="${reply.published_at || ''}" title="${reply.published_at || ''}">${reply.time || 'Recently'}</time>
                            ${reply.reply_to_name ? `<span class="reply-to-label" title="Replying to @${this.escapeHtml(reply.reply_to_name)}">@${this.escapeHtml(reply.reply_to_name)}</span>` : ''}
                        </div>
                    </div>
                    <div class="comment-text" data-text-original="${this.escapeHtml(reply.text_original || '')}">
                        ${reply.text_display || ''}
                    </div>
                    <div class="comment-actions">
                        <button type="button" class="comment-action like-btn" data-comment-id="${reply.id}" title="Like (${reply.like_count || 0})">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                            <span class="like-count">${reply.like_count || 0}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>`;
    }

    bindNewElements() {
        this.bindReplyButtons();
        this.bindLikeButtons();
        this.bindOpenVideoButtons();
    }

    updatePagination(pagination) {
        const el = document.getElementById(this.paginationId);
        if (!el || !pagination) return;
        
        if (pagination.last_page <= 1) {
            el.innerHTML = '';
            return;
        }

        let html = '';
        const { current_page, last_page } = pagination;
        
        if (current_page > 1) {
            html += `<button class="pagination-btn" data-page="${current_page - 1}" style="padding:6px 12px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font-size:12px;cursor:pointer;">Previous</button>`;
        }
        
        for (let i = 1; i <= last_page; i++) {
            if (i === 1 || i === last_page || (i >= current_page - 1 && i <= current_page + 1)) {
                html += `<button class="pagination-btn ${i === current_page ? 'active' : ''}" data-page="${i}" style="padding:6px 12px;border:1px solid ${i === current_page ? 'var(--blue)' : 'var(--line)'};border-radius:8px;background:${i === current_page ? 'var(--blue)' : 'var(--surface)'};color:${i === current_page ? '#fff' : 'var(--ink)'};font-size:12px;cursor:pointer;">${i}</button>`;
            } else if (i === current_page - 2 || i === current_page + 2) {
                html += '<span style="padding:6px 8px;color:var(--muted);">...</span>';
            }
        }
        
        if (current_page < last_page) {
            html += `<button class="pagination-btn" data-page="${current_page + 1}" style="padding:6px 12px;border:1px solid var(--line);border-radius:8px;background:var(--surface);color:var(--ink);font-size:12px;cursor:pointer;">Next</button>`;
        }
        
        el.innerHTML = html;
    }

    async toggleLike(btn) {
        const commentId = btn.dataset.commentId;
        if (!commentId) return;

        // YouTube Data API v3 has no "like comment" endpoint, so this is a local
        // UI toggle only (no server call, no error). Persisting likes per user is
        // not possible with the official API.
        const countEl = btn.querySelector('.like-count');
        const currentCount = parseInt(countEl?.textContent || '0', 10) || 0;
        const liked = btn.classList.toggle('liked');
        if (countEl) {
            countEl.textContent = liked ? currentCount + 1 : Math.max(0, currentCount - 1);
        }
    }

    async openReplyBox(btn) {
        const commentId = btn.dataset.commentId;
        const platform = btn.dataset.platform || 'youtube';

        // Find the comment thread element
        const threadEl = btn.closest('.comment-thread');
        if (!threadEl) return;

        // Reply box rendered by Blade inside this thread?
        let replyBox = threadEl.querySelector('.reply-box');

        if (replyBox) {
            const isHidden = replyBox.hasAttribute('hidden');
            if (isHidden) {
                // bind once
                if (!replyBox.dataset.bound) {
                    this.bindReplyBoxEvents(replyBox, commentId, true);
                    replyBox.dataset.bound = '1';
                }
                replyBox.removeAttribute('hidden');
                replyBox.style.display = '';
                const textarea = replyBox.querySelector('.reply-textarea');
                if (textarea) setTimeout(() => textarea.focus(), 0);
            } else {
                this.hideReplyBox(replyBox);
            }
            return;
        }

        // Fallback: create reply box dynamically
        this.createReplyBox(threadEl, commentId, platform);
    }

    hideReplyBox(replyBox) {
        if (replyBox.dataset.bound) {
            // Blade box: keep in DOM, just hide
            replyBox.setAttribute('hidden', '');
            replyBox.style.display = '';
        } else {
            replyBox.remove();
        }
    }

    createReplyBox(threadEl, commentId, platform) {
        const replyBox = document.createElement('div');
        replyBox.className = 'reply-box';
        replyBox.innerHTML = `
            <div class="reply-input-wrapper">
                <div class="reply-avatar-wrapper">
                    <div class="reply-avatar is-own">${this.getInitials(window.currentUserName || 'U')}</div>
                </div>
                <div class="reply-input-container">
                    <textarea class="reply-textarea" placeholder="Write a reply..." rows="2" maxlength="2000"></textarea>
                    <div class="reply-actions">
                        <span class="char-count">0/2000</span>
                        <button type="button" class="reply-cancel-btn">Cancel</button>
                        <button type="button" class="reply-submit-btn" data-comment-id="${this.escapeHtml(commentId)}" data-platform="${this.escapeHtml(platform)}">Reply</button>
                    </div>
                </div>
            </div>
        `;

        const commentBody = threadEl.querySelector('.comment-body');
        commentBody.appendChild(replyBox);

        this.bindReplyBoxEvents(replyBox, commentId, false);
        const textarea = replyBox.querySelector('.reply-textarea');
        if (textarea) textarea.focus();
    }

    bindReplyBoxEvents(replyBox, commentId, isPersistent) {
        const textarea = replyBox.querySelector('.reply-textarea');
        const cancelBtn = replyBox.querySelector('.reply-cancel-btn');
        const submitBtn = replyBox.querySelector('.reply-submit-btn');
        const charCount = replyBox.querySelector('.char-count');

        if (textarea) {
            textarea.addEventListener('input', () => {
                if (charCount) charCount.textContent = `${textarea.value.length}/2000`;
            });
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', () => {
                this.hideReplyBox(replyBox);
            });
        }

        if (submitBtn) {
            submitBtn.addEventListener('click', async () => {
                const text = textarea ? textarea.value.trim() : '';
                const cid = submitBtn.dataset.commentId || commentId;
                const platform = submitBtn.dataset.platform || 'youtube';

                if (!text) return;

                submitBtn.disabled = true;
                const originalLabel = submitBtn.textContent;
                submitBtn.textContent = 'Posting...';

                try {
                    const res = await fetch(`${this.baseUrl}/comments/${cid}/reply`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ text, platform })
                    });

                    const data = await res.json();

                    if (res.ok) {
                        if (textarea) textarea.value = '';
                        if (charCount) charCount.textContent = '0/2000';
                        this.hideReplyBox(replyBox);
                        this.loadComments(1, false);
                    } else {
                        alert(data.message || 'Failed to post reply');
                    }
                } catch (e) {
                    console.error('Reply failed', e);
                    alert('Error: ' + e.message);
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalLabel;
                }
            });
        }
    }

    openVideoDrawer(videoId, commentId = null) {
        // Dispatch custom event for video drawer
        window.dispatchEvent(new CustomEvent('openVideoDrawer', {
            detail: { videoId, commentId }
        }));
    }

    showLoadingIndicator(container) {
        const indicator = document.createElement('div');
        indicator.className = 'comments-load-more-indicator';
        indicator.style.cssText = 'padding:16px;text-align:center;color:var(--muted);';
        indicator.textContent = 'Loading more...';
        container.appendChild(indicator);
    }

    removeLoadingIndicator(container) {
        const indicator = container.querySelector('.comments-load-more-indicator');
        if (indicator) indicator.remove();
    }

    getInitials(name) {
        const parts = (name || 'U').trim().split(/\s+/).filter(Boolean);
        if (parts.length >= 2) {
            return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
        }
        return parts[0] ? parts[0].substring(0, 2).toUpperCase() : 'U';
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Auto-initialize on DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
    // Initialize a manager for every comments list container (e.g. dashboard: commentList-list)
    document.querySelectorAll('.comments-list[id$="-list"]').forEach(listEl => {
        const containerId = listEl.id.replace(/-list$/, '');
        if (!window[`commentsManager_${containerId}`]) {
            window[`commentsManager_${containerId}`] = new CommentsManager({
                containerId: containerId,
                baseUrl: '/reelsetu',
                csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
            });
        }
    });
});

// Export for manual initialization
window.CommentsManager = CommentsManager;