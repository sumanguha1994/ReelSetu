@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('reelsetu-asset/assets/style.css') }}?v=33">
    <link rel="stylesheet" href="{{ asset('reelsetu-asset/assets/studio.css') }}?v=33">
    <style>
        .admin-wrap{max-width:1100px;margin:24px auto;padding:0 16px}
        .admin-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px;margin-bottom:16px}
        .admin-card h2{font-size:18px;margin:0 0 12px}
        .admin-table{width:100%;border-collapse:collapse;font-size:12.5px}
        .admin-table th,.admin-table td{padding:8px 10px;border-bottom:1px solid #eef1f7;text-align:left}
        .admin-table th{color:var(--muted);font-weight:600}
        .admin-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;align-items:end}
        .admin-form label{display:flex;flex-direction:column;gap:4px;font-size:12px;color:var(--muted)}
        .admin-form input,.admin-form select{padding:8px;border:1px solid var(--line);border-radius:8px;font:inherit}
        .btn-primary{background:var(--blue);color:#fff;border:0;border-radius:9px;padding:9px 14px;font-weight:600;cursor:pointer}
        .btn-sm{padding:5px 9px;font-size:11px;border-radius:7px;border:1px solid var(--line);background:#fff;cursor:pointer}
        .btn-danger{color:#dc2626;border-color:#fecaca}
        .flash{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:10px 12px;border-radius:10px;margin-bottom:12px;font-size:13px}
    </style>
@endpush

@section('content')
<div class="admin-wrap">
    @if(session('success'))<div class="flash">{{ session('success') }}</div>@endif

    <div class="admin-card">
        <h2>{{ __('dashboard.admin_ai_title') }}</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th><th>{{ __('dashboard.admin_ai_name') }}</th><th>{{ __('dashboard.admin_ai_type') }}</th>
                    <th>{{ __('dashboard.admin_ai_driver') }}</th><th>{{ __('dashboard.admin_ai_model') }}</th>
                    <th>{{ __('dashboard.admin_ai_key') }}</th><th>{{ __('dashboard.admin_ai_priority') }}</th>
                    <th>{{ __('dashboard.admin_ai_enabled') }}</th><th>{{ __('dashboard.admin_ai_limit') }}</th><th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($providers as $p)
                    <tr>
                        <td>{{ $p->id }}</td>
                        <td>{{ $p->name }}</td>
                        <td>{{ $p->type }}</td>
                        <td>{{ $p->driver }}</td>
                        <td>{{ $p->model }}</td>
                        <td>{{ $p->api_key ? '••••••' : '—' }}</td>
                        <td>{{ $p->priority }}</td>
                        <td>{{ $p->enabled ? '✓' : '✕' }}</td>
                        <td>{{ $p->daily_call_limit ?: '∞' }}</td>
                        <td>
                            <button class="btn-sm" onclick="testProvider({{ $p->id }})">{{ __('dashboard.admin_ai_test') }}</button>
                            <form action="{{ route('admin.ai.destroy', $p) }}" method="POST" style="display:inline" onsubmit="return confirm('{{ __('dashboard.admin_ai_delete') }}?')">
                                @csrf @method('DELETE')
                                <button class="btn-sm btn-danger">{{ __('dashboard.admin_ai_delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="color:var(--muted)">{{ __('dashboard.admin_ai_none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin-card">
        <h2>{{ __('dashboard.admin_ai_add') }}</h2>
        <form class="admin-form" action="{{ route('admin.ai.store') }}" method="POST">
            @csrf
            <label>{{ __('dashboard.admin_ai_name') }}<input name="name" required></label>
            <label>{{ __('dashboard.admin_ai_type') }}
                <select name="type" required><option value="text">text</option><option value="transcribe">transcribe</option></select>
            </label>
            <label>{{ __('dashboard.admin_ai_driver') }}
                <select name="driver" required>
                    <option value="openai">openai</option><option value="gemini">gemini</option>
                    <option value="claude">claude</option><option value="whisper_local">whisper_local</option>
                </select>
            </label>
            <label>{{ __('dashboard.admin_ai_model') }}<input name="model"></label>
            <label>{{ __('dashboard.admin_ai_key') }}<input name="api_key" type="password" autocomplete="new-password"></label>
            <label>{{ __('dashboard.admin_ai_priority') }}<input name="priority" type="number" value="100"></label>
            <label>{{ __('dashboard.admin_ai_limit') }}<input name="daily_call_limit" type="number" value="0"></label>
            <label style="flex-direction:row;align-items:center;gap:6px;"><input type="checkbox" name="enabled" value="1" checked> {{ __('dashboard.admin_ai_enabled') }}</label>
            <button class="btn-primary">{{ __('dashboard.admin_ai_add') }}</button>
        </form>
        <p style="font-size:11px;color:var(--muted);margin-top:8px;">{{ __('dashboard.admin_ai_claude_tooltip') }}</p>
    </div>
</div>

<script>
async function testProvider(id) {
    try {
        const res = await fetch(`/admin/ai-providers/${id}/test`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        });
        const data = await res.json();
        alert(data.ok ? '{{ __('dashboard.admin_ai_test_ok') }}' : (data.message || '{{ __('dashboard.admin_ai_test_fail') }}'));
    } catch (e) { alert('Error: ' + e.message); }
}
</script>
@endsection
