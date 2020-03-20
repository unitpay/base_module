<?php

class UnitPay
{
    private $event;

    /** @var UnitPayModel */
    private $unitPayModel;

    /** @var array */
    private $params;

    public function __construct(UnitPayEvent $event)
    {
        $this->event = $event;
        $this->unitPayModel = UnitPayModel::getInstance();
    }

    public function getResult()
    {
        $request = $_GET;

        if (empty($request['method'])
            || empty($request['params'])
            || !is_array($request['params'])
        )
        {
            return $this->getResponseError('Invalid request');
        }

        $method = $request['method'];
        $this->params = $request['params'];
        if ($this->params['signature'] != $this->getSha256SignatureByMethodAndParams($method, $this->params, Config::SECRET_KEY)) {
            return $this->getResponseError('Incorrect digital signature');
        }

        switch ($method) {
            case 'check':
                return $this->doCheck();
            case 'pay':
                return $this->doPay();
            default:
                return $this->getResponseError($method . ' is not supported');
        }
    }

    private function doCheck()
    {
        if ($record = $this->unitPayModel->getPaymentByUnitpayId($this->params['unitpayId'])) {
            return $this->createResponseForPayment($record);
        }

        $itemsCount = floor($this->params['sum'] / Config::ITEM_PRICE);

        if ($itemsCount <= 0) {
            return $this->getResponseError('Суммы ' . $this->params['sum'] . ' руб. не достаточно для оплаты товара ' .
                'стоимостью ' . Config::ITEM_PRICE . ' руб.');
        }

        if ($this->params['test'] == '1' && !Config::ALLOW_TEST_PAYMENTS) {
            return $this->getResponseSuccess('Test payment received successfully');
        }

        if (!$this->unitPayModel->createPayment(
            $this->params['unitpayId'],
            $this->params['account'],
            $this->params['sum'],
            $itemsCount
        )) {
            return $this->getResponseError('Unable to create payment database');
        }

        $checkResult = $this->event->check($this->params);
        if ($checkResult !== true) {
            return $this->getResponseError($checkResult);
        }

        return $this->createResponseForPayment($this->unitPayModel->getPaymentByUnitpayId($this->params['unitpayId']));
    }

    private function doPay()
    {
        $payment = $this->unitPayModel->getPaymentByUnitpayId($this->params['unitpayId']);

        if ($payment && $payment->status == 1) {
            return $this->getResponseSuccess('Payment has already been paid');
        }

        if ($this->params['test'] == '1' && !Config::ALLOW_TEST_PAYMENTS) {
            return $this->getResponseSuccess('Test payment received successfully');
        }

        if (!$this->unitPayModel->confirmPaymentByUnitpayId($this->params['unitpayId'])) {
            return $this->getResponseError('Unable to confirm payment database');
        }

        $this->event->pay($this->params);

        return $this->getResponseSuccess('PAY is successful');
    }

    private function getResponseSuccess($message)
    {
        return json_encode(array(
            "jsonrpc" => "2.0",
            "result" => array(
                "message" => $message
            ),
            'id' => 1,
        ));
    }

    private function getResponseError($message)
    {
        return json_encode(array(
            "jsonrpc" => "2.0",
            "error" => array(
                "code" => -32000,
                "message" => $message
            ),
            'id' => 1
        ));
    }


    private function createResponseForPayment($payment)
    {
        return json_encode(array(
            "jsonrpc" => "2.0",
            "result" => array(
                'message'      => 'CHECK is successful',
                'createdAt'    => $payment->dateCreate,
                'completedAt'  => $payment->dateComplete,
                'unitpayId'    => $payment->unitpayId,
                'account'      => $payment->account,
                'sum'          => $payment->sum,
                'itemsCount'   => $payment->itemsCount,
                'status'       => $payment->status ? 'complete' : 'incomplete'
            ),
            'id' => 1,
        ));
    }

    /**
     * @param $method
     * @param array $params
     * @param $secretKey
     * @return string
     */
    private function getSha256SignatureByMethodAndParams($method, array $params, $secretKey)
    {
        $delimiter = '{up}';
        ksort($params);
        unset($params['sign']);
        unset($params['signature']);

        return hash('sha256', $method.$delimiter.join($delimiter, $params).$delimiter.$secretKey);
    }
}
