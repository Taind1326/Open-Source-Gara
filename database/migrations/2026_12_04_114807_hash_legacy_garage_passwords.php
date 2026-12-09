<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('TAIKHOAN')
                ->select('MaTK', 'MatKhau')
                ->lockForUpdate()
                ->chunkById(100, function (Collection $accounts): void {
                    foreach ($accounts as $account) {
                        if (Hash::isHashed($account->MatKhau)) {
                            continue;
                        }

                        $password = $account->MatKhau;

                        // Mật khẩu trống hoặc dài quá giới hạn bcrypt cần được đặt lại.
                        if ($password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
                            $password = Str::random(64);
                        }

                        DB::table('TAIKHOAN')->where('MaTK', $account->MaTK)->update([
                            'MatKhau' => Hash::make($password),
                        ]);
                    }
                }, 'MaTK');
        });
    }

    public function down(): void
    {
        // Hash một chiều và không lưu lại mật khẩu cũ.
    }
};
