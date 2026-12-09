<?php

namespace Tests\Feature;

use App\Models\DichVu;
use App\Models\LoaiDichVu;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\GarageTestCase;

class GarageCatalogTest extends GarageTestCase
{
    public function test_admin_can_manage_categories_and_their_services(): void
    {
        $this->seed();
        $this->actingAs($this->demoAccount(1));
        Storage::fake('public');

        $this->get(route('loaidichvu.create'))->assertOk();
        $this->post(route('loaidichvu.store'), ['TenLoaiDV' => 'Dịch vụ kiểm thử', 'HoatDong' => true])
            ->assertRedirectToRoute('loaidichvu.index')->assertSessionHas('success');
        $category = LoaiDichVu::query()->where('TenLoaiDV', 'Dịch vụ kiểm thử')->firstOrFail();
        $this->get(route('loaidichvu.edit', $category))->assertOk();
        $this->put(route('loaidichvu.update', $category), [
            'TenLoaiDV' => 'Dịch vụ thử sửa',
            'HoatDong' => true,
        ])->assertRedirectToRoute('loaidichvu.index')->assertSessionHas('success');

        $this->post(route('dichvu.store'), [
            'MaLoaiDV' => $category->MaLoaiDV,
            'TenDV' => 'Kiểm tra thử',
            'Gia' => 150000,
            'HoatDong' => true,
            'HinhAnh' => UploadedFile::fake()->image('service.png'),
        ])->assertRedirectToRoute('dichvu.index')->assertSessionHas('success');
        $service = $category->dichVus()->sole();
        $this->assertSame('Dịch vụ thử sửa', $service->loaiDichVu->TenLoaiDV);
        Storage::disk('public')->assertExists($service->HinhAnh);
        $this->get(route('dichvu.edit', $service))->assertOk();
        $this->get(route('public.dichvu.show', $service))->assertOk()->assertSee('Kiểm tra thử');

        $this->patch(route('dichvu.update', $service), [
            'MaLoaiDV' => $category->MaLoaiDV,
            'TenDV' => 'Kiểm tra thử đã sửa',
            'Gia' => 200000,
            'HoatDong' => false,
        ])->assertRedirectToRoute('dichvu.index')->assertSessionHas('success');
        $this->assertDatabaseHas('DICHVU', ['MaDV' => $service->MaDV, 'Gia' => 200000, 'HoatDong' => false]);
        $this->assertSame($service->HinhAnh, $service->fresh()->HinhAnh);

        $this->delete(route('loaidichvu.destroy', $category))->assertSessionHas('error');
        $this->assertModelExists($category);
        $this->delete(route('dichvu.destroy', 1))->assertSessionHas('error');
        $this->assertDatabaseHas('DICHVU', ['MaDV' => 1]);
        $this->delete(route('dichvu.destroy', $service))->assertSessionHas('success');
        $this->assertModelMissing($service);
        $this->delete(route('loaidichvu.destroy', $category))->assertSessionHas('success');
        $this->assertModelMissing($category);
    }

    public function test_catalog_validation_preserves_form_input_and_rejects_bad_data(): void
    {
        $this->seed();
        $this->actingAs($this->demoAccount(1));
        $existing = LoaiDichVu::query()->findOrFail(1);

        $this->from(route('loaidichvu.create'))->post(route('loaidichvu.store'), [
            'TenLoaiDV' => $existing->TenLoaiDV,
            'HoatDong' => true,
        ])->assertRedirectToRoute('loaidichvu.create')
            ->assertSessionHasErrors(['TenLoaiDV' => 'Tên loại dịch vụ đã tồn tại.'])
            ->assertSessionHasInput('TenLoaiDV', $existing->TenLoaiDV);

        $this->from(route('dichvu.create'))->post(route('dichvu.store'), [
            'MaLoaiDV' => 99999,
            'TenDV' => 'Giá không hợp lệ',
            'Gia' => -1,
            'HoatDong' => true,
        ])->assertRedirectToRoute('dichvu.create')->assertSessionHasErrors([
            'MaLoaiDV' => 'Loại dịch vụ không tồn tại.',
            'Gia' => 'Giá dịch vụ không được nhỏ hơn 0.',
            'HinhAnh' => 'Vui lòng chọn ảnh dịch vụ.',
        ])->assertSessionHasInput('TenDV', 'Giá không hợp lệ');
        $this->assertDatabaseMissing('DICHVU', ['TenDV' => 'Giá không hợp lệ']);
    }

    public function test_service_search_and_filters_survive_pagination(): void
    {
        $this->seed();
        $this->actingAs($this->demoAccount(1));
        $category = LoaiDichVu::query()->findOrFail(1);

        foreach (range(1, 12) as $number) {
            $category->dichVus()->create(['TenDV' => "Filter Garage {$number}", 'Gia' => 1000]);
        }

        DichVu::query()->create(['MaLoaiDV' => 2, 'TenDV' => 'Filter Garage elsewhere', 'Gia' => 2000]);
        $filters = ['ma_loai' => 1, 'tu_khoa' => 'Filter Garage'];
        $first = $this->get(route('dichvu.index', $filters))->assertOk()
            ->assertDontSee('Filter Garage elsewhere')->viewData('danhSach');

        $this->assertSame(12, $first->total());
        $this->assertCount(10, $first->items());
        $this->assertStringContainsString('tu_khoa=Filter%20Garage', $first->nextPageUrl());
        $this->assertStringContainsString('ma_loai=1', $first->nextPageUrl());

        $second = $this->get($first->nextPageUrl())->assertOk()->viewData('danhSach');
        $this->assertCount(2, $second->items());

        $this->get(route('dichvu.index', ['tu_khoa' => 'abc-inexistent-xyz']))
            ->assertOk()->assertViewHas('danhSach', fn ($results) => $results->total() === 0);
    }
}
