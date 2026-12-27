<?php

namespace App\Services;

use App\Models\SmsLog;

class SmsService
{
    // $logText: লগে যা সংরক্ষণ হবে (পাসওয়ার্ড লুকিয়ে)। না দিলে $message-ই যাবে।
    // SMS ব্যর্থ হলে মূল কাজ (ভর্তি ইত্যাদি) কখনো থামবে না, তাই কখনো exception ছোঁড়ে না।
    public static function send(string $to, string $message, string $event, ?string $logText = null): void
    {
        try {
            $log = SmsLog::create([
                'to'      => $to,
                'message' => $logText ?? $message,
                'event'   => $event,
                'status'  => 'logged',
            ]);

            $driver = config('services.sms.driver', 'log');
            if ($driver === 'log') {
                return; // এখন শুধু লগ; আসল provider পরে এখানে বসবে
            }

            $log->update(['status' => 'failed', 'error' => "'{$driver}' ড্রাইভার এখনো তৈরি হয়নি"]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}