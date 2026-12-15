<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DichVu extends Model
{
    protected $table = 'DICHVU';

    protected $primaryKey = 'MaDV';

    public $timestamps = false;

    protected $fillable = [
        'MaLoaiDV',
        'TenDV',
        'MoTa',
        'Gia',
        'HinhAnh',
        'HoatDong',
    ];

    protected function casts(): array
    {
        return [
            'MaLoaiDV' => 'integer',
            'Gia' => 'decimal:0',
            'HoatDong' => 'boolean',
        ];
    }

    public function imageUrl(): ?string
    {
        $image = $this->HinhAnh;

        if (blank($image)) {
            return null;
        }

        return str_starts_with($image, 'https://') ? $image : asset('storage/'.$image);
    }

    public function loaiDichVu(): BelongsTo
    {
        return $this->belongsTo(
            LoaiDichVu::class,
            'MaLoaiDV',
            'MaLoaiDV'
        );
    }

    public function chiTietLichHens(): HasMany
    {
        return $this->hasMany(ChiTietLichHen::class, 'MaDV', 'MaDV');
    }
}
