<?php

return [
    'required' => ':attribute kiritilishi shart.',
    'string' => ':attribute matn bo\'lishi kerak.',
    'email' => ':attribute haqiqiy email manzil bo\'lishi kerak.',
    'unique' => 'Bu :attribute allaqachon mavjud.',
    'confirmed' => ':attribute tasdiqlash mos kelmadi.',
    'min' => [
        'string' => ':attribute kamida :min ta belgidan iborat bo\'lishi kerak.',
    ],
    'max' => [
        'string' => ':attribute :max ta belgidan oshmasligi kerak.',
    ],
    'in' => 'Tanlangan :attribute yaroqsiz.',
    'exists' => 'Tanlangan :attribute topilmadi.',
    'integer' => ':attribute butun son bo\'lishi kerak.',
    'date' => ':attribute haqiqiy sana bo\'lishi kerak.',
    'date_format' => ':attribute :format formatiga mos kelishi kerak.',
    'nullable' => '',
    'size' => [
        'string' => ':attribute :size ta belgidan iborat bo\'lishi kerak.',
    ],

    'attributes' => [
        'username' => 'Foydalanuvchi nomi',
        'email' => 'Email manzil',
        'password' => 'Parol',
        'password_confirmation' => 'Parol tasdiqlash',
        'login' => 'Foydalanuvchi nomi yoki email',
        'code' => 'Tasdiqlash kodi',
        'token' => 'Token',
        'title' => 'Vazifa nomi',
        'description' => 'Tavsif',
        'status' => 'Holat',
        'assignee_id' => 'Mas\'ul shaxs',
        'due_date' => 'Tugash sanasi',
        'content' => 'Izoh matni',
        'role' => 'Rol',
    ],
];
