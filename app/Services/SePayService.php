<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
<<<<<<< HEAD
use Illuminate\Support\Facades\Http;
=======
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
use RuntimeException;

class SePayService
{
<<<<<<< HEAD
=======
    public function readyForPayments(): bool
    {
        foreach (['api_token', 'bank_account_id', 'bank_account', 'bank_bin', 'bank_holder'] as $field) {
            if (blank(config('sepay.'.$field))) {
                return false;
            }
        }

        return DB::table('SEPAY_SYNC_STATE')->where('Id', 1)->whereNotNull('UpdatedAt')->exists();
    }

    public function isPaymentCode(string $code): bool
    {
        return preg_match('/^GARA[A-Z0-9]{12}$/D', $code) === 1;
    }

>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
    /**
     * URL API lấy danh sách giao dịch.
     */
    private function apiUrl(): string
    {
        $baseUrl = rtrim(
            (string) config('sepay.api_base_url'),
            '/'
        );

        if ($baseUrl === '') {
            throw new RuntimeException(
                'Chưa cấu hình SEPAY_API_BASE_URL.'
            );
        }

        return $baseUrl . '/transactions';
    }

    /**
     * Gửi request đến SePay API v2.
     */
    private function request(array $params): array
    {
        $token = trim((string) config('sepay.api_token'));

        $bankAccountId = trim(
            (string) config('sepay.bank_account_id')
        );

        if ($token === '') {
            throw new RuntimeException(
                'Chưa cấu hình SEPAY_API_TOKEN trong file .env.'
            );
        }

        if ($bankAccountId === '') {
            throw new RuntimeException(
                'Chưa cấu hình SEPAY_BANK_ACCOUNT_ID trong file .env.'
            );
        }

        // Luôn lọc đúng tài khoản ngân hàng Gara.
        $params['bank_account_id'] = $bankAccountId;

        // Không ghi đè per_page được truyền từ hàm gọi.
        $perPage = (int) (
            $params['per_page']
            ?? config('sepay.per_page', 100)
        );

        $params['per_page'] = min(
            max($perPage, 1),
            100
        );

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout(20)
                ->get($this->apiUrl(), $params);
        } catch (ConnectionException $exception) {
            throw new RuntimeException(
                'Không thể kết nối SePay. Vui lòng kiểm tra Internet.',
                0,
                $exception
            );
        }

        if ($response->status() === 401) {
            throw new RuntimeException(
                'SePay từ chối xác thực. Kiểm tra API Token Live.'
            );
        }

        if ($response->status() === 403) {
            throw new RuntimeException(
                'API Token không có quyền truy cập tài nguyên này.'
            );
        }

        if ($response->status() === 429) {
            $retryAfter = $response->header('Retry-After');

            throw new RuntimeException(
                'SePay giới hạn số lần gọi API.'
                . ($retryAfter
                    ? ' Vui lòng thử lại sau ' . $retryAfter . ' giây.'
                    : ' Vui lòng thử lại sau.')
            );
        }

        if (!$response->successful()) {
            throw new RuntimeException(
                'SePay API trả về HTTP '
                . $response->status()
                . '. Vui lòng kiểm tra cấu hình.'
            );
        }

        $payload = $response->json();

        if (
            !is_array($payload)
            || ($payload['status'] ?? null) !== 'success'
            || !isset($payload['data'])
            || !is_array($payload['data'])
        ) {
            throw new RuntimeException(
                'Dữ liệu trả về từ SePay không hợp lệ.'
            );
        }

        return $payload;
    }

    /**
     * Lấy UUID giao dịch mới nhất.
     *
     * Dùng một lần khi khởi tạo đồng bộ,
     * tránh xử lý lại các giao dịch lịch sử.
     */
    public function latestTransactionId(): ?string
    {
        $payload = $this->request([
            'page' => 1,
            'per_page' => 1,
            'transaction_date_sort' => 'desc',
        ]);

        $transaction = $payload['data'][0] ?? null;

<<<<<<< HEAD
        if (
            !is_array($transaction)
            || empty($transaction['id'])
        ) {
            return null;
        }

        return (string) $transaction['id'];
=======
        if ($payload['data'] === []) {
            return null;
        }

        $id = $transaction['id'] ?? null;

        if (! is_string($id) || ! Str::isUuid($id)) {
            throw new RuntimeException('SePay không trả về UUID giao dịch hợp lệ.');
        }

        return $id;
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
    }

    /**
     * Lấy toàn bộ giao dịch mới sau UUID đã đồng bộ.
     *
     * - Chỉ nhận tiền vào.
     * - Chỉ lấy giao dịch của tài khoản Gara.
     * - Sắp xếp cũ đến mới.
     * - Đọc hết tất cả các trang.
     */
<<<<<<< HEAD
    public function transactionsAfter(string $sinceId): array
    {
        $sinceId = trim($sinceId);

        if ($sinceId === '') {
            throw new RuntimeException(
                'Chưa khởi tạo UUID giao dịch đồng bộ.'
            );
        }
=======
    public function transactionsAfter(?string $sinceId, string $initializedAt): array
    {
        $range = $sinceId === null
            ? ['transaction_date_from' => $initializedAt]
            : ['since_id' => $sinceId];
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)

        $transactions = [];

        $seenIds = [];

        $page = 1;

        $maxPages = 100;

        do {
            if ($page > $maxPages) {
                throw new RuntimeException(
                    'Số trang giao dịch vượt giới hạn an toàn.'
                );
            }

            $payload = $this->request([
<<<<<<< HEAD
                'since_id' => $sinceId,
=======
                ...$range,
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
                'transaction_date_sort' => 'asc',
                'transfer_type' => 'in',
                'page' => $page,
                'per_page' => 100,
            ]);

            $items = $payload['data'];

            foreach ($items as $item) {
<<<<<<< HEAD
                if (
                    !is_array($item)
                    || empty($item['id'])
                ) {
                    continue;
                }

                $transactionId = (string) $item['id'];
=======
                $transactionId = $item['id'] ?? null;

                if (! is_string($transactionId) || ! Str::isUuid($transactionId)) {
                    throw new RuntimeException('SePay không trả về UUID giao dịch hợp lệ.');
                }
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)

                // Tránh đưa một giao dịch vào danh sách hai lần.
                if (isset($seenIds[$transactionId])) {
                    continue;
                }

                $seenIds[$transactionId] = true;

                $transactions[] = $item;
            }

            $pagination = $payload['meta']['pagination'] ?? null;

            if (
                !is_array($pagination)
<<<<<<< HEAD
                || !array_key_exists('has_more', $pagination)
=======
                || !is_bool($pagination['has_more'] ?? null)
>>>>>>> ba2bf30 (fix(sepay): validate transfer readiness and reconciliation)
            ) {
                throw new RuntimeException(
                    'SePay không trả về thông tin phân trang hợp lệ.'
                );
            }

            $hasMore = (bool) $pagination['has_more'];

            $page++;

            // Tránh gửi request liên tục gây giới hạn API.
            if ($hasMore) {
                usleep(400000);
            }

        } while ($hasMore);

        return $transactions;
    }

    /**
     * Lấy UUID giao dịch cuối cùng trong danh sách.
     *
     * Chỉ cập nhật con trỏ đồng bộ sau khi
     * tất cả giao dịch trước đó đã được xử lý thành công.
     */
    public function lastTransactionId(array $transactions): ?string
    {
        if (empty($transactions)) {
            return null;
        }

        $lastTransaction = end($transactions);

        if (
            !is_array($lastTransaction)
            || empty($lastTransaction['id'])
        ) {
            return null;
        }

        return (string) $lastTransaction['id'];
    }
}
