<?php

namespace Database\Factories;

use App\Models\TaiKhoan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaiKhoan>
 */
class TaiKhoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'HoTen' => fake()->name(),
            'Email' => fake()->unique()->safeEmail(),
            'SoDienThoai' => fake()->unique()->numerify('0#########'),
            'MatKhau' => Hash::make(Str::random(32)),
            'VaiTro' => 'USER',
            'TrangThai' => 'HOAT_DONG',
        ];
    }
}
