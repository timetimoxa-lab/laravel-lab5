{{-- Блок «API-доступ (OAuth2)» на странице профиля --}}
@php($apiUser = auth()->user())
@php($tokensReady = method_exists($apiUser, 'createToken'))

<div class="card" id="api-card">
    <div class="card-body">
        <h2 class="h5"><i class="fa-solid fa-key me-1"></i>API-доступ (OAuth2)</h2>
        <p class="small text-secondary">
            REST API работает по OAuth2 Bearer-токенам (Laravel Passport). Токен привязан к вашей учётной записи:
            все запросы выполняются от вашего имени и с вашими правами.
        </p>

        @unless ($tokensReady)
            <div class="alert alert-warning mb-0">
                Laravel Passport ещё не подключён к модели User. Выполните шаги из README-LAB6.md
                (команда <code>node lab6-patch.js</code>).
            </div>
        @else
            {{-- Данные для OAuth2-аутентификации --}}
            <dl class="row small mb-3">
                <dt class="col-sm-3">Пользователь</dt>
                <dd class="col-sm-9">&#64;{{ $apiUser->username }} (id {{ $apiUser->id }})</dd>

                <dt class="col-sm-3">Адрес API</dt>
                <dd class="col-sm-9"><code>{{ url('/api') }}</code></dd>

                <dt class="col-sm-3">Token endpoint</dt>
                <dd class="col-sm-9"><code>{{ url('/oauth/token') }}</code></dd>

                <dt class="col-sm-3">Тип токена</dt>
                <dd class="col-sm-9">Bearer (личный токен доступа Passport)</dd>

                <dt class="col-sm-3">Заголовки</dt>
                <dd class="col-sm-9"><code>Authorization: Bearer &lt;ваш токен&gt;</code>, <code>Accept: application/json</code></dd>
            </dl>

            {{-- Только что выпущенный токен (показывается один раз) --}}
            @if (session('new_token'))
                <div class="alert alert-success">
                    <strong>Токен «{{ session('new_token')['name'] }}» создан.</strong>
                    Скопируйте его сейчас — позже он показан не будет.
                    <textarea id="new-token-value" class="form-control font-monospace small mt-2" rows="4" readonly>{{ session('new_token')['value'] }}</textarea>
                    <button type="button" class="btn btn-sm btn-success mt-2" data-copy-target="#new-token-value">
                        <i class="fa-solid fa-copy me-1"></i>Скопировать
                    </button>
                </div>
            @endif

            {{-- Выпуск токена --}}
            <form method="POST" action="{{ route('profile.api-tokens.store') }}" class="row g-2 align-items-start mb-3">
                @csrf
                <div class="col-md-6">
                    <input type="text" name="name" value="{{ old('name') }}" maxlength="50" required
                           placeholder="Название токена, например Postman"
                           class="form-control @if ($errors->apiToken->has('name')) is-invalid @endif">
                    @if ($errors->apiToken->has('name'))
                        <div class="invalid-feedback d-block">{{ $errors->apiToken->first('name') }}</div>
                    @endif
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-plus me-1"></i>Сгенерировать токен
                    </button>
                </div>
            </form>

            {{-- Действующие токены --}}
            @php($activeTokens = $apiUser->tokens()->where('revoked', false)->orderByDesc('created_at')->get())
            @if ($activeTokens->isEmpty())
                <p class="small text-secondary mb-3">Активных токенов пока нет.</p>
            @else
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr><th>Название</th><th>Создан</th><th>Действует до</th><th></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($activeTokens as $token)
                                <tr>
                                    <td>{{ $token->name ?? '—' }}</td>
                                    <td>{{ $token->created_at?->format('d.m.Y H:i') }}</td>
                                    <td>{{ $token->expires_at?->format('d.m.Y') ?? '—' }}</td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('profile.api-tokens.destroy', $token->id) }}"
                                              onsubmit="return confirm('Отозвать токен? Приложения с этим токеном потеряют доступ.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Отозвать</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <p class="small text-secondary mb-1">Пример запроса:</p>
            <pre class="small bg-light border rounded p-2 mb-0"><code>curl.exe -H "Authorization: Bearer &lt;токен&gt;" -H "Accept: application/json" {{ url('/api/films') }}</code></pre>
        @endunless
    </div>
</div>

<script>
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-copy-target]');
        if (!button) { return; }
        var field = document.querySelector(button.getAttribute('data-copy-target'));
        if (!field) { return; }
        field.select();
        try { navigator.clipboard.writeText(field.value); } catch (e) { document.execCommand('copy'); }
        button.textContent = 'Скопировано';
    });
</script>
