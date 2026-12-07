@extends('layouts.superadmin')

@section('header_title', 'School Instances')
@section('header_subtitle', 'Manage all registered school tenants')

@section('header_actions')
    <a href="{{ route('superadmin.tenants.create') }}" class="sa-btn sa-btn-primary">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
        </svg>
        Add New School
    </a>
@endsection

@section('content')

@if(session('status'))
    @php preg_match('/Access it at: (\S+)/', session('status'), $m); $newHost = $m[1] ?? ''; @endphp
    <div style="margin-bottom:20px;padding:14px 18px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;">
        <div style="color:#166534;font-size:13px;font-weight:600;">&#10003; {{ session('status') }}</div>
        @if($newHost && (app()->environment('local', 'development') || str_contains(config('app.url'), '.test')))
        <div style="margin-top:10px;padding:10px 14px;background:#1e293b;border-radius:8px;">
            <div style="font-size:11px;color:#94a3b8;margin-bottom:4px;">Add this line to <strong style="color:#e2e8f0;">C:\Windows\System32\drivers\etc\hosts</strong> (open Notepad as Administrator):</div>
            <code style="font-family:monospace;font-size:13px;color:#86efac;">127.0.0.1&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;{{ $newHost }}</code>
        </div>
        @endif
    </div>
@endif

{{-- Summary quick-stats --}}
<div class="sa-stats-grid" style="grid-template-columns:repeat(3,1fr); margin-bottom:20px;">
    <div class="sa-stat-card orange" style="padding:14px 18px;">
        <div class="sa-stat-icon" style="width:40px;height:40px;border-radius:10px;">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
        </div>
        <div class="sa-stat-info">
            <div class="sa-stat-label">Total</div>
            <div class="sa-stat-value" style="font-size:22px;">{{ number_format($totalSchools) }}</div>
        </div>
    </div>
    <div class="sa-stat-card emerald" style="padding:14px 18px;">
        <div class="sa-stat-icon" style="width:40px;height:40px;border-radius:10px;">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="sa-stat-info">
            <div class="sa-stat-label">Active</div>
            <div class="sa-stat-value" style="font-size:22px;">{{ number_format($totalActive) }}</div>
        </div>
    </div>
    <div class="sa-stat-card rose" style="padding:14px 18px;">
        <div class="sa-stat-icon" style="width:40px;height:40px;border-radius:10px;">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" style="width:20px;height:20px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
        </div>
        <div class="sa-stat-info">
            <div class="sa-stat-label">Suspended</div>
            <div class="sa-stat-value" style="font-size:22px;">{{ number_format($totalSuspended) }}</div>
        </div>
    </div>
</div>

{{-- Search & Filter Bar --}}
<div class="sa-panel" style="margin-bottom:20px; padding:14px 18px;">
    <form method="GET" action="{{ route('superadmin.tenants.index') }}" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search school name, slug, domain, or email..."
               style="flex:1; min-width:220px; padding:9px 12px; border:1px solid #e2e8f0; border-radius:8px; font-size:13px; color:#1e293b; background:#fff;">
        <select name="status" style="padding:9px 12px; border:1px solid #e2e8f0; border-radius:8px; font-size:13px; color:#334155; background:#fff;">
            <option value="">All Statuses</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
        </select>
        <select name="plan" style="padding:9px 12px; border:1px solid #e2e8f0; border-radius:8px; font-size:13px; color:#334155; background:#fff;">
            <option value="">All Plans</option>
            <option value="basic" {{ request('plan') === 'basic' ? 'selected' : '' }}>Basic</option>
            <option value="pro" {{ request('plan') === 'pro' ? 'selected' : '' }}>Pro</option>
            <option value="enterprise" {{ request('plan') === 'enterprise' ? 'selected' : '' }}>Enterprise</option>
        </select>
        <select name="expiry" style="padding:9px 12px; border:1px solid #e2e8f0; border-radius:8px; font-size:13px; color:#334155; background:#fff;">
            <option value="">All Subscriptions</option>
            <option value="expiring_soon" {{ request('expiry') === 'expiring_soon' ? 'selected' : '' }}>Expiring in 14 days</option>
            <option value="expired" {{ request('expiry') === 'expired' ? 'selected' : '' }}>Expired</option>
        </select>
        <button type="submit" class="sa-btn sa-btn-primary" style="padding:9px 16px; font-size:13px;">Filter</button>
        @if(request()->hasAny(['search', 'status', 'plan', 'expiry']))
            <a href="{{ route('superadmin.tenants.index') }}" class="sa-btn sa-btn-ghost" style="padding:9px 14px; font-size:13px;">Reset</a>
        @endif
    </form>
</div>

{{-- Tenants Table --}}
<div class="sa-panel">
    <div class="sa-panel-header">
        <span class="sa-panel-title">All Schools ({{ $tenants->total() }})</span>
    </div>

    <div class="sa-table-responsive">
        <table class="sa-table">
            <thead>
                <tr>
                    <th>School Name</th>
                    <th>Domain / Slug</th>
                    <th>Plan</th>
                    <th>Status</th>
                    <th>Subscription Due Date</th>
                    <th>Student / Teacher Cap</th>
                    <th>Created</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tenants as $tenant)
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <div style="font-weight:700;color:#1e293b;font-size:14px;">{{ $tenant->name }}</div>
                            @if($tenant->unread_notifications_count > 0)
                                <span style="background: #ef4444; color: white; font-size: 10px; font-weight: 800; padding: 1px 6px; border-radius: 999px; animation: pulse 2s infinite;" title="Has unread notifications">
                                    {{ $tenant->unread_notifications_count }} unread
                                </span>
                            @endif
                        </div>
                        @if($tenant->contact_email)
                            <div style="font-size:11.5px;color:#94a3b8;margin-top:1px;">{{ $tenant->contact_email }}</div>
                        @endif
                    </td>
                    <td>
                        @if($tenant->domain)
                            <a href="https://{{ $tenant->domain }}" target="_blank" 
                               style="color:#4f46e5;font-weight:600;font-size:13px;text-decoration:none;">
                                {{ $tenant->domain }}
                                <svg style="display:inline;width:10px;height:10px;vertical-align:1px;margin-left:3px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        @else
                            @php
                                $appParsed = parse_url(config('app.url'));
                                $appScheme = $appParsed['scheme'] ?? request()->getScheme();
                                $mainHost  = $appParsed['host'] ?? request()->getHost();
                                $subHost   = $tenant->slug . '.' . $mainHost;
                            @endphp
                            <a href="{{ $appScheme }}://{{ $subHost }}" target="_blank"
                               style="font-family:monospace;font-size:12px;background:#f1f5f9;padding:2px 8px;border-radius:6px;color:#4f46e5;text-decoration:none;">
                                {{ $subHost }}
                            </a>
                        @endif
                    </td>
                    <td>
                        <span class="sa-badge {{ $tenant->plan }}">{{ ucfirst($tenant->plan) }}</span>
                    </td>
                    <td>
                        <span class="sa-badge {{ $tenant->status }}">
                            <span class="sa-badge-dot"></span>
                            {{ ucfirst($tenant->status) }}
                        </span>
                    </td>
                    <td>
                        @if($tenant->expires_at)
                            <div style="font-size:12.5px; font-weight:700; color: {{ $tenant->expires_at->isPast() ? '#e11d48' : '#1e293b' }};">
                                {{ $tenant->expires_at->format('M j, Y') }}
                            </div>
                            <div style="font-size:10px; color:#94a3b8; font-weight: 600; text-transform: uppercase;">
                                @if($tenant->expires_at->isPast())
                                    <span style="color:#ef4444;">Expired {{ $tenant->expires_at->diffForHumans() }}</span>
                                @else
                                    <span>Expires {{ $tenant->expires_at->diffForHumans() }}</span>
                                @endif
                            </div>
                        @else
                            <span style="font-size:12.5px; color:#94a3b8; font-style:italic;">No Expiry Set</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $stuUsed = (int) ($studentCounts[$tenant->id] ?? 0);
                            $teaUsed = (int) ($teacherCounts[$tenant->id] ?? 0);
                        @endphp
                        <div style="font-size:12.5px;">
                            <span style="font-weight:700;color:#1e293b;">{{ number_format($stuUsed) }} / {{ number_format($tenant->max_students) }}</span>
                            <span style="color:#94a3b8;"> students</span>
                        </div>
                        <div style="font-size:12.5px;">
                            <span style="font-weight:700;color:#1e293b;">{{ number_format($teaUsed) }} / {{ number_format($tenant->max_teachers) }}</span>
                            <span style="color:#94a3b8;"> teachers</span>
                        </div>
                    </td>
                    <td style="color:#94a3b8;font-size:12.5px;white-space:nowrap;">
                        {{ $tenant->created_at->format('M j, Y') }}
                    </td>
                    <td style="text-align:right;">
                        <div class="sa-dropdown" x-data="{ open: false }" @click.outside="open = false">
                            <button @click="open = !open" class="sa-btn sa-btn-ghost" style="padding: 6px 12px; font-size: 12px; gap: 4px;">
                                <span>Actions</span>
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" style="width: 10px; height: 10px; transition: transform 0.2s;" :style="open ? 'transform: rotate(180deg)' : ''">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="open" 
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="sa-dropdown-menu" 
                                 style="display: none; right: 0; min-width: 150px;">
                                <a href="{{ route('superadmin.tenants.edit', $tenant) }}" class="sa-dropdown-item">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Edit School
                                </a>
                                
                                @if($tenant->domain)
                                    <a href="https://{{ $tenant->domain }}" target="_blank" class="sa-dropdown-item">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                        Visit Portal
                                    </a>
                                @else
                                    @php
                                        $appParsed = parse_url(config('app.url'));
                                        $appScheme = $appParsed['scheme'] ?? request()->getScheme();
                                        $mainHost  = $appParsed['host'] ?? request()->getHost();
                                        $subHost   = $tenant->slug . '.' . $mainHost;
                                    @endphp
                                    <a href="{{ $appScheme }}://{{ $subHost }}" target="_blank" class="sa-dropdown-item">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                        Visit Portal
                                    </a>
                                @endif

                                <form action="{{ route('superadmin.tenants.impersonate', $tenant) }}" method="POST" style="margin: 0; width: 100%;">
                                    @csrf
                                    <button type="submit" class="sa-dropdown-item" style="color: #7c3aed; font-weight: 700;">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                        </svg>
                                        Log In as Admin
                                    </button>
                                </form>

                                <div style="border-top: 1px solid rgba(226, 232, 240, 0.6); margin: 4px 0;"></div>

                                <form action="{{ route('superadmin.tenants.destroy', $tenant) }}" method="POST" 
                                      onsubmit="return confirm('Permanently delete {{ addslashes($tenant->name) }}? This cannot be undone.')"
                                      style="margin: 0; width: 100%;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="sa-dropdown-item danger">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Delete School
                                    </button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center;padding:56px 24px;">
                        <svg style="width:44px;height:44px;color:#cbd5e1;margin:0 auto 14px;display:block;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <div style="font-size:15px;font-weight:700;color:#475569;margin-bottom:8px;">No schools found</div>
                        <div style="font-size:13px;color:#94a3b8;margin-bottom:18px;">Get started by creating your first school instance.</div>
                        <a href="{{ route('superadmin.tenants.create') }}" class="sa-btn sa-btn-primary">Create New School</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tenants->hasPages())
        <div style="padding:16px 22px;border-top:1px solid #f1f5f9;">
            {{ $tenants->links() }}
        </div>
    @endif
</div>

@endsection
