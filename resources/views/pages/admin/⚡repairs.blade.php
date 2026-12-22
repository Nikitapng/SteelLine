<?php

use App\Models\Repair;
use App\Models\Status;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Все заявки')] class extends Component {
    /** @var array<int, int> выбранный статус по id заявки */
    public array $statusIds = [];

    /** @var array<int, string> комментарий механика по id заявки */
    public array $comments = [];

    public string $priorityFilter = '';

    public function mount(): void
    {
        foreach (Repair::all() as $repair) {
            $this->statusIds[$repair->id] = $repair->status_id;
            $this->comments[$repair->id] = (string) $repair->comment;
        }
    }

    public function with(): array
    {
        $query = Repair::with([
            'user',
            'status',
            'statusHistories.user',
            'statusHistories.oldStatus',
            'statusHistories.newStatus',
        ])->ordered();

        if ($this->priorityFilter !== '' && in_array($this->priorityFilter, Repair::PRIORITIES, true)) {
            $query->where('priority', $this->priorityFilter);
        }

        return [
            'repairs' => $query->get(),
            'statuses' => Status::orderBy('id')->get(),
        ];
    }

    public function save(int $repairId): void
    {
        // Запросы Livewire идут на /livewire/update, поэтому права проверяем и здесь
        abort_unless(auth()->user()?->isAdmin(), 403);

        $repair = Repair::findOrFail($repairId);
        $status = Status::findOrFail($this->statusIds[$repairId] ?? 0);

        $rejected = $status->title === Status::REJECTED;

        $this->validate(
            ["comments.$repairId" => [$rejected ? 'required' : 'nullable', 'string', 'max:500']],
            ["comments.$repairId.required" => 'Укажите причину отклонения заявки.'],
        );

        $oldStatusId = $repair->status_id;
        $comment = trim($this->comments[$repairId] ?? '') ?: null;

        $repair->update([
            'status_id' => $status->id,
            'comment' => $comment,
        ]);

        if ($oldStatusId !== $status->id) {
            $repair->statusHistories()->create([
                'user_id' => auth()->id(),
                'old_status_id' => $oldStatusId,
                'new_status_id' => $status->id,
                'comment' => $comment,
            ]);
        }

        \Flux\Flux::toast(variant: 'success', text: 'Заявка №'.$repair->id.' сохранена');
    }
}; ?>

<section class="mx-auto w-full max-w-5xl">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Все заявки на ремонт</flux:heading>

        <div class="flex w-full items-center gap-2 sm:w-auto">
            <label for="priority-filter" class="shrink-0 text-sm text-zinc-500">Приоритет:</label>
            <div class="w-full sm:w-44">
                <flux:select id="priority-filter" wire:model.live="priorityFilter" size="sm" aria-label="Фильтр по приоритету">
                    <flux:select.option value="">все</flux:select.option>
                    @foreach (\App\Models\Repair::PRIORITIES as $item)
                        <flux:select.option :value="$item">{{ $item }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>
    </div>

    <div class="grid gap-4">
        @forelse ($repairs as $repair)
            <x-repair-card :repair="$repair" wire:key="repair-{{ $repair->id }}">
                <dt class="text-zinc-500">Сотрудник</dt>
                <dd>{{ $repair->user->fullName() }}</dd>
                <dt class="text-zinc-500">Телефон</dt>
                <dd><a class="underline" href="tel:{{ $repair->user->tel }}">{{ $repair->user->tel }}</a></dd>
                <dt class="text-zinc-500">Email</dt>
                <dd class="break-all"><a class="underline" href="mailto:{{ $repair->user->email }}">{{ $repair->user->email }}</a></dd>

                <x-slot:actions>
                    <form wire:submit="save({{ $repair->id }})" class="mt-4 grid gap-3 border-t border-zinc-200 pt-4 sm:grid-cols-[12rem_1fr_auto] sm:items-start dark:border-zinc-700">
                        <flux:select wire:model="statusIds.{{ $repair->id }}" size="sm" aria-label="Статус заявки №{{ $repair->id }}">
                            @foreach ($statuses as $status)
                                <flux:select.option :value="$status->id">{{ $status->title }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:input wire:model="comments.{{ $repair->id }}" size="sm" aria-label="Комментарий к заявке №{{ $repair->id }}" placeholder="Комментарий (обязателен при отклонении)" />
                        <flux:button type="submit" size="sm" variant="primary">Сохранить</flux:button>
                        <flux:error name="comments.{{ $repair->id }}" class="sm:col-span-3" />
                    </form>
                </x-slot:actions>
            </x-repair-card>
        @empty
            <flux:text>Заявок пока нет.</flux:text>
        @endforelse
    </div>
</section>
