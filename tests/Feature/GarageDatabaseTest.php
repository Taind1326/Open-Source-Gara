<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\TaiKhoan;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\GarageTestCase;

class GarageDatabaseTest extends GarageTestCase
{
    public function test_demo_seed_matches_source_counts_and_leaves_existing_data_alone(): void
    {
        $this->seed();
        $counts = [
            'TAIKHOAN' => 21, 'XE' => 39, 'LOAIDICHVU' => 5, 'DICHVU' => 24,
            'PHUTUNG' => 12, 'LICHHEN' => 49, 'CHITIETLICHHEN' => 108, 'PHANCONG' => 43,
            'PHIEUKIEMTRA' => 37, 'PHIEUSUACHUA' => 25, 'HOADON' => 16, 'CTHOADON' => 30, 'THANHTOAN' => 11,
        ];
        foreach ($counts as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 20, 'MaHDBaoHanh' => 23]);
        $this->assertDatabaseHas('CTHOADON', ['MaLH' => 20, 'MaCTHDBaoHanh' => 13, 'ThanhTien' => 574000]);
        $this->assertDatabaseHas('THANHTOAN', ['MaHD' => 107, 'PhuongThuc' => 'TIEN_MAT', 'TrangThai' => 'CHO_XU_LY']);

        $account = $this->demoAccount(3);
        $account->update(['HoTen' => 'Dữ liệu đang sử dụng']);
        $this->seed();
        $this->assertDatabaseCount('TAIKHOAN', 21);
        $this->assertSame('Dữ liệu đang sử dụng', $account->fresh()->HoTen);
    }

    public function test_demo_seed_respects_capacity_and_technician_schedules(): void
    {
        $this->seed();

        $overbookedSlots = DB::table('LICHHEN')
            ->select('NgayHen', 'KhungGioHen')
            ->where('TrangThai', '<>', 'DA_HUY')
            ->groupBy('NgayHen', 'KhungGioHen')
            ->havingRaw('COUNT(*) > ?', [config('booking.capacity_per_slot')])
            ->exists();

        $doubleBookedTechnicians = DB::table('PHANCONG as pc')
            ->join('LICHHEN as lh', 'lh.MaLH', '=', 'pc.MaLH')
            ->select('pc.MaKTV', 'lh.NgayHen', 'lh.KhungGioHen')
            ->whereIn('lh.TrangThai', [
                'CHO_NHAN_XE', 'DANG_KIEM_TRA', 'CHO_XAC_NHAN', 'CHO_SUA_CHUA', 'DANG_SUA_CHUA',
            ])
            ->groupBy('pc.MaKTV', 'lh.NgayHen', 'lh.KhungGioHen')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        $this->assertFalse($overbookedSlots, 'Dữ liệu demo vượt số xe mỗi khung giờ.');
        $this->assertFalse($doubleBookedTechnicians, 'Dữ liệu demo có kỹ thuật viên bị phân công trùng giờ.');
    }

    public function test_legacy_password_migration_preserves_existing_hashes_and_converts_plaintext(): void
    {
        $this->seed();
        $account = $this->demoAccount(3);
        $account->update(['MatKhau' => 'User@123']);
        $originalAdminHash = $this->demoAccount(1)->MatKhau;
        $migration = require database_path('migrations/2026_12_04_114807_hash_legacy_garage_passwords.php');

        $migration->up();

        $this->assertTrue(Hash::check('User@123', $account->fresh()->MatKhau));
        $this->assertSame($originalAdminHash, $this->demoAccount(1)->MatKhau);
        $this->assertDatabaseCount('TAIKHOAN', 21);
    }

    public function test_composite_vehicle_key_rejects_booking_for_the_wrong_owner(): void
    {
        $this->seed();

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23000');
        DB::table('LICHHEN')->where('MaLH', 4)->update(['MaTK' => 8]);
    }

    public function test_database_rejects_a_second_successful_payment_for_the_same_invoice(): void
    {
        $this->seed();

        $this->expectException(QueryException::class);
        $this->expectExceptionCode('23000');
        DB::table('THANHTOAN')->insert([
            'MaHD' => 23, 'MaGiaoDich' => 'TEST-DUPLICATE-23', 'PhuongThuc' => 'TIEN_MAT',
            'SoTien' => 1130000, 'TrangThai' => 'THANH_CONG', 'NgayThanhToan' => now(),
        ]);
    }

    public function test_dashboard_and_statistics_support_empty_tables_and_count_contact_messages(): void
    {
        $admin = TaiKhoan::factory()->create(['VaiTro' => 'ADMIN']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('soTinNhan', 0)->assertViewHas('doanhThuThang', 0)
            ->assertViewHas('tongTaiKhoan', 1)->assertViewHas('tongDichVu', 0);
        $this->get(route('thongke.admin.index'))->assertOk();

        ContactMessage::query()->create([
            'name' => 'Người gửi', 'phone' => '0909990002', 'subject' => 'Đặt lịch', 'message' => 'Kiểm tra thời gian mở cửa.',
        ]);
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('soTinNhan', 1);
    }

    public function test_dashboard_and_statistics_count_only_valid_paid_invoices(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04 16:30:00', 'Asia/Ho_Chi_Minh'));
        $this->seed();
        $this->actingAs($this->demoAccount(1));

        $this->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('tongTaiKhoan', 21)
            ->assertViewHas('tongDichVu', 24)
            ->assertSee('Tổng tài khoản')
            ->assertSee('Tổng dịch vụ')
            ->assertViewHas('soYeuCauTienMat', 2)
            ->assertViewHas('doanhThuThang', 2260000);
        $this->get(route('thongke.admin.index'))->assertOk()
            ->assertViewHas('soHoaDonThanhToan', 8)
            ->assertViewHas('doanhThu', fn ($total) => (int) $total === 11270000);
    }
}
