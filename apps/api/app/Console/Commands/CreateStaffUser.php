<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateStaffUser extends Command
{
    protected $signature = 'staff:create {email?} {--name=}';

    protected $description = 'Create or promote a staff account that can sign in to the admin panel';

    public function handle(): int
    {
        $email = strtolower($this->argument('email') ?? text('Email', required: true));
        $name = $this->option('name') ?? text('Display name', default: 'Staff');
        $secret = password('Password (min 12 characters)', required: true);

        $validator = Validator::make(
            ['email' => $email, 'password' => $secret],
            ['email' => ['required', 'email'], 'password' => ['required', 'min:12']],
        );

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'display_name' => $user->display_name ?? $name,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'password' => $secret,
            'is_staff' => true,
        ])->save();

        $this->components->info("Staff access granted to {$email}.");

        return self::SUCCESS;
    }
}
