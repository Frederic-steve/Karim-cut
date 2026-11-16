<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Review;
use App\Models\Service;
use App\Models\Setting;
use App\Support\CurrencyFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyAndModelFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_currency_formatter_displays_whole_fcfa_amounts(): void
    {
        $this->assertSame('12 500 FCFA', CurrencyFormatter::format('12500.00'));
    }

    public function test_marketplace_model_factories_create_valid_records(): void
    {
        PrestataireProfile::factory()->create();
        Service::factory()->create();
        Commande::factory()->create();
        Paiement::factory()->create();
        $review = Review::factory()->create();
        Setting::factory()->create();

        $this->assertSame($review->commande->client_id, $review->client_id);
        $this->assertSame($review->commande->prestataire_id, $review->prestataire_id);
    }
}
