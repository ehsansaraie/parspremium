<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PreMadeAccount;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class EmailService
{
    /**
     * Send account details to customer
     */
    public function sendAccountDetails(Order $order, PreMadeAccount $account): void
    {
        try {
            $data = [
                'customer_name' => $order->customer_name,
                'product_name' => $order->productVariant->product->name,
                'username' => $account->username,
                'password' => $account->password,
                'description' => $account->description,
                'order_number' => $order->order_number,
            ];

            // You can create a proper email template later
            $subject = "اطلاعات اکانت شما - سفارش {$order->order_number}";
            $message = $this->prepareAccountEmail($data);

            // For now, we'll just log the email
            Log::debug('Account details email would be sent', [
                'to' => $order->customer_email,
                'subject' => $subject,
                'data' => $data
            ]);

            // TODO: Implement actual email sending
            // Mail::to($order->customer_email)->send(new AccountDetailsMail($data));

        } catch (\Exception $e) {
            Log::error('Error sending account details email', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Prepare account email content
     */
    private function prepareAccountEmail(array $data): string
    {
        return "
        سلام {$data['customer_name']} عزیز،

        سفارش شما با موفقیت پردازش شد.

        اطلاعات اکانت {$data['product_name']}:
        نام کاربری: {$data['username']}
        رمز عبور: {$data['password']}

        توضیحات: {$data['description']}

        شماره سفارش: {$data['order_number']}

        با تشکر
        تیم پشتیبانی
        ";
    }
}
