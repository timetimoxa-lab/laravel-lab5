# ЛР 6. Laravel Passport (OAuth2): токены и GET-запросы REST API

Накладывается на проект после ЛР 5 (Breeze, Gates, комментарии, дружба).
**Базовый уровень:** Passport выдаёт токены каждому пользователю; методы GET для основной (фильмы)
и вспомогательной (комментарии) сущности. POST/PUT, признак «друг» и данные фильма внутри комментария — в ЛР 7.

## Рабочая папка (PowerShell)

    $env:Path = "D:\php83;" + $env:Path
    robocopy D:\lab5 D:\lab6 /E /XD D:\lab5\public\storage
    cd D:\lab6
    php artisan storage:link

(`robocopy` пишет много строк — это нормально, коды завершения до 7 означают успех.)
Если есть только `archive.zip`: распакуйте его, затем `composer install`, `npm install`, `Copy-Item .env.example .env`,
`php artisan key:generate`, `php artisan migrate:fresh --seed`, `php artisan storage:link`, `npm run dev`.

## Установка

### Шаг 1. Passport (коммит «ЛР 6: Laravel Passport»)

    php artisan install:api --passport

Команда ставит `laravel/passport`, создаёт `routes/api.php`, ключи шифрования и таблицы `oauth_*`.
На вопрос про UUID ответьте **no**. Если у вашей версии Laravel нет опции `--passport`:

    composer require laravel/passport
    php artisan migrate
    php artisan passport:keys

Один раз создайте клиент для личных токенов (если ответит, что он уже есть — всё в порядке):

    php artisan passport:client --personal

    git add .
    git commit -m "ЛР 6: установлен Laravel Passport"

### Шаг 2. Файлы из архива (коммит «ЛР 6: токены и GET»)
1. Скопируйте всё из архива в корень проекта **с заменой** (заменятся `bootstrap/app.php` и `routes/api.php`).
2. Правки существующих файлов (модель User, `config/auth.php`, `routes/web.php`, профиль):

        node lab6-patch.js

   Скрипт можно запускать повторно. Если он напишет «ВРУЧНУЮ» — см. «Ручные правки» ниже.
3. Запуск:

        php artisan optimize:clear
        php artisan route:list --path=api
        php artisan serve

   `npm run dev` не нужен: изменились только PHP и Blade.

        git add .
        git commit -m "ЛР 6: выпуск OAuth2-токенов в профиле, GET фильмов и комментариев"
        git push

## Получение токена
1. Войдите на сайт (например, `ivan` / `password`).
2. Меню пользователя → **Профиль** → блок **«API-доступ (OAuth2)»**: адрес API, token endpoint `/oauth/token`, тип токена, заголовки.
3. Название токена (например, `Postman`) → **Сгенерировать токен**. Значение показывается один раз — скопируйте.
4. Токен идёт в заголовок `Authorization: Bearer <токен>`. Отозвать можно там же.
У каждого пользователя свои токены, запросы выполняются от его имени.

## Эндпоинты ЛР 6 (токен обязателен, ответы всегда JSON)

| Метод | URL | Что делает |
|---|---|---|
| GET | `/api/user` | владелец токена |
| GET | `/api/films` | список: `search`, `user`, `genre`, `year`, `sort`, `order`, `per_page`, `trashed` (только `@admin`) |
| GET | `/api/films/{id}` | один фильм; `?include=comments` добавляет комментарии |
| GET | `/api/comments` | список комментариев: `film_id`, `user`, `order`, `per_page` |
| GET | `/api/films/{id}/comments` | комментарии фильма |
| GET | `/api/comments/{id}` | один комментарий |

Если в проекте есть лайки комментариев (`Comment::likes()`), в комментариях выводятся `likes_count` и `liked_by_me`.

## Примеры (PowerShell: `curl.exe`)

    $T = "ВАШ_ТОКЕН"
    curl.exe -H "Authorization: Bearer $T" http://127.0.0.1:8000/api/user
    curl.exe -H "Authorization: Bearer $T" "http://127.0.0.1:8000/api/films?per_page=3"
    curl.exe -H "Authorization: Bearer $T" "http://127.0.0.1:8000/api/films/1?include=comments"
    curl.exe -H "Authorization: Bearer $T" http://127.0.0.1:8000/api/comments

Postman: импортируйте `postman/Films-API-lab6.postman_collection.json`, в переменных коллекции укажите `token`.

## Что показать на демонстрации
1. Сайт: вход под `ivan`, профиль → сгенерировать токен → скопировать; под `maria` — свой, другой токен.
2. Postman: `GET /api/user` с токеном (200, владелец — тот, кто выпустил токен) и без токена (401 JSON).
3. `GET /api/films`, `GET /api/films/1?include=comments`, `GET /api/comments`, `GET /api/films/1/comments`.
4. `GET /api/films?trashed=only`: под `admin` — 200, под обычным пользователем — 403.
5. Отозвать токен в профиле → тот же запрос даёт 401.
6. Веб-версия работает как раньше (список, форма, комментарии, лента) одновременно с API.

## Если что-то не работает
| Симптом | Причина / что делать |
|---|---|
| `Class "Laravel\Passport\HasApiTokens" not found` | Passport не установлен: `composer require laravel/passport` |
| В профиле жёлтое «Passport ещё не подключён» | не выполнен `node lab6-patch.js` |
| Генерация токена: «Не создан клиент для личных токенов» | `php artisan passport:client --personal` |
| «Не найдены ключи шифрования» | `php artisan passport:keys` |
| 401 `Unauthenticated` | нет/неверный заголовок `Authorization: Bearer …`, токен отозван или истёк |
| 404 на `/api/...` | `php artisan optimize:clear`, проверьте `route:list --path=api` и строку `api:` в `bootstrap/app.php` |

## Ручные правки (только если скрипт написал «ВРУЧНУЮ»)
1. `app/Models/User.php`: `use Laravel\Passport\HasApiTokens;` и в классе `use HasApiTokens, HasFactory, Notifiable;`
   (Passport 13: ещё `use Laravel\Passport\Contracts\OAuthenticatable;` и `implements OAuthenticatable`, если такой интерфейс есть в `vendor/laravel/passport/src/Contracts`).
2. `config/auth.php`, в `'guards'` после `'web'`: `'api' => ['driver' => 'passport', 'provider' => 'users'],`
3. `routes/web.php`, в конец: `require __DIR__ . '/profile-tokens.php';`
4. `resources/views/profile/edit.blade.php`, перед `</main>`: `<div class="mt-4" id="api">@include('profile._api-tokens')</div>`

## Состав архива
`bootstrap/app.php`, `routes/api.php`, `routes/profile-tokens.php`, `app/Http/Controllers/Api/*` (Film, Comment, User),
`app/Http/Controllers/ApiTokenController.php`, `app/Http/Middleware/ForceJsonResponse.php`, `app/Http/Resources/*`,
`resources/views/profile/_api-tokens.blade.php`, `lab6-patch.js`, `postman/Films-API-lab6.postman_collection.json`.
