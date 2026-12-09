<?php

namespace App\Services;

use App\Models\TaiKhoan;
use Illuminate\Support\Facades\Hash;

class GaragePassword
{
    public function check(
        TaiKhoan $taiKhoan,
        #[\SensitiveParameter] string $matKhau
    ): bool {
        $matKhauDaLuu = (string) $taiKhoan->getAuthPassword();
        $driver = match (Hash::info($matKhauDaLuu)['algoName']) {
            'bcrypt' => 'bcrypt',
            'argon2i' => 'argon',
            'argon2id' => 'argon2id',
            default => null,
        };

        return $driver !== null && Hash::driver($driver)->check($matKhau, $matKhauDaLuu);
    }
}
