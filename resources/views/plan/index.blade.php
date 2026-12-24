<x-guest-layout>
    <h1 style="margin:0 0 12px;font-size:18px;">Plan chuno</h1>

    @foreach ($plans as $key => $plan)
        <div style="border:1px solid var(--c-border);border-radius:8px;padding:12px;margin-bottom:10px;">
            <strong>{{ $plan['name'] }}</strong>
            <div style="margin:4px 0 10px;color:var(--c-muted);">
                {{ $plan['stores'] }} store · {{ $plan['staff'] }} staff login
            </div>
            <button type="button" class="btn" onclick="pay('{{ $key }}', 'month')">₹{{ $plan['month'] }} /
                mahina</button>
            <button type="button" class="btn btn-light" onclick="pay('{{ $key }}', 'year')">₹{{ $plan['year'] }}
                / saal</button>
        </div>
    @endforeach

    <a href="{{ route('dashboard') }}">Wapas jao</a>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        async function post(url, body) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify(body),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Kuch gadbad hui.');
            return data;
        }

        async function pay(plan, period) {
            try {
                const order = await post('{{ route('plan.order') }}', {
                    plan,
                    period
                });

                new Razorpay({
                    key: order.key,
                    order_id: order.order_id,
                    amount: order.amount,
                    currency: 'INR',
                    name: 'TrackBill',
                    prefill: {
                        name: order.name,
                        email: order.email
                    },
                    handler: async function(response) {
                        try {
                            const result = await post('{{ route('plan.verify') }}', response);
                            alert(result.message);
                        } catch (e) {
                            console.error(e);
                            alert('Payment mili hai, par confirm nahi ho payi: ' + e.message);
                        }
                        window.location.replace('{{ route('dashboard') }}');
                    },
                }).open();
            } catch (e) {
                alert(e.message);
            }
        }
    </script>
</x-guest-layout>
