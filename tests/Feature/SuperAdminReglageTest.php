<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuperAdminReglageTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    public function test_super_admin_can_save_the_platform_coordinates(): void
    {
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.reglages.update'), [
                'numero_orange_money' => '650 12 34 56',
                'numero_mtn_momo' => '+237 6 99 88 77 66',
                'email_administration' => 'contact@karim-cut.test',
            ])
            ->assertRedirect();

        $this->assertSame('650123456', Setting::valueFor('numero_orange_money'));
        $this->assertSame('+237699887766', Setting::valueFor('numero_mtn_momo'));
        $this->assertSame('contact@karim-cut.test', Setting::valueFor('email_administration'));
    }

    public function test_a_phone_number_with_too_few_digits_is_rejected(): void
    {
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.reglages.update'), [
                'numero_orange_money' => '123',
            ])
            ->assertSessionHasErrors('numero_orange_money');

        $this->assertNull(Setting::valueFor('numero_orange_money'));
    }

    public function test_a_non_super_admin_cannot_change_the_platform_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patch(route('super-admin.reglages.update'), [
                'numero_orange_money' => '650123456',
            ])
            ->assertForbidden();

        $this->assertNull(Setting::valueFor('numero_orange_money'));
    }

    public function test_the_settings_page_shows_the_current_values(): void
    {
        $superAdmin = $this->superAdmin();
        Setting::query()->create(['key' => 'numero_orange_money', 'value' => '650123456']);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.reglages'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Reglages')
                ->where('reglages.numero_orange_money', '650123456')
                ->where('reglages.commission', 5)
                ->where('resume.transactions', '0')
            );
    }
}
