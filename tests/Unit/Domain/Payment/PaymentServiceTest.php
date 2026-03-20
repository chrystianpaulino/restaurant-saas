<?php

namespace Tests\Unit\Domain\Payment;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use App\Domain\Payment\DTOs\InitiatePaymentDTO;
use App\Domain\Payment\DTOs\PaymentResultDTO;
use App\Domain\Payment\Events\PaymentReceived;
use App\Domain\Payment\Repositories\PaymentRepositoryInterface;
use App\Domain\Payment\Services\PaymentService;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    private PaymentRepositoryInterface|Mockery\MockInterface $repository;
    private PaymentGatewayInterface|Mockery\MockInterface $gateway;
    private PaymentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(PaymentRepositoryInterface::class);
        $this->gateway    = Mockery::mock(PaymentGatewayInterface::class);

        $this->gateway->shouldReceive('supports')->with('pix')->andReturn(true)->byDefault();
        $this->gateway->shouldReceive('identifier')->andReturn('pix_mercadopago')->byDefault();

        $this->service = new PaymentService($this->repository, [$this->gateway]);
    }

    public function test_initiate_pix_payment_creates_payment_record(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $payment = Mockery::mock(Payment::class)->makePartial();
        $payment->id = 1;
        $payment->shouldReceive('update')->once();

        $this->repository->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function (array $data) {
                return $data['order_id'] === 10
                    && $data['tenant_id'] === 1
                    && $data['gateway'] === 'pix_mercadopago'
                    && $data['method'] === 'pix'
                    && $data['status'] === 'pending';
            }))
            ->andReturn($payment);

        $result = PaymentResultDTO::success(
            status: 'pending',
            gatewayTransactionId: 'TX-123',
            pixQrCode: 'qr-code-string',
            pixQrCodeBase64: 'base64-string',
            rawResponse: ['id' => 'TX-123'],
        );

        $this->gateway->shouldReceive('initiate')
            ->once()
            ->with(Mockery::type(InitiatePaymentDTO::class))
            ->andReturn($result);

        $response = $this->service->initiatePixPayment(10, 1, '50.00', 'John');

        $this->assertEquals(1, $response['payment_id']);
        $this->assertEquals('qr-code-string', $response['pix_qr_code']);
        $this->assertEquals('base64-string', $response['pix_qr_code_base64']);
    }

    public function test_initiate_pix_payment_throws_when_no_gateway_supports_method(): void
    {
        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('supports')->with('pix')->andReturn(false);

        $service = new PaymentService($this->repository, [$gateway]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('No payment gateway found that supports method: pix');

        $service->initiatePixPayment(10, 1, 50.0, 'John');
    }

    public function test_check_payment_status_returns_paid_when_already_paid(): void
    {
        $payment = Mockery::mock(Payment::class)->makePartial();
        $payment->status  = PaymentStatus::Paid;
        $payment->paid_at = now();
        $payment->shouldReceive('isPaid')->andReturn(true);

        $this->repository->shouldReceive('findByOrderId')->with(10)->once()->andReturn($payment);

        $this->gateway->shouldNotReceive('queryStatus');

        $result = $this->service->checkPaymentStatus(10);

        $this->assertEquals('paid', $result['status']);
        $this->assertNotNull($result['paid_at']);
    }

    public function test_check_payment_status_returns_not_found_when_no_payment(): void
    {
        $this->repository->shouldReceive('findByOrderId')->with(10)->once()->andReturn(null);

        $result = $this->service->checkPaymentStatus(10);

        $this->assertEquals('no_payment', $result['status']);
        $this->assertNull($result['paid_at']);
    }

    public function test_process_webhook_is_idempotent_when_payment_already_paid(): void
    {
        $webhookResult = new PaymentResultDTO(
            status: 'paid',
            gatewayTransactionId: 'TX-123',
            rawResponse: ['status' => 'approved'],
        );

        $this->gateway->shouldReceive('processWebhook')
            ->once()
            ->with(['action' => 'payment.updated'])
            ->andReturn($webhookResult);

        $payment = Mockery::mock(Payment::class)->makePartial();
        $payment->id       = 1;
        $payment->order_id = 10;
        $payment->shouldReceive('isPaid')->andReturn(true);

        // Repository now handles the lockForUpdate internally
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $this->repository->shouldReceive('findByGatewayTransactionIdForUpdate')
            ->with('TX-123')
            ->once()
            ->andReturn($payment);

        $this->repository->shouldNotReceive('markAsPaid');

        Event::fake();

        $this->service->processWebhook('pix_mercadopago', ['action' => 'payment.updated']);

        Event::assertNotDispatched(PaymentReceived::class);
    }

    public function test_process_webhook_marks_payment_paid_and_fires_event(): void
    {
        $webhookResult = new PaymentResultDTO(
            status: 'paid',
            gatewayTransactionId: 'TX-456',
            rawResponse: ['status' => 'approved'],
        );

        $this->gateway->shouldReceive('processWebhook')
            ->once()
            ->with(['action' => 'payment.updated'])
            ->andReturn($webhookResult);

        $order = Mockery::mock(Order::class)->makePartial();
        $order->id = 10;

        $payment = Mockery::mock(Payment::class)->makePartial();
        $payment->id       = 2;
        $payment->order_id = 10;
        $payment->shouldReceive('isPaid')->andReturn(false);

        $updatedPayment = Mockery::mock(Payment::class)->makePartial();
        $updatedPayment->id       = 2;
        $updatedPayment->order_id = 10;
        $updatedPayment->shouldReceive('getAttribute')->with('order')->andReturn($order);

        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $this->repository->shouldReceive('findByGatewayTransactionIdForUpdate')
            ->with('TX-456')
            ->once()
            ->andReturn($payment);

        $this->repository->shouldReceive('markAsPaid')
            ->with(2, ['status' => 'approved'])
            ->once()
            ->andReturn($updatedPayment);

        Event::fake();

        $this->service->processWebhook('pix_mercadopago', ['action' => 'payment.updated']);

        Event::assertDispatched(PaymentReceived::class, function (PaymentReceived $event) {
            return $event->payment->id === 2 && $event->order->id === 10;
        });
    }
}
