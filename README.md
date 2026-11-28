# ЛР 5. Связи Eloquent: комментарии, дружба, лента

Накладывается на проект после **ЛР 4** (Breeze, user_id, Gates должны уже работать).
В терминале: `$env:Path = "D:\php83;" + $env:Path`, затем `cd D:\lab3`.

## Порядок (с коммитами)

### 1. Наложение файлов
Скопируйте всё из архива в `D:\lab3` с заменой (заменяются модели User/Film, контроллеры Film/User,
routes/web.php, layout, шаблоны films/show, users/index, users/show; добавляются Comment, Friendship,
CommentController, FriendController, FeedController, 2 миграции и шаблон ленты).

### 2. Миграции
Вариант А — чистая база с демо-данными (комментарии, дружба ivan <-> maria):
    php artisan migrate:fresh --seed

Вариант Б — сохранить уже зарегистрированных пользователей:
    php artisan migrate
(создаст таблицы comments и friendships; демо-данных не будет)

Пересборка CSS/JS не нужна (меняются только PHP и Blade).

    php artisan serve

### 3. Коммиты, push, pull, архив
    git add .
    git commit -m "ЛР 5: комментарии (вспомогательная сущность), связи Eloquent"
    # после проверки дружбы и ленты:
    git add .
    git commit -m "ЛР 5: дружба M-N, взаимная дружба, лента, подсветка комментариев друзей"
    git push
    git pull
    git archive -o archive.zip HEAD

## Демо-пользователи (пароль: password)
admin (администратор), ivan, maria. ivan и maria уже друзья (если делали migrate:fresh --seed).

## Где что реализовано
| Требование | Файл |
|---|---|
| Вспомогательная таблица с user_id | database/migrations/2026_11_20_100200_create_comments_table.php |
| Методы моделей, возвращающие связанные коллекции | Film::comments(), Comment::film()/user(), User::films()/comments() |
| Blade: вывод комментариев, форма добавления | resources/views/films/show.blade.php |
| Добавление комментариев к своим и чужим фильмам | CommentController::store |
| Связь M-N пользователь <-> пользователь | миграция friendships, User::friends(), Friendship |
| Добавить / удалить друга | FriendController, кнопки в users/show.blade.php |
| Взаимная дружба (событие) | app/Models/Friendship.php — created / deleted |
| Лента друзей (по дате создания) | FeedController, resources/views/feed/index.blade.php, маршрут /feed |
| Подсветка комментариев друзей | films/show.blade.php (жёлтая рамка, иконка, бейдж «друг») |

## Что показать на демонстрации
1. Под ivan открыть фильм maria («Условия нежности»), оставить комментарий; то же — на своём фильме.
2. /users/maria → «Удалить из друзей» → «Добавить в друзья». Зайти под maria: ivan появился у неё в друзьях сам (взаимная дружба).
3. /feed — новые фильмы друзей, свежие сверху.
4. Фильм «Китайский квартал» под ivan: комментарий maria подсвечен (она друг), комментарий admin — нет.
5. Удаление комментария: автору и администратору.

## Доработки: фиксированный единственный админ, валидация в моменте и защита от дубликатов
- **Один фиксированный администратор (`@admin`)**:
  - На уровне БД (`database/migrations/2026_11_20_100400_enforce_single_admin_on_users_table.php`): частичный уникальный индекс `users_single_admin_unique ON users (is_admin) WHERE is_admin = 1` — создать вторую запись с `is_admin = 1` невозможно даже прямым SQL-запросом.
  - На уровне модели (`app/Models/User.php`, метод `booted()`): нельзя создать второго админа, выдать `is_admin = true` другому пользователю через `tinker`, сменить `username`, снять права или удалить фиксированного администратора.
  - В интерфейсе и контроллере профиля (`ProfileController`, `resources/views/profile/edit.blade.php`): удаление аккаунта для фиксированного админа заблокировано.
  - Права в `AppServiceProvider` проверяются через `$user->isFixedAdmin()`.
- **Чёрный список при регистрации и редактировании профиля** (`RegisteredUserController.php`, `ProfileUpdateRequest.php`, `resources/views/auth/register.blade.php`):
  - Запрещены слова `admin`, `админ`, `moderator`, `модератор`, `root`, `superuser`, `support`, `system` и их обходы (`admin1`, `adm1n`, `super_admin`, `Администратор`) с мгновенной красной подсветкой и блокировкой кнопки.
- **Фильтрация спецсимволов, лимиты, выбираемые меню и борьба с дубликатами в моменте** (`routes/web.php`, `FilmController.php`, `CommentController.php`, `resources/views/films/_form.blade.php`):
  - Технические символы (`< > \ / ^ * _ = + ~ | [ ] { }`) вырезаются прямо при вводе с CSS-потряхиванием (`@keyframes shakeField`); символы `@ # $ % &` разрешены внутри осмысленного текста, но одиночные спецсимволы и повторы (`!!`, `??`, `@@`) блокируются.
  - Лимиты символов/слов с живыми счётчиками (краткое описание: 20–300 симв., мин. 4 слова; описание: 50–3000 симв., мин. 10 слов).
  - Выбираемые меню с быстрым набором для «Роли» и «Жанра».
  - 0ms локальная + AJAX проверка дубликатов (`GET /films/check-duplicate`) с алфавитной сортировкой похожих карточек и блокировкой создания дубля.

### Применение после распаковки
    php artisan migrate:fresh --seed
    php artisan storage:link
    php artisan serve --port=8005
