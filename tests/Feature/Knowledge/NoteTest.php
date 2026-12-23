<?php

namespace Tests\Feature\Knowledge;

use App\Models\Note;
use App\Models\NoteCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_notes(): void
    {
        $this->get(route('knowledge.notes.index'))->assertRedirect(route('login'));
        $this->post(route('knowledge.notes.store'), [])->assertRedirect(route('login'));
    }

    public function test_user_can_create_a_note_with_category_tags_and_bookmark(): void
    {
        $user = User::factory()->create();
        $category = NoteCategory::create(['user_id' => $user->id, 'name' => 'Reading']);

        $response = $this->actingAs($user)->post(route('knowledge.notes.store'), [
            'title' => 'Laravel tips',
            'body' => 'Use form requests.',
            'note_category_id' => $category->id,
            'bookmarked_url' => 'https://laravel.com/docs',
            'is_pinned' => '1',
            'tags' => 'Work, Reading, work, , Ideas',
        ]);

        $note = Note::sole();
        $response->assertRedirect(route('knowledge.notes.show', $note))->assertSessionHas('status');

        $this->assertSame($user->id, $note->user_id);
        $this->assertSame('Laravel tips', $note->title);
        $this->assertTrue($note->is_pinned);
        $this->assertSame($category->id, $note->note_category_id);

        $tags = $note->tags()->orderBy('name')->pluck('name')->all();
        $this->assertSame(['ideas', 'reading', 'work'], $tags);
        $this->assertSame(3, Tag::where('user_id', $user->id)->count());
    }

    public function test_tags_are_reused_not_duplicated_when_updated(): void
    {
        $user = User::factory()->create();
        $existing = Tag::create(['user_id' => $user->id, 'name' => 'ideas']);

        $this->actingAs($user)->post(route('knowledge.notes.store'), [
            'title' => 'First note',
            'tags' => 'ideas, writing',
        ])->assertSessionHasNoErrors();

        $note = Note::sole();
        $this->assertTrue($note->tags()->whereKey($existing->id)->exists());

        // Updating tags replaces the previous selection.
        $this->actingAs($user)->put(route('knowledge.notes.update', $note), [
            'title' => 'First note',
            'body' => 'Updated body',
            'tags' => 'writing',
        ])->assertRedirect(route('knowledge.notes.show', $note));

        $this->assertSame(['writing'], $note->fresh()->tags->pluck('name')->all());
        $this->assertSame(2, Tag::where('user_id', $user->id)->count());
    }

    public function test_note_validation_rejects_invalid_input(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $othersCategory = NoteCategory::create(['user_id' => $other->id, 'name' => 'Private']);

        $this->actingAs($user)->post(route('knowledge.notes.store'), [
            'title' => '',
            'note_category_id' => $othersCategory->id,
            'bookmarked_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['title', 'note_category_id', 'bookmarked_url']);

        $this->actingAs($user)->post(route('knowledge.notes.store'), [
            'title' => 'Valid',
            'bookmarked_url' => 'ftp://example.com/file',
        ])->assertSessionHasErrors(['bookmarked_url']);

        $this->actingAs($user)->post(route('knowledge.notes.store'), [
            'title' => 'Valid',
            'tags' => str_repeat('a', 61),
        ])->assertSessionHasErrors(['tags']);

        $this->assertDatabaseCount('notes', 0);
    }

    public function test_note_bookmarked_url_and_category_can_be_cleared_on_update(): void
    {
        $user = User::factory()->create();
        $category = NoteCategory::create(['user_id' => $user->id, 'name' => 'Work']);
        $note = Note::create([
            'user_id' => $user->id,
            'note_category_id' => $category->id,
            'title' => 'Draft',
            'body' => 'Body',
            'bookmarked_url' => 'https://example.com',
            'is_pinned' => true,
        ]);

        $this->actingAs($user)->put(route('knowledge.notes.update', $note), [
            'title' => 'Draft',
            'body' => 'Body',
            'note_category_id' => '',
            'bookmarked_url' => '',
        ])->assertRedirect(route('knowledge.notes.show', $note));

        $note->refresh();
        $this->assertNull($note->note_category_id);
        $this->assertNull($note->bookmarked_url);
        // Pinned stays unchanged when the field is omitted from a partial update.
        $this->assertTrue($note->is_pinned);
    }

    public function test_user_can_toggle_pin_and_delete_their_note(): void
    {
        $user = User::factory()->create();
        $note = Note::create(['user_id' => $user->id, 'title' => 'Pin me', 'is_pinned' => false]);

        $this->actingAs($user)->patch(route('knowledge.notes.pin', $note))->assertRedirect();
        $this->assertTrue($note->fresh()->is_pinned);

        $this->actingAs($user)->patch(route('knowledge.notes.pin', $note))->assertRedirect();
        $this->assertFalse($note->fresh()->is_pinned);

        $this->actingAs($user)->delete(route('knowledge.notes.destroy', $note))
            ->assertRedirect(route('knowledge.notes.index'));

        $this->assertDatabaseCount('notes', 0);
    }

    public function test_user_cannot_access_another_users_note(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $note = Note::create(['user_id' => $owner->id, 'title' => 'Private note']);

        $this->actingAs($intruder)->get(route('knowledge.notes.show', $note))->assertForbidden();
        $this->actingAs($intruder)->get(route('knowledge.notes.edit', $note))->assertForbidden();
        $this->actingAs($intruder)->put(route('knowledge.notes.update', $note), ['title' => 'Hacked'])->assertForbidden();
        $this->actingAs($intruder)->patch(route('knowledge.notes.pin', $note))->assertForbidden();
        $this->actingAs($intruder)->delete(route('knowledge.notes.destroy', $note))->assertForbidden();

        $this->assertDatabaseHas('notes', ['id' => $note->id, 'title' => 'Private note']);
    }

    public function test_index_lists_only_own_notes_pinned_first_with_filters(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $work = NoteCategory::create(['user_id' => $user->id, 'name' => 'Work']);
        $tag = Tag::create(['user_id' => $user->id, 'name' => 'ideas']);

        $pinned = Note::create(['user_id' => $user->id, 'title' => 'Pinned idea', 'note_category_id' => $work->id, 'is_pinned' => true]);
        $pinned->tags()->attach($tag->id);

        Note::create(['user_id' => $user->id, 'title' => 'Plain note', 'body' => 'Contains keyword zebra']);
        Note::create(['user_id' => $other->id, 'title' => 'Secret note']);

        $response = $this->actingAs($user)->get(route('knowledge.notes.index'));
        $response->assertOk()
            ->assertSee('Pinned idea')
            ->assertSee('Plain note')
            ->assertDontSee('Secret note')
            ->assertSeeInOrder(['Pinned idea', 'Plain note']);

        $this->actingAs($user)->get(route('knowledge.notes.index', ['q' => 'zebra']))
            ->assertOk()
            ->assertSee('Plain note')
            ->assertDontSee('Pinned idea');

        $this->actingAs($user)->get(route('knowledge.notes.index', ['category_id' => $work->id]))
            ->assertOk()
            ->assertSee('Pinned idea')
            ->assertDontSee('Plain note');

        $this->actingAs($user)->get(route('knowledge.notes.index', ['tag_id' => $tag->id]))
            ->assertOk()
            ->assertSee('Pinned idea')
            ->assertDontSee('Plain note');

        $this->actingAs($user)->get(route('knowledge.notes.index', ['pinned' => '0']))
            ->assertOk()
            ->assertSee('Plain note')
            ->assertDontSee('Pinned idea');
    }

    public function test_notes_are_paginated(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 14; $i++) {
            Note::create(['user_id' => $user->id, 'title' => "Note {$i}"]);
        }

        $this->actingAs($user)->get(route('knowledge.notes.index'))
            ->assertOk()
            ->assertViewHas('notes', fn ($paginator) => $paginator->total() === 14 && $paginator->count() === 12);
    }
}
