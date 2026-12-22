<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Мои заявки')] class extends Component {
    public function with(): array
    {
        return [
            'repairs' => auth()->user()->repairs()->with('status')->latest()->get(),
        ];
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
            <x-repair-card :repair="$repair" wire:key="repair-{{ $repair->id }}" />
        @empty
            <flux:text>У вас пока нет заявок на ремонт.</flux:text>
        @endforelse
    </div>
</section>
