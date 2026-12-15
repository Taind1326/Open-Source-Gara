<?php

namespace Tests\Feature;

use App\Models\HoaDon;
use App\Models\LichHen;
use App\Models\PhanCong;
use App\Models\PhieuKiemTra;
use App\Models\Xe;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\GarageTestCase;

class GarageWorkflowTest extends GarageTestCase
{
    public function test_customer_cannot_read_or_modify_another_customers_records(): void
    {
        $this->seed();
        $this->actingAs($this->demoAccount(8));

        $this->get(route('public.xe.edit', 201))->assertNotFound();
        $this->delete(route('public.xe.destroy', 201))->assertNotFound();
        $this->patch(route('public.datlich.cancel', 4))->assertNotFound();
        $this->get(route('public.xacnhan.show', 12))->assertNotFound();
        $this->get(route('hoadon.show', 23))->assertNotFound();
        $this->post(route('hoadon.payment.choose', 107), ['PhuongThuc' => 'TIEN_MAT'])->assertNotFound();
        $this->assertDatabaseHas('XE', ['MaXe' => 201, 'MaTK' => 3]);
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 4, 'TrangThai' => 'CHO_NHAN_XE']);
    }

    public function test_booking_creates_order_details_and_rejects_duplicate_open_bookings(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04 08:30:00', 'Asia/Ho_Chi_Minh'));
        $this->seed();
        $account = $this->demoAccount(8);
        $car = Xe::query()->create(['MaTK' => $account->MaTK, 'BienSo' => '51A-987.65', 'HangXe' => 'Toyota', 'DongXe' => 'Vios']);
        $this->actingAs($account);
        $input = ['MaXe' => $car->MaXe, 'NgayHen' => '2026-12-07', 'KhungGioHen' => '15:00-16:00', 'dich_vus' => [1]];

        $this->post(route('public.datlich.store'), [...$input, 'MaXe' => 201])->assertSessionHasErrors('MaXe');
        $this->post(route('public.datlich.store'), [...$input, 'dich_vus' => [9999]])->assertSessionHasErrors('dich_vus');
        $this->assertDatabaseMissing('LICHHEN', ['MaXe' => $car->MaXe]);

        $this->post(route('public.datlich.store'), $input)
            ->assertRedirectToRoute('public.datlich.index')->assertSessionHas('success');
        $booking = $car->lichHens()->sole();
        $this->assertSame('CHO_PHAN_CONG', $booking->TrangThai);
        $this->assertDatabaseHas('CHITIETLICHHEN', ['MaLH' => $booking->MaLH, 'MaDV' => 1, 'DonGia' => 820000]);
        $this->post(route('public.datlich.store'), $input)->assertSessionHasErrors('MaXe');
        $this->assertSame(1, $car->lichHens()->count());

        $this->patch(route('public.datlich.cancel', $booking->MaLH))
            ->assertRedirectToRoute('public.datlich.index')->assertSessionHas('success');
        $this->assertSame('DA_HUY', $booking->fresh()->TrangThai);
    }

    public function test_admin_assigns_technician_and_only_the_assignee_can_receive_the_car(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04 08:30:00', 'Asia/Ho_Chi_Minh'));
        $this->seed();
        $this->actingAs($this->demoAccount(1))
            ->post(route('admin.lichhen.assign', 1), ['MaKTV' => 2])->assertSessionHasErrors('MaKTV');
        $this->assertDatabaseMissing('PHANCONG', ['MaLH' => 1]);

        $this->post(route('admin.lichhen.assign', 1), ['MaKTV' => 4])->assertSessionHas('success');
        $this->assertDatabaseHas('PHANCONG', ['MaLH' => 1, 'MaKTV' => 4, 'MaAdmin' => 1]);
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 1, 'TrangThai' => 'CHO_NHAN_XE']);

        $this->actingAs($this->demoAccount(2));
        $this->get(route('ktv.lichhen.show', 1))->assertNotFound();
        $this->post(route('ktv.lichhen.receive', 1))->assertNotFound();
        $this->post(route('ktv.kiemtra.save', 1))->assertNotFound();

        $this->actingAs($this->demoAccount(4))->post(route('ktv.lichhen.receive', 1))
            ->assertSessionHasErrors('nhan_xe');
        $this->travel(1)->day();
        $this->post(route('ktv.lichhen.receive', 1))->assertSessionHas('success');
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 1, 'TrangThai' => 'DANG_KIEM_TRA']);
    }

    public function test_redeeming_points_applies_five_percent_and_final_payment_applies_points_once(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04 16:30:00', 'Asia/Ho_Chi_Minh'));
        $this->seed();
        $customer = $this->demoAccount(3);
        $this->actingAs($customer);

        $version = $this->get(route('public.xacnhan.show', 12))->assertOk()->viewData('phienBan');
        $approve = ['phien_ban' => $version, 'su_dung_diem' => true, 'dong_y' => true];
        $this->post(route('public.xacnhan.approve', 12), $approve)
            ->assertRedirectToRoute('public.xacnhan.show', 12)->assertSessionHas('success');
        $this->assertDatabaseHas('PHIEUKIEMTRA', [
            'MaLH' => 12, 'LoaiUuDai' => 'DOI_DIEM', 'TyLeGiam' => 5,
            'DiemSuDung' => 50, 'TienGiam' => 41000, 'TongSauGiam' => 779000,
        ]);
        $this->assertSame(60, $customer->fresh()->DiemTichLuy);

        $this->actingAs($this->demoAccount(2))->post(route('ktv.suachua.start', 12))->assertSessionHas('success');
        $this->post(route('ktv.suachua.finish', 12))->assertSessionHasErrors('DaKiemTraCuoi');
        $this->assertDatabaseMissing('HOADON', ['MaLH' => 12]);
        $this->post(route('ktv.suachua.finish', 12), ['DaKiemTraCuoi' => true])->assertSessionHas('success');
        $invoice = HoaDon::query()->where('MaLH', 12)->sole();
        $this->assertSame('779000', $invoice->TongTien);
        $this->assertDatabaseHas('CTHOADON', ['MaHD' => $invoice->MaHD, 'ThanhTien' => 779000]);
        $this->post(route('ktv.suachua.finish', 12), ['DaKiemTraCuoi' => true])->assertSessionHasErrors('sua_chua');
        $this->assertSame(1, HoaDon::query()->where('MaLH', 12)->count());

        $choose = route('hoadon.payment.choose', $invoice->MaHD);
        $this->actingAs($customer)->post($choose, ['PhuongThuc' => 'TIEN_MAT'])->assertSessionHas('success');
        $this->post($choose, ['PhuongThuc' => 'TIEN_MAT'])->assertSessionHas('success');
        $payment = DB::table('THANHTOAN')->where('MaHD', $invoice->MaHD)->sole();
        $this->assertSame('CHO_XU_LY', $payment->TrangThai);

        $confirm = route('hoadon.admin.confirm', $invoice->MaHD);
        $payload = ['MaTT' => $payment->MaTT, 'XacNhan' => true];
        $this->post($confirm, $payload)->assertForbidden();
        $this->actingAs($this->demoAccount(1))->post($confirm, [...$payload, 'MaTT' => 107])
            ->assertSessionHasErrors('thanh_toan');
        $this->assertSame(60, $customer->fresh()->DiemTichLuy);
        $this->assertSame('CHUA_THANH_TOAN', $invoice->fresh()->TrangThai);

        $this->post($confirm, $payload)->assertSessionHas('success');
        $this->post($confirm, $payload)->assertSessionHasErrors('thanh_toan');
        $this->assertSame(20, $customer->fresh()->DiemTichLuy);
        $this->assertDatabaseHas('HOADON', ['MaHD' => $invoice->MaHD, 'TrangThai' => 'DA_THANH_TOAN', 'DaXuLyDiem' => true]);
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 12, 'TrangThai' => 'HOAN_TAT']);
        $this->assertDatabaseHas('THANHTOAN', ['MaTT' => $payment->MaTT, 'TrangThai' => 'THANH_CONG', 'MaNguoiXacNhan' => 1]);

        $this->get(route('hoadon.admin.index'))->assertOk();
        $this->get(route('hoadon.admin.show', $invoice->MaHD))->assertOk();
        $this->actingAs($customer)->get(route('hoadon.show', $invoice->MaHD))->assertOk();
        $this->get(route('hoadon.print', $invoice->MaHD))->assertOk();
    }

    public function test_declining_a_quote_cancels_the_booking_without_creating_a_repair_order(): void
    {
        $this->seed();
        $this->actingAs($this->demoAccount(3));
        $version = $this->get(route('public.xacnhan.show', 12))->assertOk()->viewData('phienBan');
        $reject = route('public.xacnhan.reject', 12);

        $this->post($reject, ['phien_ban' => str_repeat('f', 64), 'LyDo' => 'Chưa cần sửa'])
            ->assertSessionHasErrors('phien_ban');
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 12, 'TrangThai' => 'CHO_XAC_NHAN']);

        $this->post($reject, ['phien_ban' => $version, 'LyDo' => 'Chưa cần sửa'])
            ->assertRedirectToRoute('public.xacnhan.show', 12)->assertSessionHas('success');
        $this->assertDatabaseHas('PHIEUKIEMTRA', ['MaLH' => 12, 'TrangThaiXacNhan' => 'TU_CHOI']);
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 12, 'TrangThai' => 'DA_HUY', 'LyDoHuy' => 'Chưa cần sửa']);
        $this->assertDatabaseMissing('PHIEUSUACHUA', ['MaLH' => 12]);
    }

    public function test_warranty_applies_thirty_percent_only_to_matching_items_on_an_eligible_invoice(): void
    {
        $now = CarbonImmutable::parse('2026-12-04 15:00:00', 'Asia/Ho_Chi_Minh');
        $this->travelTo($now);
        $this->seed();

        $booking = LichHen::query()->create([
            'MaTK' => 3, 'MaXe' => 1, 'NgayHen' => $now->toDateString(), 'KhungGioHen' => '14:00-15:00',
            'NgayNhanXe' => $now, 'TrangThai' => 'DANG_KIEM_TRA',
        ]);
        $assignment = PhanCong::query()->create(['MaLH' => $booking->MaLH, 'MaKTV' => 2, 'MaAdmin' => 1]);
        PhieuKiemTra::query()->create([
            'MaLH' => $booking->MaLH, 'MaPC' => $assignment->MaPC,
            'KetLuan' => 'Đã kiểm tra dịch vụ bảo hành.', 'NgayKiemTra' => $now,
        ]);
        $covered = $booking->chiTietLichHens()->create(['MaDV' => 1, 'KTVDeXuat' => true, 'DonGia' => 820000]);
        $other = $booking->chiTietLichHens()->create(['MaDV' => 13, 'KTVDeXuat' => true, 'DonGia' => 310000]);

        $this->actingAs($this->demoAccount(2));
        $version = $this->get(route('ktv.kiemtra.preview', $booking->MaLH))->assertOk()->viewData('phienBan');
        $send = route('ktv.kiemtra.send', $booking->MaLH);
        $payload = ['phien_ban' => $version, 'MaHDBaoHanh' => 23, 'bao_hanh_dich_vus' => [1]];

        $this->post($send, [...$payload, 'MaHDBaoHanh' => 24])->assertSessionHasErrors('bao_hanh_dich_vus');
        $booking->update(['NgayNhanXe' => $now->addDays(15)]);
        $this->post($send, $payload)->assertSessionHasErrors('bao_hanh_dich_vus');
        $booking->update(['NgayNhanXe' => $now]);
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => $booking->MaLH, 'MaHDBaoHanh' => null, 'TrangThai' => 'DANG_KIEM_TRA']);
        $this->post($send, $payload)->assertSessionHas('success');
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => $booking->MaLH, 'MaHDBaoHanh' => 23, 'TrangThai' => 'CHO_XAC_NHAN']);
        $this->assertDatabaseHas('PHIEUKIEMTRA', [
            'MaLH' => $booking->MaLH, 'LoaiUuDai' => 'BAO_HANH', 'TyLeGiam' => 30,
            'GiaTriDuocGiam' => 820000, 'TienGiam' => 246000, 'TongSauGiam' => 884000,
        ]);
        $this->assertSame(13, $covered->fresh()->MaCTHDBaoHanh);
        $this->assertNull($other->fresh()->MaCTHDBaoHanh);

        $this->actingAs($this->demoAccount(3));
        $pending = $this->get(route('public.xacnhan.show', $booking->MaLH))->assertOk()->viewData('phienBan');
        $this->post(route('public.xacnhan.approve', $booking->MaLH), [
            'phien_ban' => $pending, 'su_dung_diem' => true, 'dong_y' => true,
        ])->assertSessionHasErrors('su_dung_diem');
        $this->assertDatabaseMissing('PHIEUSUACHUA', ['MaLH' => $booking->MaLH]);
    }
}
