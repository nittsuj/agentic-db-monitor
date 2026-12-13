<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatHistorySearchTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * A session of the user (or of $owner) with one message.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function chatSession(array $attributes = [], string $message = 'Halo', ?User $owner = null, ?Project $project = null): ChatSession
    {
        $session = ChatSession::factory()
            ->for($owner ?? $this->user)
            ->for($project ?? Project::factory()->create())
            ->create($attributes);
        ChatMessage::factory()->for($session)->create(['content' => $message]);

        return $session;
    }

    /**
     * @param  array<string, string>  $query
     * @return list<string>
     */
    protected function listedIds(array $query = []): array
    {
        $ids = [];

        $this->actingAs($this->user)
            ->get(route('chat.history', $query))
            ->assertOk()
            ->assertViewHas('sessions', function ($sessions) use (&$ids): bool {
                $ids = $sessions->pluck('id')->all();

                return true;
            });

        return $ids;
    }

    public function test_search_by_title(): void
    {
        $match = $this->chatSession(['title' => 'Indeks lambat']);
        $this->chatSession(['title' => 'Backup harian']);

        $this->assertSame([$match->id], $this->listedIds(['q' => 'indeks']));
    }

    public function test_search_by_project_name(): void
    {
        $warehouse = Project::factory()->create(['name' => 'Gudang Utama']);
        $match = $this->chatSession(['title' => 'A'], project: $warehouse);
        $this->chatSession(['title' => 'B'], project: Project::factory()->create(['name' => 'Toko Online']));

        $this->assertSame([$match->id], $this->listedIds(['q' => 'gudang']));
    }

    public function test_search_by_message_content(): void
    {
        $match = $this->chatSession(['title' => 'Satu'], message: 'Ada deadlock di tabel payments');
        $this->chatSession(['title' => 'Dua'], message: 'Semua baik-baik saja');

        $this->assertSame([$match->id], $this->listedIds(['q' => 'deadlock']));
    }

    public function test_filter_by_project(): void
    {
        $project = Project::factory()->create();
        $match = $this->chatSession(project: $project);
        $this->chatSession();

        $this->assertSame([$match->id], $this->listedIds(['project' => $project->id]));
    }

    public function test_search_and_filter_apply_together(): void
    {
        $project = Project::factory()->create();
        $match = $this->chatSession(['title' => 'Indeks lambat'], project: $project);
        $this->chatSession(['title' => 'Backup harian'], project: $project);
        $this->chatSession(['title' => 'Indeks lambat juga']);

        $this->assertSame([$match->id], $this->listedIds(['q' => 'indeks', 'project' => $project->id]));
    }

    public function test_search_never_shows_another_users_sessions(): void
    {
        $mine = $this->chatSession(['title' => 'Indeks lambat']);
        $stranger = User::factory()->create();
        $theirs = $this->chatSession(['title' => 'Indeks lambat'], message: 'indeks', owner: $stranger);

        $this->assertSame([$mine->id], $this->listedIds(['q' => 'indeks']));

        $this->actingAs($this->user)
            ->get(route('chat.history', ['q' => 'indeks']))
            ->assertDontSee(route('chat.history.show', $theirs));
    }

    public function test_the_project_filter_lists_only_projects_the_user_talked_about(): void
    {
        $this->chatSession(project: Project::factory()->create(['name' => 'Punyaku']));
        $this->chatSession(owner: User::factory()->create(), project: Project::factory()->create(['name' => 'Punya Orang']));

        $this->actingAs($this->user)
            ->get(route('chat.history'))
            ->assertViewHas('projects', fn ($projects): bool => $projects->pluck('name')->all() === ['Punyaku']);
    }

    public function test_the_list_is_paginated_by_fifteen(): void
    {
        $project = Project::factory()->create();
        for ($i = 0; $i < 20; $i++) {
            $this->chatSession(project: $project);
        }

        $this->assertCount(15, $this->listedIds());
        $this->assertCount(5, $this->listedIds(['page' => '2']));
    }

    public function test_the_search_is_kept_on_the_page_links(): void
    {
        $project = Project::factory()->create();
        for ($i = 0; $i < 20; $i++) {
            $this->chatSession(['title' => "Indeks lambat {$i}"], project: $project);
        }

        $this->actingAs($this->user)
            ->get(route('chat.history', ['q' => 'indeks']))
            ->assertOk()
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('q=indeks', false)
            ->assertSee('page=2', false);
    }

    public function test_bad_input_is_rejected_without_a_crash(): void
    {
        $this->actingAs($this->user)
            ->from(route('chat.history'))
            ->get(route('chat.history', ['project' => 'not-a-uuid']))
            ->assertStatus(302)
            ->assertSessionHasErrors('project');

        $this->actingAs($this->user)
            ->from(route('chat.history'))
            ->get(route('chat.history', ['q' => Str::repeat('a', 101)]))
            ->assertStatus(302)
            ->assertSessionHasErrors('q');
    }

    public function test_an_empty_result_says_nothing_matched(): void
    {
        $this->chatSession(['title' => 'Indeks lambat']);

        $this->actingAs($this->user)
            ->get(route('chat.history', ['q' => 'zzzz']))
            ->assertOk()
            ->assertSee('Tidak ada percakapan yang cocok.')
            ->assertSee('Reset');
    }

    public function test_untitled_sessions_show_a_placeholder(): void
    {
        $this->chatSession(['title' => null]);

        $this->actingAs($this->user)->get(route('chat.history'))->assertSee('Tanpa judul');
    }

    public function test_the_number_of_queries_does_not_grow_with_the_number_of_sessions(): void
    {
        $project = Project::factory()->create();
        for ($i = 0; $i < 15; $i++) {
            $this->chatSession(project: $project);
        }
        $this->actingAs($this->user);
        $this->user->can('manage-projects');

        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('chat.history', ['q' => 'halo']))->assertOk();
            $n = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $n;
        };

        $small = $count();

        for ($i = 0; $i < 30; $i++) {
            $this->chatSession(project: Project::factory()->create());
        }

        $this->assertSame($small, $count());
    }
}
