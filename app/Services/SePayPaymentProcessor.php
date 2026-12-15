<?php

namespace App\Services;

use App\Models\HoaDon;
use App\Models\LichHen;
use App\Models\PhieuSuaChua;
use App\Models\TaiKhoan;
use App\Models\ThanhToan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SePayPaymentProcessor
{
    /**
     * Xử lý một giao dịch ngân hàng từ SePay.
     *
     * Kết quả:
     * - PAID: Đã xác nhận thanh toán.
     * - DUPLICATE: Giao dịch đã được sử dụng.
     * - UNMATCHED: Không tìm thấy mã thanh toán.
     * - AMOUNT_MISMATCH: Số tiền không khớp.
     * - INVALID: Giao dịch không hợp lệ.
     * - STALE: Yêu cầu thanh toán không còn hiệu lực.
     */
    public function process(array $bankTransaction): string
    {
        $transactionId = (string) ($bankTransaction['id'] ?? '');

        $bankAccountId = (string) config(
            'sepay.bank_account_id'
        );

        if (
            !Str::isUuid($transactionId)
            || $bankAccountId === ''
        ) {
            return 'INVALID';
        }

        // Chỉ chấp nhận tiền vào đúng tài khoản Gara.
        if (
            (string) ($bankTransaction['bank_account_id'] ?? '')
                !== $bankAccountId
            || strtolower(
                (string) ($bankTransaction['transfer_type'] ?? '')
            ) !== 'in'
        ) {
            return 'INVALID';
        }

        if (trim((string) ($bankTransaction['account_number'] ?? '')) !== trim((string) config('sepay.bank_account'))) {
            return 'INVALID';
        }

        $amount = filter_var($bankTransaction['amount_in'] ?? null, FILTER_VALIDATE_INT);

        if ($amount === false || $amount <= 0) {
            return 'INVALID';
        }

        $content = mb_strtoupper(
            trim((string) (
                $bankTransaction['transaction_content'] ?? ''
            )),
            'UTF-8'
        );

        if ($content === '') {
            return 'UNMATCHED';
        }

        if (ThanhToan::query()->where('SePayTransactionId', $transactionId)->exists()) {
            return 'DUPLICATE';
        }

        preg_match_all('/(?<![A-Z0-9])GARA[A-Z0-9]{12}(?![A-Z0-9])/', $content, $codes);
        $matches = ThanhToan::query()
            ->where('PhuongThuc', 'CHUYEN_KHOAN')
            ->where('TrangThai', 'CHO_XU_LY')
            ->whereIn('MaGiaoDich', array_unique($codes[0]))
            ->limit(2)
            ->get();

        if ($matches->isEmpty()) {
            return 'UNMATCHED';
        }

        if ($matches->count() !== 1) {
            return 'INVALID';
        }

        $matchedPayment = $matches->first();

        if ($amount !== (int) $matchedPayment->SoTien) {
            return 'AMOUNT_MISMATCH';
        }

        $date = $bankTransaction['transaction_date'] ?? null;

        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $date)) {
            return 'INVALID';
        }

        try {
            $transactionDate = Carbon::createFromFormat('Y-m-d H:i:s', $date, 'Asia/Ho_Chi_Minh');
        } catch (\InvalidArgumentException) {
            return 'INVALID';
        }

        if (! $transactionDate || $transactionDate->format('Y-m-d H:i:s') !== $date) {
            return 'INVALID';
        }

        $reference = DB::table('HOADON as hd')
            ->join('LICHHEN as lh', 'lh.MaLH', '=', 'hd.MaLH')
            ->where('hd.MaHD', $matchedPayment->MaHD)
            ->first(['hd.MaLH', 'lh.MaTK']);

        if (! $reference) {
            return 'STALE';
        }

        return DB::transaction(function () use (
            $transactionId,
            $matchedPayment,
            $reference,
            $amount,
            $bankTransaction,
            $transactionDate
        ) {
            // Kiểm tra UUID đã được sử dụng chưa.
            $usedTransaction = ThanhToan::query()
                ->where('SePayTransactionId', $transactionId)
                ->exists();

            if ($usedTransaction) {
                return 'DUPLICATE';
            }

            // Khóa theo cùng thứ tự với xác nhận tiền mặt.
            $taiKhoan = TaiKhoan::query()->lockForUpdate()->find($reference->MaTK);
            $lichHen = LichHen::query()->where('MaTK', $reference->MaTK)
                ->lockForUpdate()->find($reference->MaLH);
            $hoaDon = HoaDon::query()->where('MaLH', $reference->MaLH)
                ->lockForUpdate()->find($matchedPayment->MaHD);
            $payment = ThanhToan::query()->where('MaHD', $matchedPayment->MaHD)
                ->lockForUpdate()->find($matchedPayment->MaTT);

            if (! $taiKhoan || ! $lichHen || ! $hoaDon || ! $payment
                || $lichHen->TrangThai !== LichHen::CHO_THANH_TOAN
                || $hoaDon->TrangThai !== 'CHUA_THANH_TOAN'
                || $hoaDon->DaXuLyDiem
                || $amount !== (int) $hoaDon->TongTien
                || $payment->PhuongThuc !== 'CHUYEN_KHOAN'
                || $payment->TrangThai !== 'CHO_XU_LY'
                || $payment->MaGiaoDich !== $matchedPayment->MaGiaoDich
                || $amount !== (int) $payment->SoTien) {
                return 'STALE';
            }

            if ($transactionDate->lt(Carbon::parse($payment->NgayTao->format('Y-m-d H:i:s'), 'Asia/Ho_Chi_Minh'))) {
                return 'INVALID';
            }

            // Chỉ thanh toán khi xe đã hoàn thành sửa chữa.
            $phieu = PhieuSuaChua::query()
                ->where('MaPSC', $hoaDon->MaPSC)
                ->where('MaLH', $lichHen->MaLH)
                ->lockForUpdate()
                ->first();

            if (
                !$phieu
                || !$phieu->NgayHoanThanh
                || !$phieu->DaKiemTraCuoi
            ) {
                return 'STALE';
            }

            // Kiểm tra hóa đơn chưa có giao dịch thành công.
            if (
                ThanhToan::query()
                    ->where('MaHD', $hoaDon->MaHD)
                    ->where('TrangThai', 'THANH_CONG')
                    ->exists()
            ) {
                return 'STALE';
            }

            // Giữ nguyên logic sử dụng điểm của dự án Gara.
            $diemGiuDonKhac = (int) DB::table('PHIEUKIEMTRA as kt')
                ->join('LICHHEN as lh', 'lh.MaLH', '=', 'kt.MaLH')
                ->where('lh.MaTK', $taiKhoan->MaTK)
                ->where('lh.MaLH', '<>', $lichHen->MaLH)
                ->where('kt.TrangThaiXacNhan', 'DONG_Y')
                ->where('kt.LoaiUuDai', 'DOI_DIEM')
                ->whereIn('lh.TrangThai', [
                    LichHen::CHO_SUA_CHUA,
                    LichHen::DANG_SUA_CHUA,
                    LichHen::CHO_THANH_TOAN,
                ])
                ->sum('kt.DiemSuDung');

            $diemDung = (int) $hoaDon->DiemSuDung;

            if (
                (int) $taiKhoan->DiemTichLuy
                < $diemDung + $diemGiuDonKhac
            ) {
                return 'STALE';
            }

            $diemMoi = (int) $taiKhoan->DiemTichLuy
                - $diemDung
                + (int) $hoaDon->DiemDuocCong;

            if ($diemMoi > 2147483647) {
                return 'STALE';
            }

            $now = now('Asia/Ho_Chi_Minh');

            // Xác nhận giao dịch bằng dữ liệu SePay.
            $payment->update([
                'TrangThai' => 'THANH_CONG',
                'NgayThanhToan' => $now,
                'MaNguoiXacNhan' => null,
                'SePayTransactionId' => $transactionId,
                'SePayReferenceNumber' => (
                    $bankTransaction['reference_number'] ?? null
                ),
                'SePayTransactionDate' => $transactionDate,
                'GhiChu' => 'SePay Live tự động xác nhận thanh toán. '
                    . 'Reference: '
                    . ($bankTransaction['reference_number'] ?? 'N/A'),
            ]);

            // Đóng những yêu cầu thanh toán chờ xử lý khác.
            ThanhToan::query()
                ->where('MaHD', $hoaDon->MaHD)
                ->where('MaTT', '<>', $payment->MaTT)
                ->where('TrangThai', 'CHO_XU_LY')
                ->update([
                    'TrangThai' => 'THAT_BAI',
                    'GhiChu' => 'Đã đóng vì hóa đơn được thanh toán.',
                ]);

            // Cập nhật hóa đơn.
            $hoaDon->update([
                'TrangThai' => 'DA_THANH_TOAN',
                'DaXuLyDiem' => true,
            ]);

            // Cập nhật điểm tích lũy.
            $taiKhoan->DiemTichLuy = $diemMoi;
            $taiKhoan->save();

            // Hoàn tất lịch hẹn.
            $lichHen->update([
                'TrangThai' => LichHen::HOAN_TAT,
                'NgayHoanTat' => $now,
            ]);

            return 'PAID';
        }, 3);
    }
}
