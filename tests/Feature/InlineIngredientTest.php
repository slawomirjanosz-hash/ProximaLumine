<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InlineIngredientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/2026_01_20_204301_create_ingredients_table.php'))->up();
    }

    private function recipeUser(bool $allowed = true): User
    {
        $user = new User;
        $user->forceFill(['id' => 1, 'email' => 'test@example.com', 'can_view_recipes' => $allowed]);
        return $user;
    }

    public function test_creates_ingredient_with_initial_stock(): void
    {
        $this->actingAs($this->recipeUser())->postJson(route('recipes.ingredients.store'), [
            'name' => 'Nowy składnik', 'unit' => 'kg', 'quantity' => 12.5,
        ])->assertCreated()->assertJsonPath('ingredient.quantity', '12.50');
        $this->assertDatabaseHas('ingredients', ['name' => 'Nowy składnik', 'quantity' => 12.5]);
    }

    public function test_omitted_or_empty_stock_defaults_to_zero(): void
    {
        foreach ([[], ['quantity' => '']] as $stock) {
            $this->actingAs($this->recipeUser())->postJson(route('recipes.ingredients.store'),
                array_merge(['name' => 'Składnik', 'unit' => 'kg'], $stock)
            )->assertCreated()->assertJsonPath('ingredient.quantity', '0.00');
        }
    }

    public function test_invalid_data_does_not_create_ingredient(): void
    {
        $this->actingAs($this->recipeUser())->postJson(route('recipes.ingredients.store'), [
            'name' => '', 'unit' => '', 'quantity' => -1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'unit', 'quantity']);
        $this->assertDatabaseCount('ingredients', 0);
    }

    public function test_requires_recipe_permission(): void
    {
        $this->actingAs($this->recipeUser(false))->postJson(route('recipes.ingredients.store'), [
            'name' => 'Składnik', 'unit' => 'kg',
        ])->assertForbidden();
        $this->assertDatabaseCount('ingredients', 0);
    }

    public function test_catalog_form_still_redirects(): void
    {
        $this->actingAs($this->recipeUser())->post(route('recipes.ingredients.store'), [
            'name' => 'Składnik', 'unit' => 'kg', 'quantity' => 3,
        ])->assertRedirect(route('recipes.ingredients'));
        $this->assertDatabaseHas('ingredients', ['name' => 'Składnik', 'quantity' => 3]);
    }
}