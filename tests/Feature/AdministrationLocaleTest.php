<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_administration_reservee_aux_gestionnaires(): void
    {
        $this->get(route('admin.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('admin.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))->get(route('admin.index'))->assertOk();
    }

    public function test_langue_valide_et_invalide(): void
    {
        $this->from(route('home'))->post(route('locale.update'), ['locale' => 'en'])->assertRedirect(route('home'))->assertSessionHas('locale', 'en');
        $this->get(route('home'))->assertOk()->assertSee('lang="en"', false);
        $this->post(route('locale.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale')->assertSessionHas('locale', 'en');
        $this->post(route('locale.update'), ['locale' => 'fr'])->assertSessionHas('locale', 'fr');
        $this->get(route('home'))->assertOk()->assertSee('lang="fr"', false);
    }

}
