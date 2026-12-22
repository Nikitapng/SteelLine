<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => '403 — Доступ запрещён'])
    </head>
    <body class="min-h-screen bg-white antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <main class="flex min-h-svh flex-col items-center justify-center p-6 md:p-10">
            <div class="w-full max-w-md rounded-xl border border-zinc-200 bg-white p-8 text-center shadow-xs dark:border-zinc-700 dark:bg-zinc-900">
                <a href="{{ route('home') }}" class="mb-6 inline-flex items-center gap-2 font-medium text-zinc-900 dark:text-white">
                    <span class="flex size-9 items-center justify-center rounded-md bg-zinc-900 text-white dark:bg-white dark:text-zinc-900">
                        <x-app-logo-icon class="size-5 fill-current" />
                    </span>
                    <span class="text-base font-semibold">{{ config('app.name', 'SteelLine') }}</span>
                </a>

                <div class="mb-3">
                    <flux:badge color="red">Ошибка 403</flux:badge>
                </div>

                <flux:heading size="xl" level="1" class="mb-2">
                    {{ isset($exception) && $exception->getMessage() !== '' ? $exception->getMessage() : 'Доступ запрещён' }}
                </flux:heading>

                <flux:text class="mb-6">
                    У вашей учётной записи нет прав для открытия этого раздела.
                </flux:text>

                <flux:button variant="primary" :href="route('home')" class="w-full sm:w-auto">
                    На главную
                </flux:button>
            </div>
        </main>

        @fluxScripts
    </body>
</html>
