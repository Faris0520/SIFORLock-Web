<x-layouts.app title="Masuk">
    <form method="POST" action="{{ route('login') }}" class="mx-auto max-w-sm space-y-4">
        @csrf
        <h1 class="text-xl font-semibold">Masuk</h1>
        <label class="block text-sm">
            Email
            <input name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
        </label>
        @error('email')
            <p class="text-sm text-[#F53003]">{{ $message }}</p>
        @enderror
        <label class="block text-sm">
            Kata sandi
            <input name="password" type="password" required class="mt-1 w-full rounded-md border border-[#e3e3e0] bg-white px-3 py-2 dark:border-[#3E3E3A] dark:bg-[#161615]">
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input name="remember" type="checkbox" value="1">
            Ingat saya
        </label>
        <button type="submit" class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm text-white dark:bg-[#eeeeec] dark:text-[#1C1C1A]">Masuk</button>
    </form>
</x-layouts.app>
