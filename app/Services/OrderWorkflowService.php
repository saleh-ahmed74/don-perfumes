<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    private const TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled', 'rejected'],
        'confirmed' => ['shipped', 'cancelled', 'rejected'],
        'shipped' => ['delivered', 'cancelled', 'rejected'],
        'delivered' => ['cancelled', 'rejected', 'return_requested'],
        'return_requested' => ['delivered', 'returned'],
        'cancelled' => [], 'rejected' => [], 'returned' => [],
    ];

    public function transition(Order $order, string $toStatus, ?string $reason, ?int $actorId): void
    {
        if (! in_array($toStatus, self::TRANSITIONS[$order->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'انتقال الحالة غير صالح.']);
        }
        if ($toStatus === 'confirmed' && $order->payment_method !== 'cod' && $order->payment_status !== 'paid') {
            throw ValidationException::withMessages(['status' => 'اعتمد الدفع الإلكتروني قبل تأكيد الطلب.']);
        }

        DB::transaction(function () use ($order, $toStatus, $reason, $actorId): void {
            $previous = $order->status;
            $order->update(['status' => $toStatus]);
            $order->statusHistory()->create(['actor_id' => $actorId, 'from_status' => $previous, 'to_status' => $toStatus, 'reason' => $reason]);
            AdminAuditLog::create(['actor_id' => $actorId, 'entity_type' => 'order', 'entity_id' => $order->id, 'action' => 'status_changed', 'changed_fields' => ['status']]);
        });
    }

    public function updatePayment(Order $order, string $toStatus, ?string $reason, ?int $actorId): void
    {
        if (! in_array($toStatus, ['unpaid', 'awaiting_review', 'paid', 'rejected'], true)) {
            throw ValidationException::withMessages(['payment' => 'حالة الدفع غير صالحة.']);
        }
        if ($toStatus === 'paid' && $order->payment_method === 'cod' && $order->status !== 'delivered') {
            throw ValidationException::withMessages(['payment' => 'يتم تسجيل دفع الطلب النقدي بعد التسليم فقط.']);
        }

        DB::transaction(function () use ($order, $toStatus, $reason, $actorId): void {
            $previous = $order->payment_status;
            $order->update(['payment_status' => $toStatus]);
            $order->paymentHistory()->create(['actor_id' => $actorId, 'from_status' => $previous, 'to_status' => $toStatus, 'reason' => $reason]);
            AdminAuditLog::create(['actor_id' => $actorId, 'entity_type' => 'order', 'entity_id' => $order->id, 'action' => 'payment_changed', 'changed_fields' => ['payment_status']]);
        });
    }
}
