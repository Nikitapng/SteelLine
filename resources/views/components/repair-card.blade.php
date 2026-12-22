@props(['repair'])

@php
    $priorityColor = match ($repair->priority) {
        'аварийный' => 'red',
        'срочный' => 'amber',
        default => 'zinc',
    };

    $color = match ($repair->status->title) {
        'в работе' => 'blue',
        'выполнена' => 'green',
        'отклонена' => 'red',
        default => 'zinc',
    };
@endphp

<article {{ $attributes->class('rounded-xl border border-zinc-200 p-4 dark:border-zinc-700') }}>
    <header class="mb-3 flex flex-wrap items-start justify-between gap-2">
        <div>
            <flux:heading level="2">{{ $repair->equipment }}, инв. № {{ $repair->inventory }}</flux:heading>
            <flux:text>
                {{ $repair->workshop }} · ремонт к
                <time datetime="{{ $repair->date->toDateString() }}">{{ $repair->date->format('d.m.Y') }}</time>
            </flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:badge :color="$priorityColor">{{ $repair->priority }}</flux:badge>
            <flux:badge :color="$color">{{ $repair->status->title }}</flux:badge>
        </div>
    </header>

    <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[max-content_1fr]">
        {{ $slot }}
        <dt class="text-zinc-500">Описание неисправности</dt>
        <dd class="break-words">{{ $repair->description }}</dd>
        @if ($repair->comment)
            <dt class="text-zinc-500">Комментарий механика</dt>
            <dd class="break-words">{{ $repair->comment }}</dd>
        @endif
    </dl>

    @if ($repair->relationLoaded('statusHistories') && $repair->statusHistories->isNotEmpty())
        <div class="mt-4 border-t border-zinc-200 pt-3 dark:border-zinc-700">
            <div class="mb-2 text-xs font-medium text-zinc-500">История изменений статуса</div>
            <ul class="space-y-1 text-xs text-zinc-600 dark:text-zinc-400">
                @foreach ($repair->statusHistories as $history)
                    <li class="flex flex-wrap gap-x-2 gap-y-0.5">
                        <time datetime="{{ $history->created_at->toIso8601String() }}" class="text-zinc-500">
                            {{ $history->created_at->format('d.m.Y H:i') }}
                        </time>
                        <span class="font-medium text-zinc-700 dark:text-zinc-300">
                            {{ $history->user?->fullName() ?? 'Система' }}:
                        </span>
                        <span>
                            {{ $history->oldStatus?->title ?? '—' }} → {{ $history->newStatus->title }}
                        </span>
                        @if ($history->comment)
                            <span class="text-zinc-500 break-words">({{ $history->comment }})</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{ $actions ?? '' }}
</article>
