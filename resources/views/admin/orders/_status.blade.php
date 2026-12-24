{{-- Badge status pesanan. Variabel: $status (App\Enums\OrderStatus), $label (opsional: teks pengganti). --}}
<span class="bb-status bb-status-{{ $status->value }}">{{ $label ?? $status->label() }}</span>
