<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\CustomerSubmission;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CustomerListExport
{
    private const HEADERS = [
        'STT', 'Họ và tên khách hàng', 'Số điện thoại', 'Link Facebook', 'Dòng xe',
        'Biển số xe', 'Đại lý', 'Mã đại lý', 'Nhân viên giới thiệu', 'Nguồn đăng ký',
        'Trạng thái duyệt', 'Lý do từ chối', 'Ngày đăng ký', 'Ngày duyệt', 'Người duyệt', 'Tỉnh/thành đại lý',
    ];

    public function __construct(private AdminSubmissionQueue $queue, private SalesCustomerList $stages) {}

    public function download(array $filters): StreamedResponse
    {
        $filename = 'danh-sach-khach-hang-'.now(config('app.business_timezone'))->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::HEADERS, ',', '"', '', "\r\n");
            $number = 0;
            foreach ($this->customers($filters) as $customer) {
                $cells = $this->row(++$number, $customer);
                fputcsv($out, array_map($this->safeCell(...), $cells), ',', '"', '', "\r\n");
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function customers(array $filters): \Generator
    {
        $workflow = $filters['workflow'] ?? $filters['status'] ?? null;
        $subset = in_array($workflow, ['supplement', 'group'], true);
        $query = $this->queue->filtered($filters)
            ->select(['id', 'customer_name', 'phone', 'facebook_url_normalized', 'vehicle_model',
                'vehicle_description', 'license_plate', 'dealer_id', 'sales_id', 'source', 'status',
                'rejection_reason', 'submitted_at', 'reviewed_at', 'reviewed_by'])
            ->with(['dealer:id,name,code,province', 'sales:id,name,role', 'reviewer:id,name'])
            ->orderBy('submitted_at')->orderBy('id');
        if ($workflow) {
            $query->where('status', $subset ? SubmissionStatus::Pending->value : $workflow);
        }

        // Keep C02 order across batches, including registrations with identical timestamps.
        $last = null;
        do {
            $page = clone $query;
            if ($last) {
                $page->whereRowValues(['submitted_at', 'id'], '>', [$last->submitted_at, $last->id]);
            }
            $batch = $page->limit(250)->get();
            if ($batch->isEmpty()) {
                return;
            }
            $stages = $subset ? $this->stages->project($batch) : [];
            foreach ($batch as $customer) {
                if (! $subset || $stages[$customer->id]['stage'] === $workflow) {
                    yield $customer;
                }
            }
            $last = $batch->last();
        } while ($batch->count() === 250);
    }

    private function row(int $number, CustomerSubmission $customer): array
    {
        return [
            $number,
            $customer->customer_name,
            AdminSubmissionQueue::maskPhone($customer->phone),
            $customer->facebook_url_normalized,
            $customer->vehicle_model ?: $customer->vehicle_description,
            AdminSubmissionQueue::maskPlate($customer->license_plate),
            $customer->dealer?->name,
            $customer->dealer?->code,
            $customer->source === 'sales' && $customer->sales?->role === UserRole::Sales ? $customer->sales->name : null,
            match ($customer->source) {
                'dealer_qr' => 'QR đại lý',
                'sales' => 'Sales',
                default => null,
            },
            AdminSubmissionQueue::TABS[$customer->status->value],
            $customer->status === SubmissionStatus::Rejected ? $customer->rejection_reason : null,
            CompetitionTime::local($customer->submitted_at)->format('d/m/Y H:i'),
            $customer->reviewed_at ? CompetitionTime::local($customer->reviewed_at)->format('d/m/Y H:i') : null,
            $customer->reviewer?->name,
            $customer->dealer?->province,
        ];
    }

    private function safeCell(?string $value): string
    {
        $value = str_replace(["\r", "\n", "\t", "\0"], ' ', $value ?? '');

        return preg_match('/^[\p{Z}\p{C}]*[=+@\-＝＋＠－]/u', $value) ? "'".$value : $value;
    }
}
