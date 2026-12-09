<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiTietHoaDon extends Model
{
    protected $table = 'CTHOADON';

    protected $primaryKey = 'MaCTHD';

    public $timestamps = false;

    protected $fillable = [
        'MaHD',
        'MaLH',
        'MaCTLH',
        'MaCTHDBaoHanh',
        'LoaiHangMuc',
        'TenHangMuc',
        'DonViTinh',
        'SoLuong',
        'DonGia',
        'TyLeGiam',
        'TienGiam',
    ];

    protected function casts(): array
    {
        return [
            'SoLuong' => 'integer',
            'DonGia' => 'decimal:0',
            'TyLeGiam' => 'decimal:2',
            'TienGiam' => 'decimal:0',
            'ThanhTien' => 'decimal:0',
        ];
    }

    public function hoaDon(): BelongsTo
    {
        return $this->belongsTo(HoaDon::class, 'MaHD', 'MaHD');
    }
}
