<?php

namespace Database\Factories;

use App\Domains\Social\Enums\PostAudience;
use App\Domains\Social\Enums\PostType;
use App\Domains\Social\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        return [
            'type' => PostType::Text,
            'body' => fake()->sentence(),
            'audience' => PostAudience::Campus,
        ];
    }

    /** Posts land on the author's campus, as CreatePost does. */
    public function by(User $author): static
    {
        return $this->state(fn () => [
            'author_id' => $author->id,
            'campus_id' => $author->primaryMembership()->value('campus_id'),
        ]);
    }

    public function audience(PostAudience $audience): static
    {
        return $this->state(['audience' => $audience]);
    }
}
