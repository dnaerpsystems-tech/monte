<?php

class ZatcaInvoiceAPI
{
    private $type;
    private $documentType;
    private $business_id;
    private $invoice = [];
    private $customer = [];
    private $totals = [];
    private $allowance = [];
    private $lineItems = [];
    private $subtotals = [];


    public function setType($type)
    {
        $this->type = $type;
    }

    public function setDocumentType($documentType)
    {
        $this->documentType = $documentType;
    }

    public function setBusinessId($business_id)
    {
        $this->business_id = $business_id;
    }

    public function setInvoiceDetails($invoice)
    {
        $this->invoice = $invoice;
    }

    public function setCustomer($customer)
    {
        $this->customer = $customer;
    }

    public function addLineItem($itemId, $itemName, $itemPrice, $qty, $taxPercentage, $taxCategory, $taxScheme = 'VAT')
    {
        $taxPercentage = is_numeric($taxPercentage) ? $taxPercentage : 0;
        $taxCategory = !empty($taxPercentage) ? 'S' : 'E';

        $totalAmount = $itemPrice * $qty;
        $taxAmount = ($totalAmount * $taxPercentage) / 100;
        $totalAmountWithTax = $totalAmount + $taxAmount;

        $this->lineItems[] = [
            'id' => $itemId,
            'itemName' => $itemName,
            'itemPrice' => number_format($itemPrice, 2, '.', ''),
            'qty' => $qty,
            'totalAmount' => number_format($totalAmount, 2, '.', ''),
            'taxAmount' => number_format($taxAmount, 2, '.', ''),
            'totalAmountWithTax' => number_format($totalAmountWithTax, 2, '.', ''),
            'taxCategory' => $taxCategory,
            'taxPercentage' => $taxPercentage,
            'taxScheme' => $taxScheme
        ];
    }

    public function calculateSubtotals()
    {
        foreach ($this->lineItems as $item) {
            $taxCategory = $item['taxCategory'];
            $taxPercentage = $item['taxPercentage'];

            if (!isset($this->subtotals[$taxPercentage])) {
                $this->subtotals[$taxPercentage] = [
                    "taxCategory" => $taxCategory,
                    "taxPercentage" => $taxPercentage,
                    "totalAmount" => $item['totalAmount'],
                    "totalTaxAmount" => $item['taxAmount']
                ];

                if (!$taxPercentage) {
                    $this->subtotals[$taxPercentage]['taxExemptionReasonCode'] = 'VATEX-SA-29';
                    $this->subtotals[$taxPercentage]['taxExemptionReason'] = 'Financial services mentioned in Article 29 of the VAT Regulations';
                }
            } else {
                $this->subtotals[$taxPercentage]['totalAmount'] += $item['totalAmount'];
                $this->subtotals[$taxPercentage]['totalTaxAmount'] += $item['taxAmount'];
            }
        }
    }

    public function calculateTotals($allowanceTotalAmount = 0)
    {
        $taxAmount = 0;
        $lineExtensionAmount = 0;
        $taxExclusiveAmount = 0;

        foreach ($this->lineItems as $item) {
            $lineExtensionAmount += $item['totalAmount'];
            $taxAmount += $item['taxAmount'];
        }

        $taxAmount = $taxAmount - ($allowanceTotalAmount / $lineExtensionAmount) * $taxAmount;
        $taxExclusiveAmount = $lineExtensionAmount - $allowanceTotalAmount;
        $taxInclusiveAmount = $taxExclusiveAmount + $taxAmount;
        $payableAmount = $taxInclusiveAmount;

        $this->totals = [
            'taxAmount' => number_format($taxAmount, 2, '.', ''),
            'lineExtensionAmount' => number_format($lineExtensionAmount, 2, '.', ''),
            'taxExclusiveAmount' => number_format($taxExclusiveAmount, 2, '.', ''),
            'taxInclusiveAmount' => number_format($taxInclusiveAmount, 2, '.', ''),
            'payableAmount' => number_format($payableAmount, 2, '.', ''),
            'allowanceTotalAmount' => number_format($allowanceTotalAmount, 2, '.', '')
        ];
    }

    public function calculateAllowances()
    {
        if ($this->totals['allowanceTotalAmount'] > 0) {
            foreach ($this->subtotals as $taxPercentage => $subtotal) {
                $allowancePercentage = $this->totals['allowanceTotalAmount'] / $this->totals['lineExtensionAmount'];
                $allowanceAmount = ($subtotal['totalAmount'] * $allowancePercentage);

                $subtotal_without_allowance = $subtotal['totalAmount'] - $allowanceAmount;
                $this->subtotals[$taxPercentage]['totalAmount'] = number_format($subtotal_without_allowance, 2, '.', '');
                $this->subtotals[$taxPercentage]['totalTaxAmount'] = number_format(($subtotal_without_allowance * $subtotal['taxPercentage']) / 100, 2, '.', '');

                $this->allowance[] = [
                    'taxCategory' => $subtotal['taxCategory'],
                    'taxPercentage' => $subtotal['taxPercentage'],
                    'amount' => number_format($allowanceAmount, 2, '.', '')
                ];
            }
        }
    }

    public function prepareData()
    {
        return [
            'type' => $this->type,
            'documentType' => $this->documentType,
            'business_id' => $this->business_id,
            'data' => [
                'invoice' => $this->invoice,
                'customer' => $this->customer,
                'lineItems' => $this->lineItems,
                'totals' => $this->totals,
                'subtotals' => array_values($this->subtotals),
                'allowance' => $this->allowance
            ]
        ];
    }

    public function sendToAPI($endpoint = '', $user_headers = array(), $post_data = array(), $method = "POST")
    {
        set_time_limit(0);
        $curl = curl_init();
        $headers = array(
            'accept: application/json',
            'accept-language: en',
            'accept-version: V2',
            'content-type: application/json'
        );
        if (!empty($user_headers))
            $headers = array_merge($headers, $user_headers);

        curl_setopt_array($curl, array(
            CURLOPT_URL => "$endpoint",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => json_encode($this->prepareData()),
            CURLOPT_HTTPHEADER => $headers
        ));
doLog($this->prepareData());
        $response = curl_exec($curl);
        $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        return $this->handleExceptions(json_decode($response, true));
    }

    public function businessToAPI($endpoint = '', $user_headers = array(), $post_data = array(), $method = "POST")
    {
        set_time_limit(0);
        $curl = curl_init();
        $headers = array(
            'accept: application/json',
            'accept-language: en',
            'accept-version: V2',
            'content-type: application/json'
        );
        if (!empty($user_headers))
            $headers = array_merge($headers, $user_headers);

        curl_setopt_array($curl, array(
            CURLOPT_URL => "$endpoint",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => json_encode($post_data),
            CURLOPT_HTTPHEADER => $headers
        ));

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);

        if ($err) {
            return $err;
            return false;
        } else {
            return $response;
        }
    }

    public function handleExceptions($response)
    {

        $final_response = [];
        if (isset($response['data']['compliance_response'])) {
            $zatca_response = $response['data']['compliance_response'];
            if (is_array($response) && array_key_exists('code', $response)) {
                throw new Exception($response['message']);
            } else if (is_array($response) && array_key_exists('errors', $response)) {
                throw new Exception(
                    implode(
                        ' --- ',
                        array_column(
                            $response['errors'],
                            'message'
                        )
                    )
                );
            } else if (is_array($zatca_response) && array_key_exists('validationResults', $zatca_response)) {
                if (count($zatca_response['validationResults']['errorMessages']) > 0) {
                    throw new Exception(
                        implode(
                            ' --- ',
                            array_column(
                                $zatca_response['validationResults']['errorMessages'],
                                'message'
                            )
                        )
                    );
                }
                if (count($zatca_response['validationResults']['warningMessages']) > 0) {
                    $final_response['warnings'] = implode(
                        ' --- ',
                        array_column(
                            $zatca_response['validationResults']['warningMessages'],
                            'message'
                        )
                    );
                }
            } elseif (!empty($response['data']['errors'])) {
                throw new Exception($response['data']['errors']);
            }
            $final_response['qr_code'] = $response['data']['qrcode'];
            $final_response['cleared_invoice'] = isset($zatca_response['clearedInvoice']) ?? '';
        } elseif (!empty($response['data']['errors'])) {
            $messages = [];
            foreach ($response['data']['errors'] as $errorList) {
                foreach ($errorList as $message) {
                    $messages[] = $message;
                }
            }
            $errorString = implode(" | ", $messages);
            throw new Exception($errorString);
        } else {
            throw new Exception("Error in submitting to Zatca");
        }

        return $final_response;

    }

}

?>
