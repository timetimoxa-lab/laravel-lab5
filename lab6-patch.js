#!/usr/bin/env node
/*
 * ЛР 6: вносит небольшие правки в УЖЕ СУЩЕСТВУЮЩИЕ файлы проекта.
 * Запуск из корня проекта:   node lab6-patch.js
 * Скрипт безопасно запускать повторно: готовые правки он пропускает.
 *
 *   1. app/Models/User.php               — трейт HasApiTokens (Laravel Passport)
 *   2. config/auth.php                   — guard «api» на драйвере passport
 *   3. routes/web.php                    — подключение routes/profile-tokens.php
 *   4. resources/views/profile/edit.blade.php — блок «API-доступ (OAuth2)»
 */
const fs = require('fs');
const path = require('path');

const root = process.cwd();
const results = [];

function patch(file, label, transform) {
  const full = path.join(root, file);
  if (!fs.existsSync(full)) {
    results.push(['ПРОПУЩЕНО', file, 'файл не найден (запускайте скрипт из корня проекта)']);
    return;
  }
  const source = fs.readFileSync(full, 'utf8');
  const eol = source.includes('\r\n') ? '\r\n' : '\n';
  const result = transform(source, eol);

  if (result === null) {
    results.push(['ВРУЧНУЮ', file, `${label}: не нашёл место вставки — см. README-LAB6.md, раздел «Ручные правки»`]);
  } else if (result === source) {
    results.push(['уже есть', file, label]);
  } else {
    fs.writeFileSync(full, result);
    results.push(['ГОТОВО', file, label]);
  }
}

// ---------------------------------------------------------------- 1. User.php
patch('app/Models/User.php', 'HasApiTokens', (src, eol) => {
  let out = src;

  if (!/use\s+Laravel\\Passport\\HasApiTokens;/.test(out)) {
    const anchor = /^use Illuminate\\Notifications\\Notifiable;\r?\n/m;
    if (!anchor.test(out)) return null;
    out = out.replace(anchor, (m) => m + 'use Laravel\\Passport\\HasApiTokens;' + eol);
  }

  if (!/use\s+[^;]*\bHasApiTokens\b[^;]*;/.test(out.replace(/^use Laravel[^\n]*\n/gm, ''))) {
    const traits = /use\s+HasFactory,\s*Notifiable;/;
    if (!traits.test(out)) return null;
    out = out.replace(traits, 'use HasApiTokens, HasFactory, Notifiable;');
  }

  // Passport 13+ требует интерфейс OAuthenticatable (добавляем, только если он есть в установленной версии)
  const contract = path.join(root, 'vendor', 'laravel', 'passport', 'src', 'Contracts', 'OAuthenticatable.php');
  if (fs.existsSync(contract) && !/OAuthenticatable/.test(out)) {
    out = out.replace(/^use Laravel\\Passport\\HasApiTokens;\r?\n/m,
      (m) => 'use Laravel\\Passport\\Contracts\\OAuthenticatable;' + eol + m);
    out = out.replace(/class User extends Authenticatable(\s*)\r?\n?\s*\{/,
      (m) => m.replace('extends Authenticatable', 'extends Authenticatable implements OAuthenticatable'));
  }

  return out;
});

// ---------------------------------------------------------------- 2. config/auth.php
patch('config/auth.php', "guard 'api' (passport)", (src, eol) => {
  if (/'driver'\s*=>\s*'passport'/.test(src)) return src;

  const re = /('guards'\s*=>\s*\[\s*'web'\s*=>\s*\[[^\]]*\],)(\r?\n)(\s*\],)/;
  if (!re.test(src)) return null;

  return src.replace(re, (all, web, nl, close) =>
    web + nl +
    "        'api' => [" + nl +
    "            'driver' => 'passport'," + nl +
    "            'provider' => 'users'," + nl +
    '        ],' + nl +
    close);
});

// ---------------------------------------------------------------- 3. routes/web.php
patch('routes/web.php', 'маршруты токенов', (src, eol) => {
  if (src.includes('profile-tokens.php')) return src;
  return src.replace(/\s*$/, '') + eol + eol + "// ЛР 6: выпуск OAuth2-токенов в профиле" + eol + "require __DIR__ . '/profile-tokens.php';" + eol;
});

// ---------------------------------------------------------------- 4. profile/edit.blade.php
patch('resources/views/profile/edit.blade.php', 'блок «API-доступ»', (src, eol) => {
  if (src.includes("profile._api-tokens")) return src;
  const re = /^([ \t]*)<\/main>/m;
  if (!re.test(src)) return null;

  return src.replace(re, (all, indent) =>
    `${indent}    <div class="mt-4" id="api">${eol}` +
    `${indent}        @include('profile._api-tokens')${eol}` +
    `${indent}    </div>${eol}` +
    `${indent}</main>`);
});

// ---------------------------------------------------------------- отчёт
console.log('');
for (const [status, file, note] of results) {
  console.log(`${status.padEnd(10)} ${file}  —  ${note}`);
}
const manual = results.filter((r) => r[0] === 'ВРУЧНУЮ' || r[0] === 'ПРОПУЩЕНО').length;
console.log('');
console.log(manual ? `Нужно сделать вручную: ${manual} (см. README-LAB6.md).` : 'Все правки применены.');
