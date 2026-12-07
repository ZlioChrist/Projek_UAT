<?php

namespace Tests\Feature;

use App\Http\Controllers\TongkronganController;
use App\Models\Cafe;
use App\Models\Tongkrongan;
use App\Models\TongkronganItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TongkronganVotingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_second_vote_is_rejected_without_removing_the_first_vote(): void
    {
        $tongkrongan = Tongkrongan::create([
            'title' => 'Pilihan akhir pekan',
            'creator_fingerprint' => 'creator-session',
            'expires_at' => now()->addHour(),
        ]);
        $item = $tongkrongan->items()->create(['cafe_id' => Cafe::factory()->create()->id]);
        $request = $this->requestWithSession('same-voter-session');
        $controller = app(TongkronganController::class);

        $firstVote = $controller->vote($request, $tongkrongan, $item);
        $secondVote = $controller->vote($request, $tongkrongan, $item);

        $this->assertSame(200, $firstVote->getStatusCode());
        $this->assertSame(409, $secondVote->getStatusCode());
        $this->assertSame('duplicate', json_decode($secondVote->getContent(), true)['action']);
        $this->assertDatabaseCount('tongkrongan_votes', 1);
    }

    public function test_voting_on_an_expired_tongkrongan_returns_a_clear_expired_response(): void
    {
        $tongkrongan = Tongkrongan::create([
            'title' => 'Daftar lama',
            'creator_fingerprint' => 'creator-session',
            'expires_at' => now()->subMinute(),
        ]);
        $item = $tongkrongan->items()->create(['cafe_id' => Cafe::factory()->create()->id]);

        $response = app(TongkronganController::class)->vote(
            $this->requestWithSession('voter-session'),
            $tongkrongan,
            $item
        );

        $this->assertSame(410, $response->getStatusCode());
        $this->assertSame('expired', json_decode($response->getContent(), true)['action']);
        $this->assertDatabaseCount('tongkrongan_votes', 0);
    }

    public function test_a_vote_cannot_use_an_item_from_another_tongkrongan(): void
    {
        $tongkrongan = Tongkrongan::create([
            'title' => 'Daftar pertama',
            'creator_fingerprint' => 'creator-session',
            'expires_at' => now()->addHour(),
        ]);
        $otherTongkrongan = Tongkrongan::create([
            'title' => 'Daftar kedua',
            'creator_fingerprint' => 'other-creator-session',
            'expires_at' => now()->addHour(),
        ]);
        $item = $otherTongkrongan->items()->create(['cafe_id' => Cafe::factory()->create()->id]);

        $this->expectException(NotFoundHttpException::class);

        app(TongkronganController::class)->vote(
            $this->requestWithSession('voter-session'),
            $tongkrongan,
            $item
        );
    }

    private function requestWithSession(string $id): Request
    {
        $session = new Store('test-session', new ArraySessionHandler(120), $id);
        $session->start();

        $request = Request::create('/tongkrongan/test/vote/1', 'POST');
        $request->setLaravelSession($session);

        return $request;
    }
}
