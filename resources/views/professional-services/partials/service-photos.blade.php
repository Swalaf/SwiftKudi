{{-- Owner's photo manager on a service card (My services). --}}
@php $photos = array_values($service->portfolio_images ?? []); $max = \App\Http\Controllers\ProfessionalServiceController::MAX_SERVICE_PHOTOS; @endphp
<div class="mt-3">
    @if($photos)
        <div class="flex flex-wrap gap-2">
            @foreach($photos as $path)
                <div class="relative">
                    <img src="{{ \App\Support\PublicMedia::url($path, 'service') }}" alt="" class="h-16 w-16 rounded-lg object-cover">
                    <form method="POST" action="{{ route('professional-services.photos', $service) }}" class="absolute -right-2 -top-2">@csrf
                        <input type="hidden" name="remove" value="{{ $path }}">
                        <button class="grid h-6 w-6 place-items-center rounded-full bg-red-500 text-xs text-white shadow" aria-label="Remove photo" title="Remove photo">✕</button>
                    </form>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-xs text-amber-500"><i class="fas fa-image mr-1"></i>No photos yet. Services with photos get far more clicks.</p>
    @endif
    @if(count($photos) < $max)
        <form method="POST" action="{{ route('professional-services.photos', $service) }}" enctype="multipart/form-data" class="mt-2">@csrf
            <label class="marketplace-btn-secondary inline-flex cursor-pointer items-center gap-2 px-3 py-2 text-sm">
                <i class="fas fa-camera"></i> {{ $photos ? 'Add more photos' : 'Add photos' }}
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" onchange="this.form.submit()">
            </label>
        </form>
    @endif
</div>
