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
            --accent-h:  #4f46e5;
            --text:      #f1f5f9;
            --muted:     #94a3b8;
            --success:   #22c55e;
            --warning:   #f59e0b;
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
        .nav-brand svg { color: var(--accent); }
        .nav-right { display: flex; align-items: center; gap: 1rem; }
        .badge-live {
            display: flex; align-items: center; gap: .4rem;
            background: rgba(34,197,94,.12);
            color: var(--success);
            border: 1px solid rgba(34,197,94,.3);
            padding: .25rem .75rem;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 600;
        }
        .badge-live .dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            background: var(--success);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%,100% { opacity:1; }
            50%      { opacity:.3; }
        }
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
        .page-header p  { color: var(--muted); margin-top: .25rem; font-size: .9rem; }

        /* ── Stat Cards ─────────────────────────────────────── */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: .875rem;
            padding: 1.25rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: .4rem;
        }
        .stat-card .icon {
            width: 38px; height: 38px;
            border-radius: .5rem;
            display: flex; align-items: center; justify-content: center;
            margin-bottom: .4rem;
        }
        .stat-card .label { font-size: .8rem; color: var(--muted); font-weight: 500; }
        .stat-card .value { font-size: 1.75rem; font-weight: 700; }
        .stat-card .change { font-size: .78rem; color: var(--muted); }
        .stat-card .change.up   { color: var(--success); }
        .stat-card .change.down { color: var(--danger); }

        /* ── Two-col section ────────────────────────────────── */
        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            margin-bottom: 2rem;
        }
        @media (max-width: 860px) { .two-col { grid-template-columns: 1fr; } }

        /* ── Panel ──────────────────────────────────────────── */
        .panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: .875rem;
            overflow: hidden;
        }
        .panel-head {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .panel-head h2 { font-size: .95rem; font-weight: 600; }
        .panel-body { padding: 1.25rem; }

        /* ── Activity Feed ───────────────────────────────────── */
        .activity-list { list-style: none; display: flex; flex-direction: column; gap: .85rem; }
        .activity-item {
            display: flex; align-items: flex-start; gap: .9rem;
        }
        .activity-dot {
            width: 8px; height: 8px; border-radius: 50%;
            margin-top: .4rem; flex-shrink: 0;
        }
        .activity-dot.green  { background: var(--success); }
        .activity-dot.indigo { background: var(--accent); }
        .activity-dot.amber  { background: var(--warning); }
        .activity-dot.red    { background: var(--danger); }
        .activity-title { font-size: .875rem; }
        .activity-time  { font-size: .78rem; color: var(--muted); margin-top: .15rem; }

        /* ── Quick Actions ───────────────────────────────────── */
        .action-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: .75rem;
        }
        .action-btn {
            display: flex; flex-direction: column; align-items: flex-start; gap: .4rem;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: .75rem;
            padding: 1rem;
            cursor: pointer;
            transition: all .15s;
            text-decoration: none;
            color: var(--text);
        }
        .action-btn:hover { border-color: var(--accent); background: rgba(99,102,241,.1); }
        .action-btn .a-icon {
            width: 32px; height: 32px; border-radius: .4rem;
            display: flex; align-items: center; justify-content: center;
        }
        .action-btn .a-label { font-size: .85rem; font-weight: 600; }
        .action-btn .a-desc  { font-size: .75rem; color: var(--muted); }

        /* ── Colour helpers ─────────────────────────────────── */
        .bg-indigo { background: rgba(99,102,241,.18); color: var(--accent); }
        .bg-green  { background: rgba(34,197,94,.18);  color: var(--success); }
        .bg-amber  { background: rgba(245,158,11,.18); color: var(--warning); }
        .bg-red    { background: rgba(239,68,68,.18);  color: var(--danger); }
    </style>
</head>
<body>

{{-- ── Navigation ──────────────────────────────────────────── --}}
<nav>
    <a href="{{ route('dashboard') }}" class="nav-brand">
        <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.75"
             viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
        </svg>
        {{ config('app.name', 'Drive Exporter') }}
    </a>

    <div class="nav-right">
        <span class="badge-live">
            <span class="dot"></span> Online
        </span>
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
        <a href="#" class="sidebar-link">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"
                 viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
            </svg>
            Files
        </a>
        <a href="#" class="sidebar-link">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"
                 viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
            </svg>
            Exports
        </a>

        <span class="sidebar-label">Settings</span>
        <a href="{{ route('settings.drive.index') }}" class="sidebar-link">Google Drive</a>
        <a href="{{ route('settings.env.index') }}" class="sidebar-link">
            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2"
                 viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06A1.65 1.65 0 0 0 15 19.4a1.65 1.65 0 0 0-1.65 1.5V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 8 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 3.6 15a1.65 1.65 0 0 0-1.5-1.65H2a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 3.6 8a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 8 3.6a1.65 1.65 0 0 0 1.65-1.5V2a2 2 0 0 1 4 0v.09A1.65 1.65 0 0 0 16 3.6a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 20.4 8a1.65 1.65 0 0 0 1.5 1.65H22a2 2 0 0 1 0 4h-.09A1.65 1.65 0 0 0 19.4 15z"/>
            </svg>
            Settings
        </a>
    </aside>

    {{-- ── Main ───────────────────────────────────────────── --}}
    <main>
        <div class="page-header">
            <h1>Welcome back 👋</h1>
            <p>Here's what's happening with your Drive Exporter today.</p>
        </div>

        {{-- Stat Cards --}}
        <div class="stat-grid">
            <div class="stat-card">
                <div class="icon bg-indigo">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                         viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>
                </div>
                <div class="label">Total Files</div>
                <div class="value">0</div>
                <div class="change">No files synced yet</div>
            </div>

            <div class="stat-card">
                <div class="icon bg-green">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                         viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                </div>
                <div class="label">Exports Done</div>
                <div class="value">0</div>
                <div class="change">Start your first export</div>
            </div>

            <div class="stat-card">
                <div class="icon bg-amber">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                         viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </div>
                <div class="label">Last Export</div>
                <div class="value" style="font-size:1.1rem;line-height:1.6">—</div>
                <div class="change">Never</div>
            </div>

            <div class="stat-card">
                <div class="icon bg-red">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"
                         viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                        <ellipse cx="12" cy="5" rx="9" ry="3"/>
                        <path d="M21 12c0 1.66-4.03 3-9 3S3 13.66 3 12"/>
                        <path d="M3 5v14c0 1.66 4.03 3 9 3s9-1.34 9-3V5"/>
                    </svg>
                </div>
                <div class="label">Storage Used</div>
                <div class="value">0 MB</div>
                <div class="change">Connect Drive to track</div>
            </div>
        </div>

        {{-- Two-col: Activity + Quick Actions --}}
        <div class="two-col">

            {{-- Recent Activity --}}
            <div class="panel">
                <div class="panel-head">
                    <h2>Recent Activity</h2>
                    <span style="font-size:.78rem;color:var(--muted)">Today</span>
                </div>
                <div class="panel-body">
                    <ul class="activity-list">
                        <li class="activity-item">
                            <span class="activity-dot green"></span>
                            <div>
                                <div class="activity-title">App booted successfully</div>
                                <div class="activity-time">Just now</div>
                            </div>
                        </li>
                        <li class="activity-item">
                            <span class="activity-dot indigo"></span>
                            <div>
                                <div class="activity-title">Access key login</div>
                                <div class="activity-time">{{ now()->format('H:i') }}</div>
                            </div>
                        </li>
                        <li class="activity-item">
                            <span class="activity-dot amber"></span>
                            <div>
                                <div class="activity-title">Waiting for Google Drive connection</div>
                                <div class="activity-time">Pending</div>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Quick Actions --}}
            <div class="panel">
                <div class="panel-head">
                    <h2>Quick Actions</h2>
                </div>
                <div class="panel-body">
                    <div class="action-grid">
                        <a href="#" class="action-btn">
                            <div class="a-icon bg-indigo">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                                     viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7 10 12 15 17 10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                            </div>
                            <div class="a-label">New Export</div>
                            <div class="a-desc">Export Drive files</div>
                        </a>
                        <a href="#" class="action-btn">
                            <div class="a-icon bg-green">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                                     viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                </svg>
                            </div>
                            <div class="a-label">Browse Files</div>
                            <div class="a-desc">View Drive contents</div>
                        </a>
                        <a href="#" class="action-btn">
                            <div class="a-icon bg-amber">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                                     viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"/>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                                </svg>
                            </div>
                            <div class="a-label">Search</div>
                            <div class="a-desc">Find a file fast</div>
                        </a>
                        <a href="#" class="action-btn">
                            <div class="a-icon bg-red">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
                                     viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="3"/>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06A1.65 1.65 0 0 0 15 19.4a1.65 1.65 0 0 0-1.65 1.5V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 8 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 3.6 15a1.65 1.65 0 0 0-1.5-1.65H2a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 3.6 8a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 8 3.6a1.65 1.65 0 0 0 1.65-1.5V2a2 2 0 0 1 4 0v.09A1.65 1.65 0 0 0 16 3.6a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 20.4 8a1.65 1.65 0 0 0 1.5 1.65H22a2 2 0 0 1 0 4h-.09A1.65 1.65 0 0 0 19.4 15z"/>
                                </svg>
                            </div>
                            <div class="a-label">Settings</div>
                            <div class="a-desc">Configure the app</div>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </main>

</div>

</body>
</html>
