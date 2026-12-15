<?php

namespace App\Models;

use Database\Factories\TaiKhoanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class TaiKhoan extends Authenticatable
{
    /** @use HasFactory<TaiKhoanFactory> */
    use HasFactory;

    protected $table = 'TAIKHOAN';

    protected $primaryKey = 'MaTK';

    public $timestamps = false;

    protected $authPasswordName = 'MatKhau';

    protected $fillable = [
        'HoTen',
        'Email',
        'SoDienThoai',
        'MatKhau',
        'VaiTro',
        'TrangThai',
    ];

    protected $hidden = [
        'MatKhau',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $taiKhoan): void {
            if ($taiKhoan->isDirty(['MatKhau', 'TrangThai'])) {
                $taiKhoan->setRememberToken(null);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'DiemTichLuy' => 'integer',
            'NgayTao' => 'datetime',
        ];
    }

    public function xes(): HasMany
    {
        return $this->hasMany(
            Xe::class,
            'MaTK',
            'MaTK'
        );
    }
}
