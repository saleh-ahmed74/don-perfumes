<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Cache;

class WhatsAppOrderMessageService
{
    /** @var array<string, string> */
    private const DEFAULT_TEMPLATES = [
        'pending' => 'مرحباً {customer_name}، استلمنا طلبك رقم {order_number} وهو قيد المراجعة. إجمالي الطلب {total} ج.م.',
        'confirmed' => 'مرحباً {customer_name}، تم تأكيد طلبك رقم {order_number}. سنوافيك بتحديث عند الشحن.',
        'shipped' => 'مرحباً {customer_name}، تم شحن طلبك رقم {order_number} وهو في الطريق إليك.',
        'delivered' => 'مرحباً {customer_name}، تم تسليم طلبك رقم {order_number}. شكراً لاختيارك Don Perfumes.',
        'cancelled' => 'مرحباً {customer_name}، تم إلغاء طلبك رقم {order_number}. تواصل معنا إذا احتجت إلى المساعدة.',
        'rejected' => 'مرحباً {customer_name}، تعذر قبول طلبك رقم {order_number}. تواصل معنا لمعرفة التفاصيل.',
        'return_requested' => 'مرحباً {customer_name}، استلمنا طلب الإرجاع الخاص بالطلب {order_number} وسنراجعه قريباً.',
        'returned' => 'مرحباً {customer_name}، اكتمل إرجاع الطلب {order_number}. شكراً لتواصلك معنا.',
    ];

    /** @return array<string, string> */
    public function defaults(): array
    {
        return self::DEFAULT_TEMPLATES;
    }

    /** @return array<string, string> */
    public function templates(): array
    {
        return Cache::remember('store.whatsapp.order-templates', now()->addMinutes(5), function (): array {
            $saved = StoreSetting::query()->where('group', 'whatsapp_messages')->pluck('value', 'key')->all();

            return array_replace(self::DEFAULT_TEMPLATES, array_filter($saved, 'is_string'));
        });
    }

    public function forgetCachedTemplates(): void
    {
        Cache::forget('store.whatsapp.order-templates');
    }

    public function url(Order $order): string
    {
        $templates = $this->templates();
        $template = $templates[$order->status] ?? $templates['pending'];
        $message = strtr($template, [
            '{customer_name}' => $order->customer_name,
            '{order_number}' => $order->number,
            '{status}' => $order->status,
            '{total}' => number_format((float) $order->total, 2),
        ]);

        return app(StoreSettingsService::class)->whatsappUrl($order->phone, $message) ?: '';
    }
}
