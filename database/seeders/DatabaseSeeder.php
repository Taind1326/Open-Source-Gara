<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    private const DEMO_PASSWORDS = [
        'ADMIN' => 'Admin@123',
        'TECHNICIAN' => 'Ktv@123',
        'USER' => 'User@123',
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Dữ liệu và tài khoản mẫu chỉ được tạo trong môi trường local hoặc testing.');

            return;
        }

        $tables = json_decode(
            file_get_contents(__DIR__.'/data/garage-demo.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        DB::transaction(function () use ($tables): void {
            foreach (array_keys($tables) as $table) {
                if (DB::table($table)->exists()) {
                    $this->command?->warn('Bỏ qua dữ liệu demo vì database Garage đã có dữ liệu.');

                    return;
                }
            }

            $today = CarbonImmutable::today(config('booking.timezone'));

            foreach ($tables as $table => $rows) {
                $rows = array_map(function (array $row) use ($today, $table): array {
                    foreach ($row as $column => $value) {
                        // Ngày mẫu là số ngày lệch so với hôm nay và giờ nếu có.
                        if (is_array($value)) {
                            $date = $today->addDays($value[0])->toDateString();
                            $row[$column] = isset($value[1]) ? $date.' '.$value[1] : $date;
                        }
                    }

                    if ($table === 'TAIKHOAN') {
                        $row['MatKhau'] = Hash::make(self::DEMO_PASSWORDS[$row['VaiTro']]);
                    }

                    return $row;
                }, $rows);

                DB::table($table)->insert($rows);
            }

            // Gắn các khóa ngoại vòng sau khi hóa đơn nguồn đã được tạo.
            DB::table('LICHHEN')->where('MaLH', 20)->update(['MaHDBaoHanh' => 23]);
            DB::table('CHITIETLICHHEN')->where('MaCTLH', 70)->update(['MaCTHDBaoHanh' => 13]);
            DB::table('CHITIETLICHHEN')->where('MaCTLH', 71)->update(['MaCTHDBaoHanh' => 14]);
        });
    }
}
