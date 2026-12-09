<x-layouts.guest title="Sign in">
    <h1 class="font-display text-[28px] font-semibold leading-tight text-ink">Sign in</h1>
    <p class="mt-1 text-muted">Use the email and password your store admin gave you.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
        @csrf
        <x-field label="Email" name="email" type="email" autocomplete="username" autofocus required />
        <x-field label="Password" name="password" type="password" autocomplete="current-password" required />

        <label for="remember" class="flex items-center gap-2.5 text-ink">
            <input id="remember" name="remember" type="checkbox" value="1" @checked(old('remember'))
                class="size-4 rounded border-line accent-forest focus:ring-2 focus:ring-gold">
            <span>Keep me signed in</span>
        </label>

        <x-button type="submit" size="lg" class="w-full">Sign in</x-button>
    </form>
</x-layouts.guest>
