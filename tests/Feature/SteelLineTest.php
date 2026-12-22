<?php

use App\Models\Equipment;
use App\Models\Repair;
use App\Models\RepairStatusHistory;
use App\Models\Status;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    $this->admin = User::where('login', 'administrator')->first();
    $this->user = User::factory()->create(['login' => 'ivan']);
});

function makeRepair(User $user, array $attributes = []): Repair
{
    return $user->repairs()->create([
        'workshop' => Repair::WORKSHOPS[0],
        'equipment' => Repair::EQUIPMENT[0],
        'inventory' => '004512',
        'priority' => Repair::PRIORITIES[0],
        'date' => now()->addDay(),
        'description' => 'Течь в системе охлаждения',
        'status_id' => Status::where('title', Status::NEW)->value('id'),
        ...$attributes,
    ]);
}

test('статусы соответствуют ТЗ', function () {
    expect(Status::orderBy('id')->pluck('title')->all())
        ->toBe(['новая', 'в работе', 'выполнена', 'отклонена']);
});

test('главная ведёт на вход, страницы входа и регистрации открываются', function () {
    $this->get('/')->assertRedirect('/login');
    $this->get('/login')->assertOk();
    $this->get('/register')->assertOk();
});

test('регистрация: роль не подменить, сотрудник попадает в «Мои заявки»', function () {
    $response = $this->post('/register', [
        'lastname' => 'Иванов',
        'firstname' => 'Иван',
        'middlename' => 'Иванович',
        'tel' => '+7 900 123-45-67',
        'email' => 'ivanov@example.com',
        'login' => 'ivanov',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ]);

    $response->assertSessionHasNoErrors()->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertRedirect(route('repairs.index'));

    $created = User::where('login', 'ivanov')->firstOrFail();
    expect($created->role)->toBe('user');
    expect($created->isAdmin())->toBeFalse();
    expect($created->fullName())->toBe('Иванов Иван Иванович');
});

test('регистрация: повторные логин и email отклоняются', function () {
    $response = $this->post('/register', [
        'lastname' => 'Петров',
        'firstname' => 'Пётр',
        'middlename' => null,
        'tel' => '+7 900 111-22-33',
        'email' => $this->user->email,
        'login' => $this->user->login,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors(['login', 'email']);
});

test('вход: неверный пароль — сообщение на русском; administrator попадает в админку', function () {
    $this->post('/login', [
        'login' => 'administrator',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors(['login' => 'Неверный логин или пароль.']);

    $this->assertGuest();

    $this->post('/login', [
        'login' => 'administrator',
        'password' => 'administrator',
    ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

    $this->get('/dashboard')->assertRedirect(route('admin.repairs'));
});

test('разграничение доступа', function () {
    $this->get('/repairs')->assertRedirect('/login');
    $this->get('/admin/repairs')->assertRedirect('/login');
    $this->actingAs($this->user)->get('/admin/repairs')->assertForbidden();
    $this->actingAs($this->admin)->get('/repairs')->assertForbidden();
    $this->actingAs($this->admin)->get('/repairs/create')->assertForbidden();
});

test('создание заявки: проверка данных и статус «новая»', function () {
    Livewire::actingAs($this->user)->test('pages::repairs.create')
        ->set('workshop', 'Несуществующий цех')
        ->set('equipment', 'Несуществующий станок')
        ->set('inventory', '12ab')
        ->set('priority', 'экстренный')
        ->set('date', now()->subDay()->toDateString())
        ->set('description', 'сломалось')
        ->call('save')
        ->assertHasErrors(['workshop', 'equipment', 'inventory', 'priority', 'date', 'description']);

    expect(Repair::count())->toBe(0);

    Livewire::actingAs($this->user)->test('pages::repairs.create')
        ->set('workshop', Repair::WORKSHOPS[2])
        ->set('equipment', Repair::EQUIPMENT[2])
        ->set('inventory', '004512')
        ->set('priority', 'аварийный')
        ->set('date', now()->addDay()->toDateString())
        ->set('description', 'Заклинило рабочий валок клети №3, стан остановлен')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('repairs.index'));

    $repair = Repair::with('status')->firstOrFail();
    expect($repair->user_id)->toBe($this->user->id);
    expect($repair->inventory)->toBe('004512');
    expect($repair->priority)->toBe('аварийный');
    expect($repair->status->title)->toBe('новая');
});

test('сотрудник видит только свои заявки', function () {
    $otherUser = User::factory()->create(['login' => 'petr']);

    makeRepair($this->user, ['inventory' => '001111']);
    makeRepair($otherUser, ['inventory' => '002222']);

    $this->actingAs($this->user)->get('/repairs')
        ->assertOk()
        ->assertSee('001111')
        ->assertDontSee('002222');
});

test('администратор видит данные сотрудника и меняет статус', function () {
    $repair = makeRepair($this->user, ['inventory' => '004512']);
    $inWork = Status::where('title', 'в работе')->value('id');

    $this->actingAs($this->admin)->get('/admin/repairs')
        ->assertOk()
        ->assertSee([
            $this->user->fullName(),
            $this->user->tel,
            $this->user->email,
            '004512',
        ]);

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $inWork)
        ->set("comments.{$repair->id}", 'Бригада №2 выехала')
        ->call('save', $repair->id)
        ->assertHasNoErrors();

    expect($repair->fresh()->status->title)->toBe('в работе');
    expect($repair->fresh()->comment)->toBe('Бригада №2 выехала');
});

test('отклонить заявку можно только с причиной, сотрудник её видит', function () {
    $repair = makeRepair($this->user);
    $rejected = Status::where('title', Status::REJECTED)->value('id');

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $rejected)->call('save', $repair->id)
        ->assertHasErrors("comments.{$repair->id}");
    expect($repair->fresh()->status->title)->toBe('новая');

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $rejected)->set("comments.{$repair->id}", 'Оборудование списано')
        ->call('save', $repair->id)->assertHasNoErrors();
    expect($repair->fresh()->status->title)->toBe('отклонена');

    $this->actingAs($this->user)->get('/repairs')
        ->assertSee(['отклонена', 'Комментарий механика', 'Оборудование списано']);
});

test('сотрудник не может вызвать сохранение статуса', function () {
    $repair = makeRepair($this->user);
    $inWork = Status::where('title', 'в работе')->value('id');

    Livewire::actingAs($this->user)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $inWork)
        ->call('save', $repair->id)
        ->assertForbidden();

    expect($repair->fresh()->status->title)->toBe('новая');
});

test('профиль открывается и сохраняет ФИО', function () {
    $this->actingAs($this->user)->get('/settings/profile')->assertOk();

    Livewire::actingAs($this->user)->test('pages::settings.profile')
        ->set('lastname', 'Сидоров')
        ->set('firstname', 'Сергей')
        ->set('middlename', 'Сергеевич')
        ->set('tel', '+7 900 555-44-33')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $fresh = $this->user->fresh();
    expect($fresh->fullName())->toBe('Сидоров Сергей Сергеевич');
    expect($fresh->tel)->toBe('+7 900 555-44-33');
});

test('фильтр по приоритету в панели главного механика', function () {
    makeRepair($this->user, ['priority' => 'плановый', 'inventory' => '001111']);
    makeRepair($this->user, ['priority' => 'срочный', 'inventory' => '002222']);
    makeRepair($this->user, ['priority' => 'аварийный', 'inventory' => '003333']);

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->assertSee(['001111', '002222', '003333'])
        ->set('priorityFilter', 'аварийный')
        ->assertSee('003333')
        ->assertDontSee(['001111', '002222'])
        ->set('priorityFilter', 'срочный')
        ->assertSee('002222')
        ->assertDontSee(['001111', '003333'])
        ->set('priorityFilter', '')
        ->assertSee(['001111', '002222', '003333']);
});

test('аварийные заявки выводятся первыми, остальные по дате ремонта', function () {
    makeRepair($this->user, ['priority' => 'плановый', 'date' => now()->addDays(10), 'inventory' => '001111']);
    makeRepair($this->user, ['priority' => 'срочный', 'date' => now()->addDays(2), 'inventory' => '002222']);
    makeRepair($this->user, ['priority' => 'аварийный', 'date' => now()->addDays(15), 'inventory' => '003333']);
    makeRepair($this->user, ['priority' => 'аварийный', 'date' => now()->addDays(5), 'inventory' => '004444']);

    $this->actingAs($this->admin)->get('/admin/repairs')
        ->assertOk()
        ->assertSeeInOrder(['004444', '003333', '002222', '001111']);

    $this->actingAs($this->user)->get('/repairs')
        ->assertOk()
        ->assertSeeInOrder(['004444', '003333', '002222', '001111']);
});

test('сотрудник может отозвать свою новую заявку, но не чужую и не в работе', function () {
    $otherUser = User::factory()->create(['login' => 'petr']);
    $inWorkId = Status::where('title', 'в работе')->value('id');

    $ownNew = makeRepair($this->user, ['inventory' => '001111']);
    $ownInWork = makeRepair($this->user, ['inventory' => '002222', 'status_id' => $inWorkId]);
    $otherNew = makeRepair($otherUser, ['inventory' => '003333']);

    $this->actingAs($this->user)->get('/repairs')
        ->assertOk()
        ->assertSee('Отозвать');

    Livewire::actingAs($this->user)->test('pages::repairs.index')
        ->call('withdraw', $ownNew->id)
        ->assertHasNoErrors();
    expect($ownNew->fresh())->toBeNull();

    Livewire::actingAs($this->user)->test('pages::repairs.index')
        ->call('withdraw', $otherNew->id)
        ->assertForbidden();
    expect($otherNew->fresh())->not->toBeNull();

    Livewire::actingAs($this->user)->test('pages::repairs.index')
        ->call('withdraw', $ownInWork->id)
        ->assertForbidden();
    expect($ownInWork->fresh())->not->toBeNull();
});

test('оборудование берётся из базы и фильтруется по выбранному цеху', function () {
    expect(Equipment::count())->toBeGreaterThan(0);

    Livewire::actingAs($this->user)->test('pages::repairs.create')
        ->set('workshop', 'Доменный цех')
        ->assertSee('Доменная печь')
        ->assertDontSee('Прокатный стан')
        ->set('workshop', 'Прокатный цех')
        ->assertSee('Прокатный стан')
        ->assertDontSee('Доменная печь')
        ->set('equipment', 'Прокатный стан')
        ->assertSet('inventory', '004512');

    // Нельзя подставить оборудование из другого цеха
    Livewire::actingAs($this->user)->test('pages::repairs.create')
        ->set('workshop', 'Литейный цех')
        ->set('equipment', 'Доменная печь')
        ->set('inventory', '001011')
        ->set('priority', 'плановый')
        ->set('date', now()->addDay()->toDateString())
        ->set('description', 'Проверка валидации оборудования другого цеха')
        ->call('save')
        ->assertHasErrors(['equipment']);
});

test('история изменений статуса сохраняется и отображается на карточке', function () {
    $repair = makeRepair($this->user);
    $inWork = Status::where('title', 'в работе')->value('id');
    $done = Status::where('title', 'выполнена')->value('id');

    Livewire::actingAs($this->admin)->test('pages::admin.repairs')
        ->set("statusIds.{$repair->id}", $inWork)
        ->set("comments.{$repair->id}", 'Бригада выехала')
        ->call('save', $repair->id)
        ->assertHasNoErrors()
        ->set("statusIds.{$repair->id}", $done)
        ->set("comments.{$repair->id}", 'Ремонт завершён')
        ->call('save', $repair->id)
        ->assertHasNoErrors();

    $histories = RepairStatusHistory::where('repair_id', $repair->id)->orderBy('id')->get();
    expect($histories)->toHaveCount(2);
    expect($histories[0]->user_id)->toBe($this->admin->id);
    expect($histories[0]->oldStatus->title)->toBe('новая');
    expect($histories[0]->newStatus->title)->toBe('в работе');
    expect($histories[1]->oldStatus->title)->toBe('в работе');
    expect($histories[1]->newStatus->title)->toBe('выполнена');

    $this->actingAs($this->admin)->get('/admin/repairs')
        ->assertOk()
        ->assertSee(['История изменений статуса', $this->admin->fullName(), 'новая → в работе', 'в работе → выполнена']);

    $this->actingAs($this->user)->get('/repairs')
        ->assertOk()
        ->assertSee(['История изменений статуса', $this->admin->fullName(), 'новая → в работе', 'в работе → выполнена']);
});

test('своя страница ошибки 403 отображается в стиле сайта со ссылкой на главную', function () {
    $this->actingAs($this->user)->get('/admin/repairs')
        ->assertForbidden()
        ->assertSee(['Ошибка 403', 'Доступ запрещён', 'На главную', route('home')]);

    $this->actingAs($this->admin)->get('/repairs/create')
        ->assertForbidden()
        ->assertSee(['Ошибка 403', 'Доступ запрещён', 'На главную']);
});
