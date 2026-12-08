<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:create {email}', function () {
    $email = $this->argument('email');
    $validator = \Illuminate\Support\Facades\Validator::make(['email' => $email], [
        'email' => ['required', 'email', 'max:160', 'unique:users,email'],
    ]);

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    $password = $this->secret('Kata sandi admin (minimal 12 karakter)');

    if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
        $this->error('Gunakan kata sandi minimal 12 karakter dan maksimal 72 byte.');

        return 1;
    }

    if ($password !== $this->secret('Ulangi kata sandi admin')) {
        $this->error('Kata sandi tidak cocok.');

        return 1;
    }

    $admin = new \App\Models\User([
        'name' => 'Admin',
        'email' => $email,
        'password' => $password,
    ]);
    $admin->role = 'admin';
    $admin->save();

    $this->info('Akun admin dibuat. Masuk melalui /admin/login.');

    return 0;
})->purpose('Membuat akun admin dengan kata sandi yang dimasukkan secara tersembunyi');
