<?php

namespace Database\Factories;

use App\Models\AssetRequest;
use App\Models\AssetRequestComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetRequestComment>
 */
class AssetRequestCommentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_request_id' => AssetRequest::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
