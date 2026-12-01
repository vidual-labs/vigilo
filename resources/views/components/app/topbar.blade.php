{{-- The sticky top bar, laid out like lodgely's: logo, primary nav, a Settings menu, theme and language pills, the user. --}}
@php
    $user = auth()->user();
    $isOperator = $user->can('operate');
    $openCritical = \App\Models\Finding::query()->visibleTo($user)->where('status', 'open')->where('severity', 'critical')->count();

    $primary = [
        ['findings.index', __('Findings'), 'findings.*'],
        ['clients.index', __('Clients'), 'clients.*'],
        ['connections.index', __('Connections'), 'connections.*'],
        ['checks.index', __('Checks'), 'checks.*'],
    ];
    $settings = [['notifications.index', __('Notifications'), 'notifications.*']];
    if ($isOperator) {
        $settings[] = ['agents.index', __('AI agents & API'), 'agents.*'];
        $settings[] = ['users.index', __('Users'), 'users.*'];
    }
    $settingsActive = request()->routeIs(...array_column($settings, 2));

    $itemBase = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition-colors hover:bg-slate-100 dark:hover:bg-slate-800';
    $itemActive = 'text-slate-900 dark:text-slate-100 bg-slate-100 dark:bg-slate-800 font-medium';
    $itemIdle = 'text-slate-600 dark:text-slate-400';
    $menuActive = 'text-slate-900 dark:text-slate-100 bg-slate-100 dark:bg-slate-800 font-medium';
    $pill = 'px-2.5 py-1 rounded-md transition-all';
    $pillOn = 'bg-white dark:bg-slate-700 shadow-sm text-slate-900 dark:text-slate-100';
    $pillOff = 'text-slate-500 dark:text-slate-400';
@endphp
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900/90"
        x-data="{ mobileOpen: false }">
    <div class="mx-auto flex h-16 max-w-[1400px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-6">
            <a href="{{ route('findings.index') }}" wire:navigate class="group shrink-0" aria-label="vigilo">
                <x-logo class="transition-opacity group-hover:opacity-80" />
            </a>

            <nav class="hidden items-center gap-0.5 text-sm lg:flex">
                @foreach ($primary as [$route, $label, $pattern])
                    <a href="{{ route($route) }}" wire:navigate
                       class="{{ $itemBase }} {{ request()->routeIs($pattern) ? $itemActive : $itemIdle }}">
                        {{ $label }}
                        @if ($route === 'findings.index' && $openCritical > 0)
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 text-[11px] leading-5 font-semibold text-white tabular-nums"
                                  title="{{ __('Open critical findings') }}">{{ $openCritical }}</span>
                        @endif
                    </a>
                @endforeach

                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" @click.outside="open = false"
                            :aria-expanded="open" aria-haspopup="true"
                            class="{{ $itemBase }} {{ $settingsActive ? $itemActive : $itemIdle }}">
                        {{ __('Settings') }}
                        <svg class="h-3 w-3 transition-transform" :class="open && 'rotate-180'" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 4.5 6 7.5 9 4.5"/></svg>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity.duration.100ms class="v-menu left-0 w-56" role="menu">
                        @foreach ($settings as [$route, $label, $pattern])
                            <a href="{{ route($route) }}" wire:navigate role="menuitem"
                               class="v-menu-item {{ request()->routeIs($pattern) ? $menuActive : '' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            </nav>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            @if (config('vigilo.mock_mode'))
                <span class="v-badge v-tone-amber hidden sm:inline-flex"
                      title="{{ __('All ad platform, lead and landing-page data is simulated. Set VIGILO_MOCK_MODE=false to go live.') }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                    {{ __('Mock mode') }}
                </span>
            @endif

            {{-- Light / dark pill, remembered per browser (see resources/js/app.js). --}}
            <div x-data="{ dark: document.documentElement.classList.contains('dark') }"
                 class="hidden items-center rounded-lg bg-slate-100 p-0.5 text-xs font-medium sm:flex dark:bg-slate-800/80">
                <button type="button" @click="dark = false; window.vigiloTheme.set('light')"
                        :class="!dark ? 'bg-white shadow-sm text-slate-900' : 'text-slate-500 dark:text-slate-400'"
                        class="flex items-center gap-1 {{ $pill }}" :aria-pressed="!dark ? 'true' : 'false'"
                        aria-label="{{ __('Switch to light mode') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-3.5 w-3.5" aria-hidden="true"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/></svg>
                    <span class="hidden xl:inline">{{ __('Light') }}</span>
                </button>
                <button type="button" @click="dark = true; window.vigiloTheme.set('dark')"
                        :class="dark ? 'bg-slate-700 shadow-sm text-slate-100' : 'text-slate-500 dark:text-slate-400'"
                        class="flex items-center gap-1 {{ $pill }}" :aria-pressed="dark ? 'true' : 'false'"
                        aria-label="{{ __('Switch to dark mode') }}">
                    <svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <span class="hidden xl:inline">{{ __('Dark') }}</span>
                </button>
            </div>

            <div class="hidden items-center rounded-lg bg-slate-100 p-0.5 text-xs font-medium sm:flex dark:bg-slate-800/80">
                @foreach (['en', 'de'] as $locale)
                    <form method="POST" action="{{ route('locale') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $locale }}">
                        <button type="submit" class="{{ $pill }} {{ app()->getLocale() === $locale ? $pillOn : $pillOff }}"
                                title="{{ __('Language') }}">{{ strtoupper($locale) }}</button>
                    </form>
                @endforeach
            </div>

            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('profile') }}" wire:navigate
                   class="hidden items-center gap-2 rounded-lg px-1 py-0.5 text-slate-600 transition-colors hover:text-slate-900 md:inline-flex dark:text-slate-400 dark:hover:text-slate-100"
                   title="{{ __('Profile') }} · {{ $user->email }}">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-700 uppercase dark:bg-slate-800 dark:text-slate-300">
                        {{ mb_substr($user->name, 0, 1) }}
                    </span>
                    <span class="hidden max-w-[180px] truncate xl:inline">
                        {{ $user->name }}
                        <span class="text-xs text-slate-400 dark:text-slate-600">· {{ $user->role->label() }}</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                    @csrf
                    <button type="submit" class="text-sm text-slate-500 transition-colors hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">{{ __('Sign out') }}</button>
                </form>
            </div>

            <button type="button" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen" aria-controls="mobile-nav-panel"
                    aria-label="{{ __('Menu') }}"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 lg:hidden dark:text-slate-300 dark:hover:bg-slate-800">
                <svg x-show="!mobileOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="mobileOpen" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M6 18L18 6"/></svg>
            </button>
        </div>
    </div>

    <div x-show="mobileOpen" x-cloak x-transition.opacity.duration.150ms id="mobile-nav-panel"
         class="border-t border-slate-200 bg-white lg:hidden dark:border-slate-800 dark:bg-slate-900">
        <nav class="mx-auto max-w-[1400px] space-y-1 px-4 py-3 text-sm sm:px-6">
            @foreach ($primary as [$route, $label, $pattern])
                <a href="{{ route($route) }}" class="v-menu-item {{ request()->routeIs($pattern) ? $menuActive : '' }}">{{ $label }}</a>
            @endforeach
            <div class="v-eyebrow px-3 pt-2 pb-1">{{ __('Settings') }}</div>
            @foreach ($settings as [$route, $label, $pattern])
                <a href="{{ route($route) }}" class="v-menu-item {{ request()->routeIs($pattern) ? $menuActive : '' }}">{{ $label }}</a>
            @endforeach
            <div class="v-eyebrow px-3 pt-2 pb-1">{{ __('Account') }}</div>
            <a href="{{ route('profile') }}" class="v-menu-item {{ request()->routeIs('profile') ? $menuActive : '' }}">{{ __('Profile') }}</a>

            <div class="mt-3 flex items-center justify-between gap-3 border-t border-slate-200 pt-3 sm:hidden dark:border-slate-800">
                <div class="flex items-center gap-2 text-xs font-medium">
                    <button type="button" class="v-btn-ghost text-xs" @click="window.vigiloTheme.set(document.documentElement.classList.contains('dark') ? 'light' : 'dark')">{{ __('Theme') }}</button>
                    <form method="POST" action="{{ route('locale') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ app()->getLocale() === 'de' ? 'en' : 'de' }}">
                        <button class="v-btn-ghost text-xs">{{ app()->getLocale() === 'de' ? 'English' : 'Deutsch' }}</button>
                    </form>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100">{{ __('Sign out') }}</button>
                </form>
            </div>
        </nav>
    </div>
</header>
