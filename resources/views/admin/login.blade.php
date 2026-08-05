<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-stone-100 px-4 text-stone-900 antialiased">
    <form method="POST" action="{{ route('admin.login.submit') }}" class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-8 shadow-sm">
        @csrf
        <p class="text-xs uppercase tracking-[0.2em] text-stone-500">Admin</p>
        <h1 class="mt-2 font-serif text-3xl">Sign in</h1>
        <p class="mt-2 text-sm text-stone-500">Manage Shopify catalog sync for {{ config('app.name') }}.</p>

        <label class="mt-8 block text-sm">
            <span class="text-stone-600">Email</span>
            <input type="email" name="email" value="{{ old('email') }}" required
                   class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-stone-800">
        </label>
        @error('email')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror

        <label class="mt-4 block text-sm">
            <span class="text-stone-600">Password</span>
            <input type="password" name="password" required
                   class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 outline-none focus:border-stone-800">
        </label>

        <label class="mt-4 flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="remember" value="1">
            Remember me
        </label>

        <button type="submit" class="mt-6 w-full rounded-md bg-stone-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-stone-700">
            Continue
        </button>
    </form>
</body>
</html>
