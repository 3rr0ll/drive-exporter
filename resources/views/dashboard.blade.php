<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — {{ config('app.name', 'Laravel') }}</title>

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
            --danger:    #ef4444;
        }

        body {
            font-family: ui-sans-serif, system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── Top Navigation ───────────────────────────────── */
        nav {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0 1.5rem;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .nav-brand {
            display: flex;
            align-items: center;
            gap: .6rem;
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--text);
            text-decoration: none;
        }
        .nav-right { display: flex; align-items: center; gap: 1rem; }
        .btn-logout {
            display: flex; align-items: center; gap: .4rem;
            background: transparent;
            border: 1px solid var(--border);
            color: var(--muted);
            padding: .4rem .9rem;
            border-radius: .5rem;
            font-size: .875rem;
            cursor: pointer;
            transition: all .15s;
        }
        .btn-logout:hover { border-color: var(--danger); color: var(--danger); }

        /* ── Layout ────────────────────────────────────────── */
        .layout { display: flex; flex: 1; }

        /* ── Sidebar ───────────────────────────────────────── */
        aside {
            width: 220px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
            gap: .25rem;
            flex-shrink: 0;
        }
        .sidebar-label {
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            padding: .75rem .5rem .25rem;
        }
        .sidebar-link {
            display: flex; align-items: center; gap: .65rem;
            padding: .55rem .75rem;
            border-radius: .5rem;
            color: var(--muted);
            text-decoration: none;
            font-size: .9rem;
            transition: all .15s;
        }
        .sidebar-link:hover, .sidebar-link.active {
            background: var(--surface2);
            color: var(--text);
        }
        .sidebar-link.active { color: var(--accent); }

        /* ── Main Content ───────────────────────────────────── */
        main {
            flex: 1;
            padding: 2rem 2rem 3rem;
            overflow-y: auto;
        }
        .page-header { margin-bottom: 1.75rem; }
        .page-header h1 { font-size: 1.5rem; font-weight: 700; }
    </style>
</head>
<body>

{{-- ── Navigation ──────────────────────────────────────────── --}}
<nav>
    <a href="{{ route('dashboard') }}" class="nav-brand">
        {{ config('app.name') }}
    </a>

    <div class="nav-right">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2"
                     viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                Logout
            </button>
        </form>
    </div>
</nav>

<div class="layout">

    {{-- ── Sidebar ────────────────────────────────────────── --}}
    <aside>
        <span class="sidebar-label">Main</span>
        <a href="{{ route('dashboard') }}" class="sidebar-link active">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"
                 viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
            </svg>
            Dashboard
        </a>
        <span class="sidebar-label">Settings</span>
        <a href="{{ route('settings.env.index') }}" class="sidebar-link">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"
                 viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06A1.65 1.65 0 0 0 15 19.4a1.65 1.65 0 0 0-1.65 1.5V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 8 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 3.6 15a1.65 1.65 0 0 0-1.5-1.65H2a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 3.6 8a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 8 3.6a1.65 1.65 0 0 0 1.65-1.5V2a2 2 0 0 1 4 0v.09A1.65 1.65 0 0 0 16 3.6a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 20.4 8a1.65 1.65 0 0 0 1.5 1.65H22a2 2 0 0 1 0 4h-.09A1.65 1.65 0 0 0 19.4 15z"/>
            </svg>
            Env Variables
        </a>
    </aside>

    {{-- ── Main ───────────────────────────────────────────── --}}
    <main>
        <div class="page-header">
            <h1>Dashboard</h1>
        </div>
    </main>

</div>

</body>
</html>
