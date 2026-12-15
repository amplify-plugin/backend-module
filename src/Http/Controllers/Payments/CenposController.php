<?php

namespace Amplify\System\Backend\Http\Controllers\Payments;

use Amplify\System\Backend\Models\CustomerCreditCard;
use Amplify\System\Payment\CenPos\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CenposController extends Controller
{
    public function getCards(Request $request)
    {
        $request->validate([
            'customer_code' => 'required',
            'customer_email' => 'required|email',
        ]);

        try {
            if (config('amplify.client_code') == 'ACP') {
                $cardList = $this->getCreditCards($request->customer_code);
            } else {
                $cardList = (new PaymentService)->getCards($request->customer_code, $request->customer_email);
            }

            return response()->json([
                'card_list' => $cardList,
            ], 200);
        } catch (\Throwable $th) {
            return $this->failedResponse($th, 'Unable to load saved cards.');
        }
    }

    public function addCard(Request $request)
    {
        $payload = $request->validate([
            'customer_number' => 'required',
            'customer_email' => 'required',

            'name' => 'required',
            'number' => 'required',
            'expiry' => 'required',
            'cvc' => 'required|numeric',

            'billing_address' => 'required',
            'zip_code' => 'required',
        ]);

        $payload['expiry'] = str_replace(' / ', '', $payload['expiry']);

        try {
            if (config('amplify.client_code') == 'ACP') {
                $res = $this->addCreditCard($payload);
            } else {
                $res = (new PaymentService)->addCard($payload);
            }

            if (($res['Result'] ?? null) == 0 && isset($res['CenposToken'])) {
                return response()->json(['card_token' => $res['CenposToken']], 200);
            }

            return $this->failedResponse(
                new \RuntimeException($this->safeGatewayMessage($res['CenposMessage'] ?? $res['message'] ?? null)),
                'Unable to save the card.'
            );
        } catch (\Throwable $th) {
            return $this->failedResponse($th, 'Unable to save the card.');
        }
    }

    private function failedResponse(\Throwable $exception, string $message): JsonResponse
    {
        $reference = (string) Str::uuid();

        Log::error($message, [
            'reference' => $reference,
            'exception' => $exception::class,
            'at' => $exception->getFile().':'.$exception->getLine(),
            'reason' => $this->safeGatewayMessage($exception->getMessage()),
        ]);

        return response()->json([
            'message' => $message,
            'reference' => $reference,
        ], 500);
    }

    private function safeGatewayMessage(mixed $message): string
    {
        $message = is_scalar($message) ? trim((string) $message) : '';
        $hasCardNumber = preg_match('/\d(?:[ -]*\d){11,}/', $message) === 1;

        if ($message === '' || strlen($message) > 300 || $hasCardNumber) {
            return 'Card request could not be completed.';
        }

        return $message;
    }

    public function getCreditCards($customer_code)
    {
        return CustomerCreditCard::where('customer_number', $customer_code)
            ->get()
            ->map(function ($card) {
                return [
                    'CustomerNumber' => $card->customer_number,
                    'NameOnCard' => $card->name,
                    'TokenID' => $card->id,
                    'LastFourOfCard' => (string) $card->last_four,
                    'CustomerBillingAddress' => $card->billing_address,
                    'CustomerMailAddress' => $card->customer_email,
                    'CustomerZipcode' => $card->zip_code,
                    'CardType' => 'VISA',
                    'CardexpirationDate' => $card->expiry,
                    'Customeremailaddress' => $card->customer_email,
                ];
            });
    }

    public function addCreditCard($card)
    {
        $digits = preg_replace('/\D/', '', (string) ($card['number'] ?? '')) ?? '';

        if (strlen($digits) < 12 || strlen($digits) > 19) {
            abort(422, 'Card number is not valid.');
        }

        $fingerprint = hash_hmac('sha256', $digits, (string) config('app.key'));

        $existingCard = CustomerCreditCard::where([
            'customer_number' => $card['customer_number'],
            'number_hash' => $fingerprint,
        ])->first();

        if ($existingCard) {
            return [
                'Result' => 0,
                'CenposToken' => $existingCard->id,
                'CenposMessage' => 'Payment successfull.',
            ];
        }

        $creditCard = CustomerCreditCard::create([
            'customer_number' => $card['customer_number'],
            'name' => $card['name'],
            'number' => '',
            'number_hash' => $fingerprint,
            'last_four' => substr($digits, -4),
            'expiry' => $card['expiry'],
            'cvc' => '',
            'customer_email' => $card['customer_email'],
            'billing_address' => $card['billing_address'],
            'zip_code' => $card['zip_code'],
        ]);

        return [
            'Result' => 0,
            'CenposToken' => $creditCard->id,
            'CenposMessage' => 'Payment successfull.',
        ];
    }
}
