<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign In • Vendor Progress &amp; Timeline Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background:
                radial-gradient(circle at 12% 18%, rgba(99, 102, 241, 0.22), transparent 36%),
                radial-gradient(circle at 88% 82%, rgba(16, 185, 129, 0.14), transparent 40%),
                #060913;
        }
        .glass-card {
            background: rgba(13, 18, 34, 0.78);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(148, 163, 184, 0.16);
            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.55);
        }
    </style>
</head>
<body class="min-h-screen text-slate-100 flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 rounded-3xl overflow-hidden glass-card">
        {{-- Panel Kiri: Brand & Context --}}
        <div class="lg:col-span-6 p-8 sm:p-10 flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-slate-800/80 bg-slate-950/40">
            <div>
                <div class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-400/20 text-indigo-300 text-xs font-medium">
                    <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Kirana Semesta Pangan • Internal Portal
                </div>

                <h1 class="mt-6 text-2xl sm:text-3xl font-bold tracking-tight text-white">
                    Vendor Progress &amp; Timeline Monitor
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-400">
                    Masuk ke <span class="text-slate-200 font-medium">Admin Workspace</span> untuk menambah tiket request vendor,
                    memperbarui timeline SLA, mengubah jadwal target, dan menandai status selesai.
                </p>

                <div class="mt-8 space-y-3.5 text-xs text-slate-300">
                    <div class="flex items-center gap-3 rounded-xl bg-slate-900/70 border border-slate-800 px-4 py-3">
                        <span class="h-2 w-2 rounded-full bg-indigo-400"></span>
                        <span>Executive View (<code>/</code>) tetap terbuka dalam mode Read-Only.</span>
                    </div>
                    <div class="flex items-center gap-3 rounded-xl bg-slate-900/70 border border-slate-800 px-4 py-3">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        <span>Proteksi session, CSRF token, dan rate-limit login aktif.</span>
                    </div>
                </div>
            </div>

            <div class="mt-8 pt-5 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-500">
                <span>Restricted Admin Access</span>
                <a href="{{ route('tracker.executive') }}" class="text-slate-300 hover:text-white transition">
                    ← Kembali ke Executive View
                </a>
            </div>
        </div>

        {{-- Panel Kanan: Form Login --}}
        <div class="lg:col-span-6 p-8 sm:p-10 flex flex-col justify-center">
            <div class="mb-7">
                <span class="text-xs uppercase tracking-widest text-indigo-400 font-semibold">Authentication</span>
                <h2 class="mt-1.5 text-2xl font-semibold text-white">Sign in to Admin</h2>
                <p class="mt-1 text-sm text-slate-400">Gunakan kredensial administrator yang terdaftar.</p>
            </div>

            @if (session('success'))
                <div class="mb-5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('tracker.login.submit') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium uppercase tracking-wider text-slate-300 mb-2">
                        Email Admin
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="admin@kiranasemestapangan.co.id"
                        class="w-full rounded-xl bg-slate-900/90 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/25 transition"
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label for="password" class="block text-xs font-medium uppercase tracking-wider text-slate-300">
                            Password
                        </label>
                        <button
                            type="button"
                            id="togglePassword"
                            class="text-xs text-indigo-400 hover:text-indigo-300 transition"
                        >
                            Tampilkan
                        </button>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••••••"
                        class="w-full rounded-xl bg-slate-900/90 border border-slate-700/80 px-4 py-3 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/25 transition"
                    >
                    <p id="capsWarning" class="hidden mt-2 text-xs text-amber-400">
                        Caps Lock sedang aktif.
                    </p>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-500 active:bg-indigo-700 text-white font-medium text-sm py-3.5 px-4 shadow-lg shadow-indigo-600/25 transition cursor-pointer"
                >
                    Masuk ke Admin Workspace
                </button>
            </form>
        </div>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePassword');
        const capsWarning = document.getElementById('capsWarning');

        toggleBtn?.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            toggleBtn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
        });

        ['keydown', 'keyup'].forEach((evt) => {
            passwordInput?.addEventListener(evt, (e) => {
                if (typeof e.getModifierState === 'function') {
                    capsWarning?.classList.toggle('hidden', !e.getModifierState('CapsLock'));
                }
            });
        });
    </script>
</body>
</html>