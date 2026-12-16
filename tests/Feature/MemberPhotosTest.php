<?php

namespace Tests\Feature;

use App\Models\ProfessionalService;
use App\Models\ServiceProviderProfile;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Freelancers can show their face, and services can show photos of the work. */
class MemberPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function member(): User
    {
        $user = User::factory()->create(['name' => 'Tola Bakare', 'account_type' => 'freelancer', 'onboarding_completed' => true, 'freelancer_profile_completed' => true]);
        Wallet::updateOrCreate(['user_id' => $user->id], ['withdrawable_balance' => 0, 'promo_credit_balance' => 0, 'total_earned' => 0, 'total_spent' => 0, 'pending_balance' => 0, 'escrow_balance' => 0, 'is_activated' => true]);

        return $user->fresh();
    }

    public function test_profile_photo_is_saved_and_shown_on_the_public_profile()
    {
        Storage::fake('public');
        $user = $this->member();
        $this->actingAs($user)->get(route('professional-services.edit-profile'))->assertOk()->assertSee('Upload a photo');

        $this->actingAs($user)->putJson(route('professional-services.update-profile'), [
            'professional_title' => 'Tailor and fashion designer', 'bio' => str_repeat('I make clothes that fit well. ', 3),
            'provider_kind' => 'artisan', 'photo' => UploadedFile::fake()->image('me.jpg', 400, 400),
        ])->assertOk();

        $user->refresh();
        $this->assertNotNull($user->marketplace_avatar);
        Storage::disk('public')->assertExists($user->marketplace_avatar);
        $slug = ServiceProviderProfile::where('user_id', $user->id)->value('slug');
        $this->get(route('freelancers.show', $slug))->assertOk()->assertSee($user->photoUrl(), false);
    }

    public function test_owner_adds_and_removes_service_photos_and_others_cannot()
    {
        Storage::fake('public');
        $user = $this->member();
        $service = ProfessionalService::forceCreate(['user_id' => $user->id, 'title' => 'Wedding gowns made to measure', 'description' => str_repeat('Quality work. ', 10), 'status' => 'active', 'listing_origin' => 'native', 'country_code' => 'NG', 'delivery_days' => 7, 'price' => 50000, 'provider_kind' => 'artisan']);

        $this->actingAs($user)->get(route('professional-services.my-services'))->assertOk()->assertSee('Add photos');
        $this->actingAs($user)->post(route('professional-services.photos', $service), ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]])
            ->assertSessionHas('success');
        $photos = $service->fresh()->portfolio_images;
        $this->assertCount(2, $photos);
        $this->get(route('professional-services.show', $service))->assertOk()->assertSee('aria-label="Photos"', false);

        $stranger = $this->member();
        $this->actingAs($stranger)->post(route('professional-services.photos', $service), ['remove' => $photos[0]])->assertForbidden();

        $this->actingAs($user)->post(route('professional-services.photos', $service), ['remove' => $photos[0]]);
        $this->assertSame([$photos[1]], $service->fresh()->portfolio_images);
        Storage::disk('public')->assertMissing($photos[0]);

        $this->actingAs($user)->post(route('professional-services.photos', $service), ['photos' => [UploadedFile::fake()->create('virus.exe', 10)]])
            ->assertSessionHasErrors('photos.0');
    }
}
