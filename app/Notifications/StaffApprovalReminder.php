<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class StaffApprovalReminder extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nhắc duyệt tài khoản nhân viên đại lý')
            ->greeting('Xin chào Quản lý đại lý,')
            ->line('Đại lý của bạn có nhân viên bán hàng đang chờ duyệt tài khoản.')
            ->action('Xem nhân viên chờ duyệt', route('dealer.sales.index', ['status' => 'pending']))
            ->salutation('Cộng đồng Toyota');
    }
}
