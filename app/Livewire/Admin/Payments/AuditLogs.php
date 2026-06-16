<?php

namespace App\Livewire\Admin\Payments;

use App\Models\ApiReservation;
use App\Models\LoyaltyAuditLog;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Subscription;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogs extends Component
{
    use WithPagination;

    public string $search = '';

    public string $activeTab = 'konnect';

    public int $perPage = 10;

    public bool $showExportConfirmModal = false;

    public string $exportFormat = 'csv';

    public array $exportTypes = [];

    public bool $isDetailOpen = false;

    public ?int $selectedTransactionId = null;

    public bool $isLoyaltyDetailOpen = false;

    public ?int $selectedLoyaltyPaymentId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedActiveTab(): void
    {
        $this->resetPage();
        $this->closeDetail();
        $this->closeLoyaltyDetail();
    }

    public function openExportConfirmModal(string $format = 'csv'): void
    {
        $this->exportFormat = $format;
        $this->exportTypes = [$this->activeTab];
        $this->showExportConfirmModal = true;
    }

    public function closeExportConfirmModal(): void
    {
        $this->showExportConfirmModal = false;
    }

    public function openDetail(int $id): void
    {
        $this->selectedTransactionId = $id;
        $this->isDetailOpen = true;
    }

    public function closeDetail(): void
    {
        $this->isDetailOpen = false;
        $this->selectedTransactionId = null;
    }

    public function openLoyaltyDetail(int $id): void
    {
        $this->selectedLoyaltyPaymentId = $id;
        $this->isLoyaltyDetailOpen = true;
    }

    public function closeLoyaltyDetail(): void
    {
        $this->isLoyaltyDetailOpen = false;
        $this->selectedLoyaltyPaymentId = null;
    }

    public function getSelectedTransactionProperty(): ?PaymentTransaction
    {
        if ($this->selectedTransactionId === null) {
            return null;
        }

        return PaymentTransaction::with('user')->find($this->selectedTransactionId);
    }

    public function getSelectedLoyaltyPaymentProperty(): ?Payment
    {
        if ($this->selectedLoyaltyPaymentId === null) {
            return null;
        }

        return Payment::with(['member', 'reservation.activity', 'subscription.plan'])
            ->find($this->selectedLoyaltyPaymentId);
    }

    public function getSelectedLoyaltyAuditLogProperty(): ?LoyaltyAuditLog
    {
        if ($this->selectedLoyaltyPaymentId === null) {
            return null;
        }

        $payment = Payment::find($this->selectedLoyaltyPaymentId);

        if ($payment === null) {
            return null;
        }

        $sourceType = $payment->type === 'reservation' ? ApiReservation::class : Subscription::class;
        $sourceId = $payment->type === 'reservation' ? $payment->reservation_id : $payment->subscription_id;

        return LoyaltyAuditLog::where('member_id', $payment->member_id)
            ->where('action', 'payment')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->orderByDesc('created_at')
            ->first();
    }

    public function confirmExport(): ?StreamedResponse
    {
        $this->exportTypes = array_values(array_intersect($this->exportTypes, array_keys($this->getExportTypeOptions())));

        if ($this->exportTypes === []) {
            $this->dispatch('toast', message: __('Please select at least one payment type to export.'), type: 'error');

            return null;
        }

        if ($this->exportFormat === 'pdf') {
            return $this->exportPdf();
        }

        return $this->exportCsv();
    }

    private function exportCsv(): StreamedResponse
    {
        $filename = 'payment-audit-'.now()->format('YmdHis').'.csv';
        $types = $this->exportTypes;
        $singleType = count($types) === 1 ? $types[0] : null;

        $this->closeExportConfirmModal();

        return response()->streamDownload(function () use ($types, $singleType): void {
            $out = fopen('php://output', 'w');

            if ($singleType === 'loyalty') {
                $rows = $this->loyaltyExportRows();

                fputcsv($out, [__('member_name'), __('member_email'), __('type'), __('item'), __('amount_tnd'), __('status'), __('payment_reference'), __('created_at')]);

                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->member?->name,
                        $row->member?->email,
                        $row->type,
                        $row->reservation?->activity?->title ?? $row->subscription?->plan?->name ?? '—',
                        (string) $row->amount,
                        $row->status,
                        $row->payment_reference,
                        $row->created_at?->toDateTimeString() ?? null,
                    ]);
                }
            } elseif (in_array($singleType, ['konnect', 'manual'], true)) {
                $rows = $this->paymentTransactionExportRows($singleType);

                fputcsv($out, [__('transaction_id'), __('user_email'), __('amount'), __('gateway'), __('status'), __('created_at'), __('ip_address'), __('user_agent')]);

                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->transaction_id,
                        $row->user?->email ?? null,
                        (string) $row->amount,
                        $row->payment_gateway,
                        $row->transaction_status,
                        $row->created_at?->toDateTimeString() ?? null,
                        $row->ip_address,
                        $row->user_agent,
                    ]);
                }
            } else {
                fputcsv($out, [__('section'), __('reference'), __('user_or_member'), __('amount'), __('gateway_or_type'), __('status'), __('created_at')]);

                foreach ($types as $type) {
                    $label = $this->getExportTypeOptions()[$type];

                    if ($type === 'loyalty') {
                        foreach ($this->loyaltyExportRows() as $row) {
                            fputcsv($out, [
                                $label,
                                $row->payment_reference,
                                $row->member?->name ?? $row->member?->email ?? '—',
                                (string) $row->amount,
                                $row->type,
                                $row->status,
                                $row->created_at?->toDateTimeString() ?? null,
                            ]);
                        }
                    } else {
                        foreach ($this->paymentTransactionExportRows($type) as $row) {
                            fputcsv($out, [
                                $label,
                                $row->transaction_id,
                                $row->user?->email ?? $row->user?->name ?? '—',
                                (string) $row->amount,
                                $row->payment_gateway,
                                $row->transaction_status,
                                $row->created_at?->toDateTimeString() ?? null,
                            ]);
                        }
                    }
                }
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function exportPdf(): StreamedResponse
    {
        abort_unless(auth()->user()?->isAdmin() ?? false, 404);

        $sections = [];

        foreach ($this->exportTypes as $type) {
            $sections[$type] = $type === 'loyalty'
                ? $this->loyaltyExportRows()
                : $this->paymentTransactionExportRows($type);
        }

        $pdf = Pdf::loadView('pdf.payment-audit', [
            'sections' => $sections,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        $this->closeExportConfirmModal();

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf->output();
        }, 'payment-audit-'.now()->format('YmdHis').'.pdf');
    }

    private function paymentTransactionExportRows(string $type): Collection
    {
        $gatewayKey = $type === 'manual' ? 'manual_admin' : 'konnect';

        return PaymentTransaction::query()
            ->where('payment_gateway', $gatewayKey)
            ->with('user')
            ->orderByDesc('id')
            ->get();
    }

    private function loyaltyExportRows(): Collection
    {
        return Payment::query()
            ->where('driver', 'loyalty')
            ->whereIn('type', ['reservation', 'subscription'])
            ->with(['member', 'reservation.activity', 'subscription.plan'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<string, string>
     */
    private function getExportTypeOptions(): array
    {
        return [
            'konnect' => __('Konnect Gateway'),
            'manual' => __('Dashboard Confirmations'),
            'loyalty' => __('Loyalty Points'),
        ];
    }

    public function render()
    {
        if ($this->activeTab === 'loyalty') {
            return $this->renderLoyaltyTab();
        }

        return $this->renderPaymentTab();
    }

    private function renderLoyaltyTab()
    {
        $query = Payment::query()
            ->where('driver', 'loyalty')
            ->whereIn('type', ['reservation', 'subscription'])
            ->with(['member', 'reservation.activity', 'subscription.plan']);

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->whereHas('member', fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        $loyaltyPayments = $query->orderByDesc('created_at')->paginate($this->perPage);

        return view('livewire.admin.payments.audit-logs', [
            'logs' => collect(),
            'loyaltyPayments' => $loyaltyPayments,
            'gateways' => [],
        ]);
    }

    private function renderPaymentTab()
    {
        $query = $this->basePaymentQuery()->with('user');

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->whereHas('user', fn ($q) => $q->where('email', 'like', $term)->orWhere('name', 'like', $term));
        }

        $logs = $query->orderByDesc('created_at')->paginate($this->perPage);

        return view('livewire.admin.payments.audit-logs', [
            'logs' => $logs,
            'loyaltyPayments' => collect(),
            'gateways' => [],
        ]);
    }

    private function basePaymentQuery()
    {
        $gatewayKey = match ($this->activeTab) {
            'manual' => 'manual_admin',
            default => 'konnect',
        };

        return PaymentTransaction::query()->where('payment_gateway', $gatewayKey);
    }
}
