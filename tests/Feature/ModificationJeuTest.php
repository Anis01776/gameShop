<?php

namespace Tests\Feature;

use App\Models\Jeu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Support\Facades\Storage;

class ModificationJeuTest extends TestCase
{
    use RefreshDatabase;

    private function jeu(): Jeu
    {
        Storage::disk($this->uploadDisk)->put('jeux/original.png', 'image');
        return Jeu::factory()->create(['nomJeu' => 'Jeu modification', 'reduction' => 0, 'date_limite_reduction' => null, 'image_path' => 'jeux/original.png']);
    }

    private function donnees(Jeu $jeu, array $modifications = []): array
    {
        return array_replace([
            'nomJeu' => $jeu->nomJeu, 'prix' => 35.50,
            'description' => 'Description modifiee suffisamment longue.',
            'reduction' => 0, 'categorie' => 'Action',
        ], $modifications);
    }

    public function test_gestionnaire_modifie_un_jeu_sans_changer_image(): void
    {
        $jeu = $this->jeu();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))
            ->get(route('jeux.edit', $jeu))->assertOk();
        $this->put(route('jeux.update', $jeu), $this->donnees($jeu))->assertRedirect(route('jeux.show', $jeu));
        $this->assertDatabaseHas('jeux', ['id' => $jeu->id, 'prix' => 35.50, 'categorie' => 'Action', 'image_path' => 'jeux/original.png']);
        Storage::disk($this->uploadDisk)->assertExists('jeux/original.png');
    }

    public function test_modification_invalide_conserve_le_jeu(): void
    {
        $jeu = $this->jeu();
        $avant = $jeu->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))
            ->put(route('jeux.update', $jeu), $this->donnees($jeu, ['prix' => -5]))->assertSessionHasErrors('prix');
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
        Storage::disk($this->uploadDisk)->assertExists('jeux/original.png');
    }

    public function test_membre_ne_peut_ni_modifier_ni_supprimer(): void
    {
        $jeu = $this->jeu();
        $avant = $jeu->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('jeux.edit', $jeu))->assertForbidden();
        $this->put(route('jeux.update', $jeu), $this->donnees($jeu))->assertForbidden();
        $this->delete(route('jeux.destroy', $jeu))->assertForbidden();
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
        Storage::disk($this->uploadDisk)->assertExists('jeux/original.png');
    }

    public function test_gestionnaire_supprime_jeu_et_dependances(): void
    {
        $jeu = $this->jeu();
        $user = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $user->paniers()->create(['jeu_id' => $jeu->id]);
        $user->boutiques()->create(['jeu_id' => $jeu->id]);
        $user->avis()->create(['jeu_id' => $jeu->id, 'commentaire' => 'Bon jeu', 'etoiles' => 4]);
        $this->actingAs($user)->delete(route('jeux.destroy', $jeu))->assertRedirect(route('jeux.index'));
        $this->assertModelMissing($jeu);
        foreach (['paniers', 'boutiques', 'avis'] as $table) {
            $this->assertDatabaseMissing($table, ['jeu_id' => $jeu->id]);
        }
        Storage::disk($this->uploadDisk)->assertMissing('jeux/original.png');
    }

    public function test_modification_et_suppression_jeu_inexistant(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))
            ->put(route('jeux.update', 999999), [])->assertNotFound();
        $this->delete(route('jeux.destroy', 999999))->assertNotFound();
    }
}
