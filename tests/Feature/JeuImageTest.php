<?php

namespace Tests\Feature;

use App\Models\Jeu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class JeuImageTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $extra = []): array
    {
        return array_replace([
            'nomJeu' => 'Image Test',
            'prix' => 20,
            'description' => 'Une description suffisamment longue pour le jeu.',
            'reduction' => 0,
            'categorie' => 'RPG'
        ], $extra);
    }

    public function test_image_est_enregistree_et_remplacee(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]));
        $response = $this->post(route('jeux.store'), $this->donnees(['image' => UploadedFile::fake()->image('avant.png')]));
        $jeu = Jeu::firstOrFail();
        $response->assertRedirect(route('jeux.show', $jeu));
        $ancien = $jeu->image_path;
        Storage::disk($this->uploadDisk)->assertExists($ancien);
        $this->put(route('jeux.update', $jeu), $this->donnees(['image' => UploadedFile::fake()->image('apres.png')]))
            ->assertRedirect(route('jeux.show', $jeu));
        $this->assertNotSame($ancien, $jeu->fresh()->image_path);
        Storage::disk($this->uploadDisk)->assertExists($jeu->fresh()->image_path);
        Storage::disk($this->uploadDisk)->assertMissing($ancien);
    }

    public function test_fichier_non_image_et_image_trop_lourde_sont_refuses(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]));
        foreach (
            [
                UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
                UploadedFile::fake()->image('lourd.png')->size(2049)
            ] as $image
        ) {
            $this->post(route('jeux.store'), $this->donnees(['image' => $image]))->assertSessionHasErrors('image');
            $this->assertDatabaseCount('jeux', 0);
            $this->assertSame([], Storage::disk($this->uploadDisk)->allFiles());
        }
    }

    public function test_remplacement_invalide_conserve_ancienne_image(): void
    {
        $jeu = Jeu::factory()->create($this->donnees(['image_path' => 'jeux/avant.png', 'date_limite_reduction' => null]));
        Storage::disk($this->uploadDisk)->put($jeu->image_path, 'ancienne image');
        $avant = $jeu->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))
            ->put(route('jeux.update', $jeu), $this->donnees(['image' => UploadedFile::fake()->create('faux.pdf')]))
            ->assertSessionHasErrors('image');
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
        $this->assertSame(
            ['jeux/avant.png'],
            Storage::disk($this->uploadDisk)->allFiles()
        );
    }
}
