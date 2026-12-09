<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'TAIKHOAN',
        'XE',
        'LOAIDICHVU',
        'DICHVU',
        'PHUTUNG',
        'LICHHEN',
        'CHITIETLICHHEN',
        'PHANCONG',
        'PHIEUKIEMTRA',
        'PHIEUSUACHUA',
        'HOADON',
        'CTHOADON',
        'THANHTOAN',
    ];

    // Các khóa bảo hành tham chiếu hóa đơn được tạo sau lịch hẹn.
    private const WARRANTY_KEYS = [
        ['LICHHEN', 'fk_lichhen_hoadon_baohanh', 'MaHDBaoHanh', 'HOADON', 'MaHD'],
        ['CHITIETLICHHEN', 'fk_ctlh_cthd_baohanh', 'MaCTHDBaoHanh', 'CTHOADON', 'MaCTHD'],
        ['CTHOADON', 'fk_cthd_nguon_baohanh', 'MaCTHDBaoHanh', 'CTHOADON', 'MaCTHD'],
    ];

    public function up(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Garage yêu cầu MySQL để tạo đầy đủ ràng buộc cơ sở dữ liệu.');
        }

        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table)) {
                throw new RuntimeException("Bảng {$table} đã tồn tại. Xem hướng dẫn nâng cấp database SQL cũ trong README.");
            }
        }

        try {
            $this->createTaiKhoan();
            $this->createXe();
            $this->createLoaiDichVu();
            $this->createDichVu();
            $this->createPhuTung();
            $this->createLichHen();
            $this->createChiTietLichHen();
            $this->createPhanCong();
            $this->createPhieuKiemTra();
            $this->createPhieuSuaChua();
            $this->createHoaDon();
            $this->createChiTietHoaDon();
            $this->createThanhToan();

            foreach (self::WARRANTY_KEYS as [$table, $constraint, $column, $target, $key]) {
                Schema::table($table, function (Blueprint $blueprint) use ($constraint, $column, $target, $key) {
                    $blueprint->foreign($column, $constraint)->references($key)->on($target);
                });

                $this->createdWarrantyKeys[] = [$table, $constraint];
            }
        } catch (Throwable $exception) {
            $this->dropSchema($this->createdTables, $this->createdWarrantyKeys);

            throw $exception;
        }
    }

    private array $createdTables = [];

    private array $createdWarrantyKeys = [];

    public function down(): void
    {
        $this->dropSchema(self::TABLES, self::WARRANTY_KEYS);
    }

    private function createTable(string $name, Closure $definition, array $checks = []): void
    {
        $this->createdTables[] = $name;

        Schema::create($name, function (Blueprint $table) use ($definition) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $definition($table);
        });

        if ($checks !== []) {
            $clauses = array_map(static fn (string $check): string => "ADD CHECK ({$check})", $checks);

            DB::statement("ALTER TABLE `{$name}` ".implode(', ', $clauses));
        }
    }

    private function dropSchema(array $tables, array $warrantyKeys): void
    {
        foreach (array_reverse($warrantyKeys) as [$table, $constraint]) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign($constraint));
        }

        foreach (array_reverse($tables) as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function createTaiKhoan(): void
    {
        $this->createTable('TAIKHOAN', function (Blueprint $table) {
            $table->integer('DiemTichLuy')->default(0);
            $table->integer('MaTK')->autoIncrement();
            $table->string('HoTen', 100);
            $table->string('Email', 100)->unique();
            $table->string('SoDienThoai', 15)->unique();
            $table->string('MatKhau', 255);
            $table->enum('VaiTro', ['ADMIN', 'TECHNICIAN', 'USER'])->default('USER');
            $table->enum('TrangThai', ['HOAT_DONG', 'KHOA'])->default('HOAT_DONG');
            $table->dateTime('NgayTao')->useCurrent();
        }, [
            'DiemTichLuy >= 0',
        ]);
    }

    private function createXe(): void
    {
        $this->createTable('XE', function (Blueprint $table) {
            $table->integer('MaXe')->autoIncrement();
            $table->integer('MaTK');
            $table->string('BienSo', 20)->unique();
            $table->string('HangXe', 50);
            $table->string('DongXe', 70);
            $table->smallInteger('NamSX')->nullable();
            $table->string('MauSac', 40)->nullable();
            $table->foreign('MaTK')
                ->references('MaTK')->on('TAIKHOAN');
            $table->unique(['MaXe', 'MaTK']);
        }, [
            'NamSX IS NULL OR NamSX BETWEEN 1900 AND 2100',
        ]);
    }

    private function createLoaiDichVu(): void
    {
        $this->createTable('LOAIDICHVU', function (Blueprint $table) {
            $table->integer('MaLoaiDV')->autoIncrement();
            $table->string('TenLoaiDV', 100)->unique();
            $table->text('MoTa')->nullable();
            $table->boolean('HoatDong')->default(true);
        });
    }

    private function createDichVu(): void
    {
        $this->createTable('DICHVU', function (Blueprint $table) {
            $table->integer('MaDV')->autoIncrement();
            $table->integer('MaLoaiDV');
            $table->string('TenDV', 150);
            $table->text('MoTa')->nullable();
            $table->decimal('Gia', 12, 0);
            $table->string('HinhAnh', 255)->nullable();
            $table->boolean('HoatDong')->default(true);
            $table->foreign('MaLoaiDV')
                ->references('MaLoaiDV')->on('LOAIDICHVU');
        }, [
            'Gia >= 0',
        ]);
    }

    private function createPhuTung(): void
    {
        $this->createTable('PHUTUNG', function (Blueprint $table) {
            $table->integer('MaPT')->autoIncrement();
            $table->string('TenPT', 150);
            $table->string('DonViTinh', 30);
            $table->decimal('GiaBan', 12, 0);
            $table->integer('SoLuongTon')->default(0);
            $table->boolean('HoatDong')->default(true);
        }, [
            'GiaBan >= 0',
            'SoLuongTon >= 0',
        ]);
    }

    private function createLichHen(): void
    {
        $this->createTable('LICHHEN', function (Blueprint $table) {
            $table->integer('MaHDBaoHanh')->nullable();
            $table->integer('MaLH')->autoIncrement();
            $table->integer('MaTK');
            $table->integer('MaXe');
            $table->date('NgayHen');
            $table->string('KhungGioHen', 20);
            $table->text('MoTaBanDau')->nullable();
            $table->enum('TrangThai', [
                'CHO_PHAN_CONG',
                'CHO_NHAN_XE',
                'DANG_KIEM_TRA',
                'CHO_XAC_NHAN',
                'CHO_SUA_CHUA',
                'DANG_SUA_CHUA',
                'CHO_THANH_TOAN',
                'HOAN_TAT',
                'DA_HUY',
            ])->default('CHO_PHAN_CONG');
            $table->text('LyDoHuy')->nullable();
            $table->dateTime('NgayHuy')->nullable();
            $table->dateTime('NgayNhanXe')->nullable();
            $table->dateTime('NgayHoanTat')->nullable();
            $table->dateTime('NgayTao')->useCurrent();
            $table->foreign(['MaXe', 'MaTK'])
                ->references(['MaXe', 'MaTK'])->on('XE');
            $table->index(['NgayHen', 'TrangThai'], 'idx_lichhen_ngay_trangthai');
        }, [
            'KhungGioHen IN (\'08:00-09:00\',\'09:00-10:00\',\'10:00-11:00\',\'13:00-14:00\',\'14:00-15:00\',\'15:00-16:00\')',
            'TrangThai <> \'DA_HUY\' OR (NgayHuy IS NOT NULL AND LyDoHuy IS NOT NULL)',
        ]);
    }

    private function createChiTietLichHen(): void
    {
        $this->createTable('CHITIETLICHHEN', function (Blueprint $table) {
            $table->integer('MaCTHDBaoHanh')->nullable();
            $table->integer('MaCTLH')->autoIncrement();
            $table->integer('MaLH');
            $table->integer('MaDV')->nullable();
            $table->integer('MaPT')->nullable();
            $table->boolean('KhachDaChon')->default(false);
            $table->boolean('KTVDeXuat')->default(false);
            $table->integer('SoLuong')->default(1);
            $table->decimal('DonGia', 12, 0);
            $table->text('GhiChu')->nullable();
            $table->foreign('MaLH')
                ->references('MaLH')->on('LICHHEN');
            $table->foreign('MaDV')
                ->references('MaDV')->on('DICHVU');
            $table->foreign('MaPT')
                ->references('MaPT')->on('PHUTUNG');
            $table->unique(['MaLH', 'MaDV']);
            $table->unique(['MaLH', 'MaPT']);
            $table->unique(['MaCTLH', 'MaLH']);
        }, [
            '(MaDV IS NOT NULL AND MaPT IS NULL) OR (MaDV IS NULL AND MaPT IS NOT NULL)',
            'SoLuong > 0',
            'DonGia >= 0',
        ]);
    }

    private function createPhanCong(): void
    {
        $this->createTable('PHANCONG', function (Blueprint $table) {
            $table->integer('MaPC')->autoIncrement();
            $table->integer('MaLH')->unique();
            $table->integer('MaKTV');
            $table->integer('MaAdmin');
            $table->dateTime('NgayPhanCong')->useCurrent();
            $table->text('GhiChu')->nullable();
            $table->foreign('MaLH')
                ->references('MaLH')->on('LICHHEN');
            $table->foreign('MaKTV')
                ->references('MaTK')->on('TAIKHOAN');
            $table->foreign('MaAdmin')
                ->references('MaTK')->on('TAIKHOAN');
            $table->unique(['MaPC', 'MaLH']);
        });
    }

    private function createPhieuKiemTra(): void
    {
        $this->createTable('PHIEUKIEMTRA', function (Blueprint $table) {
            $table->enum('LoaiUuDai', ['KHONG', 'DOI_DIEM', 'BAO_HANH'])->default('KHONG');
            $table->decimal('TyLeGiam', 5, 2)->default(0);
            $table->integer('DiemSuDung')->default(0);
            $table->decimal('TongTruocGiam', 15, 0)->default(0);
            $table->decimal('GiaTriDuocGiam', 15, 0)->default(0);
            $table->decimal('TienGiam', 15, 0)->default(0);
            $table->decimal('TongSauGiam', 15, 0)->default(0);
            $table->integer('MaPKT')->autoIncrement();
            $table->integer('MaLH')->unique();
            $table->integer('MaPC');
            $table->text('KetLuan')->nullable();
            $table->text('GhiChu')->nullable();
            $table->enum('TrangThaiXacNhan', ['NHAP', 'CHO_XAC_NHAN', 'DONG_Y', 'TU_CHOI'])->default('NHAP');
            $table->dateTime('NgayKiemTra');
            $table->dateTime('NgayGui')->nullable();
            $table->dateTime('NgayPhanHoi')->nullable();
            $table->text('NoiDungPhanHoi')->nullable();
            $table->longText('NoiDungDaGui')->nullable();
            $table->dateTime('NgayTao')->useCurrent();
            $table->foreign(['MaPC', 'MaLH'])
                ->references(['MaPC', 'MaLH'])->on('PHANCONG');
            $table->unique(['MaPKT', 'MaLH']);
        }, [
            'TongTruocGiam >= 0 AND GiaTriDuocGiam >= 0 AND GiaTriDuocGiam <= TongTruocGiam',
            'TienGiam >= 0 AND TienGiam <= GiaTriDuocGiam',
            '(LoaiUuDai = \'KHONG\' AND TyLeGiam = 0 AND DiemSuDung = 0 AND TienGiam = 0 AND GiaTriDuocGiam = 0)'
                .' OR (LoaiUuDai = \'DOI_DIEM\' AND TyLeGiam = 5 AND DiemSuDung = 50) OR (LoaiUuDai = \'BAO_HANH\''
                .' AND TyLeGiam = 30 AND DiemSuDung = 0)',
            'TongSauGiam = TongTruocGiam - TienGiam',
        ]);
    }

    private function createPhieuSuaChua(): void
    {
        $this->createTable('PHIEUSUACHUA', function (Blueprint $table) {
            $table->dateTime('BaoHanhDen')->nullable();
            $table->integer('MaPSC')->autoIncrement();
            $table->integer('MaLH')->unique();
            $table->integer('MaPKT')->unique();
            $table->dateTime('NgayBatDau')->nullable();
            $table->dateTime('NgayHoanThanh')->nullable();
            $table->boolean('DaKiemTraCuoi')->default(false);
            $table->text('GhiChu')->nullable();
            $table->foreign(['MaPKT', 'MaLH'])
                ->references(['MaPKT', 'MaLH'])->on('PHIEUKIEMTRA');
            $table->unique(['MaPSC', 'MaLH']);
        }, [
            'NgayHoanThanh IS NULL OR (NgayBatDau IS NOT NULL AND NgayHoanThanh >= NgayBatDau'
                .' AND DaKiemTraCuoi = TRUE)',
            'BaoHanhDen IS NULL OR (NgayHoanThanh IS NOT NULL'
                .' AND BaoHanhDen = DATE_ADD(NgayHoanThanh, INTERVAL 14 DAY))',
        ]);
    }

    private function createHoaDon(): void
    {
        $this->createTable('HOADON', function (Blueprint $table) {
            $table->enum('LoaiUuDai', ['KHONG', 'DOI_DIEM', 'BAO_HANH'])->default('KHONG');
            $table->decimal('TyLeGiam', 5, 2)->default(0);
            $table->integer('DiemSuDung')->default(0);
            $table->integer('DiemDuocCong')->default(10);
            $table->boolean('DaXuLyDiem')->default(false);
            $table->decimal('TongTruocGiam', 15, 0);
            $table->decimal('GiaTriDuocGiam', 15, 0)->default(0);
            $table->decimal('TienGiam', 15, 0)->default(0);
            $table->integer('MaHD')->autoIncrement();
            $table->integer('MaLH')->unique();
            $table->integer('MaPSC')->unique();
            $table->dateTime('NgayLap');
            $table->decimal('TongTien', 15, 0);
            $table->enum('TrangThai', ['CHUA_THANH_TOAN', 'DA_THANH_TOAN'])->default('CHUA_THANH_TOAN');
            $table->foreign(['MaPSC', 'MaLH'])
                ->references(['MaPSC', 'MaLH'])->on('PHIEUSUACHUA');
            $table->unique(['MaHD', 'MaLH']);
        }, [
            'TongTien >= 0',
            'TongTruocGiam >= 0 AND GiaTriDuocGiam >= 0 AND GiaTriDuocGiam <= TongTruocGiam',
            'TienGiam >= 0 AND TienGiam <= GiaTriDuocGiam',
            '(LoaiUuDai = \'KHONG\' AND TyLeGiam = 0 AND DiemSuDung = 0 AND TienGiam = 0 AND GiaTriDuocGiam = 0)'
                .' OR (LoaiUuDai = \'DOI_DIEM\' AND TyLeGiam = 5 AND DiemSuDung = 50) OR (LoaiUuDai = \'BAO_HANH\''
                .' AND TyLeGiam = 30 AND DiemSuDung = 0)',
            'TongTien = TongTruocGiam - TienGiam',
            'DiemDuocCong = 10',
            '(TrangThai = \'DA_THANH_TOAN\' AND DaXuLyDiem = TRUE) OR (TrangThai = \'CHUA_THANH_TOAN\''
                .' AND DaXuLyDiem = FALSE)',
        ]);
    }

    private function createChiTietHoaDon(): void
    {
        $this->createTable('CTHOADON', function (Blueprint $table) {
            $table->integer('MaCTHDBaoHanh')->nullable();
            $table->decimal('TyLeGiam', 5, 2)->default(0);
            $table->decimal('TienGiam', 15, 0)->default(0);
            $table->integer('MaCTHD')->autoIncrement();
            $table->integer('MaHD');
            $table->integer('MaLH');
            $table->integer('MaCTLH')->unique();
            $table->enum('LoaiHangMuc', ['DICH_VU', 'PHU_TUNG']);
            $table->string('TenHangMuc', 150);
            $table->string('DonViTinh', 30);
            $table->integer('SoLuong');
            $table->decimal('DonGia', 12, 0);
            $table->decimal('ThanhTien', 15, 0)->storedAs('SoLuong * DonGia - TienGiam');
            $table->foreign(['MaHD', 'MaLH'])
                ->references(['MaHD', 'MaLH'])->on('HOADON');
            $table->foreign(['MaCTLH', 'MaLH'])
                ->references(['MaCTLH', 'MaLH'])->on('CHITIETLICHHEN');
        }, [
            'SoLuong > 0',
            'DonGia >= 0',
            'TyLeGiam IN (0,5,30)',
            'TienGiam >= 0 AND TienGiam <= SoLuong * DonGia',
            'LoaiHangMuc = \'DICH_VU\' OR (TyLeGiam = 0 AND TienGiam = 0 AND MaCTHDBaoHanh IS NULL)',
            '(TyLeGiam = 30 AND MaCTHDBaoHanh IS NOT NULL) OR (TyLeGiam IN (0,5) AND MaCTHDBaoHanh IS NULL)',
        ]);
    }

    private function createThanhToan(): void
    {
        $this->createTable('THANHTOAN', function (Blueprint $table) {
            $table->integer('MaTT')->autoIncrement();
            $table->integer('MaHD');
            $table->string('MaGiaoDich', 100)->unique();
            $table->enum('PhuongThuc', ['TIEN_MAT', 'CHUYEN_KHOAN']);
            $table->decimal('SoTien', 15, 0);
            $table->enum('TrangThai', ['CHO_XU_LY', 'THANH_CONG', 'THAT_BAI']);
            $table->dateTime('NgayTao')->useCurrent();
            $table->dateTime('NgayThanhToan')->nullable();
            $table->integer('MaNguoiXacNhan')->nullable();
            $table->text('GhiChu')->nullable();
            $table->integer('HoaDonThanhCong')->storedAs('CASE WHEN TrangThai = \'THANH_CONG\' THEN MaHD ELSE NULL END')->nullable()->unique();
            $table->foreign('MaHD')
                ->references('MaHD')->on('HOADON');
            $table->foreign('MaNguoiXacNhan')
                ->references('MaTK')->on('TAIKHOAN');
        }, [
            'SoTien > 0',
            'TrangThai <> \'THANH_CONG\' OR NgayThanhToan IS NOT NULL',
        ]);
    }
};
