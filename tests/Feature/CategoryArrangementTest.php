<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Category Arrangement sets the order on the counter: 1 first, blank last, then by name. */
class CategoryArrangementTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_counter_categories_and_items_follow_the_arrangement(): void
    {
        $company = $this->makeCompany($this->makeBranch(), 'A');
        $make = fn ($name, $arr) => Category::create(['category_name' => $name, 'arrangement' => $arr, 'company_id' => $company->id, 'branch_id' => $company->branch_id]);
        $snacks = $make('Snacks', 2);
        $drinks = $make('Drinks', 1);
        $apple  = $make('Apples', null);     // no number: after the numbered ones
        $zebra  = $make('Zebra', null);

        foreach ([[$zebra, 'Z item'], [$apple, 'A item'], [$snacks, 'Chips'], [$drinks, 'Cola']] as [$cat, $name]) {
            $this->makeProduct($company, $name)->update(['category_id' => $cat->id]);
        }

        $res = $this->actingAs($this->makeUser(1))->get(route('counter'))->assertOk();
        $this->assertSame(['Drinks', 'Snacks', 'Apples', 'Zebra'], $res->viewData('category')->pluck('category_name')->all());
        $this->assertSame(['Cola', 'Chips', 'A item', 'Z item'], collect($res->viewData('sellables'))->pluck('name')->all());
        $res->assertSeeInOrder(['>Drinks<', '>Snacks<', '>Apples<', '>Zebra<'], false);
    }

    public function test_arrangement_must_be_a_whole_number_or_blank(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $company = $this->makeCompany($this->makeBranch(), 'A');
        $boss = $this->makeUser(1);

        $this->actingAs($boss)->post(route('category.store'), ['company_id' => $company->id, 'category_name' => 'Bad', 'arrangement' => '1a'])
            ->assertSessionHasErrors('arrangement');
        $this->actingAs($boss)->post(route('category.store'), ['company_id' => $company->id, 'category_name' => 'Blank', 'arrangement' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull(Category::where('category_name', 'Blank')->value('arrangement'), 'blank stays blank, not 0');
        $this->actingAs($boss)->post(route('category.store'), ['company_id' => $company->id, 'arrangement' => 3])->assertSessionHasErrors('category_name');
    }
}
