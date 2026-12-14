<?php

namespace Tests\Feature\Authorization;

use App\Models\User;
use App\Shared\Policies\OwnedResourcePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnedResourcePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_manage_their_own_record(): void
    {
        $policy = $this->policy();
        $user = User::factory()->create();
        $record = $this->recordOwnedBy($user);

        $this->assertTrue($policy->view($user, $record));
        $this->assertTrue($policy->update($user, $record));
        $this->assertTrue($policy->delete($user, $record));
    }

    public function test_a_user_cannot_manage_another_users_record(): void
    {
        $policy = $this->policy();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $record = $this->recordOwnedBy($owner);

        $this->assertFalse($policy->update($other, $record));
        $this->assertFalse($policy->delete($other, $record));
    }

    public function test_an_admin_can_read_but_never_write_personal_records(): void
    {
        $policy = $this->policy();
        $admin = User::factory()->admin()->create();
        $record = $this->recordOwnedBy(User::factory()->create());

        $this->assertTrue($policy->view($admin, $record));
        $this->assertFalse($policy->before($admin, 'create'));
        $this->assertFalse($policy->before($admin, 'update'));
        $this->assertFalse($policy->before($admin, 'delete'));
        $this->assertNull($policy->before($admin, 'view'));
    }

    private function policy(): OwnedResourcePolicy
    {
        return new class extends OwnedResourcePolicy {};
    }

    private function recordOwnedBy(User $owner): Model
    {
        $record = new class extends Model
        {
            protected $guarded = [];

            public $timestamps = false;
        };

        $record->setAttribute('user_id', $owner->id);

        return $record;
    }
}
