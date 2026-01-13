<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_tasks(): void
    {
        Task::factory()->count(5)->create();
        
        $response = $this->getJson('/api/tasks');
        
        $response->assertStatus(200)
                 ->assertJsonCount(5, 'data');
    }

    public function test_can_create_task(): void
    {
        $taskData = [
            'title' => 'Test Task',
            'description' => 'Test Description',
            'status' => 'pending',
            'due_date' => '2024-12-31',
        ];
        
        $response = $this->postJson('/api/tasks', $taskData);
        
        $response->assertStatus(201)
                 ->assertJson([
                     'data' => [
                         'title' => 'Test Task',
                         'status' => 'pending',
                     ]
                 ]);
        
        $this->assertDatabaseHas('tasks', ['title' => 'Test Task']);
    }

    public function test_validation_fails_for_invalid_data(): void
    {
        $response = $this->postJson('/api/tasks', [
            'title' => '', // Empty title should fail
            'status' => 'invalid_status',
        ]);
        
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['title', 'status']);
    }

    public function test_can_update_task(): void
    {
        $task = Task::factory()->create(['status' => 'pending']);
        
        $response = $this->putJson("/api/tasks/{$task->id}", [
            'status' => 'completed',
            'title' => 'Updated Title',
        ]);
        
        $response->assertStatus(200)
                 ->assertJson([
                     'data' => [
                         'status' => 'completed',
                         'title' => 'Updated Title',
                     ]
                 ]);
    }

    public function test_can_delete_task(): void
    {
        $task = Task::factory()->create();
        
        $response = $this->deleteJson("/api/tasks/{$task->id}");
        
        $response->assertStatus(200);
        
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }
}