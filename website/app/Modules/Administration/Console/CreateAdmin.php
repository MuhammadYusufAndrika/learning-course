<?php

namespace App\Modules\Administration\Console;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Identity\Enums\RoleCode;
use App\Modules\Identity\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    protected $signature = 'admin:create';

    protected $description = 'Create a Super Admin account interactively';

    public function handle(RegisterUser $register, AuditLogger $audit): int
    {
        $data = [
            'name' => (string) $this->ask('Name'),
            'email' => Str::lower((string) $this->ask('Email')),
            'password' => (string) $this->secret('Password'),
            'password_confirmation' => (string) $this->secret('Repeat password'),
        ];

        $validator = Validator::make($data, [...$this->profileRules(), 'password' => $this->passwordRules()]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($data, $register, $audit): void {
            $user = $register->handle([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->roles()->attach(Role::where('code', RoleCode::SuperAdmin->value)->firstOrFail());
            $audit->record('user.super_admin_created', $user, after: ['email' => $user->email]);
        });

        $this->info('Super Admin created. Sign in and turn on two-factor authentication to open /admin.');

        return self::SUCCESS;
    }
}
