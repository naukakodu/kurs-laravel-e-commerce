<x-guest-layout>
    <div class="mx-auto max-w-2xl rounded-xl bg-white p-8 text-center shadow-sm">
        <h1 class="text-2xl font-bold text-gray-900">Zamówienie zostało złożone</h1>
        <p class="mt-3 text-gray-600">Numer zamówienia: <strong>#{{ $order->id }}</strong></p>
        <p class="mt-1 text-gray-600">Dziękujemy za zakupy. Potwierdzenie otrzymasz na adres {{ $order->customer_email }}.</p>
        <a href="{{ route('dashboard') }}" class="mt-6 inline-block rounded-md bg-indigo-600 px-5 py-3 font-medium text-white">Przejdź do konta</a>
    </div>
</x-guest-layout>