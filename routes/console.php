
<?php

use App\Services\SePayPaymentProcessor;
use App\Services\SePayService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Đồng bộ giao dịch SePay Live
|--------------------------------------------------------------------------
*/

Artisan::command('sepay:sync {--initialize}', function () {

    $lock = Cache::lock('sepay-live-sync', 240);

    if (!$lock->get()) {
        $this->comment('Đang có tiến trình SePay khác chạy.');
        return 0;
    }

    try {
        $sepay = app(SePayService::class);
        $processor = app(SePayPaymentProcessor::class);

        $state = DB::table('SEPAY_SYNC_STATE')
            ->where('Id', 1)
            ->first();

        if (!$state) {
            $this->error('Không tìm thấy trạng thái đồng bộ SePay.');
            return 1;
        }

        /*
         * Khởi tạo con trỏ lần đầu.
         * Không xử lý lại giao dịch lịch sử.
         */
        if ($this->option('initialize')) {

<<<<<<< HEAD
            if (!empty($state->LastTransactionId)) {
=======
            if ($state->UpdatedAt !== null) {
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
                $this->warn('SePay đã được khởi tạo trước đó.');
                return 0;
            }

<<<<<<< HEAD
            $latestId = $sepay->latestTransactionId();

            if (!$latestId) {
                $this->error(
                    'Chưa có giao dịch ngân hàng để khởi tạo. '
                    . 'Hãy thử lại sau.'
                );

                return 1;
            }

=======
            $initializedAt = now('Asia/Ho_Chi_Minh');
            $latestId = $sepay->latestTransactionId();

>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
            DB::table('SEPAY_SYNC_STATE')
                ->where('Id', 1)
                ->update([
                    'LastTransactionId' => $latestId,
<<<<<<< HEAD
                    'UpdatedAt' => now('Asia/Ho_Chi_Minh'),
=======
                    'UpdatedAt' => $initializedAt,
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
                ]);

            $this->info('Khởi tạo đồng bộ SePay thành công.');
            $this->line('Đã ghi nhận mốc giao dịch ban đầu.');

            return 0;
        }

        /*
         * Không cho đồng bộ nếu chưa khởi tạo.
         */
<<<<<<< HEAD
        if (empty($state->LastTransactionId)) {
=======
        if ($state->UpdatedAt === null) {
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
            $this->error(
                'Chưa khởi tạo đồng bộ. '
                . 'Hãy chạy php artisan sepay:sync --initialize'
            );

            return 1;
        }

        /*
         * Lấy giao dịch mới từ SePay.
         */
        $transactions = $sepay->transactionsAfter(
<<<<<<< HEAD
            (string) $state->LastTransactionId
=======
            $state->LastTransactionId,
            (string) $state->UpdatedAt
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
        );

        if (empty($transactions)) {
            $this->info('Không có giao dịch mới.');
            return 0;
        }

        $statistics = [];

        foreach ($transactions as $transaction) {

            $result = $processor->process($transaction);

            $statistics[$result] =
                ($statistics[$result] ?? 0) + 1;

            if ($result === 'PAID') {
                $this->info(
                    'Đã tự động xác nhận một hóa đơn.'
                );
            }

            if ($result === 'AMOUNT_MISMATCH') {
                $this->warn(
                    'Có giao dịch không khớp số tiền hóa đơn.'
                );
            }
        }

        /*
         * Chỉ cập nhật con trỏ sau khi xử lý
         * toàn bộ danh sách giao dịch thành công.
         */
        $lastId = $sepay->lastTransactionId($transactions);

        if (!$lastId) {
            throw new RuntimeException(
                'Không xác định được giao dịch cuối cùng.'
            );
        }

        DB::table('SEPAY_SYNC_STATE')
            ->where('Id', 1)
            ->update([
                'LastTransactionId' => $lastId,
                'UpdatedAt' => now('Asia/Ho_Chi_Minh'),
            ]);

        $this->info(
            'Đã đồng bộ ' . count($transactions) . ' giao dịch.'
        );

        foreach ($statistics as $status => $count) {
            $this->line($status . ': ' . $count);
        }

        return 0;

    } catch (\Throwable $exception) {

        report($exception);

        $this->error(
            'Đồng bộ SePay thất bại: '
            . $exception->getMessage()
        );

        return 1;

    } finally {
        $lock->release();
    }

})->purpose('Đồng bộ giao dịch ngân hàng từ SePay Live');

/*
|--------------------------------------------------------------------------
<<<<<<< HEAD
| Lập lịch đồng bộ mỗi phút
|--------------------------------------------------------------------------
*/

Schedule::command('sepay:sync')->everyTwoSeconds()->withoutOverlapping(5);
=======
| Lập lịch đồng bộ SePay
|--------------------------------------------------------------------------
*/

Schedule::command('sepay:sync')
    ->everyTenSeconds()
    ->when(fn (): bool => app(SePayService::class)->readyForPayments())
    ->withoutOverlapping(5);
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
