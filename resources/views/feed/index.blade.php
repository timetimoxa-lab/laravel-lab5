@extends('layouts.app')

@section('title', 'Лента друзей')

@section('content')
    <main class="container pb-5 pt-3">
        <h1 class="h3 mb-1"><i class="fa-solid fa-newspaper me-2"></i>Лента друзей</h1>
        <p class="text-secondary">Новые фильмы, добавленные вашими друзьями, — сначала самые свежие.</p>

        @if ($films->isEmpty())
            <div class="alert alert-info">
                В ленте пока пусто. Добавьте друзей в разделе <a href="{{ route('users.index') }}">«Пользователи»</a>
                — их новые фильмы появятся здесь.
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxxl-5 g-4 justify-content-start">
                @foreach ($films as $film)
                    @include('films._card')
                @endforeach
            </div>
        @endif
    </main>
@endsection
