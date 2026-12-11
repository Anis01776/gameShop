<?php

namespace Tests\Unit;

use App\Models\Jeu;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PrixFinalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_prix_sans_reduction(): void
    {
        $jeu = new Jeu(['prix' => 80, 'reduction' => 0]);
        $this->assertFalse($jeu->reductionActive());
        $this->assertSame(80.0, $jeu->prixFinal());
    }

    public function test_reduction_active_et_arrondi(): void
    {
        $jeu = new Jeu(['prix' => 19.99, 'reduction' => 25, 'date_limite_reduction' => '2026-12-10']);
        $this->assertTrue($jeu->reductionActive());
        $this->assertSame(14.99, $jeu->prixFinal());
    }

    public function test_reduction_expiree_ou_sans_date(): void
    {
        foreach (['2026-12-09', null] as $date) {
            $jeu = new Jeu(['prix' => 80, 'reduction' => 25, 'date_limite_reduction' => $date]);
            $this->assertFalse($jeu->reductionActive());
            $this->assertSame(80.0, $jeu->prixFinal());
        }
    }
    public function test_reduction_maximale_et_prix_gratuit(): void
    {
        $jeu = new Jeu(['prix' => 80, 'reduction' => 75, 'date_limite_reduction' => '2026-12-10']);
        $this->assertSame(20.0, $jeu->prixFinal());
        $jeu->prix = 0;
        $this->assertSame(0.0, $jeu->prixFinal());
    }

    public function test_reduction_reste_active_jusqu_a_la_fin_de_la_journee(): void
    {
        $jeu = new Jeu(['prix' => 80, 'reduction' => 25, 'date_limite_reduction' => '2026-12-10']);
        Carbon::setTestNow(Carbon::parse('2026-12-10 23:59:59'));
        $this->assertSame(60.0, $jeu->prixFinal());
        Carbon::setTestNow(Carbon::parse('2026-12-11 00:00:00'));
        $this->assertSame(80.0, $jeu->prixFinal());
    }
}
