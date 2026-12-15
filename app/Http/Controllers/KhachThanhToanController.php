<?php

namespace App\Http\Controllers;

use App\Models\HoaDon;
use App\Models\LichHen;
use App\Models\PhieuSuaChua;
use App\Models\TaiKhoan;
use App\Models\ThanhToan;
use App\Services\SePayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KhachThanhToanController extends Controller
{
<<<<<<< HEAD
=======
    public function __construct(private readonly SePayService $sepay) {}

>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
    /**
     * Khách chọn phương thức thanh toán.
     */
    public function choose(Request $request, $maHD)
    {
        $reference = $this->ownedInvoice($request, $maHD);

        $data = $request->validate([
            'PhuongThuc' => [
                'required',
                Rule::in(['TIEN_MAT', 'CHUYEN_KHOAN']),
            ],
        ], [
            'PhuongThuc.required' => 'Vui lòng chọn phương thức thanh toán.',
            'PhuongThuc.in' => 'Phương thức thanh toán không hợp lệ.',
        ]);

<<<<<<< HEAD
=======
        if ($data['PhuongThuc'] === 'CHUYEN_KHOAN' && ! $this->sepay->readyForPayments()) {
            $this->fail('Chuyển khoản chưa sẵn sàng. Vui lòng chọn thanh toán tiền mặt.');
        }

>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
        DB::transaction(function () use ($reference, $data) {

            $lichHen = LichHen::query()
                ->where('MaLH', $reference->MaLH)
                ->lockForUpdate()
                ->firstOrFail();

            $hoaDon = HoaDon::query()
                ->where('MaHD', $reference->MaHD)
                ->where('MaLH', $lichHen->MaLH)
                ->lockForUpdate()
                ->first();

            abort_unless($hoaDon, 404);

            $this->ensureUnpaid($lichHen, $hoaDon);

            // Hóa đơn 0đ được xử lý riêng.
            if ((int) $hoaDon->TongTien === 0) {
                return;
            }

            $pending = ThanhToan::query()
                ->where('MaHD', $hoaDon->MaHD)
                ->where('TrangThai', 'CHO_XU_LY')
                ->orderByDesc('MaTT')
                ->lockForUpdate()
                ->get();

<<<<<<< HEAD
            // Giữ nguyên yêu cầu thanh toán nếu không thay đổi.
=======
            // Chuyển khoản SePay chỉ dùng mã đã cấp theo định dạng hiện tại.
            $currentPayment = $pending->first();

>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
            if (
                $pending->count() === 1
                && $currentPayment->PhuongThuc === $data['PhuongThuc']
                && (int) $currentPayment->SoTien === (int) $hoaDon->TongTien
                && ($data['PhuongThuc'] === 'TIEN_MAT' || $this->sepay->isPaymentCode($currentPayment->MaGiaoDich))
            ) {
                return;
            }

            // Đóng các yêu cầu thanh toán cũ.
            ThanhToan::query()
                ->where('MaHD', $hoaDon->MaHD)
                ->where('TrangThai', 'CHO_XU_LY')
                ->update([
                    'TrangThai' => 'THAT_BAI',
                    'GhiChu' => 'Khách đã chọn phương án thanh toán khác.',
                ]);

            // Tạo mã chuyển khoản riêng, không chứa dấu cách.
            do {
                $maGiaoDich = 'GARA' . Str::upper(Str::random(12));
            } while (
                ThanhToan::query()
                    ->where('MaGiaoDich', $maGiaoDich)
                    ->exists()
            );

            ThanhToan::query()->create([
                'MaHD' => $hoaDon->MaHD,
                'MaGiaoDich' => $maGiaoDich,
                'PhuongThuc' => $data['PhuongThuc'],
                'SoTien' => $hoaDon->TongTien,
                'TrangThai' => 'CHO_XU_LY',
                'NgayTao' => now('Asia/Ho_Chi_Minh'),

                'GhiChu' => $data['PhuongThuc'] === 'TIEN_MAT'
                    ? 'Khách chọn thanh toán tiền mặt tại gara.'
                    : 'Khách chọn chuyển khoản qua SePay Live.',
            ]);

        }, 3);

        if ($data['PhuongThuc'] === 'CHUYEN_KHOAN') {
            return redirect()->route('hoadon.payment.qr', $maHD);
        }

        return redirect()
            ->route('hoadon.show', $maHD)
            ->with(
                'success',
                'Đã chọn thanh toán tiền mặt. Vui lòng thanh toán tại gara.'
            );
    }

    /**
     * Hiển thị QR chuyển khoản thật.
     */
    public function qr(Request $request, $maHD)
    {
        $hoaDon = $this->ownedInvoice($request, $maHD);

        if ($hoaDon->TrangThai === 'DA_THANH_TOAN') {
            return redirect()->route('hoadon.show', $maHD);
        }

        if ((int) $hoaDon->TongTien <= 0) {
            return redirect()
                ->route('hoadon.show', $maHD)
                ->with('error', 'Hóa đơn không cần chuyển khoản.');
        }

        $giaoDich = ThanhToan::query()
            ->where('MaHD', $maHD)
            ->where('PhuongThuc', 'CHUYEN_KHOAN')
            ->where('TrangThai', 'CHO_XU_LY')
            ->orderByDesc('MaTT')
            ->first();

        if (!$giaoDich) {
            return redirect()
                ->route('hoadon.show', $maHD)
                ->with('error', 'Vui lòng chọn chuyển khoản trước.');
        }

<<<<<<< HEAD
        // Kiểm tra cấu hình tài khoản nhận tiền.
=======
        if (! $this->sepay->readyForPayments()) {
            return redirect()
                ->route('hoadon.show', $maHD)
                ->with('error', 'Chuyển khoản chưa sẵn sàng. Vui lòng chọn thanh toán tiền mặt.');
        }

        $maNoiDung = $giaoDich->MaGiaoDich;

        if (! $this->sepay->isPaymentCode($maNoiDung)) {
            return redirect()
                ->route('hoadon.show', $maHD)
                ->with('error', 'Mã chuyển khoản cũ không còn sử dụng. Vui lòng chọn lại chuyển khoản.');
        }

>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
        $bankBin = config('sepay.bank_bin');
        $bankAccount = config('sepay.bank_account');
        $bankHolder = config('sepay.bank_holder');

<<<<<<< HEAD
        if (!$bankBin || !$bankAccount || !$bankHolder) {
            return redirect()
                ->route('hoadon.show', $maHD)
                ->with('error', 'Chưa cấu hình đầy đủ tài khoản nhận tiền.');
        }

        // Các giao dịch cũ dùng mã DEMO sẽ được cấp mã mới.
        $maNoiDung = (string) $giaoDich->MaGiaoDich;

        if (!preg_match('/^GARA[A-Z0-9]{12}$/', $maNoiDung)) {

            do {
                $maNoiDung = 'GARA' . Str::upper(Str::random(12));
            } while (
                ThanhToan::query()
                    ->where('MaGiaoDich', $maNoiDung)
                    ->where('MaTT', '<>', $giaoDich->MaTT)
                    ->exists()
            );

            $giaoDich->update([
                'MaGiaoDich' => $maNoiDung,
                'GhiChu' => 'Chờ thanh toán chuyển khoản qua SePay Live.',
            ]);
        }

=======
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
        // Tạo VietQR động theo số tiền và nội dung của giao dịch.
        $qrBaseUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png',
            $bankBin,
            $bankAccount
        );

        $qrUrl = $qrBaseUrl . '?' . http_build_query([
            'amount' => (int) $giaoDich->SoTien,
            'addInfo' => $maNoiDung,
            'accountName' => $bankHolder,
        ], '', '&', PHP_QUERY_RFC3986);

        return view('public.hoadon.qr', compact(
            'hoaDon',
            'giaoDich',
            'maNoiDung',
            'qrUrl'
        ));
    }

    /**
     * Kiểm tra trạng thái hóa đơn để giao diện QR tự cập nhật.
     *
     * Hàm này chỉ đọc trạng thái database.
     * Không cho khách tự xác nhận đã thanh toán.
     */
    public function status(Request $request, $maHD)
    {
        $hoaDon = $this->ownedInvoice($request, $maHD);

        $giaoDich = ThanhToan::query()
            ->where('MaHD', $maHD)
            ->where('PhuongThuc', 'CHUYEN_KHOAN')
            ->orderByDesc('MaTT')
            ->first();

        return response()->json([
            'paid' => $hoaDon->TrangThai === 'DA_THANH_TOAN',
            'invoiceStatus' => $hoaDon->TrangThai,
            'paymentStatus' => $giaoDich?->TrangThai,
            'message' => $hoaDon->TrangThai === 'DA_THANH_TOAN'
                ? 'Thanh toán thành công.'
                : 'Đang chờ ngân hàng xác nhận giao dịch.',
            'redirectUrl' => $hoaDon->TrangThai === 'DA_THANH_TOAN'
                ? route('hoadon.show', $maHD)
                : null,
        ]);
    }

    /**
     * Vô hiệu hóa chức năng mô phỏng thanh toán.
     * Giao dịch chuyển khoản chỉ được xác nhận từ SePay.
     */
    public function demo(Request $request, $maHD)
    {
        abort(
            404,
            'Thanh toán mô phỏng đã được tắt.'
        );
    }

    /**
     * Admin xác nhận đã nhận tiền mặt.
     */
    public function confirmCash(Request $request, $maHD)
    {
        // Route bắt buộc có middleware role:ADMIN.
        return $this->completeCash($request, $maHD);
    }

    /**
     * Hoàn tất nghiệp vụ thanh toán tiền mặt.
     *
     * Logic trừ điểm, cộng điểm và hoàn tất lịch
     * được giữ nguyên từ phiên bản trước.
     */
    private function completeCash(Request $request, $maHD)
    {
        $data = $request->validate([
            'MaTT' => ['required', 'integer', 'min:0'],
            'XacNhan' => ['accepted'],
        ], [
            'MaTT.required' => 'Vui lòng tải lại trang thanh toán.',
            'MaTT.integer' => 'Giao dịch không hợp lệ.',
            'MaTT.min' => 'Giao dịch không hợp lệ.',
            'XacNhan.accepted' => 'Vui lòng xác nhận đã nhận đủ tiền mặt.',
        ]);

        $reference = DB::table('HOADON as hd')
            ->join('LICHHEN as lh', 'lh.MaLH', '=', 'hd.MaLH')
            ->where('hd.MaHD', $maHD)
            ->select('hd.MaLH', 'lh.MaTK')
            ->first();

        abort_unless($reference, 404);

        DB::transaction(function () use (
            $request,
            $maHD,
            $reference,
            $data
        ) {

            $taiKhoan = TaiKhoan::query()
                ->where('MaTK', $reference->MaTK)
                ->lockForUpdate()
                ->firstOrFail();

            $lichHen = LichHen::query()
                ->where('MaLH', $reference->MaLH)
                ->where('MaTK', $taiKhoan->MaTK)
                ->lockForUpdate()
                ->firstOrFail();

            $hoaDon = HoaDon::query()
                ->where('MaHD', $maHD)
                ->where('MaLH', $lichHen->MaLH)
                ->lockForUpdate()
                ->first();

            abort_unless($hoaDon, 404);

            $this->ensureUnpaid($lichHen, $hoaDon);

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
                $this->fail(
                    'Xe chưa hoàn thành sửa chữa và kiểm tra cuối.'
                );
            }

            if (
                ThanhToan::query()
                    ->where('MaHD', $maHD)
                    ->where('TrangThai', 'THANH_CONG')
                    ->exists()
            ) {
                $this->fail(
                    'Hóa đơn đã có giao dịch thành công.'
                );
            }

            $giaoDich = null;

            if ((int) $hoaDon->TongTien > 0) {

                $giaoDich = ThanhToan::query()
                    ->where('MaTT', $data['MaTT'])
                    ->where('MaHD', $maHD)
                    ->where('TrangThai', 'CHO_XU_LY')
                    ->where('PhuongThuc', 'TIEN_MAT')
                    ->lockForUpdate()
                    ->first();

                if (
                    !$giaoDich
                    || (int) $giaoDich->SoTien !== (int) $hoaDon->TongTien
                ) {
                    $this->fail(
                        'Yêu cầu thanh toán đã thay đổi. Vui lòng tải lại trang.'
                    );
                }

            } elseif ((int) $data['MaTT'] !== 0) {

                $this->fail(
                    'Giao dịch của hóa đơn 0đ không hợp lệ.'
                );
            }

            // Tính số điểm đang được giữ ở các đơn khác.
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
                $this->fail(
                    'Điểm tích lũy không đủ cho ưu đãi đã chọn.'
                );
            }

            $diemMoi = (int) $taiKhoan->DiemTichLuy
                - $diemDung
                + (int) $hoaDon->DiemDuocCong;

            if ($diemMoi > 2147483647) {
                $this->fail(
                    'Điểm tích lũy vượt giới hạn lưu trữ.'
                );
            }

            $now = now('Asia/Ho_Chi_Minh');

            // Cập nhật giao dịch tiền mặt.
            if ($giaoDich) {

                ThanhToan::query()
                    ->where('MaTT', $giaoDich->MaTT)
                    ->update([
                        'TrangThai' => 'THANH_CONG',
                        'NgayThanhToan' => $now,
                        'MaNguoiXacNhan' => $request->user()->MaTK,
                        'GhiChu' => 'Admin xác nhận đã nhận đủ tiền mặt.',
                    ]);
            }

            // Đóng các yêu cầu thanh toán còn chờ xử lý.
            ThanhToan::query()
                ->where('MaHD', $maHD)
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

        }, 3);

        return redirect()
            ->route('hoadon.admin.show', $maHD)
            ->with(
                'success',
                'Đã nhận tiền mặt, cập nhật điểm và hoàn tất đơn.'
            );
    }

    /**
     * Lấy hóa đơn thuộc khách hàng đang đăng nhập.
     */
    private function ownedInvoice(Request $request, $maHD)
    {
        $hoaDon = HoaDon::query()
            ->whereHas(
                'lichHen',
                fn ($query) => $query->where(
                    'MaTK',
                    $request->user()->MaTK
                )
            )
            ->find($maHD);

        abort_unless($hoaDon, 404);

        return $hoaDon;
    }

    /**
     * Kiểm tra trạng thái hóa đơn và lịch hẹn.
     */
    private function ensureUnpaid(
        LichHen $lichHen,
        HoaDon $hoaDon
    ): void {

        if (
            $hoaDon->TrangThai !== 'CHUA_THANH_TOAN'
            || $hoaDon->DaXuLyDiem
        ) {
            $this->fail(
                'Hóa đơn đã thanh toán, không xử lý lần nữa.'
            );
        }

        if ($lichHen->TrangThai !== LichHen::CHO_THANH_TOAN) {
            $this->fail(
                'Lịch chưa ở trạng thái chờ thanh toán.'
            );
        }
    }

    /**
     * Trả về lỗi validation.
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'thanh_toan' => $message,
        ]);
    }
}
