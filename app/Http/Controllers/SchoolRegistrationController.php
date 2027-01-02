<?php

namespace App\Http\Controllers;

use App\Models\SuperadminNotification;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SchoolRegistrationController extends Controller
{
    private const RESERVED_SLUGS = [
        'www', 'admin', 'api', 'mail', 'smtp', 'app', 'cbt',
        'superadmin', 'portal', 'ftp', 'ns1', 'ns2', 'academyhub',
        'dashboard', 'login', 'register', 'billing', 'support',
        'demo', 'test', 'aiacademy', 'greenfield-demo',
    ];

    public function create()
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return redirect()->route('login');
        }

        return view('auth.register-school');
    }

    public function store(Request $request, TenantProvisioner $provisioner): RedirectResponse
    {
        if (app()->bound('currentTenant') && app('currentTenant')) {
            return redirect()->route('login');
        }

        // Anti-bot honeypot: real browsers leave hidden 'website_url' blank
        if (filled($request->input('website_url'))) {
            return redirect()->route('login')
                ->with('status', 'Registration received.');
        }

        // Anti-bot timing check: reject automated sub-2-second form submissions when timestamp is present in production
        if (app()->environment('production') && $request->filled('form_rendered_at')) {
            $renderedAt = (int) $request->input('form_rendered_at');
            if ($renderedAt > 0 && (time() - $renderedAt) < 2) {
                return back()->withInput()->withErrors([
                    'school_name' => 'Please review your school details before submitting.',
                ]);
            }
        }

        $request->merge([
            'slug' => strtolower(trim((string) $request->input('slug'))),
        ]);

        $data = $request->validate([
            'school_name'   => ['required', 'string', 'min:3', 'max:120'],
            'slug'          => [
                'required',
                'string',
                'min:3',
                'max:32',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED_SLUGS),
                'unique:tenants,slug',
            ],
            'admin_name'    => ['required', 'string', 'min:2', 'max:100'],
            'admin_email'   => ['required', 'email', 'max:150', 'unique:users,email'],
            'contact_phone' => ['required', 'string', 'min:7', 'max:25'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'slug.regex'  => 'School portal address may only contain lowercase letters, numbers, and hyphens.',
            'slug.not_in' => 'That portal address is reserved. Please choose another school code.',
            'slug.unique' => 'That school portal address is already registered.',
        ]);

        $tenant = DB::transaction(function () use ($data, $provisioner) {
            $tenant = Tenant::create([
                'name'          => trim($data['school_name']),
                'slug'          => $data['slug'],
                'plan'          => 'free',
                'status'        => 'active',
                'contact_email' => strtolower(trim($data['admin_email'])),
                'contact_phone' => trim($data['contact_phone']),
                'activated_at'  => now(),
                'expires_at'    => now()->addDays(14),
            ]);

            $provisioner->provision($tenant);

            $cleanPhone = preg_replace('/\D+/', '', $data['contact_phone']);
            if (str_starts_with($cleanPhone, '0') && strlen($cleanPhone) === 11) {
                $cleanPhone = '234' . substr($cleanPhone, 1);
            }

            User::withoutGlobalScopes()->create([
                'tenant_id'      => $tenant->id,
                'name'           => trim($data['admin_name']),
                'email'          => strtolower(trim($data['admin_email'])),
                'password'       => Hash::make($data['password']),
                'role'           => 'admin',
                'is_active'      => true,
                'whatsapp_phone' => $cleanPhone ?: null,
            ]);

            if (Schema::hasTable('superadmin_notifications')) {
                try {
                    SuperadminNotification::create([
                        'tenant_id' => $tenant->id,
                        'type'      => 'school_registered',
                        'title'     => 'New School Onboarded: ' . $tenant->name,
                        'message'   => "{$tenant->name} ({$tenant->slug}) registered for a 14-day free trial ({$tenant->contact_email}).",
                        'is_read'   => false,
                    ]);
                } catch (\Throwable) {
                    // Non-blocking notification
                }
            }

            return $tenant;
        });

        $host = $request->getHost();
        if (str_ends_with($host, 'academyhub.com.ng')) {
            return redirect()->away("https://{$tenant->slug}.academyhub.com.ng/login")
                ->with('status', 'School portal created! Sign in with your administrator email and password.');
        }

        return redirect()->route('login')
            ->with('status', "School '{$tenant->name}' registered! Your portal code is '{$tenant->slug}'. Sign in below.");
    }
}
