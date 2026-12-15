{{--
    Animal status badge (AnimalStatus: available | booked | sold | archived).

    @props
      status  string|\App\Enums\AnimalStatus
      size    sm|md|lg (default md)
      public  bool  use public wording (e.g. "Sudah dipesan", "Sudah terjual")
    Slot: optional custom label (overrides the default label)
    Usage: <x-animal.status-badge :status="$animal->status" />  or  <x-animal.status-badge status="booked">Dipesan s/d 20 Des</x-animal.status-badge>
--}}
@props(['status' => 'available', 'size' => 'md', 'public' => false])

@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $map = [
        'available' => ['tone' => 'success', 'icon' => 'check-circle', 'label' => 'Tersedia', 'public' => 'Tersedia'],
        'booked' => ['tone' => 'warn', 'icon' => 'clock', 'label' => 'Sudah dipesan', 'public' => 'Sudah dipesan'],
        'sold' => ['tone' => 'info', 'icon' => 'tag', 'label' => 'Terjual', 'public' => 'Sudah terjual'],
        'archived' => ['tone' => 'neutral', 'icon' => 'archive', 'label' => 'Diarsipkan', 'public' => 'Tidak tersedia'],
    ];
    $config = $map[$value] ?? $map['archived'];
    $label = $slot->isNotEmpty() ? $slot : ($public ? $config['public'] : $config['label']);
@endphp

<x-ui.badge :tone="$config['tone']" :icon="$config['icon']" :size="$size" data-status="{{ $value }}" {{ $attributes }}>{{ $label }}</x-ui.badge>
