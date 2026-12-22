<?php

use App\Models\Equipment;
use App\Models\Repair;
use App\Models\Status;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Заявка на ремонт')] class extends Component {
    public string $workshop = '';
    public string $equipment = '';
    public string $inventory = '';
    public string $priority = Repair::PRIORITIES[0];
    public string $date = '';
    public string $description = '';

    public function updatedWorkshop(): void
    {
        $this->equipment = '';
        $this->inventory = '';
    }

    public function updatedEquipment(string $value): void
    {
        $inventory = Equipment::where('workshop', $this->workshop)
            ->where('name', $value)
            ->value('inventory');

        if ($inventory !== null) {
            $this->inventory = $inventory;
        }
    }

    public function with(): array
    {
        return [
            'workshops' => Equipment::query()
                ->select('workshop')
                ->distinct()
                ->pluck('workshop'),
            'equipmentList' => $this->workshop !== ''
                ? Equipment::where('workshop', $this->workshop)->orderBy('name')->get()
                : collect(),
        ];
    }

    protected function rules(): array
    {
        return [
            'workshop' => ['required', Rule::exists('equipment', 'workshop')],
            'equipment' => [
                'required',
                Rule::exists('equipment', 'name')->where('workshop', $this->workshop),
            ],
            'inventory' => ['required', 'regex:/^\d{6}$/'],
            'priority' => ['required', Rule::in(Repair::PRIORITIES)],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function save(): void
    {
        $data = $this->validate();
        $data['status_id'] = Status::where('title', Status::NEW)->value('id');

        auth()->user()->repairs()->create($data);

        session()->flash('success', 'Заявка подана. Статус заявки — «новая».');
        $this->redirectRoute('repairs.index', navigate: true);
    }
}; ?>

<section class="mx-auto w-full max-w-2xl">
    <flux:heading size="xl" level="1">Заявка на ремонт</flux:heading>
    <flux:subheading class="mb-6">Опишите неисправность — главный механик примет заявку в работу.</flux:subheading>

    <form wire:submit="save" class="grid gap-6 sm:grid-cols-2">
        <flux:select wire:model.live="workshop" label="Цех" required>
            <flux:select.option value="">Выберите цех</flux:select.option>
            @foreach ($workshops as $item)
                <flux:select.option :value="$item">{{ $item }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="equipment" label="Оборудование" :disabled="$workshop === ''" required>
            <flux:select.option value="">
                {{ $workshop === '' ? 'Сначала выберите цех' : 'Выберите оборудование' }}
            </flux:select.option>
            @foreach ($equipmentList as $item)
                <flux:select.option :value="$item->name">
                    {{ $item->name }} (инв. № {{ $item->inventory }})
                </flux:select.option>
            @endforeach
        </flux:select>

        <flux:input
            wire:model="inventory"
            label="Инвентарный номер"
            description="6 цифр с таблички на оборудовании"
            inputmode="numeric"
            pattern="\d{6}"
            maxlength="6"
            placeholder="004512"
            required
        />

        <flux:input
            wire:model="date"
            type="date"
            label="Желаемая дата ремонта"
            :min="now()->toDateString()"
            required
        />

        <div class="sm:col-span-2">
            <flux:radio.group wire:model="priority" label="Приоритет">
                @foreach (\App\Models\Repair::PRIORITIES as $item)
                    <flux:radio :value="$item" :label="$item" />
                @endforeach
            </flux:radio.group>
        </div>

        <div class="sm:col-span-2">
            <flux:textarea
                wire:model="description"
                label="Описание неисправности"
                rows="4"
                placeholder="Подробно опишите неисправность (не короче 10 символов)"
                required
            />
        </div>

        <div class="flex flex-col-reverse gap-3 sm:col-span-2 sm:flex-row sm:justify-end">
            <flux:button :href="route('repairs.index')" wire:navigate>Отмена</flux:button>
            <flux:button type="submit" variant="primary">Подать заявку</flux:button>
        </div>
    </form>
</section>
