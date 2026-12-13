<?php
namespace Database\Factories;
use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Teacher> */
class TeacherFactory extends Factory
{
    public function definition(): array
    {
        return ['foundation_id' => null, 'school_id' => School::factory(), 'user_id' => null, 'nip' => (string) fake()->unique()->numberBetween(100000000, 999999999), 'name' => fake()->name()];
    }
    public function configure(): static
    {
        return $this->afterMaking(function ($m) {
            if (empty($m->foundation_id) && $m->school_id) { $m->foundation_id = School::withoutGlobalScopes()->find($m->school_id)?->foundation_id; }
        });
    }
    public function withUser(array $attrs = []): static
    {
        return $this->afterMaking(function ($m) use ($attrs) {
            if (empty($m->user_id)) {
                $u = User::factory()->create(array_merge(['role' => Role::Teacher, 'foundation_id' => $m->foundation_id, 'school_id' => $m->school_id, 'name' => $m->name], $attrs));
                $m->user_id = $u->id;
            }
        });
    }
}
