<?php

use App\Models\Category;
use App\Models\Repair;
use App\Models\Tag;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->otherUser = User::factory()->create();
    $this->category = Category::factory()->create([
        'name' => 'Smartphones',
        'slug' => 'smartphones',
    ]);
});

test('the repair list returns the expected JSON structure', function () {
    Repair::factory()->count(2)->create([
        'user_id' => $this->user->id,
        'category_id' => $this->category->id,
    ]);

    $this->getJson('/api/repairs')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'title',
                    'description',
                    'device',
                    'price',
                    'status',
                    'is_available',
                    'category' => ['id', 'name', 'slug', 'description', 'created_at', 'updated_at'],
                    'user' => ['id', 'name'],
                    'tags',
                    'created_at',
                    'updated_at',
                ],
            ],
            'links',
            'meta',
        ]);
});

test('the repair list can be filtered by category slug', function () {
    $otherCategory = Category::factory()->create(['slug' => 'consoles']);

    Repair::factory()->count(2)->create(['category_id' => $this->category->id]);
    Repair::factory()->count(3)->create(['category_id' => $otherCategory->id]);

    $this->getJson('/api/repairs?category=smartphones')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.category.slug', 'smartphones');
});

test('a missing repair returns a JSON 404', function () {
    $this->getJson('/api/repairs/999999')->assertNotFound();
});

test('the category list exposes the number of repairs', function () {
    Repair::factory()->count(2)->create(['category_id' => $this->category->id]);

    $this->getJson('/api/categories')
        ->assertOk()
        ->assertJsonFragment([
            'slug' => 'smartphones',
            'repairs_count' => 2,
        ]);
});

test('creating a repair without a token returns 401', function () {
    $this->postJson('/api/repairs', [])->assertUnauthorized();
});

test('an invalid creation returns 422 with French messages', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/repairs', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'title',
            'description',
            'device',
            'price',
            'status',
            'category_id',
        ])
        ->assertJsonPath('errors.title.0', 'Le titre est obligatoire.');
});

test('a valid creation stores the repair, its owner and its tags', function () {
    $tags = Tag::factory()->count(2)->create();
    Sanctum::actingAs($this->user);

    $response = $this->postJson('/api/repairs', [
        'title' => 'Écran cassé',
        'description' => 'Remplacer l\'écran tactile.',
        'device' => 'iPhone 13',
        'price' => 129.90,
        'status' => 'pending',
        'is_available' => true,
        'category_id' => $this->category->id,
        'tags' => $tags->pluck('id')->all(),
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.title', 'Écran cassé')
        ->assertJsonPath('data.user.id', $this->user->id)
        ->assertJsonCount(2, 'data.tags');

    $repair = Repair::where('title', 'Écran cassé')->firstOrFail();

    $this->assertDatabaseHas('repairs', [
        'id' => $repair->id,
        'user_id' => $this->user->id,
    ]);
    $this->assertDatabaseHas('repair_tag', [
        'repair_id' => $repair->id,
        'tag_id' => $tags->first()->id,
    ]);
});

test('a user cannot update the repair of another user', function () {
    $repair = Repair::factory()->create([
        'user_id' => $this->user->id,
        'category_id' => $this->category->id,
    ]);

    Sanctum::actingAs($this->otherUser);

    $this->putJson("/api/repairs/{$repair->id}", [
        'title' => 'Modification interdite',
        'description' => 'Cette requête doit être refusée.',
        'device' => 'iPhone 13',
        'price' => 99.00,
        'status' => 'pending',
        'category_id' => $this->category->id,
    ])->assertForbidden();
});

test('the owner can update and delete their repair', function () {
    $repair = Repair::factory()->create([
        'user_id' => $this->user->id,
        'category_id' => $this->category->id,
    ]);

    Sanctum::actingAs($this->user);

    $this->putJson("/api/repairs/{$repair->id}", [
        'title' => 'Diagnostic terminé',
        'description' => 'La réparation peut commencer.',
        'device' => 'iPhone 13',
        'price' => 149.00,
        'status' => 'in_progress',
        'category_id' => $this->category->id,
    ])
        ->assertOk()
        ->assertJsonPath('data.title', 'Diagnostic terminé');

    $this->assertDatabaseHas('repairs', [
        'id' => $repair->id,
        'title' => 'Diagnostic terminé',
    ]);

    $this->deleteJson("/api/repairs/{$repair->id}")->assertNoContent();

    $this->assertDatabaseMissing('repairs', ['id' => $repair->id]);
});
