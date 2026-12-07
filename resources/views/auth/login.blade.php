<x-layouts.app title="Masuk">
    <section class="surface mx-auto mt-2 max-w-sm p-5 sm:mt-8 sm:p-7">
        <div class="space-y-1">
            <h1 class="text-xl font-semibold tracking-tight text-ink sm:text-2xl">Masuk</h1>
            <p class="text-sm text-ink-muted">Gunakan akun admin untuk mengelola pintu dan kartu RFID.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="login-email" class="block text-sm font-medium text-ink">Email</label>
                <input
                    id="login-email"
                    name="email"
                    type="email"
                    inputmode="email"
                    autocomplete="email"
                    value="{{ old('email') }}"
                    placeholder="admin@siforlock.test"
                    required
                    autofocus
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="login-email-error" @endif
                    class="field-input mt-1.5"
                >
                @error('email')
                    <p id="login-email-error" role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="login-password" class="block text-sm font-medium text-ink">Kata sandi</label>
                <input
                    id="login-password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                    class="field-input mt-1.5"
                >
            </div>

            <label class="flex min-h-11 items-center gap-3 text-sm text-ink">
                <input name="remember" type="checkbox" value="1" class="h-5 w-5 shrink-0 rounded border-border-input accent-ink">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="btn-primary pressable w-full">Masuk</button>
        </form>
    </section>
</x-layouts.app>
