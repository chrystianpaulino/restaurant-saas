<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Kiosk;

use App\Domain\Payment\Services\PaymentService;
use App\Domain\Payment\Services\WebhookProcessorService;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Helpers\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly WebhookProcessorService $webhookProcessor,
    ) {}

    public function initiatePinpadPayment(Request $request, int $orderId): JsonResponse
    {
        $tenant = TenantContext::require();
        $order  = Order::where('tenant_id', $tenant->id)->findOrFail($orderId);

        if (config('app.all_payment_success')) {
            return response()->json([
                'data' => [
                    'transaction_id' => 'bypass-' . $order->id,
                    'status'         => 'approved',
                    'message'        => 'Pagamento aprovado automaticamente (modo dev).',
                ],
                'message' => 'Pagamento na maquininha aprovado.',
            ]);
        }

        // In production: integrate with pinpad/TEF SDK here.
        return response()->json([
            'data' => [
                'transaction_id' => 'pending-' . $order->id,
                'status'         => 'waiting',
                'message'        => 'Insira ou aproxime o cartao na maquininha.',
            ],
            'message' => 'Aguardando pagamento na maquininha.',
        ]);
    }

    public function initiatePixPayment(Request $request, int $orderId): JsonResponse
    {
        $tenant = TenantContext::require();
        $order  = Order::where('tenant_id', $tenant->id)->findOrFail($orderId);

        $result = $this->paymentService->initiatePixPayment(
            orderId: $order->id,
            tenantId: $tenant->id,
            amount: (string) $order->total_amount,
            customerName: $order->customer_name,
        );

        if (isset($result['error'])) {
            return response()->json([
                'message' => 'Payment initiation failed.',
                'error'   => $result['error'],
            ], 422);
        }

        return response()->json([
            'data' => [
                'payment_id'         => $result['payment_id'],
                'pix_qr_code'        => $result['pix_qr_code'],
                'pix_qr_code_base64' => $result['pix_qr_code_base64'],
                'expires_at'         => $result['expires_at'],
            ],
            'message' => 'PIX payment initiated. Scan the QR code to pay.',
        ]);
    }

    public function checkStatus(int $orderId): JsonResponse
    {
        $tenant = TenantContext::require();

        Order::where('tenant_id', $tenant->id)->findOrFail($orderId);

        $result = $this->paymentService->checkPaymentStatus($orderId);

        return response()->json([
            'data' => $result,
        ]);
    }

    public function webhook(Request $request, string $gateway): JsonResponse
    {
        try {
            $this->webhookProcessor->process($gateway, $request);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            // Re-throw auth failures - do not swallow them
            throw $e;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            // Re-throw 4xx errors (abort(401), abort(403)) from signature validation
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Webhook processing error', [
                'gateway' => $gateway,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
        }

        return response()->json(['status' => 'ok']);
    }
}
