# Introduction

TaskFlow - Vazifalarni boshqarish tizimi API

<aside>
    <strong>Base URL</strong>: <code>http://localhost</code>
</aside>

    TaskFlow API hujjatlari. Bu API orqali vazifalarni yaratish, boshqarish, foydalanuvchilarni tayinlash va tarixni kuzatish mumkin.

    ## Rollar
    - **Admin** — barcha huquqlar, foydalanuvchilarni boshqarish
    - **Manager** — vazifalarni yaratish, tahrirlash, tayinlash
    - **User** — faqat o'ziga tayinlangan vazifalar ustida ishlash

    ## Autentifikatsiya
    API Laravel Sanctum Bearer token ishlatadi. Login endpointidan token oling va `Authorization: Bearer {token}` header bilan so'rov yuboring.

    ## Demo hisoblar
    Barcha parollar: `password`
    | Username | Email | Rol |
    |----------|-------|-----|
    | admin | admin@company.com | admin |
    | manager1 | manager@company.com | manager |
    | john_doe | john@company.com | user |
    | bob | bob@company.com | user |

