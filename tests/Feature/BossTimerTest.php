<?php

namespace Tests\Feature;

use App\Models\Boss;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BossTimerTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_and_api_require_timer_permissions(): void
    {
        $boss = $this->createBoss();
        $this->get(route('timer'))->assertRedirectToRoute('login');

        $requests = [
            ['GET', 'api.get-bosses', []],
            ['GET', 'api.boss-history', $boss->id],
            ['PUT', 'api.boss-die', $boss->id],
            ['PUT', 'api.update-time-death', $boss->id],
            ['PUT', 'api.set-currently-time-death', $boss->id],
            ['POST', 'api.hide-boss', $boss->id],
            ['DELETE', 'api.delete-boss-from-hide-list', $boss->id],
        ];

        foreach ($requests as [$method, $name, $parameters]) {
            $this->json($method, route($name, $parameters))->assertUnauthorized();
        }

        $this->actingAs(User::factory()->create(['permissions' => 'low']));
        $this->get(route('timer'))->assertRedirectToRoute('403');
        $this->get(route('403'))->assertForbidden();

        foreach ($requests as [$method, $name, $parameters]) {
            $this->json($method, route($name, $parameters))->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['permissions' => 'medium']));
        $this->get(route('timer'))->assertInertia(fn (Assert $page) => $page
            ->component('Timer/Timer')
            ->has('bosses', 1)
            ->has('hiddenBosses', 0));
    }

    public function test_updates_store_the_same_time_in_the_timer_and_history(): void
    {
        $boss = $this->createBoss();
        $user = User::factory()->create(['permissions' => 'medium']);
        $this->actingAs($user);
        $this->travelTo(now()->setDate(2026, 1, 10)->setTime(12, 0));

        $this->putJson(route('api.set-currently-time-death', $boss->id), [
            'time_of_death' => '2026-01-10T14:30:00+03:00',
            'comment' => 'Ручная отметка',
        ])->assertOk()->assertJsonPath('bosses.0.time_to_death', '2026-01-10T11:30:00.000000Z');

        $this->putJson(route('api.boss-die', $boss->id))
            ->assertOk()->assertJsonPath('bosses.0.time_to_death', '2026-01-10T12:00:00.000000Z');

        $this->getJson(route('api.boss-history', $boss->id))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.old_time_to_death', '2026-01-10T11:30:00.000000Z')
            ->assertJsonPath('0.new_time_to_death', '2026-01-10T12:00:00.000000Z')
            ->assertJsonPath('0.user.name', $user->name)
            ->assertJsonMissingPath('0.user.email')
            ->assertJsonPath('1.comment', 'Ручная отметка');
    }

    public function test_invalid_time_does_not_change_the_timer_or_history(): void
    {
        $boss = $this->createBoss();
        $this->actingAs(User::factory()->create(['permissions' => 'medium']));

        $this->putJson(route('api.set-currently-time-death', $boss->id), ['time_of_death' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('time_of_death');

        $this->assertDatabaseCount('boss_death_logs', 0);
        $this->assertTrue($boss->time_to_death->equalTo($boss->refresh()->time_to_death));
    }

    public function test_hidden_bosses_are_specific_to_the_user_and_can_be_restored(): void
    {
        $boss = $this->createBoss();
        $user = User::factory()->create(['permissions' => 'medium']);
        $otherUser = User::factory()->create(['permissions' => 'medium']);
        $hideUrl = route('api.hide-boss', $boss->id);
        $this->actingAs($user);

        $this->postJson($hideUrl)->assertOk()->assertJsonCount(0, 'bosses')->assertJsonCount(1, 'hiddenBosses');
        $this->postJson($hideUrl)->assertOk();
        $this->assertDatabaseCount('user_bosses_hidden_relations', 1);

        $this->actingAs($otherUser)->getJson(route('api.get-bosses'))->assertOk()->assertJsonCount(1, 'bosses');

        $this->actingAs($user)->deleteJson($hideUrl)
            ->assertOk()->assertJsonCount(1, 'bosses')->assertJsonCount(0, 'hiddenBosses');
    }

    private function createBoss(): Boss
    {
        return Boss::create([
            'name' => 'Архон',
            'type' => 'world',
            'respawn' => '02:00:00',
            'time_to_death' => '2026-01-10 09:00:00',
            'location_id' => DB::table('locations')->insertGetId(['name' => 'Тестовая локация']),
        ]);
    }
}
