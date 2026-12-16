{{-- A member's photo, or their initial when they have none. @include('partials.avatar', ['user' => $u, 'class' => 'w-12 h-12 rounded-full text-lg']) --}}
@php $photo = $user?->photoUrl(); @endphp
@if($photo)
    <img src="{{ $photo }}" alt="{{ $user->name }}" loading="lazy" class="{{ $class ?? 'w-12 h-12 rounded-full' }} object-cover shrink-0">
@else
    <span class="{{ $class ?? 'w-12 h-12 rounded-full' }} inline-flex shrink-0 items-center justify-center bg-gradient-to-br from-indigo-500 to-pink-500 font-bold text-white" aria-hidden="true">{{ strtoupper(mb_substr($user->name ?? 'U', 0, 1)) }}</span>
@endif
