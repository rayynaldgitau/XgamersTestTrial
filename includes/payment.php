<?php
declare(strict_types=1);

/**
 * Payment method abstraction so a live gateway (e.g., M-Pesa Daraja STK Push)
 * can be added without changing checkout flow or order persistence.
 */
interface PaymentMethodInterface
{
    public function getId(): string;

    public function getLabel(): string;

    public function getSummary(): string;

    /**
     * Return structured instructions to display on checkout and order confirmation.
     *
     * @return array{title: string, steps: array<int, string>, note: string}
     */
    public function getInstructions(string $orderNumber, int $totalAmount): array;
}

final class MpesaPaymentMethod implements PaymentMethodInterface
{
    public function getId(): string
    {
        return 'mpesa';
    }

    public function getLabel(): string
    {
        return 'M-Pesa';
    }

    public function getSummary(): string
    {
        return 'Pay via M-Pesa ' . PAYMENT_CONFIG['mpesa']['type'] . ' using your order number as reference.';
    }

    public function getInstructions(string $orderNumber, int $totalAmount): array
    {
        $till = PAYMENT_CONFIG['mpesa']['number'];
        return [
            'title' => 'M-Pesa Payment Instructions',
            'steps' => [
                'Open M-Pesa on your phone and select Lipa na M-Pesa.',
                'Choose ' . PAYMENT_CONFIG['mpesa']['type'] . '.',
                'Enter number: ' . $till . ' (' . PAYMENT_CONFIG['mpesa']['account_name'] . ').',
                'Enter exact amount: ' . format_ksh($totalAmount) . '.',
                'Use reference ' . $orderNumber . ' if prompted, then enter your M-Pesa PIN.',
            ],
            'note' => 'After paying, share your confirmation message on WhatsApp so we dispatch or prepare your order immediately.',
        ];
    }
}

final class PayOnDeliveryPaymentMethod implements PaymentMethodInterface
{
    public function getId(): string
    {
        return 'pay_on_delivery';
    }

    public function getLabel(): string
    {
        return 'Pay on Pick-up or Delivery';
    }

    public function getSummary(): string
    {
        return 'Pay by M-Pesa or cash when you collect at Shop 501 or when our rider arrives.';
    }

    public function getInstructions(string $orderNumber, int $totalAmount): array
    {
        return [
            'title' => 'Pay on Pick-up or Delivery',
            'steps' => [
                'Keep your order number (' . $orderNumber . ') handy.',
                'Total due on handoff: ' . format_ksh($totalAmount) . '.',
                'We accept M-Pesa or cash at Shop 501, Veteran House, or upon Nairobi delivery.',
            ],
            'note' => 'Our team will call or WhatsApp you to confirm stock and handoff timing.',
        ];
    }
}

final class BankTransferPaymentMethod implements PaymentMethodInterface
{
    public function getId(): string
    {
        return 'bank_transfer';
    }

    public function getLabel(): string
    {
        return 'Bank Transfer (EFT / PesaLink)';
    }

    public function getSummary(): string
    {
        return 'Direct transfer to our ' . PAYMENT_CONFIG['bank_transfer']['branch'] . ' business account.';
    }

    public function getInstructions(string $orderNumber, int $totalAmount): array
    {
        $bank = PAYMENT_CONFIG['bank_transfer'];
        return [
            'title' => 'Bank Transfer Instructions',
            'steps' => [
                'Bank: ' . $bank['bank_name'] . ' (' . $bank['branch'] . ').',
                'Account Name: ' . $bank['account_name'] . '.',
                'Account Number: ' . $bank['account_number'] . '.',
                'Amount: ' . format_ksh($totalAmount) . '.',
                'Payment Reference: ' . $orderNumber . '.',
            ],
            'note' => 'Orders paid by bank transfer are dispatched once funds clear (instant via PesaLink).',
        ];
    }
}

/**
 * Return all enabled payment methods keyed by ID.
 *
 * @return array<string, PaymentMethodInterface>
 */
function get_payment_methods(): array
{
    $methods = [];
    if (!empty(PAYMENT_CONFIG['mpesa']['enabled'])) {
        $m = new MpesaPaymentMethod();
        $methods[$m->getId()] = $m;
    }
    if (!empty(PAYMENT_CONFIG['pay_on_delivery']['enabled'])) {
        $m = new PayOnDeliveryPaymentMethod();
        $methods[$m->getId()] = $m;
    }
    if (!empty(PAYMENT_CONFIG['bank_transfer']['enabled'])) {
        $m = new BankTransferPaymentMethod();
        $methods[$m->getId()] = $m;
    }
    return $methods;
}
