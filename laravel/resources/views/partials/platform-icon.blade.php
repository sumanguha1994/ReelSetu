@php
    $platform = $platform ?? 'youtube';
    $size = $size ?? 32;
    $rounded = $rounded ?? 10;
@endphp
@if($platform === 'youtube')
    <svg class="platform-icon platform-icon-youtube" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" role="img" aria-label="YouTube" style="border-radius:{{ $rounded }}px;">
        <rect width="32" height="32" rx="{{ $rounded }}" fill="#FF0033"/>
        <path d="M13 10.5 L22 16 L13 21.5 Z" fill="#fff"/>
    </svg>
@elseif($platform === 'instagram')
    <svg class="platform-icon platform-icon-instagram" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" role="img" aria-label="Instagram" style="border-radius:{{ $rounded }}px;">
        <defs>
            <linearGradient id="ig-grad-{{ $size }}" x1="0" y1="1" x2="1" y2="0">
                <stop offset="0%" stop-color="#feda75"/>
                <stop offset="35%" stop-color="#fa7e1e"/>
                <stop offset="70%" stop-color="#d62976"/>
                <stop offset="100%" stop-color="#4f5bd5"/>
            </linearGradient>
        </defs>
        <rect width="32" height="32" rx="{{ $rounded }}" fill="url(#ig-grad-{{ $size }})"/>
        <rect x="7" y="7" width="18" height="18" rx="5.5" fill="none" stroke="#fff" stroke-width="2"/>
        <circle cx="16" cy="16" r="4.2" fill="none" stroke="#fff" stroke-width="2"/>
        <circle cx="22" cy="10" r="1.3" fill="#fff"/>
    </svg>
@elseif($platform === 'facebook')
    <svg class="platform-icon platform-icon-facebook" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" role="img" aria-label="Facebook" style="border-radius:{{ $rounded }}px;">
        <rect width="32" height="32" rx="{{ $rounded }}" fill="#1877F2"/>
        <path d="M20.5 11.5h-2.3c-.8 0-1.2.5-1.2 1.3V15h3.4l-.5 3.6h-2.9v8.2h-3.7v-8.2h-2.6V15h2.6v-2.4c0-2.6 1.5-4 4-4h2.2z" fill="#fff"/>
    </svg>
@else
    <svg class="platform-icon" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" role="img" aria-label="Video" style="border-radius:{{ $rounded }}px;">
        <rect width="32" height="32" rx="{{ $rounded }}" fill="#64748b"/>
        <path d="M13 10.5 L22 16 L13 21.5 Z" fill="#fff"/>
    </svg>
@endif
