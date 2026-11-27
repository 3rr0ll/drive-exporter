<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Settings — {{ config('app.name') }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:        #0f172a;
            --surface:   #1e293b;
            --surface2:  #263348;
            --border:    #334155;
            --accent:    #6366f1;
            --text:      #f1f5f9;
            --muted:     #94a3b8;
            --success:   #22c55e;
            --warning:   #f59e0b;
            --danger:    #ef4444;
        }

        body { font-family: ui-sans-serif, system-ui, sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; }

        /* ── Nav ── */
        nav { background: var(--surface); border-bottom: 1px solid var(--border); padding: 0 1.5rem; height: 60px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 10; }
        .nav-brand { display: flex; align-items: center; gap: .6rem; font-weight: 700; font-size: 1.1rem; color: var(--text); text-decoration: none; }
        .nav-right { display: flex; align-items: center; gap: 1rem; }
        .btn-logout { display: flex; align-items: center; gap: .4rem; background: transparent; border: 1px solid var(--border); color: var(--muted); padding: .4rem .9rem; border-radius: .5rem; font-size: .875rem; cursor: pointer; transition: all .15s; }
        .btn-logout:hover { border-color: var(--danger); color: var(--danger); }

        /* ── Layout ── */
        .layout { display: flex; flex: 1; }

        /* ── Sidebar ── */
        aside { width: 220px; background: var(--surface); border-right: 1px solid var(--border); padding: 1.5rem 1rem; display: flex; flex-direction: column; gap: .25rem; flex-shrink: 0; }
        .sidebar-label { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); padding: .75rem .5rem .25rem; }
        .sidebar-link { display: flex; align-items: center; gap: .65rem; padding: .55rem .75rem; border-radius: .5rem; color: var(--muted); text-decoration: none; font-size: .9rem; transition: all .15s; }
        .sidebar-link:hover { background: var(--surface2); color: var(--text); }
        .sidebar-link.active { background: var(--surface2); color: var(--accent); }

        /* ── Main ── */
        main { flex: 1; padding: 2rem; overflow-y: auto; max-width: 1100px; }
        .page-header { margin-bottom: 1.75rem; }
        .page-header h1 { font-size: 1.5rem; font-weight: 700; }
        .page-header p  { color: var(--muted); margin-top: .25rem; font-size: .9rem; }

        /* ── Flash message ── */
        .flash { padding: .75rem 1.25rem; border-radius: .6rem; font-size: .9rem; margin-bottom: 1.5rem; display: flex; align-items: center; gap: .6rem; }
        .flash.success { background: rgba(34,197,94,.12); border: 1px solid rgba(34,197,94,.3); color: #4ade80; }
        .flash.error   { background: rgba(239,68,68,.12);  border: 1px solid rgba(239,68,68,.3);  color: #f87171; }

        /* ── Add variable card ── */
        .add-card { background: var(--surface); border: 1px solid var(--border); border-radius: .875rem; padding: 1.5rem; margin-bottom: 2rem; }
        .add-card h2 { font-size: 1rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .5rem; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: .75rem; }
        .form-grid-wide { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: .75rem; margin-top: .75rem; }
        .form-row { display: flex; gap: .75rem; align-items: flex-end; margin-top: .75rem; }
        label.field-label { display: block; font-size: .78rem; font-weight: 500; color: var(--muted); margin-bottom: .35rem; }
        input[type="text"], input[type="password"], select, textarea {
            width: 100%; padding: .6rem .9rem; border-radius: .45rem; border: 1px solid var(--border);
            background: var(--bg); color: var(--text); font-size: .875rem; outline: none; transition: border-color .15s;
        }
        input:focus, select:focus, textarea:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(99,102,241,.2); }
        textarea { resize: vertical; min-height: 60px; font-family: inherit; }
        select option { background: #1e293b; }

        .check-row { display: flex; align-items: center; gap: .5rem; font-size: .85rem; color: var(--muted); cursor: pointer; white-space: nowrap; }
        .check-row input[type="checkbox"] { accent-color: var(--accent); width: 15px; height: 15px; cursor: pointer; }

        /* ── Buttons ── */
        .btn { display: inline-flex; align-items: center; gap: .4rem; padding: .55rem 1.1rem; border-radius: .45rem; font-size: .85rem; font-weight: 600; cursor: pointer; border: none; transition: all .15s; white-space: nowrap; }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: #4f46e5; }
        .btn-sm { padding: .35rem .75rem; font-size: .8rem; }
        .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--muted); }
        .btn-ghost:hover { border-color: var(--accent); color: var(--accent); }
        .btn-danger { background: transparent; border: 1px solid transparent; color: var(--muted); }
        .btn-danger:hover { border-color: var(--danger); color: var(--danger); }
        .btn-save { background: rgba(99,102,241,.15); border: 1px solid rgba(99,102,241,.3); color: var(--accent); }
        .btn-save:hover { background: var(--accent); color: #fff; }

        /* ── Type tabs ── */
        .type-tabs { display: flex; gap: .5rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
        .tab-btn { padding: .4rem 1rem; border-radius: 999px; font-size: .82rem; font-weight: 600; cursor: pointer; border: 1px solid var(--border); background: transparent; color: var(--muted); transition: all .15s; }
        .tab-btn:hover, .tab-btn.active { background: var(--accent); border-color: var(--accent); color: #fff; }

        /* ── Variable group ── */
        .var-group { display: none; }
        .var-group.active { display: block; }
        .var-section { background: var(--surface); border: 1px solid var(--border); border-radius: .875rem; overflow: hidden; margin-bottom: 1.5rem; }
        .var-section-head { padding: .9rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .var-section-head h3 { font-size: .9rem; font-weight: 600; }

        /* ── Table ── */
        table { width: 100%; border-collapse: collapse; }
        th { padding: .65rem 1rem; text-align: left; font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .07em; color: var(--muted); border-bottom: 1px solid var(--border); background: rgba(255,255,255,.02); }
        td { padding: .7rem 1rem; font-size: .875rem; border-bottom: 1px solid rgba(255,255,255,.04); vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(255,255,255,.02); }

        .key-cell { font-family: ui-monospace, monospace; font-size: .82rem; color: #a5b4fc; font-weight: 600; }
        .badge { display: inline-flex; align-items: center; padding: .2rem .55rem; border-radius: 999px; font-size: .72rem; font-weight: 600; }
        .badge-secret   { background: rgba(239,68,68,.12);  color: #f87171; border: 1px solid rgba(239,68,68,.2); }
        .badge-required { background: rgba(245,158,11,.12); color: #fbbf24; border: 1px solid rgba(245,158,11,.2); }
        .badge-optional { background: rgba(148,163,184,.1); color: var(--muted); border: 1px solid rgba(148,163,184,.2); }

        /* ── Inline edit form ── */
        .edit-row { display: none; }
        .edit-row td { padding: 1rem; background: rgba(99,102,241,.05); border-top: 1px solid rgba(99,102,241,.2); }
        .edit-grid { display: grid; grid-template-columns: 2fr 1fr; gap: .75rem; margin-bottom: .75rem; }
        .edit-actions { display: flex; gap: .5rem; align-items: center; }

        .empty-state { padding: 2.5rem; text-align: center; color: var(--muted); font-size: .9rem; }

        /* ── Value display ── */
        .val-display { max-width: 280px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--muted); font-family: ui-monospace, monospace; font-size: .8rem; }
        .val-empty { color: #475569; font-style: italic; font-family: inherit; }
    </style>
</head>
<body>

{{-- Nav --}}
<nav>
    <a href="{{ route('dashboard') }}" class="nav-brand">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" style="color:var(--accent)">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
        </svg>
        {{ config('app.name', 'Drive Exporter') }}
    </a>
    <div class="nav-right">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Logout
            </button>
        </form>
    </div>
</nav>

<div class="layout">

    {{-- Sidebar --}}
    <aside>
        <span class="sidebar-label">Main</span>
        <a href="{{ route('dashboard') }}" class="sidebar-link">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>
        <a href="#" class="sidebar-link">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
            Files
        </a>
        <a href="#" class="sidebar-link">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Exports
        </a>
        <span class="sidebar-label">Settings</span>
        <a href="{{ route('settings.drive.index') }}" class="sidebar-link">Google Drive</a>
        <a href="{{ route('settings.env.index') }}" class="sidebar-link active">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06A1.65 1.65 0 0 0 15 19.4a1.65 1.65 0 0 0-1.65 1.5V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 8 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 3.6 15a1.65 1.65 0 0 0-1.5-1.65H2a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 3.6 8a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 8 3.6a1.65 1.65 0 0 0 1.65-1.5V2a2 2 0 0 1 4 0v.09A1.65 1.65 0 0 0 16 3.6a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 20.4 8a1.65 1.65 0 0 0 1.5 1.65H22a2 2 0 0 1 0 4h-.09A1.65 1.65 0 0 0 19.4 15z"/></svg>
            Env Variables
        </a>
    </aside>

    {{-- Main --}}
    <main>
        <div class="page-header">
            <h1>Environment Variables</h1>
            <p>Manage your application configuration, API credentials, and access keys.</p>
        </div>

        {{-- Flash --}}
        @if(session('success'))
            <div class="flash success">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                {!! session('success') !!}
            </div>
        @endif
        @if($errors->any())
            <div class="flash error">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                {{ $errors->first() }}
            </div>
        @endif

        {{-- ── Add New Variable ───────────────────────────── --}}
        <div class="add-card">
            <h2>
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" style="color:var(--accent)"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add New Variable
            </h2>
            <form method="POST" action="{{ route('settings.env.store') }}">
                @csrf
                <div class="form-grid">
                    <div>
                        <label class="field-label">KEY NAME <span style="color:var(--danger)">*</span></label>
                        <input type="text" name="key" placeholder="GOOGLE_CLIENT_ID" value="{{ old('key') }}" style="font-family:ui-monospace,monospace;text-transform:uppercase" oninput="this.value=this.value.toUpperCase().replace(/\s/g,'_')">
                    </div>
                    <div>
                        <label class="field-label">TYPE <span style="color:var(--danger)">*</span></label>
                        <select name="type">
                            <option value="auth"       {{ old('type')=='auth'       ? 'selected':'' }}>Auth</option>
                            <option value="google_api" {{ old('type')=='google_api' ? 'selected':'' }}>Google API</option>
                            <option value="app"        {{ old('type')=='app'        ? 'selected':'' }}>App</option>
                            <option value="other"      {{ old('type')=='other'      ? 'selected':'' }}>Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="field-label">ENVIRONMENTS</label>
                        <input type="text" name="environments" placeholder="all" value="{{ old('environments','all') }}">
                    </div>
                </div>
                <div class="form-grid-wide">
                    <div>
                        <label class="field-label">VALUE</label>
                        <input type="text" name="value" placeholder="Enter value…" value="{{ old('value') }}">
                    </div>
                    <div>
                        <label class="field-label">NOTE</label>
                        <input type="text" name="note" placeholder="Short description…" value="{{ old('note') }}">
                    </div>
                    <div>
                        <label class="field-label">&nbsp;</label>
                        <div style="display:flex;flex-direction:column;gap:.5rem;padding:.4rem 0">
                            <label class="check-row"><input type="checkbox" name="is_secret"   value="1" {{ old('is_secret')   ? 'checked':'' }}> Secret / masked</label>
                            <label class="check-row"><input type="checkbox" name="is_required" value="1" {{ old('is_required') ? 'checked':'' }}> Required</label>
                        </div>
                    </div>
                </div>
                <div style="margin-top:1rem">
                    <button type="submit" class="btn btn-primary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Add Variable
                    </button>
                </div>
            </form>
        </div>

        {{-- ── Type tabs ─────────────────────────────────── --}}
        @php
            $typeLabels = ['auth' => '🔑 Auth', 'google_api' => '☁️ Google API', 'app' => '⚙️ App', 'other' => '📦 Other'];
        @endphp

        <div class="type-tabs">
            @foreach($typeLabels as $typeKey => $typeLabel)
                <button class="tab-btn {{ $loop->first ? 'active' : '' }}" onclick="switchTab('{{ $typeKey }}')">
                    {{ $typeLabel }}
                    <span style="opacity:.6;font-weight:400">({{ $groups[$typeKey]->count() }})</span>
                </button>
            @endforeach
        </div>

        {{-- ── Variable Groups ───────────────────────────── --}}
        @foreach($typeLabels as $typeKey => $typeLabel)
        <div class="var-group {{ $loop->first ? 'active' : '' }}" id="group-{{ $typeKey }}">
            <div class="var-section">
                <div class="var-section-head">
                    <h3>{{ $typeLabel }} Variables</h3>
                    <span style="font-size:.78rem;color:var(--muted)">{{ $groups[$typeKey]->count() }} {{ Str::plural('variable', $groups[$typeKey]->count()) }}</span>
                </div>

                @if($groups[$typeKey]->isEmpty())
                    <div class="empty-state">No variables in this group yet. Add one above.</div>
                @else
                <table>
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Value</th>
                            <th>Environments</th>
                            <th>Note</th>
                            <th>Flags</th>
                            <th style="text-align:right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groups[$typeKey] as $var)
                        {{-- Display row --}}
                        <tr id="row-{{ $var->id }}">
                            <td><span class="key-cell">{{ $var->key }}</span></td>
                            <td>
                                @if($var->value)
                                    @if($var->is_secret)
                                        <span class="val-display" id="val-{{ $var->id }}">{{ $var->masked_value }}</span>
                                        <button onclick="toggleReveal({{ $var->id }})" style="background:none;border:none;color:var(--muted);cursor:pointer;font-size:.75rem;margin-left:.3rem" title="Reveal">👁</button>
                                        <span style="display:none" id="val-plain-{{ $var->id }}" data-plain="{{ $var->value }}"></span>
                                    @else
                                        <span class="val-display">{{ $var->value }}</span>
                                    @endif
                                @else
                                    <span class="val-empty">— not set —</span>
                                @endif
                            </td>
                            <td><span style="font-size:.8rem;color:var(--muted)">{{ $var->environments }}</span></td>
                            <td><span style="font-size:.8rem;color:var(--muted)">{{ $var->note ?: '—' }}</span></td>
                            <td>
                                <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                                    @if($var->is_secret)   <span class="badge badge-secret">Secret</span>  @endif
                                    @if($var->is_required) <span class="badge badge-required">Required</span> @else <span class="badge badge-optional">Optional</span> @endif
                                </div>
                            </td>
                            <td>
                                <div style="display:flex;gap:.4rem;justify-content:flex-end">
                                    <button class="btn btn-ghost btn-sm" onclick="toggleEdit({{ $var->id }})">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('settings.env.destroy', $var) }}" onsubmit="return confirm('Delete {{ $var->key }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        {{-- Inline edit row --}}
                        <tr class="edit-row" id="edit-{{ $var->id }}">
                            <td colspan="6">
                                <form method="POST" action="{{ route('settings.env.update', $var) }}">
                                    @csrf @method('PUT')
                                    <div class="edit-grid">
                                        <div>
                                            <label class="field-label">VALUE {{ $var->is_secret ? '(leave blank to keep current)' : '' }}</label>
                                            <input type="{{ $var->is_secret ? 'password' : 'text' }}" name="value"
                                                   placeholder="{{ $var->is_secret ? '••••• leave blank to keep •••••' : 'Enter value…' }}"
                                                   value="{{ $var->is_secret ? '' : $var->value }}">
                                        </div>
                                        <div>
                                            <label class="field-label">NOTE</label>
                                            <input type="text" name="note" value="{{ $var->note }}" placeholder="Description…">
                                        </div>
                                    </div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.75rem;margin-bottom:.75rem">
                                        <div>
                                            <label class="field-label">TYPE</label>
                                            <select name="type">
                                                @foreach(['auth','google_api','app','other'] as $t)
                                                    <option value="{{ $t }}" {{ $var->type === $t ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$t)) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="field-label">ENVIRONMENTS</label>
                                            <input type="text" name="environments" value="{{ $var->environments }}">
                                        </div>
                                        <div>
                                            <label class="field-label">&nbsp;</label>
                                            <div style="display:flex;flex-direction:column;gap:.4rem;padding:.35rem 0">
                                                <label class="check-row"><input type="checkbox" name="is_secret"   value="1" {{ $var->is_secret   ? 'checked' : '' }}> Secret</label>
                                                <label class="check-row"><input type="checkbox" name="is_required" value="1" {{ $var->is_required ? 'checked' : '' }}> Required</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="edit-actions">
                                        <button type="submit" class="btn btn-save btn-sm">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                                            Save Changes
                                        </button>
                                        <button type="button" class="btn btn-ghost btn-sm" onclick="toggleEdit({{ $var->id }})">Cancel</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
        @endforeach
    </main>
</div>

<script>
    function switchTab(type) {
        document.querySelectorAll('.var-group').forEach(g => g.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById('group-' + type).classList.add('active');
        event.currentTarget.classList.add('active');
    }

    function toggleEdit(id) {
        const editRow = document.getElementById('edit-' + id);
        const isHidden = editRow.style.display === '' || editRow.style.display === 'none';
        // Close all open edits first
        document.querySelectorAll('.edit-row').forEach(r => r.style.display = 'none');
        editRow.style.display = isHidden ? 'table-row' : 'none';
    }

    function toggleReveal(id) {
        const valEl    = document.getElementById('val-' + id);
        const plainEl  = document.getElementById('val-plain-' + id);
        const isHidden = valEl.dataset.revealed !== 'true';
        valEl.textContent   = isHidden ? plainEl.dataset.plain : valEl.dataset.masked || '••••••••••••••••••••';
        valEl.dataset.revealed = isHidden ? 'true' : 'false';
        if (!valEl.dataset.masked) valEl.dataset.masked = valEl.textContent;
    }
</script>
</body>
</html>
