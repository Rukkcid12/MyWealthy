@props([
    // src: path relatif dari storage, mis. "profile/abc.jpg" (bukan URL penuh)
    'src' => null,
    // size: pilih salah satu -> 8,10,12,16,20,24,28,32,40 (Tailwind size)
    'size' => 24,
    // alt text
    'alt' => 'Foto Profil',
    // bulat (true) atau kotak rounded (false)
    'rounded' => true,
    // class tambahan opsional
    'class' => '',
])

@php
    // Mapping agar kelas Tailwind tidak "dinamis" (aman untuk JIT)
    $sizes = [
        8=>'w-8 h-8', 10=>'w-10 h-10', 12=>'w-12 h-12', 16=>'w-16 h-16',
        20=>'w-20 h-20', 24=>'w-24 h-24', 28=>'w-28 h-28', 32=>'w-32 h-32', 40=>'w-40 h-40'
    ];
    $dim   = $sizes[$size] ?? 'w-24 h-24';
    $shape = $rounded ? 'rounded-full' : 'rounded-lg';

    // Jika yang dikirim sudah URL penuh (http/https/…/storage), gunakan langsung.
    $url = $src
        ? (\Illuminate\Support\Str::startsWith($src, ['http://', 'https://', '/'])
            ? $src
            : asset('storage/'.$src))
        : null;
@endphp

@if($url)
    <img src="{{ $url }}"
         alt="{{ $alt }}"
         class="inline-block {{ $dim }} {{ $shape }} object-cover border border-gray-600 shadow {{ $class }}">
@else
    {{-- Fallback jika tidak ada gambar: slot bisa diisi inisial --}}
    <div class="inline-flex items-center justify-center {{ $dim }} {{ $shape }} bg-gray-500 text-white text-xl {{ $class }}">
        {{ $slot }}
    </div>
@endif
