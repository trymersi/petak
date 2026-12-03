<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\AuthController;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('petak:role {phone : Nomor HP, mis. 0812...} {role=admin : admin|moderator|agent} {--remove}')]
#[Description('Beri atau cabut peran admin/moderator/agen untuk sebuah nomor HP')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $phone = AuthController::normalizePhone($this->argument('phone'));
        $role = $this->argument('role');
        if (! in_array($role, ['admin', 'moderator', 'agent'], true)) {
            $this->error('Peran harus admin, moderator, atau agent.');

            return self::FAILURE;
        }
        $user = User::firstOrCreate(['phone_e164' => $phone]);
        $roles = $user->roles ?? ['buyer'];
        $roles = $this->option('remove') ? array_diff($roles, [$role]) : [...$roles, $role];
        $user->forceFill(['roles' => array_values(array_unique($roles))])->save();
        $this->info("$phone: ".implode(', ', $user->roles));

        return self::SUCCESS;
    }
}
