<?php

namespace App\Services;

use App\AuditAction;
use App\Models\AuditLog;
use App\OrderStatus;
use App\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

class AuditHistory
{
    /** @param array{actor?: ?string, action?: ?string, from?: ?string, until?: ?string, page?: int|string} $filters
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function listing(array $filters): LengthAwarePaginator
    {
        $query = AuditLog::query();
        if (isset($filters['actor']) && $filters['actor'] !== '') {
            $actor = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['actor']).'%';
            $query->whereRaw("actor_username LIKE ? ESCAPE '!'", [$actor]);
        }
        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }
        if (! empty($filters['from'])) {
            $query->where('created_at', '>=', CarbonImmutable::createFromFormat('!Y-m-d', $filters['from'], 'Asia/Jakarta')->utc());
        }
        if (! empty($filters['until'])) {
            $query->where('created_at', '<', CarbonImmutable::createFromFormat('!Y-m-d', $filters['until'], 'Asia/Jakarta')->addDay()->utc());
        }
        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / 20));
        $page = min((int) ($filters['page'] ?? 1), $lastPage);

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20, ['*'], 'page', $page, $total)
            ->appends($filters)->through(fn (AuditLog $log): array => $this->present($log));
    }

    /** @return array<string, mixed> */
    public function present(AuditLog $log): array
    {
        $time = $log->created_at->setTimezone('Asia/Jakarta');

        return [
            'id' => $log->id,
            'action' => $log->action->label(),
            'actor_username' => $log->actor_username !== '' ? $log->actor_username : 'Tidak diisi',
            'actor_role' => UserRole::tryFrom($log->actor_role)?->label() ?? match ($log->actor_role) {
                'sistem' => 'Sistem',
                'pengunjung' => 'Pengunjung',
                default => 'Tidak diketahui',
            },
            'unverified_login' => $log->action === AuditAction::LoginFailed,
            'target_label' => $log->target_label,
            'target_id' => $log->target_id,
            'target_type' => match ($log->target_type) {
                'user' => 'Akun',
                'store_settings' => 'Pengaturan warung',
                'order' => 'Pesanan',
                'product' => 'Produk',
                default => null,
            },
            'ip_address' => $log->ip_address,
            'time' => $time->format('d/m/Y H:i:s').' WIB',
            'time_iso' => $time->toIso8601String(),
            'details' => $this->metadata($log),
        ];
    }

    /** @return array<string, string> */
    private function metadata(AuditLog $log): array
    {
        $metadata = is_array($log->metadata) ? $log->metadata : [];

        return match ($log->action) {
            AuditAction::SessionRevoked, AuditAction::SessionOthersRevoked => isset($metadata['count']) && is_int($metadata['count']) && $metadata['count'] >= 0
                ? ['Jumlah sesi diakhiri' => number_format($metadata['count'], 0, ',', '.').' sesi'] : [],
            AuditAction::CustomerBlocked => isset($metadata['reason']) && is_string($metadata['reason'])
                ? ['Alasan blokir' => mb_substr($metadata['reason'], 0, 255)] : [],
            AuditAction::LoginFailed => match ($metadata['reason'] ?? null) {
                'rate_limited' => ['Penyebab' => 'Batas percobaan login terlampaui'],
                'invalid_credentials' => ['Penyebab' => 'Kredensial tidak cocok'],
                default => [],
            },
            AuditAction::SettingsUpdated => $this->settingsMetadata($metadata),
            AuditAction::OrderCreated => $this->orderCreatedMetadata($metadata),
            AuditAction::OrderProofUploaded,
            AuditAction::OrderVerified,
            AuditAction::OrderRejected,
            AuditAction::OrderShipped,
            AuditAction::OrderCompleted,
            AuditAction::OrderExpired => $this->orderTransitionMetadata($metadata),
            default => [],
        };
    }

    /** @param array<string, mixed> $metadata
     * @return array<string, string>
     */
    private function orderCreatedMetadata(array $metadata): array
    {
        $details = [];
        if (isset($metadata['status']) && is_string($metadata['status'])) {
            $details['Status'] = OrderStatus::tryFrom($metadata['status'])?->label() ?? $metadata['status'];
        }
        if (isset($metadata['total']) && is_int($metadata['total']) && $metadata['total'] >= 0) {
            $details['Total'] = 'Rp'.number_format($metadata['total'], 0, ',', '.');
        }
        if (isset($metadata['item_count']) && is_int($metadata['item_count']) && $metadata['item_count'] > 0) {
            $details['Jumlah item'] = number_format($metadata['item_count'], 0, ',', '.');
        }

        return $details;
    }

    /** @param array<string, mixed> $metadata
     * @return array<string, string>
     */
    private function orderTransitionMetadata(array $metadata): array
    {
        $details = [];
        if (isset($metadata['from']) && is_string($metadata['from'])) {
            $details['Status asal'] = OrderStatus::tryFrom($metadata['from'])?->label() ?? $metadata['from'];
        }
        if (isset($metadata['to']) && is_string($metadata['to'])) {
            $details['Status tujuan'] = OrderStatus::tryFrom($metadata['to'])?->label() ?? $metadata['to'];
        }
        if (isset($metadata['reason']) && is_string($metadata['reason']) && $metadata['reason'] !== '') {
            $details['Alasan penolakan'] = mb_substr($metadata['reason'], 0, 200);
        }

        return $details;
    }

    /** @param array<string, mixed> $metadata
     * @return array<string, string>
     */
    private function settingsMetadata(array $metadata): array
    {
        $details = [];
        foreach (['previous_shipping_fee' => 'Ongkir sebelumnya', 'shipping_fee' => 'Ongkir baru'] as $key => $label) {
            if (isset($metadata[$key]) && is_int($metadata[$key]) && $metadata[$key] >= 0 && $metadata[$key] <= 4294967295) {
                $details[$label] = 'Rp'.number_format($metadata[$key], 0, ',', '.');
            }
        }
        if (isset($metadata['qris_changed']) && is_bool($metadata['qris_changed'])) {
            $details['QRIS'] = $metadata['qris_changed'] ? 'Gambar diganti' : 'Gambar tetap';
        }

        return $details;
    }
}
