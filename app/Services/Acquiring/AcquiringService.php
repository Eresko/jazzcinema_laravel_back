<?php

namespace App\Services\Acquiring;


use Carbon\Carbon;

use App\Services\Export\CursService;
use App\Dto\Transaction\TransactionDto;
use App\Dto\Transaction\TransactionCheckDto;

class AcquiringService
{

    public function __construct(protected CursService $cursService)
    {
    }

    /**
     * @param int $amount
     * @param int $orderId
     * @param string $description
     * @param int $performanceId
     * @return TransactionDto
     */
    public function createPaid(int $amount,int $orderId,string $description,int $performanceId,array $receipt,bool $isDev):TransactionDto
    {
        $url = $isDev ? config('services.dev_url') : config('services.success_url');
        $urlSuccess = $url . $performanceId . '?reservation=' . $orderId;
        $urlFalse = $url . $performanceId . '?fail=1&' . 'reservation=' . $orderId;
        $playLoad = [
            'TerminalKey' => config('services.t_bank.key'),
            'Amount' => $amount,
            'OrderId' => $orderId,
            'Description' => preg_replace("/\s+/", "",$description),
            'Password' => config('services.t_bank.password'),
            'PayType' => 'O',
            'NotificationURL' => config('services.notification_url'),
            'SuccessURL' => $urlSuccess,
            'FailURL' => $urlFalse
        ];
        ksort($playLoad);
        $string = implode('', $playLoad);
        $utf8String = mb_convert_encoding($string, 'UTF-8', mb_detect_encoding($string, 'UTF-8, ISO-8859-1', true));
        $hashed_string = hash('sha256', $utf8String);

        $playLoad = [
            'TerminalKey' => config('services.t_bank.key'),
            'Amount' => $amount,
            'OrderId' => $orderId,
            'Description' => preg_replace("/\s+/", "", $description),
            'Token' => $hashed_string,
//            'Password' => config('services.t_bank.password'),
            'PayType' => 'O',
            'NotificationURL' => config('services.notification_url'),
            'SuccessURL' => $urlSuccess,
            'FailURL' => $urlFalse,
//            'DATA' => [
//                'Phone' => '89128060555'
//            ],
            'Receipt' => $receipt
        ];
      //  file_put_contents(storage_path().'/A_CHECK.log', print_r($playLoad, true ), FILE_APPEND | LOCK_EX); // вывод информации

        // $result = $this->cursService->post('https://rest-api-test.tinkoff.ru/v2/Init', $playLoad);
        $res = $resultJson = $this->cursService->post(config('services.t_bank.terminal_url').'Init', $playLoad);
        file_put_contents(storage_path().'/A_CHECK_2.log', print_r($res, true ), FILE_APPEND | LOCK_EX); // вывод информации
        $result = json_decode($resultJson, true);
        file_put_contents(storage_path().'/A_CHECK.log', print_r([config('services.t_bank.terminal_url').'Init',$playLoad,$result], true ), FILE_APPEND | LOCK_EX); // вывод информации
        return new TransactionDto(
            $result['Status'],
            $result['PaymentId'],
            $result['OrderId'],
            $result['Amount'],
            $result['PaymentURL']
            );
    }


    public function checkPaid(int $paymentId) {
        $playLoad = [
            'TerminalKey' => config('services.t_bank.key'),
            'PaymentId' => $paymentId,
            'Password' => config('services.t_bank.password'),
        ];
        ksort($playLoad);
        $string = implode('', $playLoad);
        $utf8String = mb_convert_encoding($string, 'UTF-8', mb_detect_encoding($string, 'UTF-8, ISO-8859-1', true));
        $hashed_string = hash('sha256', $utf8String);

        $playLoad = [
            'TerminalKey' => config('services.t_bank.key'),
            'PaymentId' => $paymentId,
            'Password' => config('services.t_bank.password'),
            'Token' => $hashed_string,
        ];
        $resultJson = $this->cursService->post(config('services.t_bank.terminal_url').'GetState', $playLoad);
        $result = json_decode($resultJson, true);
       

        return new TransactionCheckDto(
            $result['Status'],
            $result['PaymentId'],
            $result['OrderId'],
            $result['Amount']
        );
    }
}