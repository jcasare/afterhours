@if ($show)
    <div class="mb-6 flex flex-wrap items-center gap-4 rounded-xl bg-primary-50 p-4 dark:bg-white/5">
        <div class="flex-1">
            <p class="font-semibold text-gray-950 dark:text-white">Protect your admin account with 2-step verification</p>
            <p class="text-sm text-gray-600 dark:text-gray-400">You can remove content and suspend accounts. An authenticator app stops anyone who gets your password.</p>
        </div>
        <a href="{{ $setupUrl }}" class="fi-btn rounded-lg bg-primary-600 px-3 py-2 text-sm font-semibold text-white">Set up</a>
        <a href="{{ $laterUrl }}" class="text-sm font-semibold text-gray-600 dark:text-gray-300">Not now</a>
    </div>
@endif
