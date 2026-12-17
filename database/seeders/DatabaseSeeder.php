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

        $user1  = User::create(['name' => 'Пользователь 1',    'username' => 'user1',  'email' => 'user1@example.com',  'password' => 'password']);
        $timofei = User::create(['name' => 'Тимофей Нестерук', 'username' => 'timofei', 'email' => 'timofei@example.com', 'password' => 'password']);

        $this->call(FilmSeeder::class);   // фильмы привязываются к пользователям


        Friendship::create(['user_id' => $user1->id, 'friend_id' => $timofei->id]);

        // Комментарии
        $chinatown = Film::where('original_title', 'Chinatown')->first();
        $terms     = Film::where('original_title', 'Terms of Endearment')->first();
        $cuckoo    = Film::where('original_title', "One Flew Over the Cuckoo's Nest")->first();

        $c1 = Comment::create(['film_id' => $chinatown->id, 'user_id' => $timofei->id, 'body' => 'Отличный неонуар, финал не забыть!']);
        $c2 = Comment::create(['film_id' => $chinatown->id, 'user_id' => $admin->id, 'body' => 'Классика 70-х.']);
        $c3 = Comment::create(['film_id' => $terms->id,     'user_id' => $user1->id,  'body' => 'Роль Бридлава — маленькая, но запоминающаяся.']);
        $c4 = Comment::create(['film_id' => $cuckoo->id,    'user_id' => $admin->id, 'body' => 'Пять главных «Оскаров» — заслуженно.']);

        // Демо-лайки комментариев (M-N)
        $c1->likes()->attach([$timofei->id, $admin->id]);
        $c2->likes()->attach([$timofei->id]);
        $c3->likes()->attach([$user1->id, $admin->id]);
        $c4->likes()->attach([$timofei->id, $user1->id]);
    }
}
