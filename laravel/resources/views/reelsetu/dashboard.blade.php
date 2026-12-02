{{-- Include this view from a layout that provides @stack('styles') and @yield('content'). --}}
@extends('layouts.app')

@push('styles')
    <link rel="manifest" href="{{ asset('reelsetu-asset/manifest.json') }}">
    <link rel="icon" href="{{ asset('reelsetu-asset/assets/icon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('reelsetu-asset/assets/style.css') }}?v=31">
    <link rel="stylesheet" href="{{ asset('reelsetu-asset/assets/studio.css') }}?v=31">

@endpush

@section('content')

    <main class="app-shell">
        <header class="topbar">
            <div class="topbar-main">
                {{-- Left: Brand --}}
                <div class="brand">
                    <div class="brand-mark" aria-hidden="true">▶</div>
                    <div class="brand-text">
                        <h1>{{ __('dashboard.app_name') }}</h1>
                        <p>{{ __('dashboard.tagline') }} <span>✨</span></p>
                    </div>
                </div>

                {{-- Center: Language switcher + support/plan icons on the same row --}}
                <div class="topbar-center">
                    <div class="locale-switcher" aria-label="Language">
                        @foreach(['en' => 'EN', 'bn' => 'বাং', 'hi' => 'हिं', 'hinglish' => 'HL', 'benglish' => 'বেঁ'] as $code => $label)
                            <a href="{{ route('locale.switch', $code) }}"
                               class="locale-option {{ app()->getLocale() === $code ? 'active' : '' }}"
                               data-tooltip="{{ $code }}">{{ $label }}</a>
                        @endforeach
                    </div>
                    <div class="topbar-icons">
                        @if(config('support.upi_id'))
                            <button type="button" class="topbar-icon-btn" id="coffeeBtn" data-tooltip="{{ __('dashboard.tooltip_coffee') }}" aria-label="{{ __('dashboard.tooltip_coffee') }}">☕</button>
                        @endif
                        <button type="button" class="topbar-icon-btn" id="devNoteBtn" data-tooltip="{{ __('dashboard.tooltip_note') }}" aria-label="{{ __('dashboard.tooltip_note') }}">💬</button>
                        <button type="button" class="topbar-icon-btn plans-btn" id="plansBtn" data-tooltip="{{ __('dashboard.tooltip_plans') }}" aria-label="{{ __('dashboard.tooltip_plans') }}">💰<span class="plans-label">{{ __('dashboard.plans_label') }}</span></button>
                    </div>
                </div>

                {{-- Right: User Profile Chip --}}
                <div class="user-chip" style="position: relative;">
                    <button type="button" id="userChipBtn" aria-expanded="false" aria-haspopup="true" class="user-chip-btn">
                        @php
                            $avatar = auth()->user()->avatar;
                            $avatarUrl = $avatar && !str_starts_with($avatar, 'http') ? asset('storage/' . $avatar) : $avatar;
                            $name = trim(auth()->user()->name ?? 'User');
                            $nameParts = array_filter(explode(' ', $name));
                            $initial = '';
                            if (count($nameParts) >= 2) {
                                $first = reset($nameParts);
                                $last = end($nameParts);
                                $initial = strtoupper(($first[0] ?? 'U') . ($last[0] ?? 'U'));
                            } elseif (count($nameParts) === 1) {
                                $first = reset($nameParts);
                                $initial = strtoupper(substr($first, 0, 2));
                            } else {
                                $initial = 'U';
                            }
                        @endphp

                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="{{ auth()->user()->name }}" referrerpolicy="no-referrer"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';"
                                class="user-avatar-img">
                        @endif

                        <div class="user-avatar-fallback" style="display: {{ $avatarUrl ? 'none' : 'grid' }};">
                            {{ $initial }}
                        </div>

                        <span class="user-chip-name">{{ auth()->user()->name }}</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            style="color: var(--muted); flex-shrink: 0;">
                            <path d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    {{-- Keep your existing #userDropdown menu right here --}}
                    <div id="userDropdown" class="user-dropdown" role="menu"
                        style="position: absolute; top: calc(100% + 8px); right: 0; min-width: 240px; background: var(--surface); border: 1px solid var(--line); border-radius: 16px; box-shadow: var(--shadow); padding: 8px; display: none; z-index: 100; animation: slideIn .2s ease;">
                        <div style="padding: 12px; border-bottom: 1px solid var(--line);">
                            <div style="font-weight: 600; color: var(--ink); font-size: 14px;">{{ auth()->user()->email }}
                            </div>
                            <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">Registration
                                #{{ auth()->user()->registration_no }}</div>
                        </div>
                        <div style="padding: 12px; border-bottom: 1px solid var(--line);">
                            <div
                                style="font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px;">
                                Access Status</div>
                            <div style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                                @if (auth()->user()->is_forever_free)
                                    <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--green);"></span>
                                    <span style="color: var(--green); font-weight: 500;">Beta - Free forever</span>
                                @elseif (auth()->user()->trial_ends_at && auth()->user()->trial_ends_at->isFuture())
                                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #f59e0b;"></span>
                                    <span style="color: #f59e0b; font-weight: 500;">Trial ends in
                                        {{ auth()->user()->trial_ends_at->diffInDays(now(), false) }} day(s)</span>
                                @elseif (auth()->user()->activeSubscription()->exists())
                                    <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--blue);"></span>
                                    <span
                                        style="color: var(--blue); font-weight: 500;">{{ auth()->user()->activeSubscription()->first()->plan }}
                                        plan active</span>
                                @else
                                    <span style="width: 8px; height: 8px; border-radius: 50%; background: #e74c3c;"></span>
                                    <span style="color: #e74c3c; font-weight: 500;">No active access</span>
                                @endif
                            </div>
                            @if (auth()->user()->trial_denied)
                                <div style="margin-top: 6px; font-size: 12px; color: var(--muted);">Free trial not available for
                                    this device/network</div>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                            @csrf
                            <button type="submit" role="menuitem"
                                style="width: 100%; text-align: left; padding: 10px 12px; background: transparent; border: 0; border-radius: 10px; font: inherit; color: #e74c3c; cursor: pointer; display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 13px; transition: background .18s ease;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" style="flex-shrink: 0;">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <polyline points="16 17 21 12 16 7" />
                                    <line x1="21" y1="12" x2="9" y2="12" />
                                </svg>
                                Logout
                            </button>
                        </form>
                    </div>

                </div>
            </div>

        </header>

        {{-- Developer note auto-popup (once) --}}
        <div class="mini-modal" id="devNoteModal" hidden>
            <div class="mini-modal-backdrop" data-close-mini></div>
            <div class="mini-modal-dialog" role="dialog" aria-modal="true" aria-label="{{ __('dashboard.note_title') }}">
                <div class="mini-modal-head">
                    <h3>{{ __('dashboard.note_title') }}</h3>
                    <button type="button" class="mini-modal-close" data-close-mini aria-label="Close">&times;</button>
                </div>
                <div class="mini-modal-body">
                    <p>{{ __('dashboard.note_p1') }}</p>
                    <p>{{ __('dashboard.note_p2') }}</p>
                    @if(config('plans.community.free'))
                        <p>{{ __('dashboard.note_p3_free') }}</p>
                    @else
                        <p>{{ __('dashboard.note_p3_paid', ['price' => config('support.community_price')]) }}</p>
                    @endif
                    <p>{{ __('dashboard.note_p4') }}</p>
                    @php
                        $hasEmail = (bool) config('support.email');
                        $hasPhone = (bool) config('support.phone');
                        $emailLink = $hasEmail ? '<a href="mailto:' . e(config('support.email')) . '">' . e(config('support.email')) . '</a>' : '';
                        $phoneLink = $hasPhone ? '<a href="https://wa.me/' . e(config('support.phone')) . '" target="_blank" rel="noopener">WhatsApp</a>' : '';
                    @endphp
                    @if($hasEmail && $hasPhone)
                        <p>{!! __('dashboard.note_contact_both', ['email' => $emailLink, 'phone' => $phoneLink]) !!}</p>
                    @elseif($hasEmail)
                        <p>{!! __('dashboard.note_contact_email', ['email' => $emailLink]) !!}</p>
                    @elseif($hasPhone)
                        <p>{!! __('dashboard.note_contact_phone', ['phone' => $phoneLink]) !!}</p>
                    @endif
                    <p>{{ __('dashboard.note_thanks') }}</p>
                    <div class="mini-modal-actions">
                        @if(config('support.upi_id'))
                            <button type="button" class="btn-secondary" id="noteCoffeeBtn">{{ __('dashboard.note_buy') }}</button>
                        @endif
                        <button type="button" class="btn-primary" id="noteJoinBtn">{{ __('dashboard.note_join') }}</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Coffee / support popup --}}
        <div class="mini-modal" id="coffeeModal" hidden>
            <div class="mini-modal-backdrop" data-close-mini></div>
            <div class="mini-modal-dialog" role="dialog" aria-modal="true" aria-label="{{ __('dashboard.support_title') }}">
                <div class="mini-modal-head">
                    <h3>{{ __('dashboard.support_title') }}</h3>
                    <button type="button" class="mini-modal-close" data-close-mini aria-label="Close">&times;</button>
                </div>
                <div class="mini-modal-body">
                    <p>{{ __('dashboard.support_line') }}</p>
                    @if(config('support.upi_id'))
                        <img src="{{ asset(config('support.qr_image')) }}" alt="UPI QR" class="support-qr" onerror="this.style.display='none'">
                        <div class="upi-row">
                            <code>{{ config('support.upi_id') }}</code>
                            <button type="button" class="btn-secondary" id="copyUpiBtn">{{ __('dashboard.support_copy') }}</button>
                        </div>
                        <a class="btn-primary" id="openUpiBtn"
                           href="upi://pay?pa={{ urlencode(config('support.upi_id')) }}&pn={{ urlencode(config('support.upi_name')) }}&cu=INR&tn={{ urlencode('ReelSetu coffee') }}">{{ __('dashboard.support_open_upi') }}</a>
                    @endif
                    <p class="mini-modal-note">{{ __('dashboard.support_note_only') }}</p>
                </div>
            </div>
        </div>

        {{-- Plans popup --}}
        <div class="mini-modal" id="plansModal" hidden>
            <div class="mini-modal-backdrop" data-close-mini></div>
            <div class="mini-modal-dialog" role="dialog" aria-modal="true" aria-label="{{ __('dashboard.plans_title') }}">
                <div class="mini-modal-head">
                    <h3>{{ __('dashboard.plans_title') }}</h3>
                    <button type="button" class="mini-modal-close" data-close-mini aria-label="Close">&times;</button>
                </div>
                <div class="mini-modal-body">
                    @php
                        $cur = config('plans.currency');
                        $status = auth()->check() ? app(App\Services\SubscriptionStatusService::class)->for(auth()->user()) : null;
                        $emailLink = config('support.email') ? '<a href="mailto:' . e(config('support.email')) . '">' . e(config('support.email')) . '</a>' : '';
                        $phoneLink = config('support.phone') ? '<a href="https://wa.me/' . e(config('support.phone')) . '" target="_blank" rel="noopener">WhatsApp</a>' : '';
                    @endphp
                    <div class="plans-grid">
                        @foreach(config('plans.plans') as $key => $plan)
                            @php $perVideo = $plan['videos'] > 0 ? round($plan['price'] / $plan['videos'], 2) : 0; @endphp
                            <div class="plan-card" data-tooltip="{{ __('dashboard.plans_per_video_tip', ['videos' => $plan['videos'], 'currency' => $cur, 'price' => $perVideo]) }}">
                                <strong>{{ __('dashboard.plans_plan_' . $key) }}</strong>
                                <span class="plan-price">{{ $cur }}{{ $plan['price'] }}</span>
                                <span class="plan-videos">{{ __('dashboard.plans_videos_count', ['count' => $plan['videos']]) }}{{ isset($plan['per']) ? ' / ' . __('dashboard.plans_per_' . $plan['per']) : '' }}</span>
                                <span class="plan-pervideo">{{ __('dashboard.plans_per_video', ['currency' => $cur, 'price' => $perVideo]) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <p class="mini-modal-note">{{ __('dashboard.plans_live_note') }}</p>

                    <div class="mini-modal-subhead">{{ __('dashboard.plans_how_limits') }}</div>
                    <ul class="plans-limits">
                        @foreach((array) __('dashboard.plans_limits') as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                        <li>{{ __('dashboard.plans_trial_cap', ['count' => (int) config('plans.trial_video_cap', 3)]) }}</li>
                    </ul>

                    <div class="mini-modal-subhead">{{ __('dashboard.plans_stages') }}</div>
                    <div class="stages-table">
                        @foreach((array) config('plans.stages', []) as $st)
                            <div class="stage-row">
                                <span class="stage-name">{{ __('dashboard.stage_' . strtolower($st['name'])) }}</span>
                                <span class="stage-range">{{ $st['max'] === null ? $st['min'] . '+' : $st['min'] . '-' . $st['max'] }}</span>
                                <span class="stage-access">{{ __('dashboard.access_' . $st['access']) }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if($status)
                        <div class="status-card" id="plansStatusCard" data-tooltip="{{ __('dashboard.plans_status_tip') }}">
                            <div class="mini-modal-subhead">{{ __('dashboard.plans_your_status') }}</div>
                            <div class="status-line">{{ __('dashboard.plans_registration', ['no' => $status['registration_no']]) }} · {{ __('dashboard.plans_stage_line', ['stage' => __('dashboard.stage_' . strtolower($status['stage'])), 'range' => $status['stage_range']]) }}</div>
                            <div class="status-line">
                                {{ __('dashboard.plans_access') }}:
                                @if($status['days_left'] === 'free_forever')
                                    {{ __('dashboard.plans_free_forever') }}
                                @else
                                    {{ __('dashboard.plans_days_left', ['count' => $status['days_left']]) }}
                                @endif
                            </div>
                            <div class="status-line">{{ __('dashboard.plans_videos_month', ['used' => $status['videos_used'], 'allowed' => $status['videos_allowed'] === 'unlimited' ? __('dashboard.plans_unlimited') : $status['videos_allowed']]) }}</div>
                            <div class="status-line">{{ __('dashboard.plans_daily_limit', ['count' => $status['daily_limit']]) }}</div>
                        </div>
                    @endif

                    @if($emailLink || $phoneLink)
                        <p class="mini-modal-note">
                            @if($emailLink && $phoneLink)
                                {!! __('dashboard.note_contact_both', ['email' => $emailLink, 'phone' => $phoneLink]) !!}
                            @elseif($emailLink)
                                {!! __('dashboard.note_contact_email', ['email' => $emailLink]) !!}
                            @else
                                {!! __('dashboard.note_contact_phone', ['phone' => $phoneLink]) !!}
                            @endif
                        </p>
                    @endif

                    <button type="button" class="btn-primary" disabled style="opacity:.6;cursor:not-allowed;">{{ __('dashboard.plans_payments_soon') }}</button>
                </div>
            </div>
        </div>

        {{-- Trial ended banner --}}
        @if (auth()->check() && !auth()->user()->hasActiveAccess() && !auth()->user()->is_disabled)
            <div class="trial-ended-banner"
                style="position: fixed; top: 0; left: 0; right: 0; background: linear-gradient(90deg, #fef3c7, #fde68a); border-bottom: 1px solid #fcd34d; padding: 12px 20px; z-index: 999; display: flex; align-items: center; justify-content: space-between; gap: 16px; animation: slideDown .3s ease;">
                <div style="display: flex; align-items: center; gap: 12px; color: #92400e;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        style="flex-shrink: 0;">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="12" y1="8" x2="12" y2="12" />
                        <line x1="12" y1="16" x2="12.01" y2="16" />
                    </svg>
                    <span style="font-weight: 500;">{{ __('dashboard.trial_ended') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.style.display='none'"
                    style="padding: 8px 16px; background: #92400e; color: white; border: 0; border-radius: 10px; font: 600 13px inherit; cursor: pointer;"> {{ __('dashboard.dismiss') }}</button>
            </div>
        @endif

        @php
            $toastTypes = [
                'success' => ['bg' => '#10b981', 'icon' => '✓'],
                'error' => ['bg' => '#ef4444', 'icon' => '✕'],
                'warning' => ['bg' => '#f59e0b', 'icon' => '!'],
            ];
        @endphp

        @foreach ($toastTypes as $type => $style)
            @if (session($type))
                <div id="pwa-toast" class="pwa-toast" style="--toast-accent: {{ $style['bg'] }};" onclick="closeToast()">
                    <div class="pwa-toast-icon">{{ $style['icon'] }}</div>
                    <div class="pwa-toast-text">{{ session($type) }}</div>
                    <div class="pwa-toast-progress"></div>
                </div>
            @endif
        @endforeach

        <section class="composer card" aria-labelledby="uploadTitle">
            <div class="mascot-panel">
                <div class="mascot">🤖</div>
                <div class="speech">{{ __('dashboard.speech') }} 😊</div>
                <div class="mascot-note">{{ __('dashboard.mascot_note') }} 💙</div>
            </div>
            <div class="upload-panel">
                <label class="dropzone" id="dropzone" for="videoInput">
                    <input id="videoInput" type="file" accept="video/mp4,video/quicktime,.mp4,.mov" hidden>
                    <span class="upload-icon">☁️⬆</span>
                    <strong id="uploadTitle">{{ __('dashboard.tap_upload') }}</strong>
                    <small id="fileHint">{{ __('dashboard.file_hint') }}</small>
                </label>
                <div class="video-preview" id="videoPreview">
                    <video id="previewVideo" controls playsinline></video>
                    <span class="preview-empty">🎬 {{ __('dashboard.preview') }}</span>
                    <button class="clear-video" id="clearVideo" aria-label="Remove video">×</button>
                </div>
            </div>
            <div class="composer-toolbar">
                <label class="field-inline"><span class="field-icon">🌐</span><span>{{ __('dashboard.language') }}:</span>
                    <select id="language">
                        <option>English</option>
                        <option>Bengali</option>
                        <option>Hindi</option>
                        <option>Hinglish</option>
                        <option>Benglish</option>
                    </select>
                </label>
                <label class="field-inline" for="subtitleStyle"><span class="field-icon">🎨</span><span>{{ __('dashboard.style') }}:</span>
                    <select id="subtitleStyle">
                        <optgroup label="Trending & Viral">
                            <option value="Modern" selected>Modern</option>
                            <option value="Bold Pop">Bold Pop (MrBeast)</option>
                            <option value="Word Highlight">Word Highlight (Hormozi)</option>
                            <option value="Karaoke">Karaoke Fill</option>
                        </optgroup>
                        <optgroup label="Creative">
                            <option value="Neon Glow">Neon Glow</option>
                            <option value="Boxed">Boxed Background</option>
                        </optgroup>
                    </select>
                </label>
                <div id="stylePreviewPill" class="style-preview-pill preview-Modern" aria-live="polite"
                    data-tooltip="Live caption preview" style="height: 38.4px;">
                    <span>Sample <b>Caption</b> ✨</span>
                </div>
                <button type="button" class="advanced-toggle" id="advancedToggle" aria-expanded="false" aria-controls="advancedOptions">
                    <span>⚙️ Advanced</span><span class="advanced-caret">▾</span>
                </button>
            </div>
            <div class="advanced-panel" id="advancedOptions" hidden>
                <label class="field-inline"><span class="field-icon">🏷️</span><span>Category:</span>
                    <select id="categorySelect">
                        <option value="22">People &amp; Blogs</option>
                    </select>
                </label>
                <label class="field-inline"><span class="field-icon">🖼️</span><span>Thumbnail:</span>
                    <input type="file" id="thumbnailInput" accept="image/png,image/jpeg">
                </label>
                <label class="field-inline" style="gap:6px;"><input type="checkbox" id="madeForKids"> Made for kids</label>
                <label class="field-inline" style="gap:6px;"><input type="checkbox" id="containsSynthetic"> Altered/synthetic content</label>
            </div>
            <div class="platform-row">
                <span class="row-label">{{ __('dashboard.platforms') }}:</span>
                @foreach([
                        'facebook' => ['label' => 'Facebook', 'icon' => 'f', 'class' => 'facebook', 'color' => '#1877f2'],
                        'instagram' => ['label' => 'Instagram', 'icon' => '◎', 'class' => 'instagram', 'color' => '#e4405f'],
                        'youtube' => ['label' => 'YouTube', 'icon' => '▶', 'class' => 'youtube', 'color' => '#ff0000']
                    ] as $key => $platform)
                    @php
                        $account = $connectedAccounts->firstWhere('provider', $key);
                        $hasAccount = (bool) $account;
                    @endphp

                    <div class="platform-item">
                        {{-- Main selectable platform pill --}}
                        <label class="platform {{ $hasAccount ? 'selected' : '' }}" data-provider="{{ $key }}">
                            <input type="checkbox" {{ $hasAccount ? 'checked' : '' }} value="{{ ucfirst($key) }}" {{ !$hasAccount ? 'disabled' : '' }}>
                            <span class="social {{ $platform['class'] }}">{{ $platform['icon'] }}</span>
                            <b>{{ $platform['label'] }}</b>
                            <span class="check">✓</span>
                        </label>

                        {{-- Compact Connect / Disconnect buttons directly underneath --}}
                        <div class="platform-actions">
                            @if ($hasAccount)
                                <a href="{{ route($key === 'youtube' ? 'connect.google' : 'meta.auth') }}"
                                    class="mini-action-btn connect" data-tooltip="Reconnect {{ $account->account_name }}">
                                    Reconnect
                                </a>
                                <button type="button" class="mini-action-btn disconnect disconnect-btn" data-provider="{{ $key }}"
                                    data-provider-id="{{ $account->provider_id }}">
                                    Disconnect
                                </button>
                            @else
                                <a href="{{ route($key === 'youtube' ? 'connect.google' : 'meta.auth') }}"
                                    class="mini-action-btn connect" style="--btn-color: {{ $platform['color'] }};">
                                    + Connect
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="caption-hashtags">
                <label class="caption-field"><span>{{ __('dashboard.caption') }}:</span><textarea id="caption" rows="2"
                        placeholder="{{ __('dashboard.caption_placeholder') }} ✨"></textarea></label>
                <div class="hashtag-field">
                    <span>{{ __('dashboard.hashtags') }}:</span>
                    <div class="tag-line" id="tagLine">
                        <button class="tag" type="button">#reels</button>
                        <button class="tag" type="button">#shorts</button>
                        <button class="tag" type="button">#viral</button>

                        {{-- Inline Pill Input (Hidden until + is clicked) --}}
                        <div id="inlineTagWrap" class="inline-tag-wrap" hidden>
                            <span class="hash-prefix">#</span>
                            <input type="text" id="inlineTagInput" placeholder="type tag..." maxlength="30"
                                autocomplete="off">
                            <button type="button" id="closeTagInput" aria-label="Cancel">&times;</button>
                        </div>

                        <button class="add-tag" id="addTag" type="button" aria-label="Add hashtag">+</button>
                    </div>
                </div>

            </div>
            <div class="publish-row">
                <label class="schedule-control"><span>🗓️</span><span>{{ __('dashboard.schedule') }}</span><input type="checkbox"
                        id="scheduleToggle"><i class="switch"></i></label>
                <input type="datetime-local" id="scheduleDate" class="schedule-date" hidden>
                <button class="publish-btn" id="publishBtn">🚀 <span>{{ __('dashboard.publish_now') }}</span></button>
            </div>
            <div class="publish-status" id="publishStatus" role="status" aria-live="polite"></div>
        </section>

        <section class="metrics-grid" aria-label="Views overview">
            <article class="metric-card total-card">
                <div class="metric-label">👁️ <span>{{ __('dashboard.total_views') }}</span></div>
                <strong id="totalViews">{{ $totalViews ?? '0' }}</strong><span class="growth" id="totalGrowth">{{ $totalGrowth ?? '↑ Live' }}</span>
                <div class="mini-bars">
                    @foreach($connectedAccounts as $account)
                        <i class="platform-{{ $account->provider }}"></i>
                    @endforeach
                    @if($connectedAccounts->isEmpty())
                        <i class="platform-none"></i><i class="platform-none"></i><i class="platform-none"></i><i class="platform-none"></i>
                    @endif
                </div>
            </article>
            <article class="metric-card">
                <div class="metric-platform">@include('partials.platform-icon', ['platform' => 'instagram', 'size' => 34]) {{ __('dashboard.instagram') }}</div>
                <strong>{{ $instagramViews ?? '48.2K' }}</strong><span
                    class="growth">{{ $instagramGrowth ?? '↑ +10%' }}</span>
            </article>
            <article class="metric-card youtube-card" id="youtubeCard" role="button" tabindex="0"
                data-tooltip="Click to view all uploaded videos" style="cursor: pointer;">
                <div class="metric-platform">@include('partials.platform-icon', ['platform' => 'youtube', 'size' => 34]) {{ __('dashboard.youtube') }}
                        <span class="video-count" id="videoCount" {{ $videoCount > 0 ? '' : 'hidden' }}>{{ $videoCount }} videos</span>
                </div>
                <strong id="youtubeViews">{{ $youtubeViews ?? '0' }}</strong><span class="growth" id="youtubeGrowth">{{ $youtubeGrowth ?? '↑ Live' }}</span>
            </article>
            <article class="metric-card">
                <div class="metric-platform">@include('partials.platform-icon', ['platform' => 'facebook', 'size' => 34]) {{ __('dashboard.facebook') }}</div>
                <strong>{{ $facebookViews ?? '25.5K' }}</strong><span class="growth">{{ $facebookGrowth ?? '↑ +8%' }}</span>
            </article>
        </section>

        <section class="card chart-card">
            <div class="section-heading" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px;">
                <h2>📈 {{ __('dashboard.views_trend') }} <span id="chartRangeLabel">({{ __('dashboard.last_7_days') }})</span></h2>

                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                    {{-- Platform Color Legend --}}
                    <div class="chart-legend" style="display: flex; align-items: center; gap: 12px; font-size: 12px; font-weight: 600;">
                        <span style="display: flex; align-items: center; gap: 5px; color: #ff0000;">
                            <i style="width: 10px; height: 10px; border-radius: 50%; background: #ff0000; display: inline-block;"></i> YouTube
                        </span>
                        <span style="display: flex; align-items: center; gap: 5px; color: #e4405f;">
                            <i style="width: 10px; height: 10px; border-radius: 50%; background: #e4405f; display: inline-block;"></i> Instagram
                        </span>
                        <span style="display: flex; align-items: center; gap: 5px; color: #1877f2;">
                            <i style="width: 10px; height: 10px; border-radius: 50%; background: #1877f2; display: inline-block;"></i> Facebook
                        </span>
                    </div>

                    <select id="viewFilter" aria-label="Views range">
                        <option value="7">{{ __('dashboard.last_7_days') }}</option>
                        <option value="14">{{ __('dashboard.last_14_days') }}</option>
                        <option value="30">{{ __('dashboard.last_30_days') }}</option>
                    </select>
                </div>
            </div>

            <div class="chart-wrap">
                <div class="y-labels"><span>10</span><span>5</span><span>0</span></div>
                <svg id="viewsChart" viewBox="0 0 700 150" preserveAspectRatio="none" role="img" aria-label="Platform views trend chart">
                    {{-- YouTube Line (Red) --}}
                    <path class="line-youtube" fill="none" stroke="#ff0000" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                    <g class="dots-youtube" fill="#ff0000"></g>

                    {{-- Instagram Line (Pink) --}}
                    <path class="line-instagram" fill="none" stroke="#e4405f" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                    <g class="dots-instagram" fill="#e4405f"></g>

                    {{-- Facebook Line (Blue) --}}
                    <path class="line-facebook" fill="none" stroke="#1877f2" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                    <g class="dots-facebook" fill="#1877f2"></g>
                </svg>
            </div>

            <div class="x-labels">
                <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
            </div>
        </section>

        <section class="card inbox-card">
            <div class="section-heading">
                <h2>💬 {{ __('dashboard.recent_comments') }}</h2><span class="inbox-count">{{ $commentsCount ?? 0 }} new</span>
            </div>

            {{-- Platform tabs --}}
            <div class="inbox-tabs" role="tablist" aria-label="Comment platforms">
                @foreach(['youtube' => __('dashboard.youtube'), 'facebook' => __('dashboard.facebook'), 'instagram' => __('dashboard.instagram')] as $p => $plabel)
                    <a class="inbox-tab {{ ($cplatform ?? 'youtube') === $p ? 'active' : '' }}"
                       role="tab"
                       data-platform="{{ $p }}"
                       href="{{ request()->fullUrlWithQuery(['cplatform' => $p]) }}">
                        @include('partials.platform-icon', ['platform' => $p, 'size' => 18, 'rounded' => 6])
                        <span>{{ $plabel }}</span>
                        <span class="inbox-tab-count">{{ $platformCounts[$p] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            @if (($cplatform ?? 'youtube') === 'youtube')
                @include('partials.comments-list', [
                    'comments' => $recentComments,
                    'filters' => ['all' => 'All', 'unanswered' => 'Unanswered', 'replied' => 'Replied'],
                    'currentFilter' => 'all',
                    'containerId' => 'commentList',
                    'showFilters' => true,
                    'showVideoIcon' => true,
                    'maxDepth' => 1,
                    'currentUser' => auth()->user(),
                ])
            @else
                <div class="inbox-empty">
                    @include('partials.platform-icon', ['platform' => $cplatform, 'size' => 40, 'rounded' => 12])
                    <p>No {{ ucfirst($cplatform) }} comments yet.</p>
                    <p class="inbox-empty-sub">Connect {{ ucfirst($cplatform) }} to sync comments into your inbox.</p>
                    <a class="inbox-empty-cta" href="{{ route('dashboard') }}">Go to connections</a>
                </div>
            @endif
            @if($connectedCount > 0)
                <p class="demo-note">{{ __('dashboard.live_note') }}</p>
            @else
                <p class="demo-note">{{ __('dashboard.demo_comments') }}</p>
            @endif
        </section>
        <footer>{{ __('dashboard.made_with') }}</footer>
    </main>

    {{-- YouTube Studio Modal --}}
    <div class="studio-modal" id="studioModal" hidden>
        <div class="studio-modal-backdrop" data-close-modal></div>
        <div class="studio-modal-dialog" role="dialog" aria-modal="true" aria-label="YouTube Studio">
            {{-- Sticky Header --}}
            <header class="studio-modal-header">
                <div class="studio-header-left">
                    <div id="studioChannelAvatar" class="studio-channel-avatar" style="width:48px;height:48px;border-radius:50%;background:#eef2fb;display:grid;place-items:center;font-weight:700;color:var(--blue);font-size:18px;"></div>
                    <div>
                        <h2 id="studioChannelName" style="margin:0;font-size:16px;font-weight:600;">YouTube Studio</h2>
                        <p id="studioChannelHandle" style="margin:0;font-size:12px;color:var(--muted);">Connect your channel</p>
                    </div>
                </div>
                <div class="studio-header-right">
                    <div class="studio-channel-switcher" style="display:none;">
                        <select id="studioChannelSelect" class="studio-select" style="min-width:180px;padding:6px 10px;border:1px solid var(--line);border-radius:10px;background:var(--surface);font-size:13px;"></select>
                    </div>
                    <button type="button" id="studioSyncBtn" class="studio-sync-btn" data-tooltip="Sync channel data">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                        <span>Sync</span>
                    </button>
                    <span id="studioLastSync" class="studio-last-sync"></span>
                    <button type="button" class="studio-modal-close" data-close-modal aria-label="Close" style="width:36px;height:36px;border-radius:50%;border:0;background:#f1f5f9;color:var(--ink);font-size:20px;cursor:pointer;display:grid;place-items:center;">&times;</button>
                </div>
            </header>

            {{-- Scope Warning Banner --}}
            <div id="studioScopeWarning" class="studio-scope-warning" hidden style="background:#fef3c7;border-bottom:1px solid #fde68a;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <div style="display:flex;align-items:center;gap:10px;color:#92400e;font-size:13px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span id="studioScopeWarningText">Missing analytics permission. Some tabs may not work.</span>
                </div>
                <button type="button" id="studioReconnectBtn" class="studio-btn studio-btn-secondary" style="padding:6px 12px;border:0;border-radius:8px;background:#fff;color:#92400e;border:1px solid #fde68a;font-weight:600;font-size:12px;cursor:pointer;white-space:nowrap;">{{ __('dashboard.reconnect_youtube') }}</button>
            </div>

            {{-- Tabs --}}
            <nav class="studio-tabs" role="tablist" aria-label="YouTube Studio tabs" style="display:flex;gap:4px;padding:0 16px;border-bottom:1px solid var(--line);overflow-x:auto;">
                <button class="studio-tab active" data-tab="overview" role="tab" aria-selected="true">{{ __('dashboard.tab_overview') }}</button>
                <button class="studio-tab" data-tab="videos" role="tab" aria-selected="false">{{ __('dashboard.tab_videos') }}</button>
                <button class="studio-tab" data-tab="audience" role="tab" aria-selected="false">{{ __('dashboard.tab_audience') }}</button>
                <button class="studio-tab" data-tab="traffic" role="tab" aria-selected="false">{{ __('dashboard.tab_traffic') }}</button>
                <button class="studio-tab" data-tab="comments" role="tab" aria-selected="false">{{ __('dashboard.tab_comments') }}</button>
                <button class="studio-tab" data-tab="shorts" role="tab" aria-selected="false">Shorts</button>
                <button class="studio-tab" data-tab="playlists" role="tab" aria-selected="false">Playlists</button>
                <button class="studio-tab" data-tab="revenue" role="tab" aria-selected="false">Revenue</button>
                <button class="studio-tab" data-tab="captions" role="tab" aria-selected="false">Captions</button>
                <button class="studio-tab" data-tab="live" role="tab" aria-selected="false">Live</button>
                <button class="studio-tab" data-tab="settings" role="tab" aria-selected="false">Settings</button>
                <button class="studio-tab" data-tab="sync" role="tab" aria-selected="false">{{ __('dashboard.tab_sync') }}</button>
            </nav>

            {{-- Tab Panels --}}
            <div class="studio-tab-panels" style="max-height:70vh;overflow-y:auto;">
                {{-- Overview Tab --}}
                <div class="studio-tab-panel active" id="tab-overview" role="tabpanel">
                    <div class="studio-section" id="overview-content">
                        <div class="studio-loading">{{ __('dashboard.loading_overview') }}</div>
                    </div>
                </div>

                {{-- Videos Tab --}}
                <div class="studio-tab-panel" id="tab-videos" role="tabpanel" hidden>
                    <div class="studio-section" id="videos-content">
                        <div class="videos-toolbar" style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:16px;align-items:center;">
                            <div class="videos-search" style="flex:1;min-width:200px;position:relative;">
                                <input type="text" id="videosSearch" placeholder="{{ __('dashboard.search_videos') }}" style="width:100%;padding:10px 14px 10px 40px;border:1px solid var(--line);border-radius:10px;background:var(--surface);font-size:13px;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                            </div>
                            <select id="videosFilterPrivacy" class="studio-select" style="min-width:140px;padding:8px 10px;border:1px solid var(--line);border-radius:10px;background:var(--surface);font-size:13px;">
                                <option value="all">{{ __('dashboard.filter_all') }}</option>
                                <option value="public">{{ __('dashboard.filter_public') }}</option>
                                <option value="private">{{ __('dashboard.filter_private') }}</option>
                                <option value="unlisted">{{ __('dashboard.filter_unlisted') }}</option>
                                <option value="scheduled">{{ __('dashboard.filter_scheduled') }}</option>
                            </select>
                            <select id="videosSort" class="studio-select" style="min-width:160px;padding:8px 10px;border:1px solid var(--line);border-radius:10px;background:var(--surface);font-size:13px;">
                                <option value="published_desc">{{ __('dashboard.sort_newest') }}</option>
                                <option value="published_asc">{{ __('dashboard.sort_oldest') }}</option>
                                <option value="views_desc">{{ __('dashboard.sort_most_viewed') }}</option>
                                <option value="likes_desc">{{ __('dashboard.sort_most_liked') }}</option>
                            </select>
                        </div>
                        <div class="videos-grid" id="videosGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;">
                            <div class="studio-loading">{{ __('dashboard.loading_videos') }}</div>
                        </div>
                        <div class="videos-pagination" id="videosPagination" style="display:flex;justify-content:center;gap:8px;margin-top:16px;"></div>
                    </div>
                </div>

                {{-- Audience Tab --}}
                <div class="studio-tab-panel" id="tab-audience" role="tabpanel" hidden>
                    <div class="studio-section" id="audience-content">
                        <div class="studio-loading">{{ __('dashboard.loading_audience') }}</div>
                    </div>
                </div>

                {{-- Traffic Tab --}}
                <div class="studio-tab-panel" id="tab-traffic" role="tabpanel" hidden>
                    <div class="studio-section" id="traffic-content">
                        <div class="studio-loading">{{ __('dashboard.loading_traffic') }}</div>
                    </div>
                </div>

                {{-- Comments Tab --}}
                <div class="studio-tab-panel" id="tab-comments" role="tabpanel" hidden>
                    <div class="studio-section" id="comments-content">
                        <div class="comments-toolbar" style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:16px;align-items:center;">
                            <select id="commentsFilter" class="studio-select" style="min-width:180px;padding:8px 10px;border:1px solid var(--line);border-radius:10px;background:var(--surface);font-size:13px;">
                                <option value="all">{{ __('dashboard.filter_all') }}</option>
                                <option value="unanswered">{{ __('dashboard.filter_unanswered') }}</option>
                                <option value="replied">{{ __('dashboard.filter_replied') }}</option>
                            </select>
                        </div>
                        <div class="comments-list" id="studioCommentsList" style="display:flex;flex-direction:column;gap:12px;">
                            <div class="studio-loading">{{ __('dashboard.loading_comments') }}</div>
                        </div>
                    </div>
                </div>

                {{-- Shorts Tab --}}
                <div class="studio-tab-panel" id="tab-shorts" role="tabpanel" hidden>
                    <div class="studio-section" id="shorts-content">
                        <div class="studio-loading">Loading Shorts…</div>
                    </div>
                </div>

                {{-- Playlists Tab --}}
                <div class="studio-tab-panel" id="tab-playlists" role="tabpanel" hidden>
                    <div class="studio-section" id="playlists-content">
                        <div class="studio-loading">Loading playlists…</div>
                    </div>
                </div>

                {{-- Revenue Tab --}}
                <div class="studio-tab-panel" id="tab-revenue" role="tabpanel" hidden>
                    <div class="studio-section" id="revenue-content">
                        <div class="studio-loading">Loading revenue…</div>
                    </div>
                </div>

                {{-- Captions Tab --}}
                <div class="studio-tab-panel" id="tab-captions" role="tabpanel" hidden>
                    <div class="studio-section" id="captions-content">
                        <div class="captions-toolbar">
                            <select id="captionsVideoSelect" class="studio-select">
                                <option value="">Select a video…</option>
                            </select>
                            <label class="captions-upload">
                                <input type="file" id="captionsFile" accept=".srt,.vtt" hidden>
                                <span class="studio-sync-btn" id="captionsUploadBtn">⬆ Upload captions</span>
                            </label>
                            <select id="captionsLanguage" class="studio-select">
                                <option value="en">English</option>
                                <option value="hi">Hindi</option>
                                <option value="bn">Bengali</option>
                            </select>
                        </div>
                        <div class="captions-list" id="captionsList">
                            <div class="studio-empty-cta">Select a video to view its caption tracks.</div>
                        </div>
                    </div>
                </div>

                {{-- Live Tab --}}
                <div class="studio-tab-panel" id="tab-live" role="tabpanel" hidden>
                    <div class="studio-section" id="live-content">
                        <div class="studio-loading">Loading live broadcasts…</div>
                    </div>
                </div>

                {{-- Settings Tab --}}
                <div class="studio-tab-panel" id="tab-settings" role="tabpanel" hidden>
                    <div class="studio-section" id="settings-content">
                        <div class="studio-loading">Loading channel settings…</div>
                    </div>
                </div>

                {{-- Sync Tab --}}
                <div class="studio-tab-panel" id="tab-sync" role="tabpanel" hidden>
                    <div class="studio-section" id="sync-content">
                        <div class="sync-status" style="display:flex;align-items:center;gap:12px;padding:16px;background:#f8fafc;border:1px solid var(--line);border-radius:12px;margin-bottom:16px;flex-wrap:wrap;">
                            <div class="sync-indicator" id="syncIndicator" style="width:12px;height:12px;border-radius:50%;background:var(--green);"></div>
                            <div>
                                <div style="font-weight:600;">{{ __('dashboard.sync_status') }}</div>
                                <div style="font-size:12px;color:var(--muted);" id="syncStatusText">{{ __('dashboard.sync_never') }}</div>
                            </div>
                            <button type="button" id="manualSyncBtn" class="studio-sync-btn" style="margin-left:auto;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                                <span>{{ __('dashboard.sync_now') }}</span>
                            </button>
                        </div>
                        <div class="sync-logs" style="max-height:400px;overflow-y:auto;border:1px solid var(--line);border-radius:12px;">
                            <table class="sync-table" style="width:100%;border-collapse:collapse;font-size:12px;">
                                <thead>
                                    <tr style="text-align:left;">
                                        <th>{{ __('dashboard.sync_time') }}</th>
                                        <th>{{ __('dashboard.sync_type') }}</th>
                                        <th>{{ __('dashboard.sync_status') }}</th>
                                        <th>{{ __('dashboard.sync_items') }}</th>
                                        <th>{{ __('dashboard.sync_quota') }}</th>
                                        <th>{{ __('dashboard.sync_duration') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="syncLogsBody">
                                    <tr><td colspan="6" class="sync-empty-cell">{{ __('dashboard.sync_no_logs') }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Video Detail Drawer (slides in from right) - kept OUTSIDE all modals so it can open from anywhere --}}
    <div class="studio-drawer" id="videoDrawer" hidden style="position:fixed;top:0;right:0;bottom:0;width:100%;max-width:520px;background:var(--surface);box-shadow:-4px 0 24px rgba(0,0,0,0.12);z-index:10020;display:flex;flex-direction:column;transform:translateX(100%);transition:transform 0.3s ease;">
        <div id="drawerResizeHandle" class="drawer-resize" data-tooltip="Drag to resize"></div>
        <div id="drawerHeader" class="studio-drawer-header" style="display:flex;align-items:center;justify-content:space-between;padding:16px;border-bottom:1px solid var(--line);position:sticky;top:0;background:var(--surface);z-index:1;cursor:move;">
            <h3 id="drawerVideoTitle" style="margin:0;font-size:16px;font-weight:600;max-width:calc(100% - 80px);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></h3>
            <button type="button" id="closeDrawerBtn" class="studio-modal-close" style="width:36px;height:36px;border-radius:50%;border:0;background:#f1f5f9;color:var(--ink);font-size:20px;cursor:pointer;display:grid;place-items:center;cursor:pointer;">&times;</button>
        </div>
        <div class="studio-drawer-body" style="flex:1;overflow-y:auto;padding:16px;" id="drawerContent">
            <div class="studio-loading">{{ __('dashboard.loading_video_detail') }}</div>
        </div>
    </div>

    {{-- Keep existing Video Comments Modal for inline comment clicks --}}
    <div class="video-modal" id="videoCommentsModal" hidden>
        <div class="video-modal-backdrop" data-close-modal></div>
        <div class="video-modal-dialog" role="dialog" aria-modal="true" aria-label="Video Comments">
            <div class="video-modal-header">
                <div>
                    <h2>💬 {{ __('dashboard.video_comments') }}</h2>
                    <p id="videoCommentsModalSubtitle"></p>
                </div>
                <button type="button" class="video-modal-close" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="video-modal-body" id="videoCommentsModalBody">
                <div class="video-modal-loading">{{ __('dashboard.loading_comments') }}</div>
            </div>
        </div>
    </div>

    <script>
        // Global Laravel configuration
        window.Laravel = {
            csrfToken: '{{ csrf_token() }}',
            userId: {{ auth()->id() ?? 'null' }},
            routes: {
                publish: '{{ route("posts.store") }}',
                disconnect: '{{ route("social.disconnect", ["provider" => ":provider", "providerId" => ":providerId"]) }}',
                stats: '{{ route("dashboard.stats") }}',
                videos: '{{ route("dashboard.videos") }}',
                comments: '{{ route("dashboard.comments") }}',
                videoComments: '{{ route("dashboard.video.comments", ["videoId" => ":videoId"]) }}',
                studioOverview: '{{ route("studio.overview") }}',
                studioVideos: '{{ route("studio.videos") }}',
                studioVideoDetail: '{{ route("studio.video.detail", ["videoId" => ":videoId"]) }}',
                studioAudience: '{{ route("studio.audience") }}',
                studioTraffic: '{{ route("studio.traffic") }}',
                studioShorts: '{{ route("studio.shorts") }}',
                studioPlaylists: '{{ route("studio.playlists") }}',
                studioRevenue: '{{ route("studio.revenue") }}',
                studioPlaylistStore: '{{ route("studio.playlists.store") }}',
                studioPlaylistUpdate: '{{ route("studio.playlists.update", ["playlistId" => ":playlistId"]) }}',
                studioPlaylistDestroy: '{{ route("studio.playlists.destroy", ["playlistId" => ":playlistId"]) }}',
                studioPlaylistAddItem: '{{ route("studio.playlists.items.add", ["playlistId" => ":playlistId"]) }}',
                studioPlaylistItems: '{{ route("studio.playlists.items", ["playlistId" => ":playlistId"]) }}',
                studioPlaylistReorder: '{{ route("studio.playlists.items.reorder", ["playlistId" => ":playlistId", "itemId" => ":itemId"]) }}',
                studioCaptions: '{{ route("studio.captions") }}',
                studioCaptionUpload: '{{ route("studio.captions.upload") }}',
                studioCaptionUpdate: '{{ route("studio.captions.update", ["captionId" => ":captionId"]) }}',
                studioCaptionDestroy: '{{ route("studio.captions.destroy", ["captionId" => ":captionId"]) }}',
                studioCaptionDownload: '{{ route("studio.captions.download", ["captionId" => ":captionId"]) }}',
                studioLive: '{{ route("studio.live") }}',
                studioSettings: '{{ route("studio.settings") }}',
                studioSettingsUpdate: '{{ route("studio.settings.update") }}',
                studioLiveChat: '{{ route("studio.live.chat") }}',
                studioComments: '{{ route("studio.comments") }}',
                studioSyncLogs: '{{ route("studio.sync.logs") }}',
                studioSync: '{{ route("studio.sync") }}',
                studioChannels: '{{ route("studio.channels") }}',
                studioSwitchChannel: '{{ route("studio.switch.channel") }}',
                accountStatus: '{{ route("account.status") }}',
            },
            subStatus: {
                yourStatus: @json(__('dashboard.plans_your_status')),
                registration: @json(__('dashboard.plans_registration')),
                stageLine: @json(__('dashboard.plans_stage_line')),
                access: @json(__('dashboard.plans_access')),
                freeForever: @json(__('dashboard.plans_free_forever')),
                daysLeft: @json(__('dashboard.plans_days_left')),
                videosMonth: @json(__('dashboard.plans_videos_month')),
                dailyLimit: @json(__('dashboard.plans_daily_limit')),
                unlimited: @json(__('dashboard.plans_unlimited')),
                stages: {
                    beta: @json(__('dashboard.stage_beta')),
                    early: @json(__('dashboard.stage_early')),
                    stable: @json(__('dashboard.stage_stable')),
                    scalable: @json(__('dashboard.stage_scalable')),
                },
            },
            translations: {
                noVideos: @json(__('dashboard.no_videos')),
                videoFail: @json(__('dashboard.video_fail')),
                loadingVideos: @json(__('dashboard.loading_videos')),
                videoLibrarySub: @json(__('dashboard.video_library_sub')),
                notEmbeddable: @json(__('dashboard.not_embeddable')),
                watchYoutube: @json(__('dashboard.watch_youtube')),
                views: @json(__('dashboard.views')),
                likes: @json(__('dashboard.likes')),
                comments: @json(__('dashboard.comments')),
                monetizationEligible: @json(__('dashboard.monetization_eligible')),
                monetizationLimited: @json(__('dashboard.monetization_limited')),
                monetizationOk: @json(__('dashboard.monetization_ok')),
                monetizationNo: @json(__('dashboard.monetization_no')),
                studio: @json(__('dashboard.studio')),
                videos: @json(__('dashboard.videos')),
                live: @json(__('dashboard.live')),
                reply: @json(__('dashboard.reply')),
                sending: @json(__('dashboard.sending')),
                publishNow: @json(__('dashboard.publish_now')),
                scheduleVideo: @json(__('dashboard.schedule_video')),
                preparing: @json(__('dashboard.preparing')),
                publishedOk: @json(__('dashboard.published_ok')),
                publishFailed: @json(__('dashboard.publish_failed')),
                choosePlatform: @json(__('dashboard.choose_platform')),
                selectVideo: @json(__('dashboard.select_video')),
                chooseDate: @json(__('dashboard.choose_date')),
                noCommentsConnected: @json(__('dashboard.no_comments_connected')),
                reconnectYoutube: @json(__('dashboard.reconnect_youtube')),
                replyPlaceholder: @json(__('dashboard.reply_placeholder')),
                new: @json(__('dashboard.new')),
                videoComments: @json(__('dashboard.video_comments')),
                loadingComments: @json(__('dashboard.loading_comments')),
                syncNow: @json(__('dashboard.sync_now')),
                syncNever: @json(__('dashboard.sync_never')),
            }
        };
    </script>
    <script>
        // Enhanced app.js with Laravel integration
        document.addEventListener('DOMContentLoaded', () => {
            // User dropdown
            const userChipBtn = document.getElementById('userChipBtn');
            const userDropdown = document.getElementById('userDropdown');
            if (userChipBtn && userDropdown) {
                userChipBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const expanded = userChipBtn.getAttribute('aria-expanded') === 'true';
                    userChipBtn.setAttribute('aria-expanded', !expanded);
                    userDropdown.style.display = expanded ? 'none' : 'block';
                });
                document.addEventListener('click', (e) => {
                    if (!userChipBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                        userChipBtn.setAttribute('aria-expanded', 'false');
                        userDropdown.style.display = 'none';
                    }
                });
            }

            // Platform selection logic
            document.querySelectorAll('.platform').forEach(label => {
                const input = label.querySelector('input');
                if (!input.disabled) {
                    input.addEventListener('change', () => label.classList.toggle('selected', input.checked));
                }
            });

            // Disconnect buttons
            document.querySelectorAll('.disconnect-btn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    if (!confirm('Are you sure you want to disconnect this account?')) return;
                    const provider = btn.dataset.provider;
                    const providerId = btn.dataset.providerId;
                    btn.disabled = true;
                    btn.textContent = 'Disconnecting...';
                    try {
                        const res = await fetch(`/reelsetu/auth/${provider}/${providerId}`, {
                            method: 'DELETE',
                            credentials: 'same-origin',
                            headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({ confirm: true })
                        });
                        const data = await res.json();
                        if (res.ok) {
                            location.reload();
                        } else {
                            alert(data.message || 'Failed to disconnect');
                            btn.disabled = false;
                            btn.textContent = 'Disconnect';
                        }
                    } catch (e) {
                        alert('Error: ' + e.message);
                        btn.disabled = false;
                        btn.textContent = 'Disconnect';
                    }
                });
            });

            // Publish button
            const publishBtn = document.getElementById('publishBtn');
            const publishStatus = document.getElementById('publishStatus');
            if (publishBtn) {
                publishBtn.addEventListener('click', async () => {
                    const videoInput = document.getElementById('videoInput');
                    if (!videoInput.files.length) {
                        publishStatus.textContent = window.Laravel.translations.selectVideo;
                        return;
                    }
                    const selected = [...document.querySelectorAll('.platform input:checked')].map(x => x.value);
                    if (!selected.length) {
                        publishStatus.textContent = window.Laravel.translations.choosePlatform;
                        return;
                    }
                    const caption = document.getElementById('caption').value.trim();
                    const scheduleToggle = document.getElementById('scheduleToggle');
                    const scheduleDate = document.getElementById('scheduleDate');
                    if (scheduleToggle.checked && !scheduleDate.value) {
                        publishStatus.textContent = window.Laravel.translations.chooseDate;
                        return;
                    }

                    publishBtn.disabled = true;
                    publishStatus.textContent = window.Laravel.translations.preparing;

                    const uploadId = 'u' + Date.now() + Math.random().toString(36).slice(2, 8);
                    const formData = new FormData();
                    formData.append('video', videoInput.files[0]);
                    formData.append('caption', caption);
                    formData.append('platforms', JSON.stringify(selected));
                    formData.append('schedule', scheduleToggle.checked ? scheduleDate.value : '');
                    formData.append('language', document.getElementById('language').value);
                    formData.append('style', document.getElementById('subtitleStyle').value);
                    formData.append('hashtags', JSON.stringify([...document.querySelectorAll('#tagLine .tag.active')].map(t => t.textContent)));
                    const thumbInput = document.getElementById('thumbnailInput');
                    if (thumbInput && thumbInput.files[0]) formData.append('thumbnail', thumbInput.files[0]);
                    formData.append('category_id', document.getElementById('categorySelect')?.value || '22');
                    formData.append('made_for_kids', document.getElementById('madeForKids')?.checked ? '1' : '0');
                    formData.append('contains_synthetic', document.getElementById('containsSynthetic')?.checked ? '1' : '0');
                    formData.append('upload_id', uploadId);

                    const progTimer = setInterval(async () => {
                        try {
                            const pr = await fetch('/reelsetu/studio/upload-progress/' + encodeURIComponent(uploadId), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                            if (pr.ok) {
                                const pd = await pr.json();
                                if (pd.progress > 0) {
                                    publishStatus.textContent = 'Uploading… ' + pd.progress + '%';
                                    publishStatus.style.color = 'var(--blue)';
                                }
                            }
                        } catch (e) { /* ignore */ }
                    }, 900);

                    try {
                        const res = await fetch('/reelsetu/posts', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json' },
                            body: formData
                        });
                        const data = await res.json();
                        if (res.ok) {
                            publishStatus.textContent = data.message || window.Laravel.translations.publishedOk;
                            publishStatus.style.color = 'var(--green)';
                            if (data.thumbnail_warning) {
                                publishStatus.textContent += ' ' + data.thumbnail_warning;
                            }
                            publishBtn.disabled = false;
                            // Reset form
                            videoInput.value = '';
                            document.getElementById('videoPreview').classList.remove('visible');
                            document.getElementById('caption').value = '';
                            document.getElementById('scheduleToggle').checked = false;
                            scheduleDate && (scheduleDate.hidden = true);
                            publishBtn.querySelector('span').textContent = window.Laravel.translations.publishNow;
                            if (thumbInput) thumbInput.value = '';
                        } else {
                            publishStatus.textContent = data.message || window.Laravel.translations.publishFailed;
                            publishStatus.style.color = '#e74c3c';
                            publishBtn.disabled = false;
                        }
                    } catch (e) {
                        publishStatus.textContent = 'Error: ' + e.message;
                        publishStatus.style.color = '#e74c3c';
                        publishBtn.disabled = false;
                    } finally {
                        clearInterval(progTimer);
                    }
                });
            }

            // Schedule toggle
            document.getElementById('scheduleToggle')?.addEventListener('change', e => {
                const scheduleDateEl = document.getElementById('scheduleDate');
                if (scheduleDateEl) scheduleDateEl.hidden = !e.target.checked;
                document.getElementById('publishBtn').querySelector('span').textContent = e.target.checked ? window.Laravel.translations.scheduleVideo : window.Laravel.translations.publishNow;
            });

            // Hashtag handling
            // 1. Live Subtitle Style Preview Pill (reflects the real caption)
            const subtitleStyleSelect = document.getElementById('subtitleStyle');
            const stylePreviewPill = document.getElementById('stylePreviewPill');
            const captionInput = document.getElementById('caption');
            const languageSelect = document.getElementById('language');

            function refreshCaptionPreview() {
                if (!stylePreviewPill) return;
                const text = captionInput?.value.trim();
                const short = text ? (text.length > 46 ? text.slice(0, 46) + '…' : text) : 'Sample <b>Caption</b> ✨';
                stylePreviewPill.innerHTML = '<span>' + short + '</span>';
                if (languageSelect) {
                    stylePreviewPill.setAttribute('lang', languageSelect.value === 'Hindi' ? 'hi' : languageSelect.value === 'Bengali' ? 'bn' : 'en');
                }
            }

            if (subtitleStyleSelect && stylePreviewPill) {
                subtitleStyleSelect.addEventListener('change', (e) => {
                    stylePreviewPill.className = 'style-preview-pill preview-' + e.target.value;
                    refreshCaptionPreview();
                });
            }
            captionInput?.addEventListener('input', refreshCaptionPreview);
            languageSelect?.addEventListener('change', refreshCaptionPreview);

            // 2. Smooth Inline Hashtag Pill Input (Auto-creates & auto-closes)
            const tagLine = document.getElementById('tagLine');
            const addTagBtn = document.getElementById('addTag');
            const inlineTagWrap = document.getElementById('inlineTagWrap');
            const inlineTagInput = document.getElementById('inlineTagInput');
            const closeTagInput = document.getElementById('closeTagInput');

            // Toggle existing tags
            document.querySelectorAll('#tagLine .tag').forEach(tag => {
                tag.addEventListener('click', () => tag.classList.toggle('active'));
            });

            function openTagInput() {
                addTagBtn.hidden = true;
                inlineTagWrap.hidden = false;
                inlineTagInput.value = '';
                inlineTagInput.focus();
            }

            function closeAndResetTagInput() {
                inlineTagInput.value = '';
                inlineTagWrap.hidden = true;
                addTagBtn.hidden = false;
            }

            function commitNewTag() {
                const clean = inlineTagInput.value.trim().replace(/^#+/, '').replace(/[^\w]/g, '');
                if (clean) {
                    // Prevent duplicate tags
                    const exists = [...tagLine.querySelectorAll('.tag')].some(
                        t => t.textContent.toLowerCase() === '#' + clean.toLowerCase()
                    );
                    if (!exists) {
                        const tag = document.createElement('button');
                        tag.type = 'button';
                        tag.className = 'tag active';
                        tag.textContent = '#' + clean;
                        tag.addEventListener('click', () => tag.classList.toggle('active'));
                        tagLine.insertBefore(tag, inlineTagWrap);
                    }
                }
                closeAndResetTagInput();
            }

            addTagBtn?.addEventListener('click', openTagInput);

            closeTagInput?.addEventListener('mousedown', (e) => {
                e.preventDefault(); // Prevent blur from firing before close
                closeAndResetTagInput();
            });

            inlineTagInput?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ' || e.key === ',') {
                    e.preventDefault();
                    commitNewTag();
                } else if (e.key === 'Escape') {
                    closeAndResetTagInput();
                }
            });

            // Auto-save & auto-close when user taps outside the input
            inlineTagInput?.addEventListener('blur', commitNewTag);


            // Video preview
            const videoInput = document.getElementById('videoInput');
            const preview = document.getElementById('videoPreview');
            const video = document.getElementById('previewVideo');
            function loadVideo(file) {
                if (!file) return;
                if (!/video\/(mp4|quicktime)/.test(file.type) && !/\.(mp4|mov)$/i.test(file.name)) {
                    alert('Please choose an MP4 or MOV video.'); return;
                }
                if (video.dataset.url) URL.revokeObjectURL(video.dataset.url);
                const url = URL.createObjectURL(file);
                video.src = url; video.dataset.url = url;
                preview.classList.add('visible');
                document.getElementById('fileHint').textContent = file.name;
                document.getElementById('uploadTitle').textContent = 'Video ready to preview';
            }
            videoInput.addEventListener('change', e => loadVideo(e.target.files[0]));
            const dropzone = document.getElementById('dropzone');
            ['dragenter', 'dragover'].forEach(type => dropzone.addEventListener(type, e => { e.preventDefault(); dropzone.classList.add('dragging') }));
            ['dragleave', 'drop'].forEach(type => dropzone.addEventListener(type, e => { e.preventDefault(); dropzone.classList.remove('dragging') }));
            dropzone.addEventListener('drop', e => loadVideo(e.dataTransfer.files[0]));
            document.getElementById('clearVideo')?.addEventListener('click', () => {
                video.pause(); video.removeAttribute('src'); video.load();
                if (video.dataset.url) URL.revokeObjectURL(video.dataset.url);
                video.dataset.url = ''; preview.classList.remove('visible'); videoInput.value = '';
                document.getElementById('fileHint').textContent = '{{ __('dashboard.file_hint') }}'; document.getElementById('uploadTitle').textContent = '{{ __('dashboard.tap_upload') }}';
            });

            // View filter chart
            // 3-Platform Views Trend Chart (Powered by Real Controller Data)
            const chartDatasets = @json($chartData);

            function formatAxisNumber(num) {
                if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
                if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
                return String(num);
            }

            let currentChartRange = '7';

            function renderMultiChart(range = '7') {
                currentChartRange = range;
                const data = chartDatasets[range];
                if (!data) return;

                const svg = document.getElementById('viewsChart');
                if (!svg) return;

                const wrapWidth = svg.parentElement.clientWidth || 700;
                const chartW = Math.max(wrapWidth, 280);
                const chartH = 150;
                const padX = 14;
                const padTop = 10;
                const padBottom = 14;
                const usableH = chartH - padTop - padBottom;

                svg.setAttribute('viewBox', `0 0 ${chartW} ${chartH}`);
                svg.setAttribute('preserveAspectRatio', 'none');

                const allValues = [...(data.youtube || []), ...(data.instagram || []), ...(data.facebook || [])];
                const maxVal = Math.max(...allValues, 10);

                const yLabels = document.querySelectorAll('.y-labels span');
                if (yLabels.length === 3) {
                    yLabels[0].textContent = formatAxisNumber(maxVal);
                    yLabels[1].textContent = formatAxisNumber(Math.round(maxVal / 2));
                    yLabels[2].textContent = '0';
                }

                ['youtube', 'instagram', 'facebook'].forEach(platform => {
                    const values = data[platform] || [];
                    const count = values.length || 1;
                    const step = (chartW - padX * 2) / (count - 1 || 1);
                    const coords = values.map((v, i) => ({
                        x: (padX + i * step).toFixed(1),
                        y: (padTop + usableH - (v / maxVal) * usableH).toFixed(1)
                    }));

                    const d = 'M' + coords.map(c => `${c.x} ${c.y}`).join(' L');
                    document.querySelector(`#viewsChart .line-${platform}`)?.setAttribute('d', d);

                    const dotsGroup = document.querySelector(`#viewsChart .dots-${platform}`);
                    if (dotsGroup) {
                        dotsGroup.innerHTML = coords
                            .map((c, i) => `<circle cx="${c.x}" cy="${c.y}" r="${i === count - 1 ? 5 : 3.5}" stroke="#ffffff" stroke-width="1.5" vector-effect="non-scaling-stroke"/>`)
                            .join('');
                    }
                });

                document.querySelectorAll('.x-labels span').forEach((el, i) => {
                    el.textContent = data.labels[i] ?? '';
                });
            }

            renderMultiChart('7');
            document.getElementById('viewFilter')?.addEventListener('change', e => {
                const labelMap = { '7': '(Last 7 Days)', '14': '(Last 14 Days)', '30': '(Last 30 Days)' };
                const rangeLabel = document.getElementById('chartRangeLabel');
                if (rangeLabel) rangeLabel.textContent = labelMap[e.target.value] || '';
                renderMultiChart(e.target.value);
            });

            let resizeTimer;
            window.addEventListener('resize', () => {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(() => renderMultiChart(currentChartRange), 120);
            });


            // Comment interactions are handled by the unified delegate near the end of this script.


            // PWA install
            let deferredInstallPrompt = null;
            const installBtnEl = document.getElementById('installBtn');
            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                deferredInstallPrompt = event;
                if (installBtnEl) installBtnEl.hidden = false;
            });
            installBtnEl?.addEventListener('click', async () => {
                if (!deferredInstallPrompt) {
                    alert('To install ReelSetu, open your browser menu and choose "Install app" or "Add to Home screen".');
                    return;
                }
                deferredInstallPrompt.prompt();
                await deferredInstallPrompt.userChoice;
                deferredInstallPrompt = null;
                if (installBtnEl) installBtnEl.hidden = true;
            });
            window.addEventListener('appinstalled', () => { if (installBtnEl) installBtnEl.hidden = true; });

            // Advanced settings collapsible (persisted)
            (function setupAdvanced() {
                const t = document.getElementById('advancedToggle');
                const p = document.getElementById('advancedOptions');
                if (!t || !p) return;
                let open = false;
                try { open = localStorage.getItem('reelsetu_advanced_open') === '1'; } catch (e) {}
                const apply = () => {
                    p.hidden = !open;
                    t.setAttribute('aria-expanded', open ? 'true' : 'false');
                    t.classList.toggle('open', open);
                };
                apply();
                t.addEventListener('click', () => {
                    open = !open;
                    apply();
                    try { localStorage.setItem('reelsetu_advanced_open', open ? '1' : '0'); } catch (e) {}
                });
            })();

            // Populate YouTube category picker
            (async function loadCategories() {
                const sel = document.getElementById('categorySelect');
                if (!sel) return;
                try {
                    const res = await fetch('{{ route("studio.categories") }}', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.categories && data.categories.length) {
                        const cur = sel.value;
                        sel.innerHTML = data.categories.map(c => `<option value="${c.id}">${c.title}</option>`).join('');
                        if (cur) sel.value = cur;
                    }
                } catch (e) { /* ignore */ }
            })();

            // Top bar popups (coffee / developer note / plans)
            (function setupTopbarPopups() {
                const openMini = (id) => { const m = document.getElementById(id); if (m) { m.hidden = false; document.body.style.overflow = 'hidden'; } };
                const closeMini = (m) => { if (m) { m.hidden = true; document.body.style.overflow = ''; } };
                document.getElementById('coffeeBtn')?.addEventListener('click', () => openMini('coffeeModal'));
                document.getElementById('devNoteBtn')?.addEventListener('click', () => openMini('devNoteModal'));
                document.getElementById('plansBtn')?.addEventListener('click', () => { openMini('plansModal'); refreshPlansStatus(); });

                async function refreshPlansStatus() {
                    try {
                        const res = await fetch(window.Laravel.routes.accountStatus, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const s = await res.json();
                        const card = document.getElementById('plansStatusCard');
                        if (!card || !s.stage) return;
                        const T = window.Laravel.subStatus || {};
                        const stage = (T.stages && T.stages[String(s.stage).toLowerCase()]) || s.stage;
                        const accessVal = s.days_left === 'free_forever'
                            ? T.freeForever
                            : (T.daysLeft || '').replace(':count', s.days_left);
                        const allowed = s.videos_allowed === 'unlimited' ? T.unlimited : s.videos_allowed;
                        card.innerHTML =
                            '<div class="mini-modal-subhead">' + T.yourStatus + '</div>' +
                            '<div class="status-line">' + (T.registration || '').replace(':no', s.registration_no) + ' · ' +
                            (T.stageLine || '').replace(':stage', stage).replace(':range', s.stage_range) + '</div>' +
                            '<div class="status-line">' + T.access + ': ' + accessVal + '</div>' +
                            '<div class="status-line">' + (T.videosMonth || '').replace(':used', s.videos_used).replace(':allowed', allowed) + '</div>' +
                            '<div class="status-line">' + (T.dailyLimit || '').replace(':count', s.daily_limit) + '</div>';
                    } catch (e) { /* ignore */ }
                }

                // Tooltip flip near screen edges
                (function setupTooltipFlip() {
                    let hideTimer = null;
                    const clearAll = () => document.querySelectorAll('[data-tooltip].tt-open').forEach(x => x.classList.remove('tt-open'));
                    const adjust = (el) => {
                        const r = el.getBoundingClientRect();
                        el.classList.toggle('tt-right', r.left + 260 > window.innerWidth);
                        el.classList.toggle('tt-bottom', r.top < 70);
                    };
                    document.addEventListener('mouseover', (e) => { const el = e.target.closest?.('[data-tooltip]'); if (el) adjust(el); });
                    document.addEventListener('focusin', (e) => { const el = e.target.closest?.('[data-tooltip]'); if (el) adjust(el); });
                    document.addEventListener('click', (e) => {
                        const el = e.target.closest?.('[data-tooltip]');
                        if (el) {
                            adjust(el);
                            document.querySelectorAll('[data-tooltip].tt-open').forEach(x => { if (x !== el) x.classList.remove('tt-open'); });
                            el.classList.toggle('tt-open');
                            // auto-dismiss tap tooltip
                            if (hideTimer) clearTimeout(hideTimer);
                            hideTimer = setTimeout(clearAll, 2600);
                        } else {
                            clearAll();
                        }
                    });
                    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { clearAll(); } });
                    // Hide tap tooltip when pointer leaves (desktop)
                    document.addEventListener('mouseout', (e) => {
                        const el = e.target.closest?.('[data-tooltip]');
                        if (el && !el.contains(e.relatedTarget)) el.classList.remove('tt-open');
                    });
                })();
                document.querySelectorAll('[data-close-mini]').forEach(el => el.addEventListener('click', () => closeMini(el.closest('.mini-modal'))));
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') document.querySelectorAll('.mini-modal:not([hidden])').forEach(m => closeMini(m));
                });
                document.getElementById('noteCoffeeBtn')?.addEventListener('click', () => { closeMini(document.getElementById('devNoteModal')); openMini('coffeeModal'); });
                document.getElementById('noteJoinBtn')?.addEventListener('click', () => { alert('Community joining opens soon.'); });
                document.getElementById('copyUpiBtn')?.addEventListener('click', async () => {
                    const t = document.querySelector('#coffeeModal code')?.textContent || '';
                    try { await navigator.clipboard.writeText(t); const b = document.getElementById('copyUpiBtn'); if (b) { b.textContent = 'Copied'; setTimeout(() => b.textContent = 'Copy', 1500); } } catch (e) {}
                });
                // Show developer note once after first load
                try {
                    if (!localStorage.getItem('reelsetu_devnote_seen')) {
                        setTimeout(() => { const m = document.getElementById('devNoteModal'); if (m) { m.hidden = false; } }, 1500);
                    }
                } catch (e) {}
                document.querySelectorAll('#devNoteModal [data-close-mini]').forEach(el => el.addEventListener('click', () => {
                    try { localStorage.setItem('reelsetu_devnote_seen', '1'); } catch (e) {}
                }));
            })();

            // Service worker
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('reelsetu-asset/service-worker.js') }}').catch(console.warn));
            }

            // ---- Live YouTube stats (dynamic, like replies) ----
            const ytViewsEl = document.getElementById('youtubeViews');
            const totalViewsEl = document.getElementById('totalViews');
            const videoCountEl = document.getElementById('videoCount');

            async function refreshStats() {
                try {
                    const res = await fetch(window.Laravel.routes.stats, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data.live) return;

                    if (ytViewsEl && data.formatted?.youtube !== undefined) {
                        ytViewsEl.textContent = data.formatted.youtube;
                        ytViewsEl.classList.remove('stats-updated');
                        void ytViewsEl.offsetWidth;
                        ytViewsEl.classList.add('stats-updated');
                    }
                    if (totalViewsEl && data.formatted?.total !== undefined) {
                        totalViewsEl.textContent = data.formatted.total;
                    }
                    if (videoCountEl) {
                        videoCountEl.textContent = data.videos + ' videos';
                        videoCountEl.hidden = false;
                    }
                    const ytGrowth = document.getElementById('youtubeGrowth');
                    if (ytGrowth) ytGrowth.textContent = window.Laravel.translations.live;
                } catch (e) {
                    console.warn('Stats refresh failed', e);
                }
            }

            refreshStats();
            setInterval(refreshStats, 30000);

            // ---- Inbox count refresh (does NOT touch the rendered comment markup) ----
            const inboxCountEl = document.querySelector('.inbox-count');
            const activeInboxPlatform = document.querySelector('.inbox-tab.active')?.dataset.platform || 'youtube';
            async function refreshInboxCount() {
                if (activeInboxPlatform !== 'youtube') return;
                try {
                    const res = await fetch(window.Laravel.routes.comments, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const total = data.pagination?.total ?? (data.comments ? data.comments.length : null);
                    if (inboxCountEl && total !== null) {
                        inboxCountEl.textContent = total + ' ' + (window.Laravel.translations.new || 'new');
                    }
                } catch (e) {
                    // silent
                }
            }
            refreshInboxCount();
            setInterval(refreshInboxCount, 60000);

            // ---- YouTube video library modal ----
            const videoModal = document.getElementById('videoModal');
            const videoModalBody = document.getElementById('videoModalBody');
            const videoModalSubtitle = document.getElementById('videoModalSubtitle');

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, c => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                })[c]);
            }

            function formatNum(n) {
                n = Number(n) || 0;
                if (n >= 1000000) return (n / 1000000).toFixed(1) + 'M';
                if (n >= 1000) return (n / 1000).toFixed(1) + 'K';
                return String(n);
            }

            function renderVideos(videos) {
                if (!videoModalBody) return;
                if (!videos.length) {
                    videoModalBody.innerHTML = '<div class="video-modal-empty">' + window.Laravel.translations.noVideos + '</div>';
                    return;
                }

                videoModalBody.innerHTML = videos.map(v => `
                    <article class="video-item">
                        <div class="video-embed-wrap">
                            ${v.embeddable
                                ? `<iframe src="https://www.youtube.com/embed/${encodeURIComponent(v.id)}" data-tooltip="${escapeHtml(v.title)}" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>`
                                : `<div class="video-not-embeddable">${window.Laravel.translations.notEmbeddable}<br><a href="https://www.youtube.com/watch?v=${encodeURIComponent(v.id)}" target="_blank" rel="noopener">${window.Laravel.translations.watchYoutube}</a></div>`}
                        </div>
                        <div class="video-details">
                            <h3>${escapeHtml(v.title)}</h3>
                            <div class="video-meta">
                                <span>📅 ${escapeHtml(v.published)}</span>
                                <span>⏱️ ${escapeHtml(v.duration)}</span>
                                <span class="privacy ${escapeHtml(v.privacy)}">${escapeHtml(v.privacy)}</span>
                            </div>
                            <div class="video-stats">
                                <div><strong>${formatNum(v.views)}</strong><span>${window.Laravel.translations.views}</span></div>
                                <div><strong>${formatNum(v.likes)}</strong><span>${window.Laravel.translations.likes}</span></div>
                                <div><strong>${formatNum(v.comments)}</strong><span>${window.Laravel.translations.comments}</span></div>
                            </div>
                            <div class="monetization-box ${v.monetized ? 'eligible' : 'limited'}">
                                <span class="monetization-icon">${v.monetized ? '💰' : '⚠️'}</span>
                                <div>
                                    <strong>${v.monetized ? window.Laravel.translations.monetizationEligible : window.Laravel.translations.monetizationLimited}</strong>
                                    <p>${v.monetized ? window.Laravel.translations.monetizationOk : window.Laravel.translations.monetizationNo}</p>
                                </div>
                                <a href="${escapeHtml(v.studio_url)}" target="_blank" rel="noopener" class="monetization-link">${window.Laravel.translations.studio} →</a>
                            </div>
                            ${v.description ? `<p class="video-description">${escapeHtml(v.description)}</p>` : ''}
                        </div>
                    </article>
                `).join('');
            }

            async function openVideoModal() {
                if (!videoModal) return;
                videoModal.hidden = false;
                document.body.style.overflow = 'hidden';
                if (videoModalBody) videoModalBody.innerHTML = '<div class="video-modal-loading">{{ __('dashboard.loading_videos') }}</div>';
                try {
                    const res = await fetch(window.Laravel.routes.videos, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    renderVideos(data.videos || []);
                    if (videoModalSubtitle) {
                        videoModalSubtitle.textContent = data.connected
                            ? `Live stats for ${(data.videos || []).length} uploaded video(s)`
                            : 'Connect your YouTube account to view videos';
                    }
                } catch (e) {
                    if (videoModalBody) videoModalBody.innerHTML = '<div class="video-modal-empty">' + window.Laravel.translations.videoFail + '</div>';
                }
            }

            function closeVideoModal() {
                if (!videoModal) return;
                videoModal.hidden = true;
                document.body.style.overflow = '';
                if (videoModalBody) videoModalBody.innerHTML = '';
            }

            // ---- Video Comments Modal ----
            const videoCommentsModal = document.getElementById('videoCommentsModal');
            const videoCommentsModalBody = document.getElementById('videoCommentsModalBody');
            const videoCommentsModalSubtitle = document.getElementById('videoCommentsModalSubtitle');

            async function openVideoCommentsModal(videoId, videoTitle) {
                if (!videoCommentsModal) return;
                videoCommentsModal.hidden = false;
                document.body.style.overflow = 'hidden';
                if (videoCommentsModalBody) videoCommentsModalBody.innerHTML = '<div class="video-modal-loading">' + window.Laravel.translations.loadingComments + '</div>';
                if (videoCommentsModalSubtitle) videoCommentsModalSubtitle.textContent = escapeHtml(videoTitle);
                try {
                    const url = window.Laravel.routes.videoComments.replace(':videoId', encodeURIComponent(videoId));
                    const res = await fetch(url, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    renderVideoComments(data.comments || []);
                    if (videoCommentsModalSubtitle && data.video) {
                        videoCommentsModalSubtitle.textContent = escapeHtml(data.video.title || videoTitle) + ' (' + (data.comments?.length || 0) + ' ' + (window.Laravel.translations.comments || 'comments') + ')';
                    }
                } catch (e) {
                    if (videoCommentsModalBody) videoCommentsModalBody.innerHTML = '<div class="video-modal-empty">' + window.Laravel.translations.videoFail + '</div>';
                }
            }

            function renderVideoComments(comments) {
                if (!videoCommentsModalBody) return;
                if (!comments.length) {
                    videoCommentsModalBody.innerHTML = '<div class="video-modal-empty">No comments yet.</div>';
                    return;
                }
                videoCommentsModalBody.innerHTML = comments.map(c => `
                    <article class="comment">
                        <div class="comment-avatar" style="width:36px;height:36px;border-radius:50%;background:#eef2fb;display:grid;place-items:center;font-weight:600;font-size:14px;color:var(--blue);flex-shrink:0;">${escapeHtml(c.author?.charAt(0) || '?')}</div>
                        <div class="comment-body" style="flex:1;min-width:0;">
                            <div><b>${escapeHtml(c.author)}</b><small> · ${escapeHtml(c.time)}</small></div>
                            <p>${escapeHtml(c.text)}</p>
                            ${c.replies?.length ? `
                                <div class="comment-replies" style="margin-top:12px;padding-left:16px;border-left:2px solid var(--line);">
                                    ${c.replies.map(r => `
                                        <div class="reply" style="margin-bottom:8px;">
                                            <div class="reply-avatar" style="width:28px;height:28px;border-radius:50%;background:#f1f6ff;display:inline-grid;place-items:center;font-weight:600;font-size:11px;color:var(--blue);">${escapeHtml(r.author?.charAt(0) || '?')}</div>
                                            <div class="reply-body" style="display:inline-block;vertical-align:top;margin-left:8px;width:calc(100% - 44px);font-size:12px;">
                                                <div><b>${escapeHtml(r.author)}</b><small style="font-size:10px;"> · ${escapeHtml(r.time)}</small></div>
                                                <p style="font-size:12px;line-height:1.4;margin:4px 0 0;">${escapeHtml(r.text)}</p>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            ` : ''}
                        </div>
                    </article>
                `).join('');
            }

            function closeVideoCommentsModal() {
                if (!videoCommentsModal) return;
                videoCommentsModal.hidden = true;
                document.body.style.overflow = '';
                if (videoCommentsModalBody) videoCommentsModalBody.innerHTML = '';
            }

            // Click handler on comment list to open video comments modal
            document.getElementById('commentList')?.addEventListener('click', e => {
                const article = e.target.closest('article.comment[data-video-id]');
                if (!article) return;
                if (e.target.closest('.reply-btn') || e.target.closest('.reply-area')) return;
                const videoId = article.dataset.videoId;
                const videoThumb = article.dataset.videoThumb;
                const videoTitle = article.querySelector('p')?.textContent || 'Video';
                if (videoId) openVideoCommentsModal(videoId, videoTitle);
            });

            videoCommentsModal?.querySelectorAll('[data-close-modal]').forEach(el => {
                el.addEventListener('click', closeVideoCommentsModal);
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    if (videoCommentsModal && !videoCommentsModal.hidden) closeVideoCommentsModal();
                    else if (videoModal && !videoModal.hidden) closeVideoModal();
                }
            });

            document.getElementById('youtubeCard')?.addEventListener('click', openStudioModal);
            document.getElementById('youtubeCard')?.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openStudioModal();
                }
            });

            // ---- YouTube Studio Modal ----
            const studioModal = document.getElementById('studioModal');
            const studioChannelAvatar = document.getElementById('studioChannelAvatar');
            const studioChannelName = document.getElementById('studioChannelName');
            const studioChannelHandle = document.getElementById('studioChannelHandle');
            const studioChannelSelect = document.getElementById('studioChannelSelect');
            const studioSyncBtn = document.getElementById('studioSyncBtn');
            const studioLastSync = document.getElementById('studioLastSync');
            const studioScopeWarning = document.getElementById('studioScopeWarning');
            const studioScopeWarningText = document.getElementById('studioScopeWarningText');
            const studioReconnectBtn = document.getElementById('studioReconnectBtn');
            const studioTabs = document.querySelectorAll('.studio-tab');
            const studioTabPanels = document.querySelectorAll('.studio-tab-panel');
            const studioSyncBtnEl = document.getElementById('studioSyncBtn');
            const studioSyncIndicator = document.getElementById('syncIndicator');
            const studioSyncStatusText = document.getElementById('syncStatusText');
            const manualSyncBtn = document.getElementById('manualSyncBtn');
            const syncLogsBody = document.getElementById('syncLogsBody');
            const studioChannelSelectEl = document.getElementById('studioChannelSelect');
            const studioReconnectBtnEl = document.getElementById('studioReconnectBtn');
            const videoDrawer = document.getElementById('videoDrawer');
            const drawerContent = document.getElementById('drawerContent');
            const drawerVideoTitle = document.getElementById('drawerVideoTitle');
            const closeDrawerBtn = document.getElementById('closeDrawerBtn');
            const videosSearch = document.getElementById('videosSearch');
            const videosFilterPrivacy = document.getElementById('videosFilterPrivacy');
            const videosSort = document.getElementById('videosSort');
            const videosGrid = document.getElementById('videosGrid');
            const videosPagination = document.getElementById('videosPagination');
            const commentsFilter = document.getElementById('commentsFilter');
            const studioCommentsList = document.getElementById('studioCommentsList');
            const closeDrawerBtnEl = document.getElementById('closeDrawerBtn');
            const studioTabsEl = document.querySelectorAll('.studio-tab');
            const studioTabPanelsEl = document.querySelectorAll('.studio-tab-panel');

            let currentStudioChannelId = null;
            let currentVideosPage = 1;
            let currentVideosFilters = { privacy: 'all', sort: 'published_desc', search: '' };
            let currentCommentsFilter = 'all';
            let videoDrawerVideoId = null;

            async function openStudioModal() {
                if (!studioModal) return;
                studioModal.hidden = false;
                document.body.style.overflow = 'hidden';
                await loadStudioData();
            }

            function closeStudioModal() {
                if (!studioModal) return;
                studioModal.hidden = true;
                document.body.style.overflow = '';
                closeVideoDrawer();
            }

            // ---- Drag the YouTube Studio modal by its header ----
            (function setupStudioDrag() {
                if (!studioModal) return;
                const dialog = studioModal.querySelector('.studio-modal-dialog');
                const header = studioModal.querySelector('.studio-modal-header');
                if (!dialog || !header) return;
                header.style.cursor = 'move';

                header.addEventListener('mousedown', (e) => {
                    if (e.target.closest('button, select, input, a')) return;
                    e.preventDefault();
                    const rect = dialog.getBoundingClientRect();
                    dialog.style.position = 'fixed';
                    dialog.style.margin = '0';
                    dialog.style.left = rect.left + 'px';
                    dialog.style.top = rect.top + 'px';
                    dialog.style.width = rect.width + 'px';
                    const offX = e.clientX - rect.left;
                    const offY = e.clientY - rect.top;
                    const w = rect.width;
                    dialog.classList.add('dragging');
                    document.body.style.userSelect = 'none';

                    const move = (ev) => {
                        const x = Math.max(0, Math.min(window.innerWidth - w, ev.clientX - offX));
                        const y = Math.max(0, Math.min(window.innerHeight - 48, ev.clientY - offY));
                        dialog.style.left = x + 'px';
                        dialog.style.top = y + 'px';
                    };
                    const up = () => {
                        dialog.classList.remove('dragging');
                        document.body.style.userSelect = '';
                        document.removeEventListener('mousemove', move);
                        document.removeEventListener('mouseup', up);
                    };
                    document.addEventListener('mousemove', move);
                    document.addEventListener('mouseup', up);
                });
            })();

            async function loadStudioData() {
                try {
                    // Load channels for switcher
                    const channelsRes = await fetch(window.Laravel.routes.studioChannels, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const channelsData = await channelsRes.json();
                    if (channelsData.channels && channelsData.channels.length > 0) {
                        renderChannelSwitcher(channelsData.channels);
                        currentStudioChannelId = channelsData.channels[0].id;
                        updateChannelInfo(channelsData.channels[0]);
                    } else {
                        showNotConnected();
                    }

                    // Load overview by default
                    await loadOverview();
                    await loadSyncLogs();
                } catch (e) {
                    console.warn('Failed to load studio data', e);
                }
            }

            function renderChannelSwitcher(channels) {
                if (!studioChannelSelectEl) return;
                studioChannelSelectEl.innerHTML = channels.map(c => 
                    `<option value="${c.id}" ${c.id === currentStudioChannelId ? 'selected' : ''}>${escapeHtml(c.title)} (${c.handle || c.id})</option>`
                ).join('');
                studioChannelSelectEl.style.display = channels.length > 1 ? 'block' : 'none';
            }

            function updateChannelInfo(channel) {
                if (studioChannelAvatar) studioChannelAvatar.textContent = channel.title?.charAt(0)?.toUpperCase() || 'Y';
                if (studioChannelName) studioChannelName.textContent = channel.title || 'YouTube Studio';
                // Handle already has @ prefix from YouTube, don't add another @
                if (studioChannelHandle) {
                    const handle = channel.handle || channel.id;
                    studioChannelHandle.textContent = handle.startsWith('@') ? handle : '@' + handle;
                }
                
                // Update sync status with last sync time
                const syncStatusText = document.getElementById('syncStatusText');
                const hdrSync = document.getElementById('studioLastSync');
                if (channel.last_synced_at) {
                    const d = new Date(channel.last_synced_at);
                    if (syncStatusText) syncStatusText.textContent = 'Last synced: ' + d.toLocaleString();
                    if (hdrSync) hdrSync.textContent = '· ' + d.toLocaleString();
                } else {
                    if (syncStatusText) syncStatusText.textContent = window.Laravel.translations.sync_never || 'Never synced';
                    if (hdrSync) hdrSync.textContent = '';
                }
            }

            function showNotConnected() {
                if (studioChannelAvatar) studioChannelAvatar.textContent = 'Y';
                if (studioChannelName) studioChannelName.textContent = 'YouTube Studio';
                if (studioChannelHandle) studioChannelHandle.textContent = 'Connect your channel';
                if (studioChannelSelectEl) studioChannelSelectEl.style.display = 'none';
            }

            function showScopeBanner(msg) {
                const el = document.getElementById('studioScopeWarning');
                const t = document.getElementById('studioScopeWarningText');
                if (el && t) { t.textContent = msg; el.hidden = false; }
            }
            function hideScopeBanner() {
                const el = document.getElementById('studioScopeWarning');
                if (el) el.hidden = true;
            }
            function looksLikeAnalyticsDisabled(msg) {
                const m = String(msg || '').toLowerCase();
                return m.includes('has not been used') || m.includes('accessnotconfigured') || m.includes('is not enabled') || m.includes('has not been enabled') || m.includes('disabled');
            }

            // Tab switching
            studioTabsEl.forEach(tab => {
                tab.addEventListener('click', () => {
                    const tabName = tab.dataset.tab;
                    hideScopeBanner();
                    studioTabsEl.forEach(t => {
                        t.classList.remove('active');
                        t.setAttribute('aria-selected', 'false');
                    });
                    studioTabPanelsEl.forEach(p => p.hidden = true);
                    tab.classList.add('active');
                    tab.setAttribute('aria-selected', 'true');
                    document.getElementById('tab-' + tabName).hidden = false;
                    
                    // Load tab content if not loaded
                    if (tabName === 'overview') loadOverview();
                    else if (tabName === 'videos') loadVideos();
                    else if (tabName === 'audience') loadAudience();
                    else if (tabName === 'traffic') loadTraffic();
                    else if (tabName === 'comments') loadStudioComments();
                    else if (tabName === 'shorts') loadShorts();
                    else if (tabName === 'playlists') loadPlaylists();
                    else if (tabName === 'revenue') loadRevenue();
                    else if (tabName === 'captions') loadCaptions();
                    else if (tabName === 'live') loadLive();
                    else if (tabName === 'settings') loadSettings();
                    else if (tabName === 'sync') loadSyncLogs();
                });
            });

            // ---- Studio skeleton helpers ----
            function skEl(h, w) { return `<div class="sk" style="height:${h}px;width:${w || '100%'};border-radius:8px;"></div>`; }
            function panelSkeleton(kind) {
                if (kind === 'cards') {
                    return `<div class="sk-cards">${[0,1,2,3].map(() => `<div class="sk-card">${skEl(9,'55%')}<div style="height:6px"></div>${skEl(20,'45%')}</div>`).join('')}</div>`;
                }
                if (kind === 'list') {
                    return `<div style="display:flex;flex-direction:column;gap:12px;">${[0,1,2,3,4].map(() => `<div style="display:flex;gap:10px;align-items:flex-start;"><div class="sk" style="width:28px;height:28px;border-radius:50%;flex-shrink:0;"></div><div style="flex:1;display:flex;flex-direction:column;gap:6px;">${skEl(10,'40%')}${skEl(9,'90%')}</div></div>`).join('')}</div>`;
                }
                if (kind === 'bars') {
                    return `<div style="display:flex;flex-direction:column;gap:14px;">${[0,1,2,3,4,5].map(() => `<div style="display:flex;align-items:center;gap:12px;">${skEl(10,'90px')}<div style="flex:1">${skEl(10,'100%')}</div></div>`).join('')}</div>`;
                }
                if (kind === 'videos') {
                    return `<div class="videos-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px;">${[0,1,2,3,4,5].map(() => `<div class="sk-card" style="padding:0;overflow:hidden;"><div class="sk" style="height:120px;border-radius:0;"></div><div style="padding:10px;display:flex;flex-direction:column;gap:6px;">${skEl(10,'80%')}${skEl(9,'50%')}</div></div>`).join('')}</div>`;
                }
                return `<div style="display:flex;flex-direction:column;gap:8px;">${skEl(12)}${skEl(12,'90%')}${skEl(12,'80%')}</div>`;
            }

            async function loadOverview() {
                const content = document.getElementById('overview-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('cards') + '<div style="height:14px"></div>' + panelSkeleton('cards') + '<div style="height:14px"></div>' + panelSkeleton('videos');
                try {
                    const res = await fetch(window.Laravel.routes.studioOverview, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.error) {
                        content.innerHTML = '<div class="studio-empty">' + data.error + '</div>';
                        return;
                    }
                    renderOverview(data);
                    if (data.reconnect_required) {
                        showScopeBanner('Reconnect required — your Google session expired. Please reconnect your YouTube account.');
                    }

                    // Update sync status with channel's last sync time
                    if (data.channel) {
                        updateChannelInfo(data.channel);
                    }
                } catch (e) {
                    console.warn('Failed to load overview', e);
                }
            }

            function renderOverview(data) {
                const content = document.getElementById('overview-content');
                if (!content) return;
                const ch = data.channel || {};
                const a = data.analytics || {};
                const topVideos = data.topVideos || [];
                const recentUploads = data.recentUploads || [];

                const stat = (label, value, sub) => `
                    <div class="stat-card">
                        <span class="stat-label">${label}</span>
                        <strong class="stat-value">${value}</strong>
                        ${sub ? `<span class="stat-sub">${sub}</span>` : ''}
                    </div>`;
                const videoCard = (v) => `
                    <article class="mini-video" data-video-id="${escapeHtml(v.id)}">
                        <div class="mini-video-thumb">
                            ${v.thumbnail_url
                                ? `<img src="${escapeHtml(v.thumbnail_url)}" alt="" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'"><div class="mini-video-fallback" style="display:none">▶</div>`
                                : '<div class="mini-video-fallback">▶</div>'}
                            <span class="mini-video-dur">${formatDuration(v.duration_seconds || 0)}</span>
                        </div>
                        <div class="mini-video-body">
                            <h5>${escapeHtml(v.title || 'Untitled')}</h5>
                            <div class="mini-video-meta"><span>${formatNum(v.views)} views</span></div>
                        </div>
                    </article>`;

                const watchTimeTxt = (a.watchTime !== null && a.watchTime !== undefined && a.watchTime > 0)
                    ? formatMinutes(a.watchTime) : 'Not available';
                const subsTxt = (a.subscribersNet !== null && a.subscribersNet !== undefined)
                    ? ((a.subscribersNet >= 0 ? '+' : '') + formatNum(a.subscribersNet)) : '—';

                content.innerHTML = `
                    <div class="stat-row">
                        ${stat('Subscribers', ch.subscriber_count_hidden ? 'Hidden' : formatNum(ch.subscriber_count), ch.handle ? escapeHtml(ch.handle) : '')}
                        ${stat('Total Views', formatNum(ch.view_count), '')}
                        ${stat('Videos', formatNum(ch.video_count), '')}
                        ${stat('Joined', ch.published_at ? new Date(ch.published_at).toLocaleDateString(undefined, { year: 'numeric', month: 'short' }) : '—', '')}
                    </div>
                    <div class="stat-row">
                        ${stat('Views (30d)', a.totalViews ? formatNum(a.totalViews) : '—', '')}
                        ${stat('Watch Time (30d)', watchTimeTxt, '')}
                        ${stat('Avg Duration', a.avgDuration ? formatDuration(Math.round(a.avgDuration)) : '—', '')}
                        ${stat('Subscribers (30d)', subsTxt, `+${a.subscribersGained || 0} / -${a.subscribersLost || 0}`)}
                    </div>

                    <div class="monetization-card">
                        <div class="monetization-left">
                            <span class="monetization-icon">💰</span>
                            <div>
                                <strong>Monetization</strong>
                                <p>Revenue and eligibility are managed in YouTube Studio. Grant the monetary analytics scope to show estimated revenue here.</p>
                            </div>
                        </div>
                        <a class="monetization-link" href="https://studio.youtube.com/channel/${encodeURIComponent(ch.id || '')}/monetization" target="_blank" rel="noopener">Open Studio →</a>
                    </div>

                    <div class="studio-block">
                        <div class="block-head"><h4>Top videos</h4><span>${topVideos.length}</span></div>
                        <div class="mini-grid">${topVideos.length ? topVideos.map(videoCard).join('') : '<div class="studio-empty">No videos yet</div>'}</div>
                    </div>
                    <div class="studio-block">
                        <div class="block-head"><h4>Recent uploads</h4><span>${recentUploads.length}</span></div>
                        <div class="mini-grid">${recentUploads.length ? recentUploads.map(videoCard).join('') : '<div class="studio-empty">No recent uploads</div>'}</div>
                    </div>
                `;

                content.querySelectorAll('.mini-video').forEach(card => {
                    card.addEventListener('click', () => openVideoDrawer(card.dataset.videoId));
                });
            }

            function formatNum(n) {
                n = Number(n) || 0;
                if (n >= 1000000) return (n / 1000000).toFixed(1) + 'M';
                if (n >= 1000) return (n / 1000).toFixed(1) + 'K';
                return String(n);
            }

            function formatMinutes(m) {
                m = Number(m) || 0;
                if (m >= 60) {
                    const h = Math.floor(m / 60);
                    const min = m % 60;
                    return h + 'h ' + min + 'm';
                }
                return m + 'm';
            }

            function formatDuration(seconds) {
                const s = Number(seconds) || 0;
                const h = Math.floor(s / 3600);
                const m = Math.floor((s % 3600) / 60);
                const sec = s % 60;
                if (h > 0) return h + ':' + String(m).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
                return m + ':' + String(sec).padStart(2, '0');
            }

            // Videos Tab

            async function loadVideos(page = 1) {
                const grid = document.getElementById('videosGrid');
                const pagination = document.getElementById('videosPagination');
                if (!grid) return;
                grid.innerHTML = panelSkeleton('videos');
                try {
                    const params = new URLSearchParams({
                        page: currentVideosPage,
                        privacy: currentVideosFilters.privacy,
                        sort: currentVideosFilters.sort,
                        search: currentVideosFilters.search,
                    });
                    const res = await fetch(window.Laravel.routes.studioVideos + '?' + params, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.error) {
                        grid.innerHTML = '<div class="studio-empty">' + data.error + '</div>';
                        return;
                    }
                    renderVideosGrid(data.videos || []);
                    renderPagination(data.pagination);
                } catch (e) {
                    console.warn('Failed to load videos', e);
                }
            }

            function renderVideosGrid(videos) {
                const grid = document.getElementById('videosGrid');
                if (!grid) return;
                if (!videos.length) {
                    grid.innerHTML = '<div class="studio-empty">No videos found</div>';
                    return;
                }
                grid.innerHTML = videos.map(v => `
                    <article class="studio-video-card" style="background:var(--surface);border:1px solid var(--line);border-radius:12px;overflow:hidden;cursor:pointer;" data-video-id="${escapeHtml(v.id)}">
                        <div class="thumb-ph" style="position:relative;aspect-ratio:16/9;overflow:hidden;">
                            <img src="${escapeHtml(v.thumbnail_url)}" alt="" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none'">
                            <div style="position:absolute;top:8px;right:8px;display:flex;gap:4px;">
                                <span style="background:rgba(0,0,0,0.7);color:#fff;padding:2px 6px;border-radius:4px;font-size:10px;">${escapeHtml(v.privacy_status)}</span>
                                ${v.is_short ? '<span style="background:#ff0000;color:#fff;padding:2px 6px;border-radius:4px;font-size:10px;">Shorts</span>' : ''}
                            </div>
                        </div>
                        <div style="padding:12px;">
                            <h4 style="margin:0 0 8px;font-size:14px;font-weight:600;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${escapeHtml(v.title)}</h4>
                            <div style="display:flex;flex-wrap:wrap;gap:12px;font-size:11px;color:var(--muted);margin-bottom:8px;">
                                <span>${formatNum(v.views)} views</span>
                                <span>${formatNum(v.likes)} likes</span>
                                <span>${formatNum(v.comments)} comments</span>
                                <span>${formatDuration(v.duration_seconds || 0)}</span>
                            </div>
                            <div style="display:flex;gap:8px;font-size:11px;">
                                <span style="background:#eef2fb;color:var(--blue);padding:2px 8px;border-radius:4px;">${v.is_short ? 'Shorts' : 'Video'}</span>
                                <span style="background:#eef2fb;color:var(--muted);padding:2px 8px;border-radius:4px;">${v.published ? new Date(v.published_at).toLocaleDateString() : '—'}</span>
                            </div>
                        </div>
                    </article>
                `).join('');

                // Add click handlers
                document.querySelectorAll('.studio-video-card').forEach(card => {
                    card.addEventListener('click', () => openVideoDrawer(card.dataset.videoId));
                });
            }

            function renderPagination(pagination) {
                const el = document.getElementById('videosPagination');
                if (!el || !pagination) return;
                const { current_page, last_page } = pagination;
                if (last_page <= 1) {
                    el.innerHTML = '';
                    return;
                }
                let html = '';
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
                el.querySelectorAll('.pagination-btn').forEach(btn => {
                    btn.addEventListener('click', () => {
                        currentVideosPage = parseInt(btn.dataset.page);
                        loadVideos(currentVideosPage);
                    });
                });
            }

            // Event listeners for videos tab
            document.getElementById('videosSearch')?.addEventListener('input', debounce(() => {
                currentVideosFilters.search = document.getElementById('videosSearch').value;
                currentVideosPage = 1;
                loadVideos();
            }, 300));

            document.getElementById('videosFilterPrivacy')?.addEventListener('change', () => {
                currentVideosFilters.privacy = document.getElementById('videosFilterPrivacy').value;
                currentVideosPage = 1;
                loadVideos();
            });

            document.getElementById('videosSort')?.addEventListener('change', () => {
                currentVideosFilters.sort = document.getElementById('videosSort').value;
                currentVideosPage = 1;
                loadVideos();
            });

            // Audience Tab
            async function loadAudience() {
                const content = document.getElementById('audience-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('bars');
                try {
                    const res = await fetch(window.Laravel.routes.studioAudience, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.error) {
                        showScopeBanner(looksLikeAnalyticsDisabled(data.error) ? 'Enable YouTube Analytics API in Google Cloud.' : 'Audience data unavailable.');
                        content.innerHTML = '<div class="studio-empty">' + data.error + '</div>';
                        return;
                    }
                    renderAudience(data);
                } catch (e) {
                    console.warn('Failed to load audience', e);
                }
            }

            function renderAudience(data) {
                const content = document.getElementById('audience-content');
                if (!content) return;
                const demographics = data.demographics || {};
                let html = '';
                for (const [key, demo] of Object.entries(demographics)) {
                    if (!demo || demo.error) continue;
                    const items = Array.isArray(demo.items) ? demo.items.filter(i => i && i.views > 0) : [];
                    if (!items.length) continue;
                    const max = items[0]?.views || 1;
                    html += `
                        <div class="studio-block">
                            <div class="block-head"><h4>${escapeHtml(demo.label || key)}</h4></div>
                            <div class="audience-bars">
                                ${items.slice(0, 10).map(item => `
                                    <div class="bar-row">
                                        <span class="bar-label">${escapeHtml(item.dimension_value)}</span>
                                        <div class="bar-track"><div class="bar-fill" style="width:${item.views ? Math.min(100, (item.views / max) * 100) : 0}%"></div></div>
                                        <span class="bar-value">${formatNum(item.views)}</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>`;
                }
                content.innerHTML = html || '<div class="studio-empty-cta">No audience data available yet.<span>Audience demographics need the YouTube Analytics API enabled and enough views.</span></div>';
            }

            // Traffic Tab
            async function loadTraffic() {
                const content = document.getElementById('traffic-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('bars');
                try {
                    const res = await fetch(window.Laravel.routes.studioTraffic, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.error) {
                        showScopeBanner(looksLikeAnalyticsDisabled(data.error) ? 'Enable YouTube Analytics API in Google Cloud.' : 'Traffic data unavailable.');
                        content.innerHTML = '<div class="studio-empty">' + data.error + '</div>';
                        return;
                    }
                    renderTraffic(data);
                } catch (e) {
                    console.warn('Failed to load traffic', e);
                }
            }

            function renderTraffic(data) {
                const content = document.getElementById('traffic-content');
                if (!content) return;
                const sources = Array.isArray(data.sources) ? data.sources.filter(s => s && s.views > 0) : [];
                const detail = Array.isArray(data.detail) ? data.detail : [];
                if (!sources.length) {
                    content.innerHTML = '<div class="studio-empty-cta">No traffic source data available yet.<span>Traffic sources need the YouTube Analytics API enabled and enough views.</span></div>';
                    return;
                }
                const max = sources[0]?.views || 1;
                let html = `
                    <div class="studio-block">
                        <div class="block-head"><h4>Traffic sources</h4></div>
                        <div class="audience-bars">
                            ${sources.map(s => `
                                <div class="bar-row">
                                    <span class="bar-label">${escapeHtml(String(s.traffic_source_type || 'Unknown').replace(/_/g, ' '))}</span>
                                    <div class="bar-track"><div class="bar-fill" style="width:${s.views ? Math.min(100, (s.views / max) * 100) : 0}%"></div></div>
                                    <span class="bar-value">${formatNum(s.views)}</span>
                                </div>`).join('')}
                        </div>
                    </div>`;
                if (detail.length) {
                    html += `
                        <div class="studio-block">
                            <div class="block-head"><h4>External referrers</h4></div>
                            <div class="traffic-detail">
                                ${detail.slice(0, 10).map(d => `
                                    <div class="traffic-detail-row">
                                        <span class="traffic-detail-name">${escapeHtml(d.source_detail || '—')}</span>
                                        <span class="traffic-detail-val">${formatNum(d.views)} views</span>
                                    </div>`).join('')}
                            </div>
                        </div>`;
                }
                content.innerHTML = html;
            }

            // Comments Tab
            async function loadStudioComments() {
                const list = document.getElementById('studioCommentsList');
                if (!list) return;
                list.innerHTML = panelSkeleton('list');
                try {
                    const res = await fetch(window.Laravel.routes.studioComments + '?filter=' + currentCommentsFilter, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.error) {
                        list.innerHTML = '<div class="studio-empty">' + data.error + '</div>';
                        return;
                    }
                    renderStudioComments(data.comments || [], data.total_comments ?? 0);
                } catch (e) {
                    console.warn('Failed to load comments', e);
                }
            }

            function renderStudioComments(comments, total) {
                const list = document.getElementById('studioCommentsList');
                if (!list) return;
                const countLine = `<div class="comments-count-line">${Number(total) || 0} comments · ${comments.length} conversation${comments.length === 1 ? '' : 's'}</div>`;
                if (!comments.length) {
                    list.innerHTML = countLine + '<div class="studio-empty-cta">No comments found for this filter.<span>Try a different filter or sync your comments.</span></div>';
                    return;
                }
                const fmt = (d) => d ? new Date(d).toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) : '';
                const toShape = (c) => ({
                    author: c.author_name || c.author || 'Viewer',
                    avatar: c.author_avatar_url || c.avatar || null,
                    time: c.time || fmt(c.published_at),
                    text: c.text_display || c.text || c.text_original || '',
                    replies: (c.replies || []).map(r => ({
                        author: r.author_name || r.author || 'Viewer',
                        time: r.time || fmt(r.published_at),
                        text: r.text_display || r.text || r.text_original || '',
                    })),
                });
                list.innerHTML = countLine + comments.map(c => renderDrawerCommentThread(toShape(c))).join('');
            }

            document.getElementById('commentsFilter')?.addEventListener('change', () => {
                currentCommentsFilter = document.getElementById('commentsFilter').value;
                loadStudioComments();
            });

            // ---- Shorts Tab ----
            async function loadShorts() {
                const content = document.getElementById('shorts-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('cards');
                try {
                    const res = await fetch(window.Laravel.routes.studioShorts, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.error && !(data.data && data.data.length)) {
                        showScopeBanner(looksLikeAnalyticsDisabled(data.error) ? 'Enable YouTube Analytics API in Google Cloud.' : 'Shorts data unavailable.');
                        content.innerHTML = '<div class="studio-empty-cta">Shorts breakdown not available yet.<span>' + escapeHtml(data.error) + '. Enable the YouTube Analytics API to classify Shorts, long-form and live content.</span></div>';
                        return;
                    }
                    renderShorts(data.data || []);
                } catch (e) {
                    content.innerHTML = '<div class="studio-empty-cta">Could not load Shorts data.</div>';
                }
            }
            function renderShorts(rows) {
                const content = document.getElementById('shorts-content');
                const labelMap = { SHORTS: 'Shorts', VIDEO_ON_DEMAND: 'Long-form', LIVE_STREAM: 'Live' };
                const valid = rows.filter(r => r && r.views > 0);
                if (!valid.length) {
                    content.innerHTML = '<div class="studio-empty-cta">No Shorts data yet.<span>Once your channel has Shorts views (last 30 days), the breakdown appears here.</span></div>';
                    return;
                }
                const totalViews = valid.reduce((s, r) => s + (r.views || 0), 0) || 1;
                content.innerHTML = '<div class="stat-row" style="grid-template-columns:repeat(3,minmax(0,1fr));">' + valid.map(r => `
                    <div class="stat-card">
                        <span class="stat-label">${labelMap[r.content_type] || escapeHtml(r.content_type)}</span>
                        <strong class="stat-value">${formatNum(r.views)}</strong>
                        <span class="stat-sub">${Math.round((r.views / totalViews) * 100)}% of views · ${formatMinutes(r.watch_time)}</span>
                    </div>`).join('') + '</div>'
                    + '<div class="studio-block"><div class="block-head"><h4>Engagement by type (30d)</h4></div><div class="audience-bars">'
                    + valid.map(r => `<div class="bar-row"><span class="bar-label">${labelMap[r.content_type] || escapeHtml(r.content_type)}</span><div class="bar-track"><div class="bar-fill" style="width:${Math.min(100,(r.views/totalViews)*100)}%"></div></div><span class="bar-value">${formatNum(r.likes)} likes</span></div>`).join('')
                    + '</div></div>';
            }

            // ---- Playlists Tab ----
            async function loadPlaylists() {
                const content = document.getElementById('playlists-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('videos');
                try {
                    const res = await fetch(window.Laravel.routes.studioPlaylists, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.error && !(data.playlists && data.playlists.length)) {
                        content.innerHTML = '<div class="studio-empty-cta">Could not load playlists.<span>' + escapeHtml(data.error) + '</span></div>';
                        return;
                    }
                    renderPlaylists(data.playlists || []);
                } catch (e) {
                    content.innerHTML = '<div class="studio-empty-cta">Could not load playlists.</div>';
                }
            }
            function renderPlaylists(playlists) {
                const content = document.getElementById('playlists-content');
                const head = `
                    <div class="playlists-head">
                        <div class="block-head" style="margin:0;"><h4>Your playlists</h4><span>${playlists.length}</span></div>
                        <button type="button" class="studio-sync-btn" id="newPlaylistBtn">＋ New playlist</button>
                    </div>`;
                const grid = playlists.length ? '<div class="mini-grid">' + playlists.map(p => `
                    <article class="mini-video playlist-card" data-id="${escapeHtml(p.id)}">
                        <div class="mini-video-thumb">
                            ${p.thumbnail_url ? `<img src="${escapeHtml(p.thumbnail_url)}" alt="" loading="lazy" onerror="this.style.display='none';this.parentNode.classList.add('thumb-ph')">` : '<div class="mini-video-fallback">☰</div>'}
                            <span class="mini-video-dur">${p.item_count || 0} videos</span>
                        </div>
                        <div class="mini-video-body">
                            <h5>${escapeHtml(p.title || 'Untitled playlist')}</h5>
                            <div class="playlist-actions">
                                <button type="button" class="pl-act" data-act="manage">Manage</button>
                                <button type="button" class="pl-act" data-act="add">＋ Video</button>
                                <button type="button" class="pl-act" data-act="edit">Edit</button>
                                <button type="button" class="pl-act pl-danger" data-act="delete">Delete</button>
                            </div>
                        </div>
                    </article>`).join('') + '</div>'
                    : '<div class="studio-empty-cta">No playlists yet.<span>Create your first playlist.</span></div>';
                content.innerHTML = head + grid;

                document.getElementById('newPlaylistBtn')?.addEventListener('click', () => createPlaylistFlow());
                content.querySelectorAll('.playlist-card').forEach(card => {
                    const id = card.dataset.id;
                    const title = card.querySelector('h5')?.textContent || '';
                    card.addEventListener('click', async (e) => {
                        const act = e.target.closest('.pl-act')?.dataset.act;
                        if (!act) return;
                        if (act === 'edit') editPlaylistFlow(id, title);
                        else if (act === 'delete') deletePlaylistFlow(id, title);
                        else if (act === 'add') addVideoFlow(id, title);
                        else if (act === 'manage') managePlaylistFlow(id, title);
                    });
                });
            }

            async function createPlaylistFlow() {
                const title = prompt('New playlist title:');
                if (!title) return;
                const privacy = (prompt('Privacy: public / unlisted / private', 'private') || 'private').toLowerCase();
                const res = await fetch(window.Laravel.routes.studioPlaylistStore, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ title, description: '', privacy: ['public','unlisted','private'].includes(privacy) ? privacy : 'private' })
                });
                const data = await res.json();
                if (data.success) { loadPlaylists(); } else { alert(data.error || 'Failed to create playlist'); }
            }

            async function editPlaylistFlow(id, currentTitle) {
                const title = prompt('Playlist title:', currentTitle);
                if (!title) return;
                const privacy = (prompt('Privacy: public / unlisted / private', 'private') || 'private').toLowerCase();
                const url = window.Laravel.routes.studioPlaylistUpdate.replace(':playlistId', encodeURIComponent(id));
                const res = await fetch(url, {
                    method: 'PATCH', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ title, description: '', privacy: ['public','unlisted','private'].includes(privacy) ? privacy : 'private' })
                });
                const data = await res.json();
                if (data.success) { loadPlaylists(); } else { alert(data.error || 'Failed to update playlist'); }
            }

            async function deletePlaylistFlow(id, title) {
                if (!confirm(`Delete playlist “${title}”? This cannot be undone.`)) return;
                const url = window.Laravel.routes.studioPlaylistDestroy.replace(':playlistId', encodeURIComponent(id));
                const res = await fetch(url, {
                    method: 'DELETE', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) { loadPlaylists(); } else { alert(data.error || 'Failed to delete playlist'); }
            }

            async function addVideoFlow(playlistId, title) {
                const input = prompt(`Add a video to “${title}”.\nPaste a YouTube URL or video ID:`);
                if (!input) return;
                const m = input.match(/(?:v=|youtu\.be\/|embed\/|shorts\/)([A-Za-z0-9_-]{6,})/);
                const videoId = m ? m[1] : input.trim();
                const url = window.Laravel.routes.studioPlaylistAddItem.replace(':playlistId', encodeURIComponent(playlistId));
                const res = await fetch(url, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ video_id: videoId })
                });
                const data = await res.json();
                if (data.success) { alert('Video added to playlist.'); loadPlaylists(); } else { alert(data.error || 'Failed to add video'); }
            }

            // Manage playlist: list items, reorder (↑/↓), remove
            async function managePlaylistFlow(playlistId, title) {
                const content = document.getElementById('playlists-content');
                content.innerHTML = `
                    <div class="playlists-head">
                        <div class="block-head" style="margin:0;"><h4>${escapeHtml(title)}</h4></div>
                        <button type="button" class="studio-sync-btn" id="backToPlaylists">← Back</button>
                    </div>
                    <div id="plItemsList">${panelSkeleton('list')}</div>`;
                document.getElementById('backToPlaylists')?.addEventListener('click', loadPlaylists);
                await manageReload(playlistId);
            }

            async function manageReload(playlistId) {
                const box = document.getElementById('plItemsList');
                if (!box) return;
                try {
                    const url = window.Laravel.routes.studioPlaylistItems.replace(':playlistId', encodeURIComponent(playlistId));
                    const res = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    renderPlaylistItems(playlistId, data.items || []);
                } catch (e) {
                    box.innerHTML = '<div class="studio-empty-cta">Failed to load playlist items.</div>';
                }
            }

            function renderPlaylistItems(playlistId, items) {
                const box = document.getElementById('plItemsList');
                if (!box) return;
                if (!items.length) {
                    box.innerHTML = '<div class="studio-empty-cta">This playlist has no videos.</div>';
                    return;
                }
                box.innerHTML = items.map((it, idx) => `
                    <div class="caption-row" data-id="${escapeHtml(it.id)}" data-vid="${escapeHtml(it.video_id)}" data-pos="${idx}">
                        <div class="caption-main"><strong>${idx + 1}</strong><span>${escapeHtml(it.title || it.video_id)}</span></div>
                        <div class="caption-actions">
                            <button type="button" class="pl-act" data-dir="up" ${idx === 0 ? 'disabled' : ''}>↑</button>
                            <button type="button" class="pl-act" data-dir="down" ${idx === items.length - 1 ? 'disabled' : ''}>↓</button>
                            <button type="button" class="pl-act pl-danger" data-dir="remove">✕</button>
                        </div>
                    </div>`).join('');

                box.querySelectorAll('.caption-row').forEach(row => {
                    row.querySelectorAll('[data-dir]').forEach(btn => {
                        btn.addEventListener('click', async () => {
                            const dir = btn.dataset.dir;
                            const itemId = row.dataset.id;
                            const vid = row.dataset.vid;
                            const pos = parseInt(row.dataset.pos, 10);
                            if (dir === 'remove') {
                                if (!confirm('Remove this video from the playlist?')) return;
                                const url = window.Laravel.routes.studioPlaylistItems.replace(':playlistId', encodeURIComponent(playlistId)) + '/' + encodeURIComponent(vid);
                                const res = await fetch(url, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json' } });
                                const d = await res.json();
                                if (d.success) manageReload(playlistId); else alert(d.error || 'Failed to remove');
                                return;
                            }
                            const newPos = dir === 'up' ? Math.max(0, pos - 1) : pos + 1;
                            const url = window.Laravel.routes.studioPlaylistReorder
                                .replace(':playlistId', encodeURIComponent(playlistId))
                                .replace(':itemId', encodeURIComponent(itemId));
                            const res = await fetch(url, {
                                method: 'PATCH', credentials: 'same-origin',
                                headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                                body: JSON.stringify({ video_id: vid, position: newPos })
                            });
                            const d = await res.json();
                            if (d.success) manageReload(playlistId); else alert(d.error || 'Failed to reorder');
                        });
                    });
                });
            }

            // ---- Captions Tab ----
            let captionsVideoLoaded = false;
            async function loadCaptions() {
                const select = document.getElementById('captionsVideoSelect');
                const list = document.getElementById('captionsList');
                if (!select || !list) return;

                if (!captionsVideoLoaded) {
                    try {
                        const res = await fetch(window.Laravel.routes.studioVideos + '?privacy=all&sort=published_desc&page=1', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        (data.videos || []).forEach(v => {
                            const opt = document.createElement('option');
                            opt.value = v.id;
                            opt.textContent = v.title;
                            select.appendChild(opt);
                        });
                        captionsVideoLoaded = true;
                    } catch (e) {}
                }

                if (!select.value) {
                    list.innerHTML = '<div class="studio-empty-cta">Select a video to view its caption tracks.</div>';
                    return;
                }
                list.innerHTML = panelSkeleton('list');
                try {
                    const res = await fetch(window.Laravel.routes.studioCaptions + '?video_id=' + encodeURIComponent(select.value), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.error) {
                        showScopeBanner('Reconnect to grant caption permission (force-ssl).');
                        list.innerHTML = '<div class="studio-empty-cta">Captions unavailable.<span>' + escapeHtml(data.error) + '</span></div>';
                        return;
                    }
                    renderCaptions(data.captions || []);
                } catch (e) {
                    list.innerHTML = '<div class="studio-empty-cta">Could not load captions.</div>';
                }
            }

            function renderCaptions(captions) {
                const list = document.getElementById('captionsList');
                if (!captions.length) {
                    list.innerHTML = '<div class="studio-empty-cta">No caption tracks yet.<span>Upload an SRT/VTT file to add captions.</span></div>';
                    return;
                }
                list.innerHTML = captions.map(c => `
                    <div class="caption-row">
                        <div class="caption-main">
                            <strong>${escapeHtml(c.language ? c.language.toUpperCase() : '??')}</strong>
                            <span>${escapeHtml(c.name || '')} ${c.is_draft ? '· draft' : ''} ${c.is_cc ? '· CC' : ''}</span>
                        </div>
                        <div class="caption-actions">
                            <button type="button" class="pl-act cap-download" data-id="${escapeHtml(c.id)}">Download</button>
                            <button type="button" class="pl-act cap-replace" data-id="${escapeHtml(c.id)}" data-lang="${escapeHtml(c.language || 'en')}" data-name="${escapeHtml(c.name || '')}">Replace</button>
                            <button type="button" class="pl-act pl-danger cap-delete" data-id="${escapeHtml(c.id)}">Delete</button>
                        </div>
                    </div>`).join('');

                list.querySelectorAll('.cap-download').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const url = window.Laravel.routes.studioCaptionDownload.replace(':captionId', encodeURIComponent(btn.dataset.id));
                        window.location.href = url;
                    });
                });
                list.querySelectorAll('.cap-replace').forEach(btn => {
                    btn.addEventListener('click', () => openCaptionReplace(btn.dataset.id, btn.dataset.lang, btn.dataset.name));
                });
                list.querySelectorAll('.cap-delete').forEach(btn => {
                    btn.addEventListener('click', async () => {
                        if (!confirm('Delete this caption track?')) return;
                        const url = window.Laravel.routes.studioCaptionDestroy.replace(':captionId', encodeURIComponent(btn.dataset.id));
                        const res = await fetch(url, { method: 'DELETE', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (data.success) loadCaptions(); else alert(data.error || 'Failed to delete caption');
                    });
                });
            }

            // Caption video select + upload
            document.getElementById('captionsVideoSelect')?.addEventListener('change', loadCaptions);
            document.getElementById('captionsUploadBtn')?.addEventListener('click', () => document.getElementById('captionsFile')?.click());
            document.getElementById('captionsFile')?.addEventListener('change', async (e) => {
                const file = e.target.files && e.target.files[0];
                const select = document.getElementById('captionsVideoSelect');
                if (!file) return;
                if (!select || !select.value) { alert('Select a video first.'); e.target.value = ''; return; }
                // High-quota warning
                const ok = confirm('⚠ High quota use\n\nUploading a caption track uses about 400 YouTube API quota units per file. Continue?');
                if (!ok) { e.target.value = ''; return; }
                const fd = new FormData();
                fd.append('video_id', select.value);
                fd.append('language', document.getElementById('captionsLanguage').value || 'en');
                fd.append('name', file.name.replace(/\.[^.]+$/, ''));
                fd.append('file', file);
                const list = document.getElementById('captionsList');
                list.innerHTML = panelSkeleton('list');
                try {
                    const res = await fetch(window.Laravel.routes.studioCaptionUpload, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json' },
                        body: fd
                    });
                    const data = await res.json();
                    if (data.success) { loadCaptions(); } else { alert(data.error || 'Failed to upload caption'); loadCaptions(); }
                } catch (err) {
                    alert('Error: ' + err.message); loadCaptions();
                } finally {
                    e.target.value = '';
                }
            });

            // Sync Tab
            // ---- Revenue Tab ----
            async function loadRevenue() {
                const content = document.getElementById('revenue-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('cards');
                try {
                    const res = await fetch(window.Laravel.routes.studioRevenue, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    const rows = data.data ? Object.values(data.data) : [];
                    if (data.not_available || data.error || !rows.length) {
                        showScopeBanner('Reconnect to grant revenue permission (monetary scope).');
                        const reason = data.error
                            ? escapeHtml(data.error)
                            : (data.not_available
                                ? 'Revenue requires the <b>yt-analytics-monetary.readonly</b> scope and a monetized channel.'
                                : 'No revenue data for the last 30 days.');
                        content.innerHTML = '<div class="studio-empty-cta">Revenue not available.<span>' + reason + '</span></div>';
                        return;
                    }
                    const rev = rows.reduce((s, r) => s + (r.estimated_revenue_cents || 0), 0) / 100;
                    const adRev = rows.reduce((s, r) => s + (r.estimated_ad_revenue_cents || 0), 0) / 100;
                    const playbacks = rows.reduce((s, r) => s + (r.monetized_playbacks || 0), 0);
                    const impressions = rows.reduce((s, r) => s + (r.ad_impressions || 0), 0);
                    const stat = (l, v, s) => `<div class="stat-card"><span class="stat-label">${l}</span><strong class="stat-value">${v}</strong>${s ? `<span class="stat-sub">${s}</span>` : ''}</div>`;
                    content.innerHTML = '<div class="stat-row">'
                        + stat('Est. revenue', '$' + rev.toFixed(2), 'estimated, not final')
                        + stat('Ad revenue', '$' + adRev.toFixed(2), 'estimated')
                        + stat('Monetized playbacks', formatNum(playbacks), '')
                        + stat('Ad impressions', formatNum(impressions), '')
                        + '</div><div class="studio-empty-cta" style="padding:16px 0;font-weight:400;"><span style="max-width:520px;">Values are estimates and may change. Final payments are in YouTube Studio.</span></div>';
                } catch (e) {
                    content.innerHTML = '<div class="studio-empty-cta">Could not load revenue data.</div>';
                }
            }

            // Caption replace (high quota)
            let __captionReplaceTarget = null;
            function openCaptionReplace(captionId, language, name) {
                __captionReplaceTarget = { id: captionId, language: language || 'en', name: name || '' };
                let inp = document.getElementById('captionReplaceFile');
                if (!inp) {
                    inp = document.createElement('input');
                    inp.type = 'file';
                    inp.id = 'captionReplaceFile';
                    inp.accept = '.srt,.vtt';
                    inp.style.display = 'none';
                    document.body.appendChild(inp);
                    inp.addEventListener('change', async (e) => {
                        const file = e.target.files && e.target.files[0];
                        const t = __captionReplaceTarget;
                        const sel = document.getElementById('captionsVideoSelect');
                        if (!file || !t) return;
                        if (!sel || !sel.value) { alert('Select a video first.'); e.target.value = ''; return; }
                        const ok = confirm('⚠ High quota use\n\nReplacing a caption track uses about 450 YouTube API quota units. Continue?');
                        if (!ok) { e.target.value = ''; return; }
                        const fd = new FormData();
                        fd.append('video_id', sel.value);
                        fd.append('language', t.language);
                        fd.append('name', t.name || file.name.replace(/\.[^.]+$/, ''));
                        fd.append('file', file);
                        const url = window.Laravel.routes.studioCaptionUpdate.replace(':captionId', encodeURIComponent(t.id));
                        try {
                            const res = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json' }, body: fd });
                            const data = await res.json();
                            if (data.success) loadCaptions(); else { alert(data.error || 'Failed to replace caption'); loadCaptions(); }
                        } catch (err) { alert('Error: ' + err.message); }
                        finally { e.target.value = ''; __captionReplaceTarget = null; }
                    });
                }
                inp.value = '';
                inp.click();
            }

            // ---- Live Tab (Phase 3) ----
            async function loadLive() {
                const content = document.getElementById('live-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('list');
                try {
                    const res = await fetch(window.Laravel.routes.studioLive, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.error && !(data.broadcasts && data.broadcasts.length)) {
                        content.innerHTML = '<div class="studio-empty-cta">Live data unavailable.<span>' + escapeHtml(data.error) + '</span></div>';
                        return;
                    }
                    renderLive(data.broadcasts || []);
                } catch (e) {
                    content.innerHTML = '<div class="studio-empty-cta">Could not load live broadcasts.</div>';
                }
            }
            function renderLive(items) {
                const content = document.getElementById('live-content');
                if (!items.length) {
                    content.innerHTML = '<div class="studio-empty-cta">No live broadcasts found.<span>Scheduled, live and past streams will appear here. Concurrent viewer counts are not available from the API.</span></div>';
                    return;
                }
                const badge = (s) => {
                    const map = { live: ['LIVE', '#dc2626'], upcoming: ['UPCOMING', '#d97706'], complete: ['ENDED', '#64748b'], completed: ['ENDED', '#64748b'] };
                    const [t, c] = map[(s || '').toLowerCase()] || [s || '—', '#64748b'];
                    return `<span class="live-badge" style="background:${c}">${t}</span>`;
                };
                content.innerHTML = items.map(b => `
                    <div class="live-row">
                        <div class="mini-video-thumb" style="width:150px;flex-shrink:0;border-radius:10px;overflow:hidden;">
                            ${b.thumbnail_url ? `<img src="${escapeHtml(b.thumbnail_url)}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none';this.parentNode.classList.add('thumb-ph')">` : '<div class="mini-video-fallback">📺</div>'}
                        </div>
                        <div class="live-meta">
                            <div class="live-title">${escapeHtml(b.title || 'Untitled')} ${badge(b.lifecycle_status)}</div>
                            <div class="live-sub">
                                ${b.scheduled_start ? 'Scheduled: ' + new Date(b.scheduled_start).toLocaleString() : ''}
                                ${b.actual_start ? ' · Started: ' + new Date(b.actual_start).toLocaleString() : ''}
                            </div>
                            <div class="live-links">
                                <a class="monetization-link" href="${escapeHtml(b.watch_url)}" target="_blank" rel="noopener">Open on YouTube →</a>
                                ${b.live_chat_id ? `<button type="button" class="pl-act live-chat-btn" data-chat="${escapeHtml(b.live_chat_id)}">Live chat</button>` : ''}
                            </div>
                        </div>
                    </div>`).join('') + '<div id="liveChatMsg" class="live-chat-msg"></div>';

                content.querySelectorAll('.live-chat-btn').forEach(btn => {
                    btn.addEventListener('click', () => loadLiveChat(btn.dataset.chat));
                });
            }

            async function loadLiveChat(liveChatId) {
                const panel = document.getElementById('liveChatMsg');
                if (!panel) return;
                panel.innerHTML = '<div class="studio-loading">Loading live chat…</div>';
                try {
                    const res = await fetch(window.Laravel.routes.studioLiveChat + '?live_chat_id=' + encodeURIComponent(liveChatId), { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.error) {
                        panel.innerHTML = '<div class="studio-empty-cta" style="padding:16px;">Live chat unavailable.<span>' + escapeHtml(data.error) + '</span></div>';
                        return;
                    }
                    if (!data.items || !data.items.length) {
                        panel.innerHTML = '<div class="studio-empty-cta" style="padding:16px;">No live chat messages yet.</div>';
                        return;
                    }
                    panel.innerHTML = '<div class="block-head"><h4>Live chat</h4><span>' + data.items.length + '</span></div>' + data.items.map(m => `
                        <div class="live-chat-row">
                            <strong>${escapeHtml(m.author)}</strong>
                            <span>${escapeHtml(m.message)}</span>
                        </div>`).join('');
                } catch (e) {
                    panel.innerHTML = '<div class="studio-empty-cta" style="padding:16px;">Could not load live chat.</div>';
                }
            }

            // ---- Settings Tab (Phase 3, read-only) ----
            async function loadSettings() {
                const content = document.getElementById('settings-content');
                if (!content) return;
                content.innerHTML = panelSkeleton('cards');
                try {
                    const res = await fetch(window.Laravel.routes.studioSettings, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.error || !data.settings) {
                        content.innerHTML = '<div class="studio-empty-cta">Settings unavailable.<span>' + escapeHtml(data.error || '') + '</span></div>';
                        return;
                    }
                    renderSettings(data.settings);
                } catch (e) {
                    content.innerHTML = '<div class="studio-empty-cta">Could not load channel settings.</div>';
                }
            }
            function renderSettings(s) {
                const content = document.getElementById('settings-content');
                const row = (label, value) => `<div class="settings-row"><span class="settings-label">${label}</span><span class="settings-value">${escapeHtml(value || '—')}</span></div>`;
                content.innerHTML = `
                    <div class="studio-block">
                        <div class="block-head"><h4>Keywords <span style="font-weight:400;color:var(--muted);">(editable)</span></h4></div>
                        <div class="settings-edit">
                            <input id="settingsKeywords" class="studio-select" style="flex:1;min-width:0;" value="${escapeHtml(s.keywords || '')}" placeholder="comma separated keywords">
                            <button type="button" id="saveKeywordsBtn" class="studio-sync-btn">Save</button>
                        </div>
                    </div>
                    <div class="studio-block">
                        <div class="block-head"><h4>Channel</h4></div>
                        <div class="settings-list">
                            ${row('Title', s.title)}
                            ${row('Handle', s.custom_url)}
                            ${row('Country', s.country)}
                            ${row('Default language', s.default_language)}
                            ${row('Privacy', s.privacy_status)}
                            ${row('Made for kids', s.made_for_kids === true ? 'Yes' : (s.made_for_kids === false ? 'No' : '—'))}
                        </div>
                    </div>
                    <div class="studio-block">
                        <div class="block-head"><h4>Description</h4></div>
                        <div class="settings-description">${escapeHtml(s.description || '—')}</div>
                    </div>
                    <div class="studio-empty-cta" style="padding:16px 0;font-weight:400;"><span style="max-width:560px;">Most YouTube Studio settings (monetization, permissions, advanced features) are not available through the API. Manage them in YouTube Studio.</span></div>`;

                document.getElementById('saveKeywordsBtn')?.addEventListener('click', async () => {
                    const val = document.getElementById('settingsKeywords').value;
                    const res = await fetch(window.Laravel.routes.studioSettingsUpdate, {
                        method: 'PUT', credentials: 'same-origin',
                        headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({ channel_id: s.id, keywords: val })
                    });
                    const data = await res.json();
                    if (data.success) { alert('Keywords saved.'); loadSettings(); }
                    else alert(data.error || 'Failed to save');
                });
            }

            // Sync Tab
            async function loadSyncLogs() {
                const tbody = document.getElementById('syncLogsBody');
                if (!tbody) return;
                tbody.innerHTML = '<tr><td colspan="6" style="padding:20px;text-align:center;color:var(--muted);">Loading...</td></tr>';
                try {
                    const res = await fetch(window.Laravel.routes.studioSyncLogs, {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.error) {
                        tbody.innerHTML = '<tr><td colspan="6" style="padding:20px;text-align:center;color:var(--muted);">' + data.error + '</td></tr>';
                        return;
                    }
                    renderSyncLogs(data.logs || []);
                } catch (e) {
                    console.warn('Failed to load sync logs', e);
                }
            }

            function renderSyncLogs(logs) {
                const tbody = document.getElementById('syncLogsBody');
                if (!tbody) return;
                if (!logs.length) {
                    tbody.innerHTML = '<tr><td colspan="6" style="padding:20px;text-align:center;color:var(--muted);">No sync logs yet</td></tr>';
                    return;
                }
                tbody.innerHTML = logs.map(log => `
                    <tr style="border-bottom:1px solid var(--line);">
                        <td style="padding:10px;font-size:11px;color:var(--ink);">${log.started_at ? new Date(log.started_at).toLocaleString() : '—'}</td>
                        <td style="padding:10px;font-size:11px;color:var(--muted);">${escapeHtml(log.sync_type)}</td>
                        <td style="padding:10px;">
                            <span style="display:inline-block;padding:2px 8px;border-radius:99px;font-size:10px;font-weight:600;${log.status === 'completed' ? 'background:#e8f8f0;color:var(--green)' : log.status === 'failed' ? 'background:#fdf2e9;color:#e74c3c' : 'background:#fef3c7;color:#92400e'}">${escapeHtml(log.status)}</span>
                        </td>
                        <td style="padding:10px;font-size:11px;color:var(--muted);">${log.items_processed || 0} / ${log.items_failed || 0} failed</td>
                        <td style="padding:10px;font-size:11px;color:var(--muted);">${log.quota_units_used || 0} units</td>
                        <td style="padding:10px;font-size:11px;color:var(--muted);">${log.completed_at ? Math.round((new Date(log.completed_at) - new Date(log.started_at)) / 1000) + 's' : '—'}</td>
                    </tr>
                `).join('');
            }

            // ---- Manual Sync (header + sync tab) ----
            async function doStudioSync() {
                const btns = [document.getElementById('studioSyncBtn'), document.getElementById('manualSyncBtn')].filter(Boolean);
                const labels = btns.map(b => b.innerHTML);
                btns.forEach(b => { b.disabled = true; });
                const tabBtn = document.getElementById('manualSyncBtn');
                if (tabBtn) tabBtn.innerHTML = '<span>Syncing…</span>';
                const syncText = document.getElementById('syncStatusText');
                if (syncText) syncText.textContent = 'Syncing…';
                try {
                    const res = await fetch(window.Laravel.routes.studioSync, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                        body: JSON.stringify({})
                    });
                    const data = await res.json();
                    if (res.ok) {
                        if (syncText) syncText.textContent = data.last_synced_at ? ('Last synced: ' + new Date(data.last_synced_at).toLocaleString()) : 'Synced just now';
                        const hdr = document.getElementById('studioLastSync');
                        if (hdr && data.last_synced_at) hdr.textContent = '· ' + new Date(data.last_synced_at).toLocaleTimeString();
                        await loadSyncLogs();
                        await loadOverview();
                        if (data.retry_after) startSyncCooldown(Number(data.retry_after));
                    } else if (res.status === 429) {
                        const secs = Number(data.retry_after || 300);
                        if (syncText) syncText.textContent = data.quota_reached ? (data.message || 'Quota reached') : 'On cooldown';
                        startSyncCooldown(secs, data.quota_reached ? (data.message || 'Quota reached') : null);
                    } else {
                        alert(data.message || 'Sync failed');
                        if (syncText) syncText.textContent = 'Sync failed';
                        btns.forEach((b, i) => { b.disabled = false; b.innerHTML = labels[i]; });
                    }
                } catch (e) {
                    alert('Error: ' + e.message);
                    btns.forEach((b, i) => { b.disabled = false; b.innerHTML = labels[i]; });
                }
            }

            let __syncCooldownTimer = null;
            function startSyncCooldown(seconds, customMsg) {
                const btns = [document.getElementById('studioSyncBtn'), document.getElementById('manualSyncBtn')].filter(Boolean);
                const syncText = document.getElementById('syncStatusText');
                let remaining = Math.max(0, seconds | 0);
                if (__syncCooldownTimer) clearInterval(__syncCooldownTimer);
                const tick = () => {
                    if (remaining <= 0) {
                        clearInterval(__syncCooldownTimer);
                        __syncCooldownTimer = null;
                        btns.forEach(b => { b.disabled = false; });
                        if (syncText && !customMsg) syncText.textContent = 'Ready to refresh';
                        return;
                    }
                    const mm = String(Math.floor(remaining / 60)).padStart(2, '0');
                    const ss = String(remaining % 60).padStart(2, '0');
                    btns.forEach(b => { b.disabled = true; });
                    if (syncText) syncText.textContent = (customMsg ? customMsg + ' · ' : 'Next refresh in ') + mm + ':' + ss;
                    remaining--;
                };
                tick();
                __syncCooldownTimer = setInterval(tick, 1000);
            }
            document.getElementById('studioSyncBtn')?.addEventListener('click', doStudioSync);
            document.getElementById('manualSyncBtn')?.addEventListener('click', doStudioSync);

            // Channel Switcher
            document.getElementById('studioChannelSelect')?.addEventListener('change', async (e) => {
                const channelId = e.target.value;
                if (!channelId) return;
                currentStudioChannelId = channelId;
                try {
                    const res = await fetch(window.Laravel.routes.studioSwitchChannel, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-CSRF-TOKEN': window.Laravel.csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                        body: JSON.stringify({ channel_id: channelId })
                    });
                    const data = await res.json();
                    if (res.ok && data.channel) {
                        updateChannelInfo(data.channel);
                        await loadOverview();
                    } else {
                        alert(data.message || 'Failed to switch channel');
                    }
                } catch (err) {
                    console.warn('Failed to switch channel', err);
                }
            });

            // Reconnect button
            document.getElementById('studioReconnectBtn')?.addEventListener('click', () => {
                window.location.href = '{{ route("connect.google") }}';
            });

            // Video Drawer
            let __lastOpenVideoAt = 0;
            let __lastOpenVideoId = null;
            async function openVideoDrawer(videoId) {
                if (!videoDrawer || !drawerContent) return;
                const __now = Date.now();
                if (videoId === __lastOpenVideoId && (__now - __lastOpenVideoAt) < 600) return;
                __lastOpenVideoId = videoId;
                __lastOpenVideoAt = __now;
                // Safety: if the drawer ever ends up inside a hidden ancestor, hoist it to <body>
                if (videoDrawer.closest('[hidden]')) {
                    document.body.appendChild(videoDrawer);
                }
                videoDrawerVideoId = videoId;
                drawerContent.innerHTML = renderDrawerSkeleton(videoId);
                videoDrawer.hidden = false;
                videoDrawer.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                // Animate in
                requestAnimationFrame(() => {
                    videoDrawer.style.transform = 'translateX(0)';
                });

                try {
                    const res = await fetch(window.Laravel.routes.studioVideoDetail.replace(':videoId', encodeURIComponent(videoId)), {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (data.error) {
                        drawerContent.innerHTML = '<div class="studio-empty">' + data.error + '</div>';
                        return;
                    }
                    renderVideoDrawer(data);
                } catch (e) {
                    console.warn('Failed to load video detail', e);
                }
            }

            function closeVideoDrawer() {
                if (!videoDrawer) return;
                videoDrawer.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    videoDrawer.hidden = true;
                    drawerContent.innerHTML = '';
                    videoDrawerVideoId = null;
                }, 300);
            }

            const YT_CATEGORIES = {
                '1': 'Film & Animation', '2': 'Autos & Vehicles', '10': 'Music', '15': 'Pets & Animals',
                '17': 'Sports', '19': 'Travel & Events', '20': 'Gaming', '22': 'People & Blogs',
                '23': 'Comedy', '24': 'Entertainment', '25': 'News & Politics', '26': 'Howto & Style',
                '27': 'Education', '28': 'Science & Technology', '29': 'Nonprofits & Activism',
                '43': 'Shows'
            };
            function categoryName(id) {
                if (!id) return '—';
                return YT_CATEGORIES[String(id)] || ('Category ' + id);
            }

            function youtubeEmbed(videoId) {
                if (!videoId) return '';
                return `<div class="drawer-embed">
                    <iframe src="https://www.youtube.com/embed/${encodeURIComponent(videoId)}?rel=0"
                            title="YouTube video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen loading="lazy"></iframe>
                </div>`;
            }

            function renderDrawerSkeleton(videoId) {
                const sk = (w, h) => `<div class="sk" style="width:${w};height:${h || '10px'};border-radius:6px;"></div>`;
                return `
                    <div class="drawer-video-meta" style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--line);">
                        ${youtubeEmbed(videoId)}
                        <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                            ${sk('70px','12px')}${sk('60px','12px')}${sk('90px','12px')}${sk('80px','12px')}
                        </div>
                        <div style="display:flex;flex-direction:column;gap:6px;">${sk('100%','10px')}${sk('80%','10px')}</div>
                    </div>
                    <div class="drawer-section" style="margin-bottom:20px;">
                        <div class="sk" style="width:150px;height:14px;border-radius:6px;margin-bottom:12px;"></div>
                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;">
                            ${[0,1,2,3].map(() => `<div class="sk-card"><div class="sk" style="width:60%;height:9px;border-radius:5px;"></div><div class="sk" style="width:45%;height:20px;border-radius:6px;margin-top:8px;"></div></div>`).join('')}
                        </div>
                    </div>
                    <div class="drawer-section">
                        <div class="sk" style="width:120px;height:14px;border-radius:6px;margin-bottom:12px;"></div>
                        ${[0,1,2].map(() => `
                            <div style="display:flex;gap:10px;align-items:flex-start;margin-bottom:12px;">
                                <div class="sk" style="width:26px;height:26px;border-radius:50%;flex-shrink:0;"></div>
                                <div style="flex:1;display:flex;flex-direction:column;gap:6px;">
                                    ${sk('35%','10px')}${sk('100%','9px')}${sk('85%','9px')}
                                </div>
                            </div>`).join('')}
                    </div>`;
            }

            function renderDrawerCommentThread(c) {
                const initials = (name) => {
                    const parts = String(name || '?').trim().split(/\s+/).filter(Boolean);
                    if (parts.length >= 2) return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
                    return parts[0] ? parts[0].substring(0, 2).toUpperCase() : '?';
                };
                const avatar = c.avatar
                    ? `<img src="${escapeHtml(c.avatar)}" alt="" class="comment-avatar-img" loading="lazy" onerror="this.style.display='none';this.parentNode.innerHTML='<span class=&quot;comment-avatar-initials&quot;>${escapeHtml(initials(c.author))}</span>'">`
                    : `<span class="comment-avatar-initials">${escapeHtml(initials(c.author))}</span>`;
                const replies = c.replies || [];
                const shown = 2;
                const extra = replies.slice(shown);
                const repliesHtml = replies.length ? `
                    <div class="comment-replies">
                        <div class="replies-list">
                            ${replies.slice(0, shown).map(r => renderDrawerReply(r, initials)).join('')}
                            ${extra.map(r => `<div class="reply-item reply-extra" hidden>${renderDrawerReply(r, initials)}</div>`).join('')}
                        </div>
                        ${extra.length ? `<button type="button" class="show-more-replies" data-count="${extra.length}" data-expanded="0">View ${extra.length} more ${extra.length === 1 ? 'reply' : 'replies'}</button>` : ''}
                    </div>` : '';
                return `
                    <article class="comment-thread depth-0">
                        <div class="comment-main">
                            <div class="comment-avatar-wrapper"><div class="comment-avatar">${avatar}</div></div>
                            <div class="comment-body">
                                <div class="comment-toprow">
                                    <strong class="author-name">${escapeHtml(c.author)}</strong>
                                    <time class="comment-time">${escapeHtml(c.time || '')}</time>
                                </div>
                                <div class="comment-text">${escapeHtml(c.text)}</div>
                            </div>
                        </div>
                        ${repliesHtml}
                    </article>`;
            }

            function renderDrawerReply(r, initials) {
                const avatar = `<span class="comment-avatar-initials">${escapeHtml(initials(r.author))}</span>`;
                return `
                    <article class="comment-thread depth-1">
                        <div class="comment-main">
                            <div class="comment-avatar-wrapper"><div class="comment-avatar">${avatar}</div></div>
                            <div class="comment-body">
                                <div class="comment-toprow">
                                    <strong class="author-name">${escapeHtml(r.author)}</strong>
                                    <time class="comment-time">${escapeHtml(r.time || '')}</time>
                                </div>
                                <div class="comment-text">${escapeHtml(r.text)}</div>
                            </div>
                        </div>
                    </article>`;
            }

            function renderVideoDrawer(data) {
                const video = data.video;
                const analytics = data.analytics || {};
                const retention = data.retention || {};
                const traffic = data.traffic || {};
                const audience = data.audience || {};
                const comments = data.comments || [];
                const commentTotal = data.comment_total || comments.length;

                if (!video) {
                    drawerContent.innerHTML = '<div class="studio-empty">Video not found</div>';
                    return;
                }

                if (drawerVideoTitle) drawerVideoTitle.textContent = video.title || 'Video Details';

                const watchTimeText = (analytics.watch_time !== null && analytics.watch_time !== undefined && analytics.watch_time > 0)
                    ? formatMinutes(analytics.watch_time) : 'Not available';
                const avgDurText = (analytics.avg_duration !== null && analytics.avg_duration !== undefined && analytics.avg_duration > 0)
                    ? formatDuration(analytics.avg_duration) : 'Not available';
                const engagementText = (analytics.views > 0 && analytics.engagement_rate)
                    ? Number(analytics.engagement_rate).toFixed(2) + '%' : '—';

                drawerContent.innerHTML = `
                    <div class="drawer-video-meta" style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--line);">
                        ${youtubeEmbed(video.id)}
                        <div style="display:flex;flex-wrap:wrap;gap:12px;font-size:12px;color:var(--muted);margin-bottom:8px;">
                            <span><strong>Privacy:</strong> ${escapeHtml(video.privacy_status || video.privacy || '—')}</span>
                            <span><strong>Duration:</strong> ${formatDuration(video.duration_seconds || 0)}</span>
                            <span><strong>Published:</strong> ${video.published_at ? new Date(video.published_at).toLocaleDateString() : (video.published || '—')}</span>
                            <span><strong>Category:</strong> ${escapeHtml(categoryName(video.category_id))}</span>
                        </div>
                        <div style="font-size:13px;line-height:1.5;color:var(--ink);display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">${escapeHtml(video.description || '')}</div>
                    </div>

                    <div class="drawer-section" style="margin-bottom:20px;">
                        <h4 style="margin:0 0 12px;font-size:15px;font-weight:600;">Performance (last 30 days)</h4>
                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:12px;">
                            <div style="background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:12px;">
                                <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Views</div>
                                <div style="font-size:20px;font-weight:700;color:var(--ink);">${formatNum(analytics.views || 0)}</div>
                            </div>
                            <div style="background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:12px;">
                                <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Watch Time</div>
                                <div style="font-size:20px;font-weight:700;color:var(--ink);">${watchTimeText}</div>
                            </div>
                            <div style="background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:12px;">
                                <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Avg Duration</div>
                                <div style="font-size:20px;font-weight:700;color:var(--ink);">${avgDurText}</div>
                            </div>
                            <div style="background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:12px;">
                                <div style="font-size:11px;color:var(--muted);margin-bottom:4px;">Engagement Rate</div>
                                <div style="font-size:20px;font-weight:700;color:var(--ink);">${engagementText}</div>
                            </div>
                        </div>
                        ${analytics.has_analytics === false ? '<div style="font-size:11px;color:var(--muted);margin-top:8px;">Watch time & retention need the YouTube Analytics API enabled; views are from live video stats.</div>' : ''}
                    </div>

                    ${retention.data && retention.data.length ? `
                        <div class="drawer-section" style="margin-bottom:20px;">
                            <h4 style="margin:0 0 12px;font-size:15px;font-weight:600;">${'Audience Retention'}</h4>
                            <div style="height:160px;background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:12px;position:relative;">
                                <svg width="100%" height="100%" viewBox="0 0 400 140" preserveAspectRatio="none">
                                    <polyline fill="none" stroke="var(--blue)" stroke-width="2" points="${retention.data.map((r, i) => (i / (retention.data.length - 1)) * 400 + ',' + (140 - (r.watch_ratio || 0) * 140)).join(' ')}" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                                </svg>
                                <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--muted);margin-top:8px;">
                                    <span>Start (0%)</span>
                                    <span>50%</span>
                                    <span>End (100%)</span>
                                </div>
                            </div>
                        </div>
                    ` : ''}

                    ${traffic.sources && traffic.sources.length ? `
                        <div class="drawer-section" style="margin-bottom:20px;">
                            <h4 style="margin:0 0 12px;font-size:15px;font-weight:600;">${'Traffic Sources'}</h4>
                            <div style="display:flex;flex-direction:column;gap:8px;">
                                ${traffic.sources.slice(0, 5).map(s => `
                                    <div style="display:flex;align-items:center;gap:8px;">
                                        <span style="width:120px;font-size:11px;font-weight:500;color:var(--ink);">${escapeHtml(s.traffic_source_type)}</span>
                                        <div style="flex:1;height:6px;background:#eef2fb;border-radius:3px;overflow:hidden;">
                                            <div style="height:100%;background:var(--blue);width:${s.views ? Math.min(100, (s.views / (traffic.sources[0]?.views || 1)) * 100) : 0}%;"></div>
                                        </div>
                                        <span style="width:60px;font-size:10px;color:var(--muted);text-align:right;">${formatNum(s.views)}</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    ` : ''}

                    ${Object.keys(audience).length ? `
                        <div class="drawer-section" style="margin-bottom:20px;">
                            <h4 style="margin:0 0 12px;font-size:15px;font-weight:600;">${'Top Audience Segments'}</h4>
                            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;">
                                ${Object.entries(audience).slice(0, 4).map(([key, demo]) => demo && demo.items && demo.items.length ? `
                                    <div style="background:var(--surface);border:1px solid var(--line);border-radius:8px;padding:10px;">
                                        <div style="font-size:10px;font-weight:600;color:var(--muted);margin-bottom:4px;text-transform:capitalize;">${escapeHtml(demo.label || key)}</div>
                                        <div style="font-size:11px;color:var(--ink);">${escapeHtml(demo.items[0]?.dimension_value || '—')}</div>
                                    </div>
                                ` : '').join('')}
                            </div>
                        </div>
                    ` : ''}

                    ${comments.length ? `
                        <div class="drawer-section">
                            <h4 style="margin:0 0 12px;font-size:15px;font-weight:600;">Comments (${commentTotal})</h4>
                            <div class="drawer-comment-trail" style="max-height:360px;overflow-y:auto;">
                                ${comments.map(c => renderDrawerCommentThread(c)).join('')}
                            </div>
                        </div>
                    ` : ''}
                `;
            }

            function debounce(fn, delay) {
                let timeoutId;
                return (...args) => {
                    clearTimeout(timeoutId);
                    timeoutId = setTimeout(() => fn(...args), delay);
                }
            }

            // Close handlers
            document.getElementById('closeDrawerBtn')?.addEventListener('click', closeVideoDrawer);

            // ---- Drawer drag (header) + resize (left edge) ----
            (function setupDrawerDragResize() {
                const drawer = document.getElementById('videoDrawer');
                const handle = document.getElementById('drawerResizeHandle');
                const header = document.getElementById('drawerHeader');
                if (!drawer) return;

                const savedW = parseInt(localStorage.getItem('reelsetu.drawerW') || '', 10);
                if (savedW && savedW > 320) { drawer.style.width = savedW + 'px'; drawer.style.maxWidth = savedW + 'px'; }

                // Resize from left edge
                if (handle) {
                    handle.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        const startX = e.clientX;
                        const startW = drawer.getBoundingClientRect().width;
                        document.body.style.userSelect = 'none';
                        const move = (ev) => {
                            const maxW = Math.min(window.innerWidth - 16, Math.round(window.innerWidth * 0.92));
                            const w = Math.max(340, Math.min(maxW, startW + (startX - ev.clientX)));
                            drawer.style.width = w + 'px';
                            drawer.style.maxWidth = w + 'px';
                        };
                        const up = () => {
                            document.body.style.userSelect = '';
                            document.removeEventListener('mousemove', move);
                            document.removeEventListener('mouseup', up);
                            const w = Math.round(drawer.getBoundingClientRect().width);
                            localStorage.setItem('reelsetu.drawerW', String(w));
                        };
                        document.addEventListener('mousemove', move);
                        document.addEventListener('mouseup', up);
                    });
                }

                // Drag horizontally by the header
                if (header) {
                    header.addEventListener('mousedown', (e) => {
                        if (e.target.closest('button')) return;
                        e.preventDefault();
                        const rect = drawer.getBoundingClientRect();
                        const startX = e.clientX;
                        const startRight = Math.max(0, window.innerWidth - rect.right);
                        const w = rect.width;
                        drawer.style.transition = 'none';
                        document.body.style.userSelect = 'none';
                        const move = (ev) => {
                            let r = startRight + (startX - ev.clientX);
                            r = Math.max(0, Math.min(window.innerWidth - w, r));
                            drawer.style.right = r + 'px';
                        };
                        const up = () => {
                            drawer.style.transition = 'transform 0.3s ease';
                            document.body.style.userSelect = '';
                            document.removeEventListener('mousemove', move);
                            document.removeEventListener('mouseup', up);
                        };
                        document.addEventListener('mousemove', move);
                        document.addEventListener('mouseup', up);
                    });
                }
            })();

            videoDrawer?.querySelector('[data-close-modal]')?.addEventListener('click', closeVideoDrawer);
            videoDrawer?.addEventListener('click', e => {
                if (e.target === videoDrawer) closeVideoDrawer();
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    if (videoDrawer && !videoDrawer.hidden) closeVideoDrawer();
                    else if (studioModal && !studioModal.hidden) closeStudioModal();
                    else if (videoCommentsModal && !videoCommentsModal.hidden) closeVideoCommentsModal();
                    else if (videoModal && !videoModal.hidden) closeVideoModal();
                }
            });

            // Handle openVideoDrawer custom event from comments.js
            window.addEventListener('openVideoDrawer', (e) => {
                if (e.detail && e.detail.videoId) {
                    openVideoDrawer(e.detail.videoId);
                }
            });

            // Direct fallback: any "open video" button anywhere on the page
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.open-video-btn');
                if (btn && btn.dataset.videoId) {
                    e.preventDefault();
                    e.stopPropagation();
                    openVideoDrawer(btn.dataset.videoId);
                }
            });

            // ---- Self-contained comment interactions (reply / like / show-more) ----
            document.addEventListener('input', (e) => {
                if (e.target.classList && e.target.classList.contains('reply-textarea')) {
                    const box = e.target.closest('.reply-box');
                    const cc = box && box.querySelector('.char-count');
                    if (cc) cc.textContent = `${e.target.value.length}/2000`;
                }
            });

            document.addEventListener('click', async (e) => {
                // Show more / show less replies
                const moreBtn = e.target.closest('.show-more-replies');
                if (moreBtn) {
                    e.preventDefault();
                    const wrap = moreBtn.closest('.comment-replies');
                    const extras = wrap ? wrap.querySelectorAll('.reply-extra') : [];
                    const expanded = moreBtn.dataset.expanded === '1';
                    extras.forEach(el => { el.hidden = expanded; });
                    moreBtn.dataset.expanded = expanded ? '0' : '1';
                    const n = moreBtn.dataset.count || extras.length;
                    moreBtn.textContent = expanded ? `View ${n} more ${n === '1' ? 'reply' : 'replies'}` : 'Show less';
                    return;
                }

                // Toggle reply box
                const replyBtn = e.target.closest('.reply-btn');
                if (replyBtn) {
                    e.preventDefault();
                    const thread = replyBtn.closest('.comment-thread');
                    const box = thread && thread.querySelector('.reply-box');
                    if (!box) return;
                    if (box.hasAttribute('hidden')) {
                        box.removeAttribute('hidden');
                        const ta = box.querySelector('.reply-textarea');
                        if (ta) setTimeout(() => ta.focus(), 0);
                    } else {
                        box.setAttribute('hidden', '');
                    }
                    return;
                }

                // Cancel reply
                const cancelBtn = e.target.closest('.reply-cancel-btn');
                if (cancelBtn) {
                    e.preventDefault();
                    const box = cancelBtn.closest('.reply-box');
                    if (box) box.setAttribute('hidden', '');
                    return;
                }

                // Submit reply
                const submitBtn = e.target.closest('.reply-submit-btn');
                if (submitBtn) {
                    e.preventDefault();
                    const box = submitBtn.closest('.reply-box');
                    const textarea = box && box.querySelector('.reply-textarea');
                    const text = (textarea && textarea.value || '').trim();
                    const commentId = submitBtn.dataset.commentId || (box && box.closest('.comment-thread')?.dataset.commentId);
                    if (!text) { if (textarea) textarea.focus(); return; }
                    if (!commentId) return;

                    submitBtn.disabled = true;
                    const label = submitBtn.textContent;
                    submitBtn.textContent = 'Posting...';
                    try {
                        const res = await fetch(`/reelsetu/comments/${encodeURIComponent(commentId)}/reply`, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'X-CSRF-TOKEN': window.Laravel.csrfToken,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ text, platform: 'youtube' })
                        });
                        const data = await res.json();
                        if (res.ok) {
                            location.reload();
                        } else {
                            alert(data.message || 'Failed to post reply');
                        }
                    } catch (err) {
                        alert('Error: ' + err.message);
                    } finally {
                        submitBtn.disabled = false;
                        submitBtn.textContent = label;
                    }
                    return;
                }

                // Like toggle (local UI only)
                const likeBtn = e.target.closest('.like-btn');
                if (likeBtn) {
                    e.preventDefault();
                    const countEl = likeBtn.querySelector('.like-count');
                    const c = parseInt(countEl && countEl.textContent || '0', 10) || 0;
                    const liked = likeBtn.classList.toggle('liked');
                    if (countEl) countEl.textContent = liked ? c + 1 : Math.max(0, c - 1);
                    // fill heart when liked
                    const path = likeBtn.querySelector('svg path');
                    if (path) path.setAttribute('fill', liked ? 'currentColor' : 'none');
                    return;
                }
            });

            // Keep existing youtubeCard click for backward compat
            document.getElementById('youtubeCard')?.addEventListener('click', openStudioModal);
            document.getElementById('youtubeCard')?.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openStudioModal();
                }
            });

            // Close handlers for studio modal
            studioModal?.querySelectorAll('[data-close-modal]').forEach(el => {
                el.addEventListener('click', closeStudioModal);
            });
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') {
                    if (videoDrawer && !videoDrawer.hidden) closeVideoDrawer();
                    else if (studioModal && !studioModal.hidden) closeStudioModal();
                    else if (videoCommentsModal && !videoCommentsModal.hidden) closeVideoCommentsModal();
                    else if (videoModal && !videoModal.hidden) closeVideoModal();
                }
            });
        });
    </script>
    <style>
        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
    <script>
        function closeToast() {
            const toast = document.getElementById('pwa-toast');
            if (!toast) return;

            toast.style.opacity = '0';
            toast.style.transform = 'translate(-50%, -120%) scale(0.92)';
            setTimeout(() => toast.remove(), 300);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const toast = document.getElementById('pwa-toast');
            if (!toast) return;

            // Auto-hide after 3.5 seconds
            const autoHideTimer = setTimeout(closeToast, 3500);

            // Allow mobile users to swipe UP to dismiss
            let touchStartY = 0;
            toast.addEventListener('touchstart', (e) => {
                touchStartY = e.touches[0].clientY;
            }, { passive: true });

            toast.addEventListener('touchmove', (e) => {
                const touchCurrentY = e.touches[0].clientY;
                if (touchStartY - touchCurrentY > 20) {
                    clearTimeout(autoHideTimer);
                    closeToast();
                }
            }, { passive: true });
        });
    </script>

    {{-- Global Styles for Comments (scrollbars, no horizontal scroll) --}}
    <style>
        /* Global scrollbar styling */
        * {
            scrollbar-width: thin;
            scrollbar-color: #bcd3ff transparent;
        }
        *::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        *::-webkit-scrollbar-thumb {
            background: #bcd3ff;
            border-radius: 999px;
        }
        *::-webkit-scrollbar-track {
            background: transparent;
        }
        
        /* Mobile: hide scrollbar but keep scrolling */
        @media (max-width: 640px) {
            .comments-list,
            .video-modal-body,
            .studio-modal-body,
            .studio-drawer-body {
                scrollbar-width: none;
            }
            .comments-list::-webkit-scrollbar,
            .video-modal-body::-webkit-scrollbar,
            .studio-modal-body::-webkit-scrollbar,
            .studio-drawer-body::-webkit-scrollbar {
                display: none;
            }
        }

        /* Prevent horizontal overflow globally */
        html, body {
            overflow-x: hidden;
            max-width: 100%;
        }
        * {
            box-sizing: border-box;
        }
        .comment-text,
        .reply-box textarea {
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        img, video, table, .chart-wrap {
            max-width: 100%;
            height: auto;
        }
        .studio-modal-dialog,
        .video-modal-dialog {
            max-width: 100%;
        }
        .videos-toolbar,
        .comments-toolbar {
            flex-wrap: wrap;
        }
        .videos-search {
            min-width: 0;
        }
        .studio-select {
            min-width: 0;
            flex: 1;
        }
    </style>

@endsection
