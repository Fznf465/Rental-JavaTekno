<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Menyajikan bukti transfer dari disk privat. Hanya admin yang sedang login. */
class PaymentProofController extends Controller
{
    public function __invoke(Payment $payment, PaymentService $payments): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($user && $user->role === 'admin', 403);

        try {
            return $payments->proofResponse($payment);
        } catch (PaymentException) {
            abort(404);
        }
    }
}
