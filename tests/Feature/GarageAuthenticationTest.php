<?php

namespace Tests\Feature;

use App\Models\TaiKhoan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\GarageTestCase;

class GarageAuthenticationTest extends GarageTestCase
{
    #[TestWith([1, 'Admin@123', 'admin.dashboard'])]
    #[TestWith([2, 'Ktv@123', 'ktv.lichhen.index'])]
    #[TestWith([3, 'User@123', 'public.home'])]
    public function test_demo_accounts_sign_in_to_their_own_area_and_can_sign_out(
        int $id, string $password, string $destination
    ): void {
        $this->seed();
        $account = $this->demoAccount($id);

        $this->post(route('login.store'), ['Email' => $account->Email, 'MatKhau' => $password])
            ->assertRedirectToRoute($destination)
            ->assertCookieMissing(Auth::guard()->getRecallerName());
        $this->assertAuthenticatedAs($account);

        $this->post(route('logout'))->assertRedirectToRoute('public.home');
        $this->assertGuest();
        $this->get(route('public.taikhoan.edit'))->assertRedirectToRoute('login');
    }

    public function test_remember_me_restores_login_without_a_session_until_logout(): void
    {
        $this->seed();
        $account = $this->demoAccount(3);
        $cookieName = Auth::guard()->getRecallerName();
        $response = $this->post(route('login.store'), [
            'Email' => $account->Email,
            'MatKhau' => 'User@123',
            'remember' => '1',
        ])->assertRedirectToRoute('public.home')->assertCookieNotExpired($cookieName);

        $token = $account->fresh()->getRememberToken();
        $this->assertNotEmpty($token);
        $this->flushSession();
        Auth::forgetGuards();

        $this->withCookie($cookieName, $response->getCookie($cookieName)->getValue())
            ->get(route('public.taikhoan.edit'))->assertOk();
        $this->assertAuthenticatedAs($account);
        $this->assertTrue(Auth::guard()->viaRemember());

        $this->post(route('logout'))
            ->assertRedirectToRoute('public.home')
            ->assertCookieExpired($cookieName);
        $this->assertNotSame($token, $account->fresh()->getRememberToken());
    }

    #[TestWith(['MatKhau'])]
    #[TestWith(['TrangThai'])]
    public function test_changing_password_or_locking_account_revokes_remember_token(string $field): void
    {
        $this->seed();
        $account = $this->demoAccount(3);
        $account->setRememberToken('existing-remember-token');
        $account->save();

        $account->update([$field => $field === 'MatKhau' ? Hash::make('Changed!123') : 'KHOA']);

        $this->assertNull($account->fresh()->getRememberToken());
    }

    #[TestWith([2])]
    #[TestWith([3])]
    public function test_non_admins_cannot_view_or_write_admin_resources(int $id): void
    {
        $this->seed();
        $this->actingAs($this->demoAccount($id));

        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('loaidichvu.store'))->assertForbidden();
        $this->put(route('loaidichvu.update', 1))->assertForbidden();
        $this->patch(route('admin.ktv.status', 2))->assertForbidden();
        $this->delete(route('loaidichvu.destroy', 1))->assertForbidden();
    }

    public function test_locked_account_cannot_log_in_and_its_existing_session_ends(): void
    {
        $this->seed();
        $account = $this->demoAccount(3);
        $account->update(['TrangThai' => 'KHOA']);

        $this->from(route('login'))->post(route('login.store'), [
            'Email' => $account->Email,
            'MatKhau' => 'User@123',
        ])->assertRedirectToRoute('login')->assertSessionHasErrors('Email')->assertSessionMissing('_old_input.MatKhau');
        $this->assertGuest();

        $this->actingAs($account)->get(route('public.taikhoan.edit'))
            ->assertRedirectToRoute('login')->assertSessionHas('error', 'Tài khoản đã bị khóa.');
        $this->assertGuest();
    }

    public function test_login_rejects_legacy_plaintext_credentials(): void
    {
        $this->seed();
        $account = $this->demoAccount(3);
        $account->update(['MatKhau' => 'User@123']);

        $this->post(route('login.store'), ['Email' => $account->Email, 'MatKhau' => 'User@123'])
            ->assertSessionHasErrors('Email');
        $this->assertGuest();
    }

    public function test_registration_validates_fields_and_does_not_accept_role_or_points(): void
    {
        $this->seed();
        $this->from(route('register'))->post(route('register.store'), [
            'HoTen' => 'Khách mới',
            'Email' => 'bad-email',
            'SoDienThoai' => '0123',
        ])->assertRedirectToRoute('register')
            ->assertSessionHasErrors(['Email', 'SoDienThoai', 'MatKhau'])
            ->assertSessionHasInput('HoTen', 'Khách mới');

        $password = 'New!Password123';
        $data = [
            'HoTen' => 'Khách mới',
            'Email' => 'khachmoi@example.com',
            'SoDienThoai' => '0907770030',
            'MatKhau' => $password,
            'MatKhau_confirmation' => $password,
            'VaiTro' => 'ADMIN',
            'DiemTichLuy' => 999,
            'TrangThai' => 'KHOA',
        ];

        $this->post(route('register.store'), $data)
            ->assertRedirectToRoute('login')->assertSessionHas('success');
        $account = TaiKhoan::query()->where('Email', $data['Email'])->firstOrFail();
        $this->assertTrue(Hash::check($password, $account->MatKhau));
        $this->assertSame('USER', $account->VaiTro);
        $this->assertSame('HOAT_DONG', $account->TrangThai);
        $this->assertSame(0, $account->DiemTichLuy);

        $this->post(route('register.store'), $data)->assertSessionHasErrors(['Email', 'SoDienThoai']);
    }

    public function test_changing_password_keeps_a_hash_and_rejects_the_old_password(): void
    {
        $this->seed();
        $account = $this->demoAccount(3);
        $newPassword = 'MatKhauMoi123';

        $this->actingAs($account)->patch(route('public.taikhoan.password'), [
            'MatKhauHienTai' => 'User@123',
            'MatKhau' => $newPassword,
            'MatKhau_confirmation' => $newPassword,
        ])->assertRedirectToRoute('public.taikhoan.edit')->assertSessionHas('success');
        $this->assertTrue(Hash::check($newPassword, $account->fresh()->MatKhau));

        $this->post(route('logout'));
        $this->post(route('login.store'), ['Email' => $account->Email, 'MatKhau' => 'User@123'])
            ->assertSessionHasErrors('Email');
        $this->assertGuest();
    }

    public function test_demo_reset_requires_verification_and_stores_only_a_hash(): void
    {
        $this->seed();
        config(['password_demo.enabled' => true]);
        $account = $this->demoAccount(3);
        $newPassword = 'ResetGarage123';

        $this->post(route('password.demo.start'), ['Email' => $account->Email])
            ->assertRedirectToRoute('password.demo');
        $this->post(route('password.demo.reset'), [
            'MatKhau' => $newPassword,
            'MatKhau_confirmation' => $newPassword,
        ])->assertSessionHasErrors('MatKhau');
        $this->assertTrue(Hash::check('User@123', $account->fresh()->MatKhau));

        $this->post(route('password.demo.verify'), ['otp' => '123456'])
            ->assertRedirectToRoute('password.demo');
        $this->post(route('password.demo.reset'), [
            'MatKhau' => $newPassword,
            'MatKhau_confirmation' => $newPassword,
        ])->assertRedirectToRoute('login')->assertSessionHas('success');
        $this->assertTrue(Hash::check($newPassword, $account->fresh()->MatKhau));
    }
}
