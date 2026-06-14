<?php

use App\Models\Activity;
use App\Models\Course;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ----------------------------------------------------------------------------
// API Search — Single Character
// ----------------------------------------------------------------------------

test('single character finds matching activities', function () {
    $service = Service::factory()->create(['name' => 'Sports']);
    Activity::factory()->create(['title' => 'Archery Beginner', 'service_id' => $service->id]);
    Activity::factory()->create(['title' => 'Running Club', 'service_id' => $service->id]);

    $response = $this->getJson(route('api.v1.search.index', ['q' => 'a']));

    $response->assertStatus(200);
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.title', 'Archery Beginner');
    $response->assertJsonPath('data.0.type', 'activity');
});

test('single character finds matching courses', function () {
    $service = Service::factory()->create(['name' => 'Fitness']);
    Course::factory()->create(['name' => 'Boxing Fundamentals', 'service_id' => $service->id]);
    Course::factory()->create(['name' => 'Strength Training', 'service_id' => $service->id]);

    $response = $this->getJson(route('api.v1.search.index', ['q' => 'b']));

    $response->assertStatus(200);
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.title', 'Boxing Fundamentals');
    $response->assertJsonPath('data.0.type', 'course');
});

test('empty query returns empty collection', function () {
    $response = $this->getJson(route('api.v1.search.index', ['q' => '']));

    $response->assertStatus(200);
    $response->assertJsonCount(0, 'data');
    $response->assertJsonPath('success', true);
});

test('non matching single character returns empty', function () {
    $response = $this->getJson(route('api.v1.search.index', ['q' => 'x']));

    $response->assertStatus(200);
    $response->assertJsonCount(0, 'data');
});

test('response has correct json structure', function () {
    $service = Service::factory()->create(['name' => 'Sports']);
    Activity::factory()->create(['title' => 'Running', 'service_id' => $service->id]);

    $response = $this->getJson(route('api.v1.search.index', ['q' => 'r']));

    $response->assertJsonStructure([
        'data' => [
            '*' => ['id', 'type', 'title', 'subtitle'],
        ],
        'success',
        'message',
    ]);
});

test('multi word query returns matches', function () {
    $service = Service::factory()->create(['name' => 'Sports']);
    Activity::factory()->create(['title' => 'Advanced Swimming Lessons', 'service_id' => $service->id]);
    Activity::factory()->create(['title' => 'Beginner Running', 'service_id' => $service->id]);

    $response = $this->getJson(route('api.v1.search.index', ['q' => 'advanced swim']));

    $response->assertStatus(200);
    $response->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.title', 'Advanced Swimming Lessons');
});
