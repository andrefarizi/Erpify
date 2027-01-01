<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email pengingat untuk pelanggan yang fakturnya lewat jatuh tempo. */
class PaymentReminder extends Notification
{
    /** @param list<object{number: string, due: string, rest: float}> $bills */
    public function __construct(private readonly string $company, private readonly string $customer, private readonly array $bills) {}

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $mail = (new MailMessage)->subject("Pengingat pembayaran dari $this->company")->greeting("Halo, $this->customer")->line('Faktur berikut sudah lewat jatuh tempo:');
        foreach ($this->bills as $bill) {
            $mail->line("$bill->number, jatuh tempo ".tanggal($bill->due).', sisa '.rupiah($bill->rest));
        }

        return $mail->line('Jumlahnya '.rupiah(array_sum(array_column($this->bills, 'rest'))).'. Abaikan email ini kalau sudah dibayar.')->salutation($this->company);
    }
}
