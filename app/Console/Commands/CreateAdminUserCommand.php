<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\User\UserManagementService;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Provision an initial or additional production Administrator account securely
 * from the CLI without relying on seeded development credentials.
 */
final class CreateAdminUserCommand extends Command
{
    protected $signature = 'unitrack:create-admin
        {--name= : Full name of the Administrator}
        {--employee-id= : Unique Employee ID (e.g. ADM-0001)}
        {--email= : Optional email address (enables Email alerts & password reset)}
        {--password= : Strong password (min 8 chars, mixed case, number, symbol)}';

    protected $description = 'Securely create an active UniTrack Administrator account';

    public function handle(UserManagementService $userManagementService): int
    {
        // Ensure canonical RBAC roles exist before creating the Administrator.
        $this->callSilent('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $hasAllRequiredOptions = filled($this->option('name'))
            && filled($this->option('employee-id'))
            && filled($this->option('password'));

        $name = (string) ($this->option('name') ?: $this->ask('Administrator full name', 'System Administrator'));
        $employeeId = mb_strtoupper(trim((string) ($this->option('employee-id') ?: $this->ask('Employee ID (e.g. ADM-0001)'))));

        $rawEmail = $this->option('email');
        if ($rawEmail === null && ! $hasAllRequiredOptions && $this->input->isInteractive()) {
            $rawEmail = $this->ask('Optional email address (press Enter to leave blank)', '');
        }
        $email = is_string($rawEmail) && trim($rawEmail) !== ''
            ? mb_strtolower(str_replace(' ', '', trim($rawEmail)))
            : null;

        $password = (string) ($this->option('password') ?: $this->secret('Strong password (min 8 chars, mixed case, number, symbol)'));

        $validator = Validator::make([
            'name' => trim($name),
            'employee_id' => $employeeId,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'min:2', 'max:120', "regex:/^[\p{L}\s.'-]+$/u"],
            'employee_id' => [
                'required',
                'string',
                'min:4',
                'max:32',
                'regex:/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/',
                Rule::unique(User::class, 'employee_id'),
            ],
            'email' => ['nullable', 'string', 'lowercase', 'email:rfc', 'max:191', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $validated = $validator->validated();

        $admin = $userManagementService->createUser([
            'role' => UserRole::Admin->value,
            'name' => $validated['name'],
            'employee_id' => $validated['employee_id'],
            'email' => $validated['email'] ?? null,
            'department_id' => null,
            'phone' => null,
            'password' => $validated['password'],
            'is_active' => true,
        ]);

        $this->components->info(sprintf(
            'Administrator account created: %s (%s)%s',
            $admin->name,
            $admin->employee_id,
            $admin->hasNotificationEmail() ? ' — Email alerts active (' . $admin->email . ')' : ' — No email set',
        ));

        return self::SUCCESS;
    }
}
