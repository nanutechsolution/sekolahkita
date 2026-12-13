<?php

namespace App\Filament\Widgets;

use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Teacher;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SekolahKitaStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $user = auth()->user();

        $students = Student::query()->where('status', StudentStatus::Active->value)->count();
        $arrearsQuery = Invoice::query()->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->whereRaw('amount - discount_amount > amount_paid');
        $arrears = (clone $arrearsQuery)->count();
        $arrearsAmount = (float) (clone $arrearsQuery)->selectRaw('SUM(amount - discount_amount - amount_paid) as total')->value('total');
        $paidThisMonth = (float) Payment::query()->where('status', 'paid')
            ->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)->sum('amount');
        $teachers = Teacher::query()->count();

        $stats = [
            Stat::make('Siswa Aktif', $students)
                ->description('Di sekolah/yayasan Anda')
                ->color('success'),
            Stat::make('Tunggakan SPP', $arrears.' tagihan')
                ->description('Rp'.number_format($arrearsAmount, 0, ',', '.').' belum lunas')
                ->color($arrears > 0 ? 'danger' : 'success'),
            Stat::make('Penerimaan Bulan Ini', 'Rp'.number_format($paidThisMonth, 0, ',', '.'))
                ->color('primary'),
            Stat::make('Guru', $teachers),
        ];

        if ($user?->foundation_id && $user->foundation && ! $user->isSuperAdmin()) {
            $subscription = $user->foundation->subscription;
            if ($subscription) {
                $label = $subscription->status->label();
                $end = $subscription->trial_ends_at ?? $subscription->current_period_end;
                $stats[] = Stat::make('Langganan', $label)
                    ->description($end ? 'Berakhir '.$end->translatedFormat('d M Y') : 'Tanpa batas')
                    ->color($subscription->isUsableNow() ? 'success' : 'danger');
            }
        }

        return $stats;
    }
}
