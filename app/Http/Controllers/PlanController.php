<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureBuyer($request->user());

        return view('plan.index', ['plans' => config('plans')]);
    }

    public function order(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->ensureBuyer($user);

        $data = $request->validate([
            'plan'   => ['required', Rule::in(array_keys(config('plans')))],
            'period' => ['required', Rule::in(['month', 'year'])],
        ]);

        $plan = config('plans.' . $data['plan']);

        if ($this->isRunning($user) && ! $user->is_trial && $plan['year'] < config('plans.' . $user->planKey() . '.year')) {
            return response()->json(['message' => 'Plan khatam hone ke baad hi chhota plan le sakte ho.'], 422);
        }

        $amount = $plan[$data['period']] * 100;

        $order = Http::withBasicAuth(config('services.razorpay.key'), config('services.razorpay.secret'))
            ->post('https://api.razorpay.com/v1/orders', [
                'amount'   => $amount,
                'currency' => 'INR',
                'receipt'  => 'u' . $user->id . '-' . time(),
            ])
            ->throw()
            ->json();

        Payment::create([
            'user_id'  => $user->id,
            'plan'     => $data['plan'],
            'period'   => $data['period'],
            'amount'   => $amount,
            'order_id' => $order['id'],
        ]);

        return response()->json([
            'key'      => config('services.razorpay.key'),
            'order_id' => $order['id'],
            'amount'   => $amount,
            'name'     => $user->name,
            'email'    => $user->email,
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'razorpay_order_id'   => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature'  => ['required', 'string'],
        ]);

        $payment = Payment::where('user_id', $request->user()->id)
            ->where('order_id', $data['razorpay_order_id'])
            ->firstOrFail();

        $expected = hash_hmac(
            'sha256',
            $payment->order_id . '|' . $data['razorpay_payment_id'],
            config('services.razorpay.secret')
        );

        abort_unless(hash_equals($expected, $data['razorpay_signature']), 400, 'Signature galat hai.');

        $order = Http::withBasicAuth(config('services.razorpay.key'), config('services.razorpay.secret'))
            ->get('https://api.razorpay.com/v1/orders/' . $payment->order_id)
            ->throw()
            ->json();

        if ($order['status'] !== 'paid') {
            return response()->json(['message' => 'Payment process ho rahi hai. Thodi der me check karo.']);
        }

        $this->activate($payment->order_id, $data['razorpay_payment_id']);

        return response()->json(['message' => 'Payment ho gayi, plan chalu.']);
    }

    public function webhook(Request $request): JsonResponse
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        abort_unless(
            $secret !== '' && hash_equals($expected, (string) $request->header('X-Razorpay-Signature')),
            400
        );

        if ($request->input('event') === 'order.paid') {
            $this->activate(
                (string) $request->input('payload.order.entity.id'),
                (string) $request->input('payload.payment.entity.id')
            );
        }

        return response()->json(['ok' => true]);
    }

    private function activate(string $orderId, string $paymentId): void
    {
        DB::transaction(function () use ($orderId, $paymentId) {
            $payment = Payment::where('order_id', $orderId)->lockForUpdate()->first();

            // anjaan order ya pehle hi activate ho chuka
            if (! $payment || $payment->status === 'paid') {
                return;
            }

            $user = User::whereKey($payment->user_id)->lockForUpdate()->firstOrFail();
            $base = now()->startOfDay();

            if ($this->isRunning($user)) {
                if ($user->is_trial || $user->planKey() === $payment->plan) {
                    $base = $user->valid_till->copy();
                } else {
                    $left = (int) $base->diffInDays($user->valid_till);
                    $rate = config('plans.' . $user->planKey() . '.year') / config('plans.' . $payment->plan . '.year');
                    $base->addDays((int) floor($left * $rate));
                }
            }

            $till = $payment->period === 'year'
                ? $base->addYearsNoOverflow(1)
                : $base->addMonthsNoOverflow(1);

            // naya (pending) account chalu ho, admin ka band kiya hua band rahe
            $user->is_active  = $user->is_active || $user->valid_till === null;
            $user->plan       = $payment->plan;
            $user->is_trial   = false;
            $user->valid_till = $till;
            $user->save();

            $payment->update([
                'status'     => 'paid',
                'payment_id' => $paymentId,
                'valid_till' => $till,
                'paid_at'    => now(),
            ]);
        });
    }

    private function isRunning(User $user): bool
    {
        return $user->is_active && $user->valid_till && $user->valid_till->gte(now()->startOfDay());
    }

    private function ensureBuyer(User $user): void
    {
        abort_if($user->isStaff() || $user->is_admin, 403);
        abort_if(! $user->is_active && $user->valid_till, 403, 'Account band hai, humse sampark karo.');
        abort_if($user->is_active && ! $user->valid_till, 403, 'Aapke plan ki koi expiry nahi hai.');
    }
}