<?php

namespace App\Services\Auth;

use App\Services\Notification\NotificationTelegramService;
use Carbon\Carbon;

/**
 *  Сервис автоизации по звонку запрос баланса
 */
class GetBalanceAuthRingService   {


    /**
     * @return void
     */

    public function run():void {

        $res = $this->get();
        $message = "😉 СЕРВИС АВТОРИЗАЦИИ ПО ЗВОНКУ \n\n" .
            "💵 Баланс : ".$res->balance . "\n".
            "⏰ Время  : ". Carbon::now()->format('d.m.Y H:i');
        app(NotificationTelegramService::class)->sendMessage($message);

    }

    /**
     * @return array
     */
    private function get() {
        $url = config('services.telephone_ip.url').'authcalls/'.config('services.telephone_ip.token').'/get_balance/';
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER,true);
        $out = curl_exec($curl);
        curl_close($curl);
        $out = json_decode($out);
        if (!empty($out->data)) {
            return $out->data;
        }
        return ['error' => $out->error];
    }
}