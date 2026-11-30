<?php

namespace App\Services\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\TransactionType;
use App\Enums\PaymentMethod;
use App\Models\Admin;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;

final class OrderQuery
{
    public function listing(
        Admin $admin, string $search, string $status, string $transactionType,
        string $paymentStatus, string $refundStatus, string $paymentMethod,
    ): Builder {
        $query = Order::query()->select([
            'id', 'order_date', 'title_snapshot', 'buyer_id', 'seller_id', 'transaction_type', 'status', 'total_price',
        ])->with(['buyer:id,name', 'seller:id,name', 'payment:id,order_id,status,payment_method,refund_status',
            'reports' => fn ($reports) => $reports->select('id', 'order_id')->where(fn ($access) => $access
                ->whereNull('handled_by_admin_id')->orWhere('handled_by_admin_id', $admin->id))->orderBy('id'),]);

        if ($status === 'active') {
            $query->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled]);
        } elseif ($status = OrderStatus::tryFrom($status)) {
            $query->where('status', $status);
        }
        if ($type = TransactionType::tryFrom($transactionType)) {
            $query->where('transaction_type', $type);
        }
        $payment = PaymentStatus::tryFrom($paymentStatus);
        $refund = RefundStatus::tryFrom($refundStatus);
        $method = PaymentMethod::tryFrom($paymentMethod);
        if ($payment || $refund || $method) {
            $query->whereHas('payment', fn (Builder $query) => $query
                ->when($payment, fn (Builder $query) => $query->where('status', $payment))
                ->when($method, fn (Builder $query) => $query->where('payment_method', $method))
                ->when($refund, fn (Builder $query) => $query->where('refund_status', $refund)));
        }

        $term = mb_substr(trim($search), 0, 150);
        if ($term !== '') {
            $pattern = '%'.addcslashes($term, '\\%_').'%';
            $query->where(function (Builder $query) use ($term, $pattern): void {
                $query->where('title_snapshot', 'ilike', $pattern)
                    ->orWhereHas('buyer', fn (Builder $buyer) => $buyer->where('name', 'ilike', $pattern))
                    ->orWhereHas('seller', fn (Builder $seller) => $seller->where('name', 'ilike', $pattern));

                // The printed reference includes the order's year in WIB and a zero-padded ID.
                if (preg_match('/^#?(?:ORD-(\d{4})-)?0*([1-9]\d*)$/iD', $term, $parts)
                    && ($id = filter_var($parts[2], FILTER_VALIDATE_INT)) !== false) {
                    $query->orWhere(function (Builder $reference) use ($id, $parts): void {
                        $reference->whereKey($id);
                        if ($parts[1] !== '') {
                            $reference->whereRaw("EXTRACT(YEAR FROM order_date AT TIME ZONE 'Asia/Jakarta') = ?", [(int) $parts[1]]);
                        }
                    });
                }
            });
        }

        return $query;
    }
}
