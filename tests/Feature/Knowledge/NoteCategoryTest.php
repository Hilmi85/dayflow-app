<?php

namespace Tests\Feature\Knowledge;

use App\Models\Note;
use App\Models\NoteCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_manage_note_categories(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('knowledge.categories.store'), ['name' => 'Ideas'])
            ->assertRedirect(route('knowledge.categories.index'));

        $category = NoteCategory::sole();
        $this->assertSame($user->id, $category->user_id);

        // Duplicate names are rejected per user.
        $this->actingAs($user)->post(route('knowledge.categories.store'), ['name' => 'Ideas'])
            ->assertSessionHasErrors(['name']);

        $this->actingAs($user)->put(route('knowledge.categories.update', $category), ['name' => 'Inspiration'])
            ->assertRedirect(route('knowledge.categories.index'));

        $this->assertSame('Inspiration', $category->fresh()->name);

        $this->actingAs($user)->delete(route('knowledge.categories.destroy', $category))
            ->assertRedirect(route('knowledge.categories.index'));

        $this->assertDatabaseCount('note_categories', 0);
    }

    public function test_deleting_a_note_category_keeps_notes_uncategorized(): void
    {
        $user = User::factory()->create();
        $category = NoteCategory::create(['user_id' => $user->id, 'name' => 'Ideas']);
        $note = Note::create(['user_id' => $user->id, 'note_category_id' => $category->id, 'title' => 'Note']);

        $this->actingAs($user)->delete(route('knowledge.categories.destroy', $category));

        $this->assertNull($note->fresh()->note_category_id);
    }

    public function test_user_cannot_modify_another_users_category_or_tag(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $category = NoteCategory::create(['user_id' => $owner->id, 'name' => 'Private']);
        $tag = Tag::create(['user_id' => $owner->id, 'name' => 'secret']);
        $note = Note::create(['user_id' => $owner->id, 'title' => 'Owned note']);
        $note->tags()->attach($tag->id);

        $this->actingAs($intruder)->put(route('knowledge.categories.update', $category), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($intruder)->delete(route('knowledge.categories.destroy', $category))->assertForbidden();
        $this->actingAs($intruder)->delete(route('knowledge.tags.destroy', $tag))->assertForbidden();

        $this->assertDatabaseHas('note_categories', ['id' => $category->id, 'name' => 'Private']);
        $this->assertDatabaseHas('tags', ['id' => $tag->id]);
        $this->assertDatabaseHas('note_tag', ['tag_id' => $tag->id, 'note_id' => $note->id]);
    }

    public function test_deleting_a_tag_removes_it_from_notes(): void
    {
        $user = User::factory()->create();
        $tag = Tag::create(['user_id' => $user->id, 'name' => 'ideas']);
        $note = Note::create(['user_id' => $user->id, 'title' => 'Note']);
        $note->tags()->attach($tag->id);

        $this->actingAs($user)->delete(route('knowledge.tags.destroy', $tag))->assertRedirect();

        $this->assertDatabaseCount('tags', 0);
        $this->assertDatabaseCount('note_tag', 0);
    }

    public function test_categories_page_only_lists_own_categories_and_tags(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        NoteCategory::create(['user_id' => $user->id, 'name' => 'Mine']);
        NoteCategory::create(['user_id' => $other->id, 'name' => 'Theirs']);
        Tag::create(['user_id' => $user->id, 'name' => 'mytag']);
        Tag::create(['user_id' => $other->id, 'name' => 'theirtag']);

        $this->actingAs($user)->get(route('knowledge.categories.index'))
            ->assertOk()
            ->assertSee('Mine')
            ->assertSee('mytag')
            ->assertDontSee('Theirs')
            ->assertDontSee('theirtag');
    }
}
