<?php

namespace Tests\Feature;

use App\Models\CustomerSubmission;
use App\Models\User;
use App\Services\SubmissionVerification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\TestDatabase;
use Tests\TestCase;

class CustomerListExportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::assertIsolated();
    }

    private function csv(array $filters = []): array
    {
        $response = $this->get(route('admin.submissions.export', $filters))->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertMatchesRegularExpression('/danh-sach-khach-hang-\d{8}-\d{6}\.csv/', $response->headers->get('Content-Disposition'));
        $body = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);

        return array_map(fn ($line) => str_getcsv($line, ',', '"', ''), explode("\r\n", rtrim(substr($body, 3), "\r\n")));
    }

    public function test_all_statuses_vietnam_dates_masks_and_safe_cells(): void
    {
        $admin = User::factory()->admin()->create();
        $sales = User::factory()->active()->create(['name' => 'Trần An']);
        $record = CustomerSubmission::factory()->approved()->create([
            'customer_name' => 'Nguyễn, "Hà"', 'phone' => '0901234567', 'license_plate' => '29A-345.67',
            'submitted_at' => '2026-12-01 17:01:00', 'reviewed_at' => '2026-12-01 18:30:00',
            'sales_id' => $sales->id, 'reviewed_by' => $admin->id, 'notes' => 'PRIVATE',
        ]);
        CustomerSubmission::factory()->rejected()->create(['customer_name' => " \t=1+1",
            'submitted_at' => '2026-12-03', 'rejection_reason' => '@SUM(1,2)']);
        CustomerSubmission::factory()->create(['customer_name' => '+2', 'submitted_at' => '2026-12-04']);
        $this->actingAs($admin)->get(route('admin.submissions.index'))->assertOk()
            ->assertSee('Xuất danh sách khách hàng')->assertSee('href="'.route('admin.submissions.export').'"', false);
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:01:02 UTC'));
        $this->get(route('admin.submissions.export'))->assertDownload('danh-sach-khach-hang-20270101-000102.csv');
        $sales->dealer->update(['name' => 'Toyota tên hiện tại', 'province' => 'Thừa Thiên - Huế']);
        $rows = $this->csv();
        $this->assertCount(4, $rows);
        $this->assertCount(16, $rows[0]);
        $this->assertSame('Tỉnh/thành đại lý', $rows[0][15]);
        $this->assertSame(['1', 'Nguyễn, "Hà"', '09****4567', $record->facebook_url_normalized, 'veloz',
            '29A-xxx.xx', $sales->dealer->name, $sales->dealer->code, 'Trần An', 'Sales', 'Đã xác minh', '',
            '02/12/2026 00:01', '02/12/2026 01:30', $admin->name, 'Thừa Thiên - Huế'], $rows[1]);
        $this->assertSame("'  =1+1", $rows[2][1]);
        $this->assertSame('Từ chối', $rows[2][10]);
        $this->assertSame("'@SUM(1,2)", $rows[2][11]);
        $this->assertSame("'+2", $rows[3][1]);
        $this->assertSame(['Chờ xác minh', '', '04/12/2026 07:00', '', ''], array_slice($rows[3], 10, 5));
    }

    public function test_empty_and_filtered_download_ignores_selection_and_page_and_crosses_batches(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->assertCount(1, $this->csv());
        $sales = User::factory()->active()->create();
        CustomerSubmission::factory()->count(251)->sequence(fn ($s) => [
            'customer_name' => 'Khách 5% '.$s->index, 'license_plate' => sprintf('29A-%05d', $s->index),
        ])->create(['sales_id' => $sales->id, 'submitted_at' => '2026-12-01 17:00:00']);
        CustomerSubmission::factory()->create(['sales_id' => $sales->id, 'customer_name' => 'Khách 5% ngoài', 'submitted_at' => '2026-12-02 17:00:00']);
        CustomerSubmission::factory()->create(['sales_id' => $sales->id, 'customer_name' => 'Khách 55', 'submitted_at' => '2026-12-02 12:00:00']);
        $filters = ['sales_id' => $sales->id, 'dealer_id' => $sales->dealer_id, 'q' => '5%', 'status' => 'pending',
            'submitted_from' => '2026-12-02', 'submitted_to' => '2026-12-02'];
        $rows = $this->csv([...$filters, 'page' => 2, 'selected' => 1]);
        $this->assertCount(252, $rows);
        $this->assertSame(['251', 'Khách 5% 250'], array_slice($rows[251], 0, 2));
        $this->assertCount(1, $this->csv([...$filters, 'status' => 'approved']));
        $this->get(route('admin.submissions.index', [...$filters, 'page' => 2, 'selected' => 1]))
            ->assertOk()->assertViewHas('exportFilters', fn ($values) => $values == $filters);
    }

    public function test_workflow_subsets_and_qr_without_sales(): void
    {
        $this->actingAs($admin = User::factory()->admin()->create());
        $service = app(SubmissionVerification::class);
        foreach (['group' => ['group_progress' => 'requested'], 'supplement' => ['supplement_reason' => 'missing_information']] as $action => $params) {
            $row = CustomerSubmission::factory()->create(['customer_name' => $action]);
            $service->adminUpdate($admin, $row, ['verification_version' => $service->version($row, $service->state($row->id)), 'action' => $action, ...$params]);
        }
        CustomerSubmission::factory()->create(['source' => 'dealer_qr', 'sales_id' => null, 'dealer_id' => $row->dealer_id,
            'phone' => '0903333444', 'phone_normalized' => '0903333444', 'vehicle_model' => null, 'vehicle_description' => 'Hilux',
            'address_line' => 'Fixture address', 'province_code' => '01', 'ward_code' => '00001', 'consented_at' => now(), 'consent_version' => 'v1']);
        foreach (['group', 'supplement'] as $workflow) {
            $rows = $this->csv(['workflow' => $workflow, 'status' => 'pending']);
            $this->assertCount(2, $rows);
            $this->assertSame($workflow, $rows[1][1]);
        }
        $qr = $this->csv(['source' => 'dealer_qr']);
        $this->assertCount(2, $qr);
        $this->assertSame('Hilux', $qr[1][4]);
        $this->assertSame(['', 'QR đại lý'], array_slice($qr[1], 8, 2));
    }

    public function test_export_requires_active_admin_and_valid_filters(): void
    {
        $url = route('admin.submissions.export');
        $this->get($url)->assertRedirect(route('login'));
        foreach ([User::factory()->active()->create(), User::factory()->dealer()->create(), User::factory()->admin()->create(['status' => 'blocked'])] as $actor) {
            $this->actingAs($actor)->getJson($url)->assertForbidden();
        }
        $this->actingAs(User::factory()->admin()->create())->getJson($url.'?workflow=invalid')->assertUnprocessable();
    }
}
