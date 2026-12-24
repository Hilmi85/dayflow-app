<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\StoreNoteRequest;
use App\Http\Requests\Knowledge\UpdateNoteRequest;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Note::class);

        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'tag_id' => ['nullable', 'integer'],
            'pinned' => ['nullable', 'boolean'],
        ]);

        $notes = $user->notes()
            ->with(['category', 'tags'])
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(
                fn (Builder $inner) => $inner->where('title', 'like', '%'.$term.'%')
                    ->orWhere('body', 'like', '%'.$term.'%')
            ))
            ->when($filters['category_id'] ?? null, fn (Builder $query, $categoryId) => $query->where('note_category_id', $categoryId))
            ->when($filters['tag_id'] ?? null, fn (Builder $query, $tagId) => $query->whereHas(
                'tags',
                fn (Builder $tags) => $tags->where('tags.id', $tagId)
            ))
            ->when(isset($filters['pinned']), fn (Builder $query) => $query->where('is_pinned', filter_var($filters['pinned'], FILTER_VALIDATE_BOOLEAN)))
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('knowledge.notes.index', [
            'notes' => $notes,
            'categories' => $user->noteCategories()->orderBy('name')->get(),
            'tags' => $user->tags()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Note::class);

        return view('knowledge.notes.create', [
            'note' => new Note,
            'categories' => $request->user()->noteCategories()->orderBy('name')->get(),
            'tagNames' => $request->user()->tags()->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(StoreNoteRequest $request): RedirectResponse
    {
        $this->authorize('create', Note::class);

        $validated = $request->validated();

        $note = DB::transaction(function () use ($request, $validated) {
            $note = $request->user()->notes()->create([
                'title' => $validated['title'],
                'body' => $validated['body'] ?? null,
                'note_category_id' => $validated['note_category_id'] ?? null,
                'bookmarked_url' => $validated['bookmarked_url'] ?? null,
                'is_pinned' => $validated['is_pinned'] ?? false,
            ]);

            $note->tags()->sync($this->tagIds($request->user(), $validated['tags'] ?? null));

            return $note;
        });

        return redirect()->route('knowledge.notes.show', $note)->with('status', __('Note created.'));
    }

    public function show(Note $note): View
    {
        $this->authorize('view', $note);

        $note->load(['category', 'tags']);

        return view('knowledge.notes.show', [
            'note' => $note,
        ]);
    }

    public function edit(Request $request, Note $note): View
    {
        $this->authorize('update', $note);

        $note->load('tags');

        return view('knowledge.notes.edit', [
            'note' => $note,
            'categories' => $request->user()->noteCategories()->orderBy('name')->get(),
            'tagNames' => $request->user()->tags()->orderBy('name')->pluck('name'),
        ]);
    }

    public function update(UpdateNoteRequest $request, Note $note): RedirectResponse
    {
        $this->authorize('update', $note);

        $validated = $request->validated();

        DB::transaction(function () use ($request, $note, $validated) {
            $note->update(Arr::only($validated, [
                'title',
                'body',
                'note_category_id',
                'bookmarked_url',
                'is_pinned',
            ]));

            if (array_key_exists('tags', $validated)) {
                $note->tags()->sync($this->tagIds($request->user(), $validated['tags']));
            }
        });

        return redirect()->route('knowledge.notes.show', $note)->with('status', __('Note updated.'));
    }

    public function destroy(Note $note): RedirectResponse
    {
        $this->authorize('delete', $note);

        $note->delete();

        return redirect()->route('knowledge.notes.index')->with('status', __('Note deleted.'));
    }

    public function togglePin(Note $note): RedirectResponse
    {
        $this->authorize('update', $note);

        $note->update(['is_pinned' => ! $note->is_pinned]);

        return back()->with('status', __($note->is_pinned ? 'Note pinned.' : 'Note unpinned.'));
    }

    /**
     * Resolve a comma-separated tag string into the current user's tag IDs.
     *
     * @return array<int, int>
     */
    private function tagIds(User $user, ?string $tags): array
    {
        if ($tags === null || trim($tags) === '') {
            return [];
        }

        $names = collect(explode(',', $tags))
            ->map(fn (string $tag) => mb_strtolower(trim($tag)))
            ->filter()
            ->unique()
            ->take(20);

        $ids = [];

        foreach ($names as $name) {
            $ids[] = $user->tags()->firstOrCreate(['name' => $name])->id;
        }

        return $ids;
    }
}
