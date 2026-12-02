<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeUserCommand extends Command
{
    protected $signature = 'panelume:make-user
        {--name= : Display name}
        {--email= : Email address}
        {--guard=web : Authentication guard that supplies the user model}';

    protected $description = 'Create a user through the configured Laravel authentication model';

    public function handle(): int
    {
        $guard = (string) $this->option('guard');
        $provider = config('auth.guards.'.$guard.'.provider');
        $class = is_string($provider) ? config('auth.providers.'.$provider.'.model') : null;
        if (! is_string($class) || ! is_subclass_of($class, Model::class) || ! is_a($class, Authenticatable::class, true)) {
            $this->error('The selected guard must use an Eloquent authentication model.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Name')));
        $email = trim((string) ($this->option('email') ?: $this->ask('Email')));
        $password = $this->secret('Password', false);
        $validator = Validator::make(compact('name', 'email', 'password'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        /** @var Model&Authenticatable $user */
        $user = new $class;
        if ($user->newQuery()->where('email', $email)->exists()) {
            $this->error('A user with this email already exists.');

            return self::FAILURE;
        }

        try {
            $saved = $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make((string) $password),
            ])->save();
        } catch (UniqueConstraintViolationException) {
            $this->error('A user with this email already exists.');

            return self::FAILURE;
        }

        if (! $saved) {
            $this->error('The application rejected the user record.');

            return self::FAILURE;
        }

        $this->info('User created. Grant panel access through the application’s normal authorization rules.');

        return self::SUCCESS;
    }
}
