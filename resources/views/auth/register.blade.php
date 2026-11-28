@extends('layouts.app')

@section('title', 'Регистрация')

@section('content')
    <main class="container pb-5">
        <style>
            @keyframes shakeAuthField {
                0%, 100% { transform: translateX(0); }
                25% { transform: translateX(-4px); }
                75% { transform: translateX(4px); }
            }
            .auth-shake {
                animation: shakeAuthField 0.22s ease-in-out;
                box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.25) !important;
                border-color: #dc3545 !important;
            }
        </style>

        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3">Регистрация</h1>

                        <form id="register-form" method="POST" action="{{ route('register') }}" class="needs-validation" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">Имя</label>
                                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                                       autocomplete="name" class="form-control @error('name') is-invalid @enderror">
                                <div class="invalid-feedback">@error('name') {{ $message }} @else Введите имя. @enderror</div>
                            </div>

                            <div class="mb-3">
                                <label for="username" class="form-label">Username (для ссылки на ваши фильмы)</label>
                                <input id="username" type="text" name="username" value="{{ old('username') }}" required
                                       minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+" autocomplete="username"
                                       class="form-control @error('username') is-invalid @enderror">
                                <div class="invalid-feedback">@error('username') {{ $message }} @else 3–30 символов: латиница, цифры, «_». @enderror</div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                                       autocomplete="email" class="form-control @error('email') is-invalid @enderror">
                                <div class="invalid-feedback">@error('email') {{ $message }} @else Введите корректный email. @enderror</div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Пароль</label>
                                <input id="password" type="password" name="password" required minlength="8"
                                       autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                                <div class="invalid-feedback">@error('password') {{ $message }} @else Минимум 8 символов. @enderror</div>
                            </div>

                            <div class="mb-3">
                                <label for="password_confirmation" class="form-label">Повторите пароль</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" required
                                       autocomplete="new-password" class="form-control">
                                <div class="invalid-feedback">Повторите пароль.</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <button type="submit" id="register-submit" class="btn btn-primary">Зарегистрироваться</button>
                                <a href="{{ route('login') }}" class="small">Уже есть аккаунт?</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const blacklist = ['admin', 'админ', 'moderator', 'модератор', 'root', 'superuser', 'support', 'system'];
        const form = document.getElementById('register-form');
        const submitBtn = document.getElementById('register-submit');
        if (!form) return;

        const fields = [document.getElementById('name'), document.getElementById('username')].filter(Boolean);

        function hasBlacklistedWord(val) {
            const clean = val.trim().toLowerCase().replace(/[\s_\-\.]+/g, '');
            const deLeet = clean
                .replace(/0/g, 'o')
                .replace(/1/g, 'i')
                .replace(/3/g, 'e')
                .replace(/4/g, 'a')
                .replace(/@/g, 'a');

            return blacklist.some((word) => clean.includes(word) || deLeet.includes(word));
        }

        function updateSubmitState() {
            if (!submitBtn) return;
            const blocked = fields.some((f) => hasBlacklistedWord(f.value));
            submitBtn.disabled = blocked;
        }

        function checkField(field, withShake = false) {
            const feedback = field.parentElement.querySelector('.invalid-feedback');
            if (hasBlacklistedWord(field.value)) {
                field.setCustomValidity('Запрещённое слово');
                field.classList.add('is-invalid');
                if (withShake) {
                    field.classList.remove('auth-shake');
                    void field.offsetWidth;
                    field.classList.add('auth-shake');
                }
                if (feedback) {
                    feedback.textContent = 'Использование зарезервированных слов (например, «admin») запрещено — администратор в системе только один.';
                }
                updateSubmitState();
                return false;
            }
            field.setCustomValidity('');
            field.classList.remove('is-invalid', 'auth-shake');
            updateSubmitState();
            return true;
        }

        fields.forEach((field) => {
            field.addEventListener('input', () => checkField(field, true));
            field.addEventListener('blur', () => checkField(field, false));
        });

        form.addEventListener('submit', (e) => {
            let ok = true;
            fields.forEach((field) => {
                if (!checkField(field, true)) ok = false;
            });
            if (!ok) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });
    </script>
@endsection
