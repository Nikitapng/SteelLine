<?php

use App\Models\Repair;
use App\Models\Status;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Мои заявки')] class extends Component {
    public function with(): array
    {
        return [
            'repairs' => auth()->user()
                ->repairs()
                ->with(['status', 'statusHistories.user', 'statusHistories.oldStatus', 'statusHistories.newStatus'])
                ->ordered()
                ->get(),
        ];
    }

    public function withdraw(int $repairId): void
    {
        $repair = Repair::with('status')->findOrFail($repairId);

        abort_unless($repair->user_id === auth()->id(), 403);
        abort_unless($repair->status->title === Status::NEW, 403);

        $repair->delete();

        \Flux\Flux::toast(variant: 'success', text: 'Заявка отозвана');
    }
}; ?>

<section class="mx-auto w-full max-w-4xl">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Мои заявки</flux:heading>
        <flux:button variant="primary" icon="plus" :href="route('repairs.create')" wire:navigate>Подать заявку</flux:button>
    </div>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle" class="mb-6" :heading="session('success')" />
    @endif

    <div class="grid gap-4">
        @forelse ($repairs as $repair)
            <x-repair-card :repair="$repair" wire:key="repair-{{ $repair->id }}">
                @if ($repair->status->title === \App\Models\Status::NEW)
                    <x-slot:actions>
                        <div class="mt-4 flex justify-end border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <flux:button
                                wire:click="withdraw({{ $repair->id }})"
                                wire:confirm="Отозвать заявку на ремонт?"
                                size="sm"
                                variant="danger"
                            >
                                Отозвать
                            </flux:button>
                        </div>
                    </x-slot:actions>
                @endif
            </x-repair-card>
        @empty
            <flux:text>У вас пока нет заявок на ремонт.</flux:text>
        @endforelse
    </div>
</section>
