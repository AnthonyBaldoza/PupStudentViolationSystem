@props(['status'])

@php
    $map = [
        'pending'  => ['pending',  'bi-clock'],
        'approved' => ['approved', 'bi-check-circle-fill'],
        'rejected' => ['rejected', 'bi-x-circle-fill'],
    ];
    [$tone, $icon] = $map[$status] ?? ['unknown', 'bi-dash-circle'];
@endphp

<span class="status-pill status-{{ $tone }}"><i class="bi {{ $icon }}"></i>{{ ucfirst($status) }}</span>