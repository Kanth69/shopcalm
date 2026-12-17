<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\FcmNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserNotificationsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_to_user_persists_in_app_notification_and_api_lists_and_marks_read(): void
    {
        $user = User::factory()->create(['status' => 'Active']);
        $other = User::factory()->create(['status' => 'Active']);

        app(FcmNotificationService::class)->sendToUser(
            $user,
            'Order Confirmed!',
            'Your order #SC-1001 is confirmed.',
            ['screen' => 'order_detail', 'order_id' => '10', 'type' => 'order_confirmed']
        );

        UserNotification::create([
            'user_id' => $other->id,
            'title' => 'Other User Alert',
            'body' => 'Should not leak',
            'type' => 'general',
        ]);

        // List notifications for $user
        $res = $this->actingAs($user, 'sanctum')->getJson('/api/v1/notifications');
        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'data.notifications')
            ->assertJsonPath('data.notifications.0.title', 'Order Confirmed!')
            ->assertJsonPath('data.notifications.0.is_read', false);

        $notifId = $res->json('data.notifications.0.id');

        // Mark single as read
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/notifications/{$notifId}/read")
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        // Cannot mark another user's notification as read
        $otherNotif = UserNotification::where('user_id', $other->id)->first();
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/notifications/{$otherNotif->id}/read")
            ->assertStatus(404);
    }

    public function test_mark_all_read_clears_all_unread_for_authenticated_user(): void
    {
        $user = User::factory()->create(['status' => 'Active']);

        UserNotification::create(['user_id' => $user->id, 'title' => 'N1', 'body' => 'B1', 'type' => 'general']);
        UserNotification::create(['user_id' => $user->id, 'title' => 'N2', 'body' => 'B2', 'type' => 'general']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertEquals(0, UserNotification::where('user_id', $user->id)->whereNull('read_at')->count());
    }

    public function test_delete_single_and_clear_all_notifications_respects_ownership(): void
    {
        $user = User::factory()->create(['status' => 'Active']);
        $other = User::factory()->create(['status' => 'Active']);

        $n1 = UserNotification::create(['user_id' => $user->id, 'title' => 'N1', 'body' => 'B1', 'type' => 'general']);
        UserNotification::create(['user_id' => $user->id, 'title' => 'N2', 'body' => 'B2', 'type' => 'order_update']);
        $otherNotif = UserNotification::create(['user_id' => $other->id, 'title' => 'Other', 'body' => 'B', 'type' => 'general']);

        // Cannot delete another user's notification
        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/notifications/{$otherNotif->id}")
            ->assertStatus(404);

        // Delete own single notification
        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/v1/notifications/{$n1->id}")
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertDatabaseMissing('user_notifications', ['id' => $n1->id]);

        // Clear all own notifications (leaves other user's intact)
        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertEquals(0, UserNotification::where('user_id', $user->id)->count());
        $this->assertEquals(1, UserNotification::where('user_id', $other->id)->count());
    }

    public function test_bulk_delete_selected_notifications_respects_ownership(): void
    {
        $user = User::factory()->create(['status' => 'Active']);
        $other = User::factory()->create(['status' => 'Active']);

        $n1 = UserNotification::create(['user_id' => $user->id, 'title' => 'N1', 'body' => 'B1', 'type' => 'general']);
        $n2 = UserNotification::create(['user_id' => $user->id, 'title' => 'N2', 'body' => 'B2', 'type' => 'general']);
        $n3 = UserNotification::create(['user_id' => $user->id, 'title' => 'N3', 'body' => 'B3', 'type' => 'general']);
        $otherNotif = UserNotification::create(['user_id' => $other->id, 'title' => 'Other', 'body' => 'B', 'type' => 'general']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/notifications/delete-selected', [
                'ids' => [$n1->id, $n2->id, $otherNotif->id],
            ])
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertDatabaseMissing('user_notifications', ['id' => $n1->id]);
        $this->assertDatabaseMissing('user_notifications', ['id' => $n2->id]);
        $this->assertDatabaseHas('user_notifications', ['id' => $n3->id]);
        $this->assertDatabaseHas('user_notifications', ['id' => $otherNotif->id]);
    }
}
