<?php

namespace App\Http\Controllers\Content;

use App\Enums\ContentSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Support\ListingQuery;
use App\Support\SettingBag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $defaultType = $request->user()?->isContentCreator()
            ? ContentSection::Blog
            : ContentSection::News;
        $type = ContentSection::tryFrom((string) $request->get('type', $defaultType->value))
            ?? $defaultType;

        $this->authorizeCreatorType($request, $type);

        $filters = ListingQuery::from($request, ['name', 'created_at'], 'name');

        $categories = Category::query()
            ->ofType($type)
            ->when($filters['search'] !== '', function ($query) use ($filters): void {
                $query->where(function ($nested) use ($filters): void {
                    $nested->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('slug', 'like', "%{$filters['search']}%");
                });
            })
            ->orderBy($filters['sort_by'], $filters['sort_dir'])
            ->paginate($filters['per_page'])
            ->withQueryString();

        return view('content.categories.index', [
            'type' => $type,
            'categories' => $categories,
            'filters' => $filters,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $type = ContentSection::from($validated['type']);
        $this->authorizeCreatorType($request, $type);

        Category::query()->create($validated);

        return redirect()->route('content.categories.index', ['type' => $type->value])
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(CategoryRequest $request, int $id): RedirectResponse
    {
        $category = Category::query()->findOrFail($id);
        $this->authorizeCreatorType($request, ContentSection::from($category->type));

        $validated = $request->validated();
        $type = ContentSection::from($validated['type']);
        $this->authorizeCreatorType($request, $type);
        $category->update($validated);

        return redirect()->route('content.categories.index', ['type' => $type->value])
            ->with('success', 'Kategori berhasil diupdate.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $category = Category::query()->findOrFail($id);
        $type = ContentSection::from($category->type);
        $this->authorizeCreatorType($request, $type);

        $category->delete();

        return redirect()->route('content.categories.index', ['type' => $type->value])
            ->with('success', 'Kategori berhasil dihapus.');
    }

    private function authorizeCreatorType(Request $request, ContentSection $type): void
    {
        if (! $request->user()?->isContentCreator()) {
            return;
        }

        abort_unless($type === ContentSection::Blog, 403);
        abort_unless(SettingBag::featureEnabled(ContentSection::Blog->value), 404);
    }
}
