<figure class="skr-card">
    @include('reviews.stars', ['rating' => $review->rating])
    <blockquote>“{{ $review->comment }}”</blockquote>
    <figcaption>
        <span class="skr-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($review->author_name, 0, 1)) }}</span>
        <span><strong>{{ $review->author_name }}</strong>@if($review->role_label)<small>{{ $review->role_label }}</small>@endif</span>
        <span class="skr-member" title="Written by a signed-in SwiftKudi member"><i class="fas fa-circle-check" aria-hidden="true"></i> Member</span>
    </figcaption>
</figure>
