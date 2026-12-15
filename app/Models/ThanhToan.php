<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThanhToan extends Model
{
    protected $table = 'THANHTOAN';

    protected $primaryKey = 'MaTT';

    public $timestamps = false;

    protected $fillable = [
        'MaHD',
        'MaGiaoDich',
        'PhuongThuc',
        'SoTien',
        'TrangThai',
        'NgayTao',
        'NgayThanhToan',
        'MaNguoiXacNhan',
        'GhiChu',

        // Thông tin đối soát SePay
        'SePayTransactionId',
        'SePayReferenceNumber',
        'SePayTransactionDate',
    ];

    protected function casts(): array
    {
        return [
            'MaHD' => 'integer',
            'MaNguoiXacNhan' => 'integer',
            'SoTien' => 'decimal:0',
            'NgayTao' => 'datetime',
            'NgayThanhToan' => 'datetime',
            'SePayTransactionDate' => 'datetime',
        ];
    }

    public function hoaDon(): BelongsTo
    {
        return $this->belongsTo(
            HoaDon::class,
            'MaHD',
            'MaHD'
        );
    }
}
