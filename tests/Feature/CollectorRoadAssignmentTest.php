<?php

namespace Tests\Feature;

use App\Http\Controllers\CollectorController;
use App\Models\Road;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class CollectorRoadAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_road_can_be_assigned_to_multiple_collectors_and_unassigned_independently(): void
    {
        $firstCollector = User::create([
            'name' => 'Collector One',
            'role' => 'collector',
            'email' => 'collector-one@example.test',
            'phone' => '01700000001',
            'password' => bcrypt('password'),
        ]);
        $secondCollector = User::create([
            'name' => 'Collector Two',
            'role' => 'collector',
            'email' => 'collector-two@example.test',
            'phone' => '01700000002',
            'password' => bcrypt('password'),
        ]);
        $road = Road::create(['number' => 'TEST-ROAD']);

        $controller = app(CollectorController::class);
        $controller->updateRoad($firstCollector->id, Request::create('/', 'PUT', ['roads' => [$road->id]]));
        $controller->updateRoad($secondCollector->id, Request::create('/', 'PUT', ['roads' => [$road->id]]));

        $this->assertTrue($firstCollector->assignedRoads()->whereKey($road->id)->exists());
        $this->assertTrue($secondCollector->assignedRoads()->whereKey($road->id)->exists());
        $this->assertSame(2, $road->collectors()->count());

        $controller->updateRoad($firstCollector->id, Request::create('/', 'PUT', ['roads' => []]));

        $this->assertFalse($firstCollector->assignedRoads()->whereKey($road->id)->exists());
        $this->assertTrue($secondCollector->assignedRoads()->whereKey($road->id)->exists());
        $this->assertSame($secondCollector->id, (int) $road->fresh()->collector_id);
    }
}
