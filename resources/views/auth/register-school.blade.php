<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Register Your School — AcademyHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-900 flex items-center justify-center p-4 sm:p-8" style="background: radial-gradient(circle at top left, #1e1b4b 0%, #0f172a 55%, #020617 100%);">
    <div class="w-full max-w-2xl rounded-3xl bg-white shadow-2xl overflow-hidden border border-white/10">
        <div class="bg-gradient-to-r from-indigo-600 via-violet-600 to-indigo-700 px-6 sm:px-10 py-8 text-white">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-indigo-100">
                        14-Day Free School Trial
                    </span>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-black tracking-tight">Launch Your School Portal</h1>
                    <p class="mt-1 text-xs sm:text-sm text-indigo-100/90 font-medium">
                        Set up results, report cards, fee billing, biometrics, and WhatsApp parent alerts in 60 seconds.
                    </p>
                </div>
                <a href="{{ route('login') }}" class="rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-bold text-white transition-all whitespace-nowrap">
                    Sign In
                </a>
            </div>
        </div>

        <form method="POST" action="{{ route('schools.register.store') }}" class="p-6 sm:p-10 space-y-5">
            @csrf
            <input type="hidden" name="form_rendered_at" value="{{ time() }}" />
            <div class="hidden" aria-hidden="true" style="position:absolute;left:-9999px;opacity:0;pointer-events:none;">
                <label for="website_url">School Website</label>
                <input type="text" name="website_url" id="website_url" tabindex="-1" autocomplete="off" value="" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">School Official Name</label>
                    <input type="text" name="school_name" id="school_name" value="{{ old('school_name') }}" required
                        placeholder="e.g. Greenwood International Academy"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/10" />
                    @error('school_name') <p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Portal Web Address (Subdomain)</label>
                    <div class="flex items-center rounded-xl border border-slate-200 bg-slate-50 overflow-hidden focus-within:border-indigo-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-indigo-500/10">
                        <input type="text" name="slug" id="school_slug" value="{{ old('slug') }}" required
                            placeholder="greenwood"
                            class="flex-1 bg-transparent px-4 py-3 text-sm font-bold text-indigo-700 focus:outline-none" />
                        <span class="px-4 py-3 bg-slate-100 border-l border-slate-200 text-xs sm:text-sm font-bold text-slate-500 select-none">.academyhub.com.ng</span>
                    </div>
                    @error('slug') <p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Administrator Full Name</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required
                        placeholder="Dr. Amina Yusuf"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/10" />
                    @error('admin_name') <p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Official Phone / WhatsApp</label>
                    <input type="text" name="contact_phone" value="{{ old('contact_phone') }}" required
                        placeholder="0803 000 0000"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/10" />
                    @error('contact_phone') <p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Administrator Login Email</label>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required
                        placeholder="principal@greenwoodschool.ng"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/10" />
                    @error('admin_email') <p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Password</label>
                    <input type="password" name="password" required minlength="8" placeholder="Minimum 8 characters"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/10" />
                    @error('password') <p class="mt-1 text-xs font-bold text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-1.5">Confirm Password</label>
                    <input type="password" name="password_confirmation" required minlength="8" placeholder="Re-enter password"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-indigo-500/10" />
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                    class="w-full rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 px-6 py-3.5 text-sm font-black text-white shadow-lg shadow-indigo-500/25 transition-all">
                    Create My School Portal &rarr;
                </button>
            </div>

            <p class="text-center text-xs text-slate-500 font-medium">
                Already have a school portal? <a href="{{ route('login') }}" class="font-extrabold text-indigo-600 hover:underline">Sign in here</a>
            </p>
        </form>
    </div>

    <script>
        (function () {
            var nameInput = document.getElementById('school_name');
            var slugInput = document.getElementById('school_slug');
            var slugTouched = slugInput && slugInput.value.length > 0;

            if (slugInput) {
                slugInput.addEventListener('input', function () {
                    slugTouched = true;
                    slugInput.value = slugInput.value.toLowerCase().replace(/[^a-z0-9-]/g, '');
                });
            }
            if (nameInput && slugInput) {
                nameInput.addEventListener('input', function () {
                    if (slugTouched) return;
                    var generated = nameInput.value.toLowerCase()
                        .replace(/\b(school|academy|college|international|integrated|schools|nursery|primary|secondary)\b/g, '')
                        .replace(/[^a-z0-9]+/g, '-')
                        .replace(/^-+|-+$/g, '')
                        .substring(0, 24);
                    if (!generated) {
                        generated = nameInput.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').substring(0, 24);
                    }
                    slugInput.value = generated;
                });
            }
        })();
    </script>
</body>
</html>
