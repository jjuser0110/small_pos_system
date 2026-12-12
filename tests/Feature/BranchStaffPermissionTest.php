<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** A tick on the branch lets its managers open staff accounts for their own branch. */
class BranchStaffPermissionTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
    }

    public function test_manager_can_open_staff_only_when_the_branch_is_ticked(): void
    {
        $branch = $this->makeBranch('Kuching');
        $mine = $this->makeCompany($branch, 'A');
        $other = $this->makeCompany($this->makeBranch('Miri'), 'F');
        $manager = $this->makeUser(3, $mine);
        $form = ['name' => 'Ali', 'username' => 'ali01', 'password' => 'secret123', 'company_id' => $mine->id, 'shift' => 'AM'];

        // not ticked: no staff pages, nothing in the menu
        $this->actingAs($manager)->get(route('company_staff.index'))->assertForbidden();
        $this->actingAs($manager)->post(route('company_staff.store'), $form)->assertForbidden();
        $this->actingAs($manager)->get(route('home'))->assertDontSee(route('company_staff.index'), false);

        // the superadmin ticks it on the branch form
        $boss = $this->makeUser(1);
        $this->actingAs($boss)->post(route('branch.update', $branch), ['branch_name' => 'Kuching', 'branch_code' => 'KCH', 'managers_can_add_staff' => 1])
            ->assertSessionHasNoErrors();
        $this->assertTrue($branch->fresh()->managers_can_add_staff);

        $manager->refresh();
        $this->actingAs($manager)->get(route('home'))->assertSee(route('company_staff.index'), false);
        $this->actingAs($manager)->post(route('company_staff.store'), $form)->assertSessionHasNoErrors();
        $ali = User::where('username', 'ali01')->first();
        $this->assertSame(5, (int) $ali->role_id);
        $this->assertSame($branch->id, $ali->branch_id);

        // never into another branch's company, and no deleting
        $this->actingAs($manager)->post(route('company_staff.store'), array_merge($form, ['username' => 'x1', 'company_id' => $other->id]))
            ->assertSessionHasErrors('company_id');
        $this->actingAs($manager)->get(route('company_staff.destroy', $ali))->assertForbidden();
        $this->assertNotNull($ali->fresh());

        // unticking (the box is simply not sent) takes it away again
        $this->actingAs($boss)->post(route('branch.update', $branch), ['branch_name' => 'Kuching', 'branch_code' => 'KCH']);
        $this->assertFalse($branch->fresh()->managers_can_add_staff);
        $this->actingAs($manager->fresh())->get(route('company_staff.index'))->assertForbidden();
    }
}
