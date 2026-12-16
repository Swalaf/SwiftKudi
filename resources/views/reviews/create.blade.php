@extends('layouts.app')
@section('title', 'Review SwiftKudi | SwiftKudi')
@section('content')
<div class="marketplace-page">
    <div class="marketplace-container skr-page" style="max-width:640px">
        <span class="marketplace-eyebrow">Your review</span>
        <h1 class="marketplace-title mt-2">How has SwiftKudi worked for you?</h1>
        <p class="marketplace-subtitle">Be honest: good or bad, it helps other people decide. Our team checks each review before it appears. Your first name and last initial are shown, never your email.</p>

        <form method="POST" action="{{ route('reviews.store') }}" class="skr-form">
            @csrf
            <fieldset>
                <legend>Your rating</legend>
                <div class="skr-rate">
                    @for($i = 5; $i >= 1; $i--)
                        <input type="radio" id="rate-{{ $i }}" name="rating" value="{{ $i }}" {{ (int) old('rating', optional($review)->rating) === $i ? 'checked' : '' }} required>
                        <label for="rate-{{ $i }}" title="{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}"><i class="fas fa-star" aria-hidden="true"></i><span class="sr-only">{{ $i }} {{ \Illuminate\Support\Str::plural('star', $i) }}</span></label>
                    @endfor
                </div>
                @error('rating')<p class="skr-error">{{ $message }}</p>@enderror
            </fieldset>

            <label for="role">You use SwiftKudi as <small>(optional)</small></label>
            <select id="role" name="role" class="marketplace-input">
                <option value="">Choose one</option>
                @foreach(\App\Models\SiteReview::ROLES as $key => $label)
                    <option value="{{ $key }}" {{ old('role', optional($review)->role) === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <label for="comment">Your review</label>
            <textarea id="comment" name="comment" rows="5" minlength="20" maxlength="600" required class="marketplace-input" placeholder="What did you use SwiftKudi for, and how did it go?">{{ old('comment', optional($review)->comment) }}</textarea>
            @error('comment')<p class="skr-error">{{ $message }}</p>@enderror

            <button type="submit" class="marketplace-btn-primary">{{ $review ? 'Update review' : 'Send review' }}</button>
        </form>
    </div>
</div>
@endsection
