<?php

namespace App\Services;

use App\Models\Order;
use App\OrderStatus;
use Carbon\CarbonImmutable;

class SalesStatistics
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Aggregate daily created order counts and completed product revenue in WIB (UTC+7).
     *
     * @return array<string, mixed>
     */
    public function summarize(int $days): array
    {
        $period = $days === 30 ? 30 : 7;
        $todayWib = CarbonImmutable::now(self::TIMEZONE)->startOfDay();
        $startWib = $todayWib->subDays($period - 1);
        $endWib = $todayWib->addDay();

        $startUtc = $startWib->utc();
        $endUtc = $endWib->utc();

        $series = [];
        for ($offset = 0; $offset < $period; $offset++) {
            $date = $startWib->addDays($offset);
            $key = $date->format('Y-m-d');
            $series[$key] = [
                'date' => $key,
                'short_label' => $date->format('d/m'),
                'full_label' => $this->formatIndonesianDate($date),
                'orders_count' => 0,
                'revenue' => 0,
            ];
        }

        Order::query()
            ->where('created_at', '>=', $startUtc)
            ->where('created_at', '<', $endUtc)
            ->get(['created_at'])
            ->each(function (Order $order) use (&$series): void {
                $dayKey = $order->created_at->setTimezone(self::TIMEZONE)->format('Y-m-d');
                if (isset($series[$dayKey])) {
                    $series[$dayKey]['orders_count']++;
                }
            });

        Order::query()
            ->where('status', OrderStatus::Selesai->value)
            ->whereNotNull('completed_at')
            ->where('completed_at', '>=', $startUtc)
            ->where('completed_at', '<', $endUtc)
            ->get(['completed_at', 'total', 'shipping_fee'])
            ->each(function (Order $order) use (&$series): void {
                if ($order->completed_at === null) {
                    return;
                }

                $dayKey = $order->completed_at->setTimezone(self::TIMEZONE)->format('Y-m-d');
                if (isset($series[$dayKey])) {
                    $series[$dayKey]['revenue'] += max(0, (int) $order->total - (int) $order->shipping_fee);
                }
            });

        $daysList = array_values($series);
        $totalOrders = array_sum(array_column($daysList, 'orders_count'));
        $totalRevenue = array_sum(array_column($daysList, 'revenue'));
        $peakOrders = max(0, ...array_column($daysList, 'orders_count'));
        $peakRevenue = max(0, ...array_column($daysList, 'revenue'));

        return [
            'period' => $period,
            'timezone_label' => 'WIB (UTC+7)',
            'start_date' => $startWib->format('Y-m-d'),
            'end_date' => $todayWib->format('Y-m-d'),
            'range_label' => $this->formatIndonesianDate($startWib).' – '.$this->formatIndonesianDate($todayWib),
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
            'peak_orders' => $peakOrders,
            'peak_revenue' => $peakRevenue,
            'days' => $daysList,
        ];
    }

    private function formatIndonesianDate(CarbonImmutable $date): string
    {
        $months = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        return $date->format('j').' '.$months[(int) $date->format('n')].' '.$date->format('Y');
    }
}
