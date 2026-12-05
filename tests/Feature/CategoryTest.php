<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_categories(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('categories.index'))
            ->assertOk();
    }

    public function test_authenticated_user_can_create_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('categories.store'), [
                'name' => 'Beverages',
                'description' => 'Drinks and refreshments',
            ])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'name' => 'Beverages',
            'is_active' => true,
        ]);
    }

    public function test_duplicate_category_names_are_rejected(): void
    {
        $user = User::factory()->create();

        Category::create([
            'name' => 'Beverages',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('categories.store'), [
                'name' => 'Beverages',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_authenticated_user_can_update_category(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'name' => 'Drinks',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('categories.update', $category), [
                'name' => 'Beverages',
                'description' => 'All drinks',
            ])
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Beverages',
        ]);
    }

    public function test_category_can_be_deactivated(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'name' => 'Stationery',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'is_active' => false,
        ]);
    }
}