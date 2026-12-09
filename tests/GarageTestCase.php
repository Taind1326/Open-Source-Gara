<?php

namespace Tests;

use App\Models\TaiKhoan;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

abstract class GarageTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function connectionsToTransact(): array
    {
        $connection = DB::connection();

        if (! $this->app->environment('testing')
            || $connection->getDriverName() !== 'mysql'
            || ! str_ends_with($connection->getDatabaseName(), '_test')) {
            $this->fail('Chạy kiểm thử Garage trên kết nối MySQL riêng có tên database kết thúc bằng _test. Xem README.');
        }

        return [$connection->getName()];
    }

    protected function demoAccount(int $id): TaiKhoan
    {
        return TaiKhoan::query()->findOrFail($id);
    }
}
