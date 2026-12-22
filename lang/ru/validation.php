<?php

return [
    'after_or_equal' => 'Поле «:attribute» должно быть не раньше :date.',
    'alpha_dash' => 'Поле «:attribute» может содержать только латинские буквы, цифры, «-» и «_».',
    'confirmed' => 'Пароли не совпадают.',
    'date' => 'Поле «:attribute» должно быть датой.',
    'date_format' => 'Поле «:attribute» должно быть в формате :format.',
    'email' => 'Поле «:attribute» должно быть корректным адресом.',
    'exists' => 'Выберите значение из списка в поле «:attribute».',
    'in' => 'Выберите значение из списка в поле «:attribute».',
    'integer' => 'Поле «:attribute» должно быть целым числом.',
    'max' => [
        'numeric' => 'Поле «:attribute» не больше :max.',
        'string' => 'Поле «:attribute» не длиннее :max символов.',
    ],
    'min' => [
        'numeric' => 'Поле «:attribute» не меньше :min.',
        'string' => 'Поле «:attribute» не короче :min символов.',
    ],
    'regex' => 'Поле «:attribute» заполнено неверно.',
    'required' => 'Заполните поле «:attribute».',
    'string' => 'Поле «:attribute» должно быть строкой.',
    'unique' => 'Такой «:attribute» уже зарегистрирован.',

    'custom' => [
        'date' => ['after_or_equal' => 'Дата ремонта не может быть в прошлом.'],
        'inventory' => ['regex' => 'Инвентарный номер состоит из 6 цифр.'],
    ],

    'attributes' => [
        'lastname' => 'Фамилия',
        'firstname' => 'Имя',
        'middlename' => 'Отчество',
        'tel' => 'Телефон',
        'email' => 'Email',
        'login' => 'Логин',
        'password' => 'Пароль',
        'workshop' => 'Цех',
        'equipment' => 'Оборудование',
        'inventory' => 'Инвентарный номер',
        'priority' => 'Приоритет',
        'date' => 'Желаемая дата ремонта',
        'description' => 'Описание неисправности',
    ],
];
