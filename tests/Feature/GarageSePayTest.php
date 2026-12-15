<?php

namespace Tests\Feature;

use App\Models\ThanhToan;
use App\Services\SePayPaymentProcessor;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\GarageTestCase;

class GarageSePayTest extends GarageTestCase
{
    public function test_transfer_is_blocked_until_sepay_is_ready_without_replacing_cash(): void
    {
        $this->seed();
        $this->actingAs($this->demoAccount(14));
        $this->configureSePay();

        $this->from(route('hoadon.show', 107))
            ->post(route('hoadon.payment.choose', 107), ['PhuongThuc' => 'CHUYEN_KHOAN'])
            ->assertRedirectToRoute('hoadon.show', 107)
            ->assertSessionHasErrors('thanh_toan');

        $this->assertDatabaseHas('THANHTOAN', ['MaTT' => 107, 'PhuongThuc' => 'TIEN_MAT', 'TrangThai' => 'CHO_XU_LY']);
        $this->assertDatabaseMissing('THANHTOAN', ['MaHD' => 107, 'PhuongThuc' => 'CHUYEN_KHOAN']);
    }

    public function test_first_bank_transaction_is_synced_once_after_initializing_an_empty_account(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-04 16:30:00', 'Asia/Ho_Chi_Minh'));
        $this->seed();
        $this->configureSePay();
        $this->actingAs($this->demoAccount(14));

        $incoming = null;
        $requestCount = 0;
        Http::preventStrayRequests();
        Http::fake([
            'https://userapi.sepay.vn/v2/transactions*' => function () use (&$incoming, &$requestCount) {
                return Http::response($this->apiPayload(++$requestCount === 2 ? [$incoming] : []));
            },
        ]);
        $this->artisan('sepay:sync', ['--initialize' => true])->assertSuccessful();
        $this->assertDatabaseHas('SEPAY_SYNC_STATE', [
            'Id' => 1, 'LastTransactionId' => null, 'UpdatedAt' => '2026-12-04 16:30:00',
        ]);

        $this->post(route('hoadon.payment.choose', 107), ['PhuongThuc' => 'CHUYEN_KHOAN'])
            ->assertRedirectToRoute('hoadon.payment.qr', 107);
        $payment = ThanhToan::query()->where('MaHD', 107)->where('PhuongThuc', 'CHUYEN_KHOAN')->sole();
        $this->get(route('hoadon.payment.qr', 107))
            ->assertOk()->assertSee('https://img.vietqr.io/image/')->assertSee($payment->MaGiaoDich);
        $this->getJson(route('hoadon.payment.status', 107))->assertOk()->assertJsonPath('paid', false);

        $incoming = [
            'id' => (string) Str::uuid(),
            'bank_account_id' => config('sepay.bank_account_id'),
            'account_number' => '123456789',
            'transfer_type' => 'in',
            'amount_in' => (int) $payment->SoTien,
            'transaction_content' => 'Thanh toan '.$payment->MaGiaoDich,
            'transaction_date' => '2026-12-04 16:30:00',
        ];
        $processor = app(SePayPaymentProcessor::class);
        $this->assertSame('AMOUNT_MISMATCH', $processor->process([...$incoming, 'amount_in' => $incoming['amount_in'] - 1]));
        $this->assertSame('INVALID', $processor->process([...$incoming, 'account_number' => '987654321']));
        $this->assertSame('INVALID', $processor->process([...$incoming, 'transaction_date' => '2026-12-04 16:29:59']));
        $this->assertSame('CHO_XU_LY', $payment->fresh()->TrangThai);

        $pointsBefore = $this->demoAccount(14)->DiemTichLuy;
        $this->artisan('sepay:sync')->assertSuccessful();
        $this->assertDatabaseHas('THANHTOAN', [
            'MaTT' => $payment->MaTT, 'TrangThai' => 'THANH_CONG', 'SePayTransactionId' => $incoming['id'],
        ]);
        $this->assertDatabaseHas('LICHHEN', ['MaLH' => 107, 'TrangThai' => 'HOAN_TAT']);
        $this->assertDatabaseHas('SEPAY_SYNC_STATE', ['Id' => 1, 'LastTransactionId' => $incoming['id']]);
        $this->assertSame($pointsBefore + 10, $this->demoAccount(14)->DiemTichLuy);
        $this->getJson(route('hoadon.payment.status', 107))->assertOk()->assertJsonPath('paid', true);
        $this->assertSame('DUPLICATE', $processor->process($incoming));
        $this->artisan('sepay:sync')->assertSuccessful();
        $this->assertSame($pointsBefore + 10, $this->demoAccount(14)->DiemTichLuy);

        Http::assertSentCount(3);
        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return ($query['transaction_date_from'] ?? null) === '2026-12-04 16:30:00'
                && ! isset($query['since_id']);
        });
    }

    private function configureSePay(): void
    {
        config([
            'sepay.api_token' => 'test-token',
            'sepay.bank_account_id' => 'b72eef8a-26b8-4bba-9377-f7ea26036584',
            'sepay.bank_account' => '123456789',
            'sepay.bank_code' => 'VCB',
            'sepay.bank_bin' => '970436',
            'sepay.bank_holder' => 'GARAGE TEST',
        ]);
    }

    private function apiPayload(array $transactions): array
    {
        return ['status' => 'success', 'data' => $transactions, 'meta' => ['pagination' => ['has_more' => false]]];
    }
}
