<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tefa:make-admin {email : Email akun yang akan diberi peran admin}')]
#[Description('Give an existing TEFA account administrator access')]
class PromoteTefaAdmin extends Command
{
    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('Akun tidak ditemukan. Daftarkan akun terlebih dahulu.');

            return self::FAILURE;
        }

        $user->update(['role' => 'admin']);
        $this->info("Peran admin berhasil diberikan kepada {$user->email}.");

        return self::SUCCESS;
    }
}
