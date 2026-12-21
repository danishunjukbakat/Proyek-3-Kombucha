<?php

namespace App\Http\Controllers\Concerns;

use App\Support\Roles;

trait ChecksRole
{
    /** Hanya role yang disebut yang boleh lanjut. */
    protected function allow(string ...$roles): void
    {
        abort_unless(in_array(Roles::of(auth()->user()), $roles, true), 403, 'Anda tidak berhak mengakses halaman ini.');
    }

    /** Semua role yang sudah login. */
    protected function allowAnyRole(): void
    {
        $this->allow(...Roles::ALL);
    }
}
