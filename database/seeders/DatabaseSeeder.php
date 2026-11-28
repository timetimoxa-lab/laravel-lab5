<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Film;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Пароль у всех демо-пользователей: password
        $admin = User::create(['name' => 'Администратор', 'username' => 'admin', 'email' => 'admin@example.com', 'password' => 'password']);
        $admin->forceFill(['is_admin' => true])->save();   // is_admin не fillable -> forceFill

        $ivan  = User::create(['name' => 'Иван Петров',    'username' => 'ivan',  'email' => 'ivan@example.com',  'password' => 'password']);
        $maria = User::create(['name' => 'Мария Смирнова', 'username' => 'maria', 'email' => 'maria@example.com', 'password' => 'password']);

        $this->call(FilmSeeder::class);   // фильмы привязываются к пользователям

        // Дружба ivan <-> maria: достаточно одной записи, обратную создаст событие модели
        Friendship::create(['user_id' => $ivan->id, 'friend_id' => $maria->id]);

        // Комментарии
        $chinatown = Film::where('original_title', 'Chinatown')->first();
        $terms     = Film::where('original_title', 'Terms of Endearment')->first();
        $cuckoo    = Film::where('original_title', "One Flew Over the Cuckoo's Nest")->first();

        Comment::create(['film_id' => $chinatown->id, 'user_id' => $maria->id, 'body' => 'Отличный неонуар, финал не забыть!']);
        Comment::create(['film_id' => $chinatown->id, 'user_id' => $admin->id, 'body' => 'Классика 70-х.']);
        Comment::create(['film_id' => $terms->id,     'user_id' => $ivan->id,  'body' => 'Роль Бридлава — маленькая, но запоминающаяся.']);
        Comment::create(['film_id' => $cuckoo->id,    'user_id' => $admin->id, 'body' => 'Пять главных «Оскаров» — заслуженно.']);
    }
}
