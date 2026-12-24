<?php

use App\Models\CustomPage;
use App\Models\Magazine;
use App\Models\MerchandiseProduct;
use App\Models\Trivia;
use App\Support\CustomPageDuplicator;
use App\Support\ImageOptimizer;
use App\Support\LinkUrl;
use App\Support\StatisticMetric;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Custom Pages')] class extends Component {
    use WithFileUploads;

    public ?int $pageId = null;
    public string $title = '';
    public string $slug = '';
    public string $status = 'draft';
    public string $displayMode = 'full';
    public string $backgroundColor = 'slate';
    public string $titleAlignment = 'left';
    public bool $pageInfoOpen = true;
    public bool $editElementOpen = true;
    public bool $addElementOpen = true;
    public array $blocks = [];
    public array $pages = [];
    public array $setlistOptions = [];
    public array $unitSongOptions = [];
    public array $magazineOptions = [];
    public array $triviaOptions = [];
    public array $merchandiseOptions = [];
    public int $selectedBlockIndex = 0;
    public ?int $selectedColumnIndex = null;
    public ?int $selectedNestedBlockIndex = null;
    public mixed $imageUpload = null;
    public array $galleryUploads = [];
    public bool $showPreview = false;
    public bool $heroEnabled = false;
    public ?string $heroImagePath = null;
    public mixed $heroImageUpload = null;

    public function mount(?int $pageId = null): void
    {
        $this->refreshPages();
        $this->loadStatisticOptions();

        if ($pageId) {
            $this->loadPage(CustomPage::query()->findOrFail($pageId));

            return;
        }

        $this->addBlock('container');
    }

    public function newPage(): void
    {
        $this->reset(['pageId', 'title', 'slug', 'blocks']);
        $this->status = 'draft';
        $this->displayMode = 'full';
        $this->backgroundColor = 'slate';
        $this->titleAlignment = 'left';
        $this->selectedBlockIndex = 0;
        $this->selectedColumnIndex = null;
        $this->selectedNestedBlockIndex = null;
        $this->imageUpload = null;
        $this->galleryUploads = [];
        $this->heroEnabled = false;
        $this->heroImagePath = null;
        $this->heroImageUpload = null;
        $this->addBlock('container');
    }

    public function editPage(int $id): void
    {
        $this->loadPage(CustomPage::query()->findOrFail($id));
    }

    public function duplicateBlock(int $index): void
    {
        if (! isset($this->blocks[$index])) {
            return;
        }

        $clone = app(CustomPageDuplicator::class)->duplicateBlock($this->blocks[$index]);

        array_splice($this->blocks, $index + 1, 0, [$clone]);

        $this->selectedBlockIndex = $index + 1;
        $this->selectedColumnIndex = null;
        $this->selectedNestedBlockIndex = null;
        $this->imageUpload = null;
        $this->galleryUploads = [];
    }

    public function addBlock(string $type): void
    {
        if (! in_array($type, ['container', 'text', 'statistic', 'image', 'video', 'gallery', 'youtube_playlist', 'internal_embed', 'button', 'embed'], true)) {
            return;
        }

        $this->blocks[] = [
            'id' => (string) Str::uuid(),
            'type' => $type,
            'data' => match ($type) {
                'container' => ['background' => 'white', 'padding' => 'medium', 'vertical_alignment' => 'top', 'columns' => [['id' => (string) Str::uuid(), 'blocks' => []]]],
                'text' => ['text' => 'Tulis isi halaman di sini.', 'alignment' => 'left', 'color' => '#2E2F3E', 'font_size' => 'base', 'heading' => 'none', 'bold' => false, 'italic' => false, 'underline' => false],
                'statistic' => ['metric' => StatisticMetric::DEFAULT, 'label' => 'Total Show Teater'],
                'image' => ['url' => '', 'alt' => '', 'source' => 'url', 'display' => 'fit'],
                'video' => ['url' => '', 'title' => ''],
                'gallery' => ['images' => [], 'initial_count' => 3],
                'youtube_playlist' => ['playlist_url' => '', 'visible_count' => 3, 'section_title' => 'Lihat konten terbaru'],
                'internal_embed' => ['content_type' => 'magazine', 'item_id' => null],
                'button' => ['label' => 'Buka tautan', 'url' => 'https://', 'alignment' => 'left', 'bg_color' => '#4F46E5', 'text_color' => '#FFFFFF'],
                'embed' => ['html' => '<div>Masukkan HTML embed di sini.</div>'],
            },
        ];

        $this->selectedBlockIndex = count($this->blocks) - 1;
        $this->selectedColumnIndex = null;
        $this->selectedNestedBlockIndex = null;
        $this->imageUpload = null;
        $this->galleryUploads = [];
    }

    public function addBlockToContainer(int $containerIndex, int $columnIndex, string $type): void
    {
        if (($this->blocks[$containerIndex]['type'] ?? null) !== 'container' || ! in_array($type, ['text', 'statistic', 'image', 'video', 'gallery', 'youtube_playlist', 'internal_embed', 'button', 'embed'], true)) {
            return;
        }

        $this->blocks[$containerIndex]['data']['columns'][$columnIndex]['blocks'][] = [
            'id' => (string) Str::uuid(),
            'type' => $type,
            'data' => match ($type) {
                'text' => ['text' => 'Tulis isi halaman di sini.', 'alignment' => 'left', 'color' => '#2E2F3E', 'font_size' => 'base', 'heading' => 'none', 'bold' => false, 'italic' => false, 'underline' => false],
                'statistic' => ['metric' => StatisticMetric::DEFAULT, 'label' => 'Total Show Teater'],
                'image' => ['url' => '', 'alt' => '', 'source' => 'url', 'display' => 'fit'],
                'video' => ['url' => '', 'title' => ''],
                'gallery' => ['images' => [], 'initial_count' => 3],
                'youtube_playlist' => ['playlist_url' => '', 'visible_count' => 3, 'section_title' => 'Lihat konten terbaru'],
                'internal_embed' => ['content_type' => 'magazine', 'item_id' => null],
                'button' => ['label' => 'Buka tautan', 'url' => 'https://', 'alignment' => 'left', 'bg_color' => '#4F46E5', 'text_color' => '#FFFFFF'],
                'embed' => ['html' => '<div>Masukkan HTML embed di sini.</div>'],
            },
        ];

        $this->selectedBlockIndex = $containerIndex;
        $this->selectedColumnIndex = $columnIndex;
        $this->selectedNestedBlockIndex = count($this->blocks[$containerIndex]['data']['columns'][$columnIndex]['blocks']) - 1;
        $this->imageUpload = null;
        $this->galleryUploads = [];
    }

    public function setContainerColumns(int $containerIndex, int $columnCount): void
    {
        if (($this->blocks[$containerIndex]['type'] ?? null) !== 'container' || ! in_array($columnCount, [1, 2], true)) {
            return;
        }

        $columns = $this->blocks[$containerIndex]['data']['columns'] ?? [];
        $columns = array_values(array_slice($columns, 0, $columnCount));

        while (count($columns) < $columnCount) {
            $columns[] = ['id' => (string) Str::uuid(), 'blocks' => []];
        }

        $this->blocks[$containerIndex]['data']['columns'] = $columns;
    }

    public function selectBlock(int $index): void
    {
        if (isset($this->blocks[$index])) {
            $this->selectedBlockIndex = $index;
            $this->selectedColumnIndex = null;
            $this->selectedNestedBlockIndex = null;
            $this->imageUpload = null;
            $this->galleryUploads = [];
            $this->resetErrorBag('imageUpload');
        }
    }

    public function selectNestedBlock(int $containerIndex, int $columnIndex, int $blockIndex): void
    {
        if (isset($this->blocks[$containerIndex]['data']['columns'][$columnIndex]['blocks'][$blockIndex])) {
            $this->selectedBlockIndex = $containerIndex;
            $this->selectedColumnIndex = $columnIndex;
            $this->selectedNestedBlockIndex = $blockIndex;
            $this->imageUpload = null;
            $this->galleryUploads = [];
            $this->resetErrorBag('imageUpload');
        }
    }

    public function removeBlock(int $index): void
    {
        if (! isset($this->blocks[$index])) {
            return;
        }

        $this->deleteBlockFile($this->blocks[$index]);

        array_splice($this->blocks, $index, 1);
        $this->selectedBlockIndex = max(0, min($this->selectedBlockIndex, count($this->blocks) - 1));
        $this->imageUpload = null;
        $this->galleryUploads = [];
    }

    public function sortBlock(string $item, int $position): void
    {
        $from = collect($this->blocks)->search(fn (array $block): bool => $block['id'] === $item);

        if ($from === false || $from === $position) {
            return;
        }

        $block = $this->blocks[$from];
        array_splice($this->blocks, $from, 1);
        array_splice($this->blocks, $position, 0, [$block]);
        $this->selectedBlockIndex = $position;
    }

    public function sortNestedBlock(string $item, int $position): void
    {
        foreach ($this->blocks as $containerIndex => $block) {
            if (($block['type'] ?? null) !== 'container') {
                continue;
            }

            foreach (($block['data']['columns'] ?? []) as $columnIndex => $column) {
                $nestedBlocks = $column['blocks'] ?? [];
                $from = collect($nestedBlocks)->search(fn (array $nestedBlock): bool => ($nestedBlock['id'] ?? null) === $item);

                if ($from === false) {
                    continue;
                }

                if ($from !== $position) {
                    $moved = $nestedBlocks[$from];
                    array_splice($nestedBlocks, $from, 1);
                    array_splice($nestedBlocks, $position, 0, [$moved]);
                    $this->blocks[$containerIndex]['data']['columns'][$columnIndex]['blocks'] = $nestedBlocks;
                }

                $this->selectedBlockIndex = $containerIndex;
                $this->selectedColumnIndex = $columnIndex;
                $this->selectedNestedBlockIndex = $position;

                return;
            }
        }
    }

    public function removeNestedBlock(int $containerIndex, int $columnIndex, int $blockIndex): void
    {
        if (! isset($this->blocks[$containerIndex]['data']['columns'][$columnIndex]['blocks'][$blockIndex])) {
            return;
        }

        $this->deleteBlockFile($this->blocks[$containerIndex]['data']['columns'][$columnIndex]['blocks'][$blockIndex]);

        array_splice($this->blocks[$containerIndex]['data']['columns'][$columnIndex]['blocks'], $blockIndex, 1);
        $this->selectedBlockIndex = $containerIndex;
        $this->selectedColumnIndex = null;
        $this->selectedNestedBlockIndex = null;
        $this->imageUpload = null;
        $this->galleryUploads = [];
    }

    public function setPageBackground(string $color): void
    {
        $this->backgroundColor = $color;
    }

    public function applyPageBackground(string $color): void
    {
        $color = $this->normalizeHexColor($color);

        if ($color !== null) {
            $this->backgroundColor = $color;
        }
    }

    public function setBlockBackground(string $color): void
    {
        if (isset($this->blocks[$this->selectedBlockIndex])) {
            $this->blocks[$this->selectedBlockIndex]['data']['background'] = $color;
        }
    }

    public function applyBlockBackground(string $color): void
    {
        if (! isset($this->blocks[$this->selectedBlockIndex])) {
            return;
        }

        $color = $this->normalizeHexColor($color);

        if ($color !== null) {
            $this->blocks[$this->selectedBlockIndex]['data']['background'] = $color;
        }
    }

    public function toggleAside(string $section): void
    {
        match ($section) {
            'pageInfo' => $this->pageInfoOpen = ! $this->pageInfoOpen,
            'editElement' => $this->editElementOpen = ! $this->editElementOpen,
            'addElement' => $this->addElementOpen = ! $this->addElementOpen,
            default => null,
        };
    }

    private function normalizeHexColor(string $color): ?string
    {
        if (preg_match('/^(?:#)?([0-9A-Fa-f]{6})$/', $color, $hex)) {
            return '#'.strtolower($hex[1]);
        }

        return null;
    }

    public function save(string $nextStatus = 'draft'): void
    {
        abort_if(auth()->user()?->isViewOnly(), 403);

        if ($this->pageId) {
            Gate::authorize('update', CustomPage::query()->findOrFail($this->pageId));
        } else {
            Gate::authorize('create', CustomPage::class);
        }

        $this->resetErrorBag('imageUpload');
        $this->validatePage($nextStatus);

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        if ($this->heroImageUpload) {
            if ($this->heroImagePath) {
                Storage::disk('public')->delete($this->heroImagePath);
            }

            $this->heroImagePath = ImageOptimizer::store($this->heroImageUpload, 'pages/hero');
            $this->heroImageUpload = null;
        }

        $page = CustomPage::query()->updateOrCreate(
            ['id' => $this->pageId],
            [
                'title' => $this->title,
                'slug' => $this->uniqueSlug(),
                'status' => $nextStatus,
                'display_mode' => $this->displayMode,
                'background_color' => $this->backgroundColor,
                'title_alignment' => $this->titleAlignment,
                'hero_enabled' => $this->heroEnabled,
                'hero_image' => $this->heroImagePath,
                'blocks' => array_values($this->blocks),
            ],
        );

        $this->loadPage($page);
        $this->refreshPages();
        Flux::toast(variant: 'success', text: $nextStatus === 'published' ? __('Page published.') : __('Draft saved.'));
    }

    public function deletePage(): void
    {
        abort_if(auth()->user()?->isViewOnly(), 403);

        if ($this->pageId) {
            $page = CustomPage::query()->findOrFail($this->pageId);

            Gate::authorize('delete', $page);

            foreach ($page->blocks ?? [] as $block) {
                $this->deleteBlockFile($block);
            }

            if (filled($page->hero_image)) {
                Storage::disk('public')->delete($page->hero_image);
            }

            $page->delete();
        }

        $this->newPage();
        $this->refreshPages();
        $this->redirectRoute('pages.index');
        Flux::toast(variant: 'success', text: __('Page deleted.'));
    }

    public function uploadImage(): void
    {
        abort_if(auth()->user()?->isViewOnly(), 403);

        $this->validate([
            'imageUpload' => ['nullable', 'image', 'max:3072', 'dimensions:max_width=8000,max_height=8000'],
        ]);

        if (! $this->imageUpload) {
            return;
        }

        $data = $this->selectedImageBlockData();

        if (! is_array($data)) {
            return;
        }

        if (! blank($data['storage_path'] ?? null)) {
            Storage::disk('public')->delete($data['storage_path']);
        }

        $data['storage_path'] = ImageOptimizer::store($this->imageUpload, 'pages');
        $data['source'] = 'upload';
        $data['url'] = '';
        $this->updateSelectedImageData($data);
        $this->imageUpload = null;
        $this->galleryUploads = [];

        Flux::toast(variant: 'success', text: __('Image uploaded.'));
    }

    public function removeImage(): void
    {
        abort_if(auth()->user()?->isViewOnly(), 403);

        $data = $this->selectedImageBlockData();

        if (! is_array($data)) {
            return;
        }

        if (! blank($data['storage_path'] ?? null)) {
            Storage::disk('public')->delete($data['storage_path']);
        }

        $data['storage_path'] = null;
        $data['source'] = 'url';
        $data['url'] = '';
        $this->updateSelectedImageData($data);
        $this->imageUpload = null;
        $this->galleryUploads = [];

        Flux::toast(variant: 'success', text: __('Image removed.'));
    }

    public function selectedImagePreviewUrl(): ?string
    {
        $data = $this->selectedImageBlockData();

        if (! is_array($data)) {
            return null;
        }

        if ($this->imageUpload && $this->imageUpload->isPreviewable()) {
            return $this->imageUpload->temporaryUrl();
        }

        if (! blank($data['storage_path'] ?? null)) {
            return Storage::disk('public')->url($data['storage_path']);
        }

        return filled($data['url'] ?? null) ? $data['url'] : null;
    }

    public function heroImagePreviewUrl(): ?string
    {
        if ($this->heroImageUpload && $this->heroImageUpload->isPreviewable()) {
            return $this->heroImageUpload->temporaryUrl();
        }

        if (filled($this->heroImagePath)) {
            return Storage::disk('public')->url($this->heroImagePath);
        }

        return null;
    }

    public function uploadGalleryImages(): void
    {
        abort_if(auth()->user()?->isViewOnly(), 403);

        $this->validate([
            'galleryUploads' => ['array', 'max:8'],
            'galleryUploads.*' => ['image', 'max:3072', 'dimensions:max_width=8000,max_height=8000'],
        ], [
            'galleryUploads.max' => __('A gallery can hold at most 8 images.'),
        ]);

        $data = $this->selectedBlockData();

        if (! is_array($data) || ($this->selectedBlockType() !== 'gallery') || $this->galleryUploads === []) {
            return;
        }

        $images = $data['images'] ?? [];

        foreach ($this->galleryUploads as $upload) {
            if (count($images) >= 8) {
                break;
            }

            if (! $upload) {
                continue;
            }

            $images[] = [
                'storage_path' => ImageOptimizer::store($upload, 'pages/gallery'),
                'alt' => '',
            ];
        }

        $data['images'] = array_values($images);

        $initialCount = (int) ($data['initial_count'] ?? 3);
        $data['initial_count'] = max(1, min($initialCount, count($data['images'])));

        $this->updateSelectedBlockData($data);
        $this->galleryUploads = [];

        Flux::toast(variant: 'success', text: __('Images uploaded.'));
    }

    public function removeGalleryImage(int $imageIndex): void
    {
        abort_if(auth()->user()?->isViewOnly(), 403);

        $data = $this->selectedBlockData();

        if (! is_array($data) || ($this->selectedBlockType() !== 'gallery')) {
            return;
        }

        $images = array_values($data['images'] ?? []);

        if (! isset($images[$imageIndex])) {
            return;
        }

        if (! blank($images[$imageIndex]['storage_path'] ?? null)) {
            Storage::disk('public')->delete($images[$imageIndex]['storage_path']);
        }

        array_splice($images, $imageIndex, 1);
        $data['images'] = $images;
        $this->updateSelectedBlockData($data);

        Flux::toast(variant: 'success', text: __('Image removed.'));
    }

    /**
     * @return array<int, array{url: string, alt: string}>
     */
    public function galleryImagePreviews(): array
    {
        $data = $this->selectedBlockData();

        if (! is_array($data)) {
            return [];
        }

        $previews = [];

        foreach (($data['images'] ?? []) as $image) {
            $path = $image['storage_path'] ?? null;

            $previews[] = [
                'url' => blank($path) ? '' : Storage::disk('public')->url($path),
                'alt' => (string) ($image['alt'] ?? ''),
            ];
        }

        return $previews;
    }

    private function selectedBlockType(): ?string
    {
        if ($this->selectedColumnIndex === null || $this->selectedNestedBlockIndex === null) {
            return $this->blocks[$this->selectedBlockIndex]['type'] ?? null;
        }

        return $this->blocks[$this->selectedBlockIndex]['data']['columns'][$this->selectedColumnIndex]['blocks'][$this->selectedNestedBlockIndex]['type'] ?? null;
    }

    private function selectedBlockData(): ?array
    {
        if ($this->selectedColumnIndex === null || $this->selectedNestedBlockIndex === null) {
            return $this->blocks[$this->selectedBlockIndex]['data'] ?? null;
        }

        return $this->blocks[$this->selectedBlockIndex]['data']['columns'][$this->selectedColumnIndex]['blocks'][$this->selectedNestedBlockIndex]['data'] ?? null;
    }

    private function updateSelectedBlockData(array $data): void
    {
        if ($this->selectedColumnIndex === null || $this->selectedNestedBlockIndex === null) {
            $this->blocks[$this->selectedBlockIndex]['data'] = $data;

            return;
        }

        $this->blocks[$this->selectedBlockIndex]['data']['columns'][$this->selectedColumnIndex]['blocks'][$this->selectedNestedBlockIndex]['data'] = $data;
    }

    private function isSelectedBlockImage(): bool
    {
        if ($this->selectedColumnIndex === null || $this->selectedNestedBlockIndex === null) {
            return ($this->blocks[$this->selectedBlockIndex]['type'] ?? null) === 'image';
        }

        return ($this->blocks[$this->selectedBlockIndex]['data']['columns'][$this->selectedColumnIndex]['blocks'][$this->selectedNestedBlockIndex]['type'] ?? null) === 'image';
    }

    private function selectedImageBlockData(): ?array
    {
        if (! $this->isSelectedBlockImage()) {
            return null;
        }

        if ($this->selectedColumnIndex === null || $this->selectedNestedBlockIndex === null) {
            return $this->blocks[$this->selectedBlockIndex]['data'] ?? null;
        }

        return $this->blocks[$this->selectedBlockIndex]['data']['columns'][$this->selectedColumnIndex]['blocks'][$this->selectedNestedBlockIndex]['data'] ?? null;
    }

    private function updateSelectedImageData(array $data): void
    {
        if ($this->selectedColumnIndex === null || $this->selectedNestedBlockIndex === null) {
            $this->blocks[$this->selectedBlockIndex]['data'] = $data;

            return;
        }

        $this->blocks[$this->selectedBlockIndex]['data']['columns'][$this->selectedColumnIndex]['blocks'][$this->selectedNestedBlockIndex]['data'] = $data;
    }

    private function deleteBlockFile(array $block): void
    {
        if (($block['type'] ?? null) === 'container') {
            foreach (($block['data']['columns'] ?? []) as $column) {
                foreach (($column['blocks'] ?? []) as $nestedBlock) {
                    $this->deleteBlockFile($nestedBlock);
                }
            }

            return;
        }

        if (($block['type'] ?? null) === 'gallery') {
            foreach (($block['data']['images'] ?? []) as $image) {
                if (! blank($image['storage_path'] ?? null)) {
                    Storage::disk('public')->delete($image['storage_path']);
                }
            }

            return;
        }

        if (($block['type'] ?? null) !== 'image' || blank($block['data']['storage_path'] ?? null)) {
            return;
        }

        Storage::disk('public')->delete($block['data']['storage_path']);
    }

    private function refreshPages(): void
    {
        $this->pages = CustomPage::query()->latest('updated_at')->get()->toArray();
    }

    private function loadStatisticOptions(): void
    {
        $this->setlistOptions = DB::table('show_teater')
            ->whereNull('deleted_at')
            ->whereNotNull('setlist')
            ->where('setlist', '!=', '')
            ->distinct()
            ->orderBy('setlist')
            ->pluck('setlist')
            ->all();
        $this->unitSongOptions = DB::table('show_teater')
            ->whereNull('deleted_at')
            ->whereNotNull('unit_song')
            ->where('unit_song', '!=', '')
            ->distinct()
            ->orderBy('unit_song')
            ->pluck('unit_song')
            ->all();

        $this->magazineOptions = Magazine::query()
            ->latest('created_at')
            ->pluck('title', 'id')
            ->all();
        $this->triviaOptions = Trivia::query()
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->pluck('title', 'id')
            ->all();
        $this->merchandiseOptions = MerchandiseProduct::query()
            ->active()
            ->ordered()
            ->pluck('name', 'id')
            ->all();
    }

    private function loadPage(CustomPage $page): void
    {
        $this->pageId = $page->id;
        $this->title = $page->title;
        $this->slug = $page->slug;
        $this->status = $page->status;
        $this->displayMode = $page->display_mode ?? 'full';
        $this->backgroundColor = $page->background_color ?? 'slate';
        $this->titleAlignment = $page->title_alignment ?? 'left';
        $this->heroEnabled = (bool) ($page->hero_enabled ?? false);
        $this->heroImagePath = $page->hero_image;
        $this->heroImageUpload = null;
        $this->blocks = array_values($page->blocks ?? []);
        $this->selectedBlockIndex = 0;
        $this->selectedColumnIndex = null;
        $this->selectedNestedBlockIndex = null;
        $this->imageUpload = null;
        $this->galleryUploads = [];
    }

    private function uniqueSlug(): string
    {
        $baseSlug = Str::slug($this->slug ?: $this->title);
        $slug = $baseSlug;
        $suffix = 2;

        while (CustomPage::query()->where('slug', $slug)->where('id', '!=', $this->pageId)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }

    private function validatePage(string $nextStatus): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('custom_pages', 'slug')->ignore($this->pageId)],
            'displayMode' => ['required', 'in:full,welcome'],
            'backgroundColor' => ['required', 'regex:/^(?:white|slate|indigo|transparent|#[0-9A-Fa-f]{6})$/'],
            'titleAlignment' => ['required', 'in:left,center,right'],
            'heroEnabled' => ['boolean'],
            'heroImageUpload' => ['nullable', 'image', 'max:3072', 'dimensions:max_width=8000,max_height=8000'],
            'blocks' => ['array', 'min:1'],
            'blocks.*.id' => ['required', 'string', 'max:80'],
            'blocks.*.type' => ['required', 'in:container,text,statistic,image,video,gallery,youtube_playlist,internal_embed,button,embed'],
            'blocks.*.data' => ['array'],
            'blocks.*.data.background' => ['nullable', 'regex:/^(?:white|soft|accent|transparent|#[0-9A-Fa-f]{6})$/'],
            'blocks.*.data.vertical_alignment' => ['nullable', 'in:top,middle,bottom'],
            'blocks.*.data.alignment' => ['nullable', 'in:left,center,right,justify'],
            'blocks.*.data.color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'blocks.*.data.font_size' => ['nullable', 'in:sm,base,lg,xl,2xl,3xl,4xl'],
            'blocks.*.data.heading' => ['nullable', 'in:none,h1,h2,h3,h4'],
            'blocks.*.data.section_title' => ['nullable', 'string', 'max:120'],
            'blocks.*.data.content_type' => ['nullable', 'in:magazine,trivia,merchandise'],
            'blocks.*.data.item_id' => ['nullable', 'integer'],
            'blocks.*.data.bg_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'blocks.*.data.text_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'blocks.*.data.source' => ['nullable', 'in:url,upload'],
            'blocks.*.data.display' => ['nullable', 'in:fit,contain,auto,original'],
            'blocks.*.data.bold' => ['nullable', 'boolean'],
            'blocks.*.data.italic' => ['nullable', 'boolean'],
            'blocks.*.data.underline' => ['nullable', 'boolean'],
            'blocks.*.data.metric' => ['nullable', Rule::in(StatisticMetric::values())],
            'blocks.*.data.columns.*.blocks.*.id' => ['required', 'string', 'max:80'],
            'blocks.*.data.columns.*.blocks.*.type' => ['required', 'in:text,statistic,image,video,gallery,youtube_playlist,internal_embed,button,embed'],
            'blocks.*.data.columns.*.blocks.*.data' => ['array'],
            'blocks.*.data.columns.*.blocks.*.data.alignment' => ['nullable', 'in:left,center,right,justify'],
            'blocks.*.data.columns.*.blocks.*.data.color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'blocks.*.data.columns.*.blocks.*.data.font_size' => ['nullable', 'in:sm,base,lg,xl,2xl,3xl,4xl'],
            'blocks.*.data.columns.*.blocks.*.data.heading' => ['nullable', 'in:none,h1,h2,h3,h4'],
            'blocks.*.data.columns.*.blocks.*.data.section_title' => ['nullable', 'string', 'max:120'],
            'blocks.*.data.columns.*.blocks.*.data.content_type' => ['nullable', 'in:magazine,trivia,merchandise'],
            'blocks.*.data.columns.*.blocks.*.data.item_id' => ['nullable', 'integer'],
            'blocks.*.data.columns.*.blocks.*.data.bg_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'blocks.*.data.columns.*.blocks.*.data.text_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'blocks.*.data.columns.*.blocks.*.data.source' => ['nullable', 'in:url,upload'],
            'blocks.*.data.columns.*.blocks.*.data.display' => ['nullable', 'in:fit,contain,auto,original'],
            'blocks.*.data.columns.*.blocks.*.data.bold' => ['nullable', 'boolean'],
            'blocks.*.data.columns.*.blocks.*.data.italic' => ['nullable', 'boolean'],
            'blocks.*.data.columns.*.blocks.*.data.underline' => ['nullable', 'boolean'],
            'blocks.*.data.columns.*.blocks.*.data.metric' => ['nullable', Rule::in(StatisticMetric::values())],
        ]);

        if (! in_array($nextStatus, ['draft', 'published'], true)) {
            $this->addError('status', __('Invalid page status.'));
            return;
        }

        foreach ($this->blocks as $index => $block) {
            $this->validateBlockRecursive($block, "blocks.{$index}");
        }

        if ($nextStatus === 'published' && $this->getErrorBag()->isNotEmpty()) {
            $this->addError('status', __('Fix the block errors before publishing.'));
        }
    }

    private function validateBlockRecursive(array $block, string $path): void
    {
        if (($block['type'] ?? null) === 'container') {
            foreach (($block['data']['columns'] ?? []) as $columnIndex => $column) {
                foreach (($column['blocks'] ?? []) as $nestedBlockIndex => $nestedBlock) {
                    $this->validateBlockRecursive(
                        $nestedBlock,
                        "{$path}.data.columns.{$columnIndex}.blocks.{$nestedBlockIndex}",
                    );
                }
            }

            return;
        }

        $this->validateBlock($block, $path);
    }

    private function validateBlock(array $block, string $path): void
    {
        $data = $block['data'] ?? [];
        $type = $block['type'] ?? null;

        if ($type === 'image') {
            $hasStoredFile = ! blank($data['storage_path'] ?? null);
            $source = $data['source'] ?? ($hasStoredFile ? 'upload' : 'url');

            if ($source === 'upload') {
                if (! $hasStoredFile) {
                    $this->addError("{$path}.data.storage_path", __('Upload an image.'));
                }

                return;
            }

            $url = $data['url'] ?? null;

            if (blank($url)) {
                $this->addError("{$path}.data.url", __('This block field is required.'));
            } elseif (! filter_var($url, FILTER_VALIDATE_URL)) {
                $this->addError("{$path}.data.url", __('Enter a valid URL.'));
            }

            return;
        }

        if ($type === 'gallery') {
            $images = array_values($data['images'] ?? []);

            if ($images === []) {
                $this->addError("{$path}.data.images", __('Upload at least one image.'));
            } elseif (count($images) > 8) {
                $this->addError("{$path}.data.images", __('A gallery can hold at most 8 images.'));
            }

            $initialCount = (int) ($data['initial_count'] ?? 3);

            if ($initialCount < 1 || $initialCount > max(1, count($images))) {
                $this->addError("{$path}.data.initial_count", __('Choose how many images show first.'));
            }

            return;
        }


        if ($type === 'youtube_playlist') {
            $url = $data['playlist_url'] ?? null;

            if (blank($url)) {
                $this->addError("{$path}.data.playlist_url", __('Enter a YouTube playlist URL.'));
            } elseif (! \App\Support\YoutubeRss::playlistId((string) $url)) {
                $this->addError("{$path}.data.playlist_url", __('Enter a valid YouTube playlist URL.'));
            }

            $visibleCount = (int) ($data['visible_count'] ?? 3);

            if ($visibleCount < 1 || $visibleCount > 4) {
                $this->addError("{$path}.data.visible_count", __('Choose between 1 and 4 cards.'));
            }

            return;
        }

        $requiredField = match ($type) {
            'text' => 'text',
            'statistic' => 'metric',
            'video' => 'url',
            'button' => 'label',
            'embed' => 'html',
            default => null,
        };

        if ($requiredField && blank($data[$requiredField] ?? null)) {
            $this->addError("{$path}.data.{$requiredField}", __('This block field is required.'));
        }

        if ($type === 'internal_embed') {
            $contentType = (string) ($data['content_type'] ?? '');

            if (! in_array($contentType, ['magazine', 'trivia', 'merchandise'], true)) {
                $this->addError("{$path}.data.content_type", __('Choose a content type.'));

                return;
            }

            $itemId = (int) ($data['item_id'] ?? 0);

            if ($itemId <= 0 || ! $this->internalEmbedItemExists($contentType, $itemId)) {
                $this->addError("{$path}.data.item_id", __('Choose a valid content item.'));
            }

            return;
        }

        if ($type === 'video') {
            $url = (string) ($data['url'] ?? null);

            if (! preg_match('~(?:youtu\.be/|youtube\.com/)~i', $url)) {
                $this->addError("{$path}.data.url", __('Enter a valid YouTube URL.'));
            } elseif (! filter_var($url, FILTER_VALIDATE_URL)) {
                $this->addError("{$path}.data.url", __('Enter a valid URL.'));
            }

            return;
        }

        if ($type === 'button' && ! LinkUrl::isValid($data['url'] ?? null)) {
            $this->addError("{$path}.data.url", __('Enter a valid URL or internal path (/...).'));
        }
    }

    private function internalEmbedItemExists(string $contentType, int $itemId): bool
    {
        return match ($contentType) {
            'magazine' => Magazine::query()->whereKey($itemId)->exists(),
            'trivia' => Trivia::query()->whereKey($itemId)->exists(),
            'merchandise' => MerchandiseProduct::query()->whereKey($itemId)->active()->exists(),
            default => false,
        };
    }
};
?>

<section class="mx-auto w-full max-w-7xl space-y-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <flux:heading size="xl">{{ __('Tambah Halaman Baru') }}</flux:heading>
                <flux:subheading>{{ __('Buat halaman publik dengan blok yang dapat dipindahkan.') }}</flux:subheading>
            </div>
            <div class="flex flex-wrap gap-2">
                <flux:button wire:click="$toggle('showPreview')" icon="eye" :disabled="auth()->user()?->isViewOnly()">{{ __('Preview') }}</flux:button>
                <flux:button wire:click="save" icon="archive-box" :disabled="auth()->user()?->isViewOnly()">{{ __('Save draft') }}</flux:button>
                <flux:button wire:click="save('published')" variant="primary" icon="globe-alt" :disabled="auth()->user()?->isViewOnly()">{{ __('Publish') }}</flux:button>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_280px]">
            <section class="min-w-0 space-y-4">
                <flux:input wire:model.live="title" :label="__('Page title')" placeholder="Contoh: Profil Oshimen" />
                <flux:error name="title" />

                <div wire:sort="sortBlock" class="space-y-3 rounded-2xl border border-dashed border-zinc-300 bg-zinc-100/70 p-4 dark:border-zinc-600 dark:bg-zinc-950/40">
                    @forelse ($blocks as $index => $block)
                        <article wire:sort:item="{{ $block['id'] }}" wire:key="block-{{ $block['id'] }}" wire:click="selectBlock({{ $index }})" class="group cursor-pointer rounded-2xl border bg-white p-5 shadow-sm transition dark:bg-zinc-900 {{ $selectedBlockIndex === $index ? 'border-indigo-500 ring-2 ring-indigo-500/20' : 'border-zinc-200 dark:border-zinc-700' }}">
                            <div class="mb-3 flex items-center justify-between gap-3 text-xs font-semibold uppercase tracking-wider text-zinc-500">
                                <span class="flex items-center gap-2"><flux:icon name="bars-3" class="size-4 cursor-grab" /> {{ $block['type'] }}</span>
                                <div class="flex items-center gap-1">
                                    @if (($block['type'] ?? null) === 'container')
                                        <flux:tooltip content="{{ __('Duplicate container') }}">
                                            <flux:button wire:click.stop="duplicateBlock({{ $index }})" icon="document-duplicate" size="sm" square :aria-label="__('Duplicate container')" />
                                        </flux:tooltip>
                                    @endif
                                    <flux:button wire:click.stop="removeBlock({{ $index }})" icon="trash" size="sm" square :aria-label="__('Remove block')" />
                                </div>
                            </div>
                            <x-custom-page-block :block="$block" preview />
                        </article>
                    @empty
                        <div class="flex min-h-64 items-center justify-center rounded-xl border border-dashed border-zinc-300 text-sm text-zinc-500">{{ __('Tambahkan blok dari panel kanan.') }}</div>
                    @endforelse
                </div>
            </section>

            <aside class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
                <div>
                    <button type="button" wire:click="toggleAside('pageInfo')" aria-expanded="{{ $pageInfoOpen ? 'true' : 'false' }}" class="flex w-full items-center justify-between gap-2 px-1 py-0.5 text-left">
                        <flux:heading size="sm">{{ __('Page Information') }}</flux:heading>
                        <flux:icon name="chevron-down" class="{{ $pageInfoOpen ? '' : '-rotate-90' }} size-4 shrink-0 text-zinc-400 transition-transform" />
                    </button>
                    @if ($pageInfoOpen)
                        <div class="mt-4 space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <flux:input wire:model.live="slug" :label="__('Custom slug (optional)')" placeholder="profil-oshimen" />
                            <flux:error name="slug" />
                            <flux:select wire:model.live="titleAlignment" :label="__('Title alignment')">
                                <flux:select.option value="left">{{ __('Left') }}</flux:select.option>
                                <flux:select.option value="center">{{ __('Center') }}</flux:select.option>
                                <flux:select.option value="right">{{ __('Right') }}</flux:select.option>
                            </flux:select>
                            <flux:select wire:model.live="displayMode" :label="__('Page display')">
                                <flux:select.option value="full">{{ __('Full page') }}</flux:select.option>
                                <flux:select.option value="welcome">{{ __('Welcome header and footer') }}</flux:select.option>
                            </flux:select>
                            @include('custom-pages.background-fields', [
                                'valuePath' => 'backgroundColor',
                                'label' => __('Page background'),
                                'presetHexes' => ['white' => '#FFFFFF', 'slate' => '#F1F5F9', 'indigo' => '#EEF2FF'],
                                'presetLabels' => ['white' => 'White', 'slate' => 'Soft gray', 'indigo' => 'Indigo'],
                                'onChange' => 'applyPageBackground',
                                'onPreset' => 'setPageBackground',
                            ])

                            <div class="space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                                <label class="inline-flex items-center gap-2 text-sm font-medium">
                                    <input type="checkbox" wire:model.live="heroEnabled" class="h-4 w-4 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-500 dark:border-zinc-600 dark:bg-zinc-800">
                                    {{ __('Tampilkan Hero') }}
                                </label>
                                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Judul halaman ditampilkan di atas gambar hero.') }}</flux:text>

                                @if ($heroEnabled)
                                    <div class="space-y-2">
                                        <flux:label>{{ __('Hero Image') }}</flux:label>
                                        @if ($this->heroImagePreviewUrl())
                                            <img src="{{ $this->heroImagePreviewUrl() }}" alt="Hero preview" class="h-auto w-full rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">
                                        @endif
                                        <input type="file" wire:model="heroImageUpload" accept="image/*" class="block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800">
                                        @error('heroImageUpload')
                                            <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                @if (isset($blocks[$selectedBlockIndex]))
                    <div>
                        <button type="button" wire:click="toggleAside('editElement')" aria-expanded="{{ $editElementOpen ? 'true' : 'false' }}" class="flex w-full items-center justify-between gap-2 px-1 py-0.5 text-left">
                            <flux:heading size="sm">{{ __('Edit element') }}</flux:heading>
                            <flux:icon name="chevron-down" class="{{ $editElementOpen ? '' : '-rotate-90' }} size-4 shrink-0 text-zinc-400 transition-transform" />
                        </button>
                        @if ($editElementOpen)
                            <div wire:key="edit-element-{{ $selectedBlockIndex }}-{{ $selectedColumnIndex ?? 'top' }}-{{ $selectedNestedBlockIndex ?? 'top' }}" class="mt-4 space-y-4 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        @if ($selectedColumnIndex !== null && $selectedNestedBlockIndex !== null && isset($blocks[$selectedBlockIndex]['data']['columns'][$selectedColumnIndex]['blocks'][$selectedNestedBlockIndex]))
                            @php
                                $nestedPath = "blocks.{$selectedBlockIndex}.data.columns.{$selectedColumnIndex}.blocks.{$selectedNestedBlockIndex}";
                                $nestedType = $blocks[$selectedBlockIndex]['data']['columns'][$selectedColumnIndex]['blocks'][$selectedNestedBlockIndex]['type'];
                            @endphp
                            <flux:text class="text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('Editing nested :type', ['type' => $nestedType]) }}</flux:text>
                            @if ($nestedType === 'text')
                                @include('custom-pages.text-fields', ['path' => $nestedPath])
                            @elseif ($nestedType === 'statistic')
                                @include('custom-pages.statistic-fields', ['path' => $nestedPath])
                            @elseif ($nestedType === 'image')
                                @include('custom-pages.image-fields', ['path' => $nestedPath])
                            @elseif ($nestedType === 'video')
                                <flux:input wire:model.live="{{ $nestedPath }}.data.url" :label="__('YouTube URL')" type="url" />
                                <flux:input wire:model.live="{{ $nestedPath }}.data.title" :label="__('Video title')" />
                            @elseif ($nestedType === 'gallery')
                                @include('custom-pages.gallery-fields', ['path' => $nestedPath])
                            @elseif ($nestedType === 'youtube_playlist')
                                @include('custom-pages.youtube-playlist-fields', ['path' => $nestedPath])
                            @elseif ($nestedType === 'internal_embed')
                                @include('custom-pages.internal-embed-fields', ['path' => $nestedPath])
                            @elseif ($nestedType === 'button')
                                @include('custom-pages.button-fields', ['path' => $nestedPath])
                            @elseif ($nestedType === 'embed')
                                <flux:textarea wire:model.live="{{ $nestedPath }}.data.html" :label="__('Embed HTML')" rows="8" />
                            @endif
                        @elseif (in_array($blocks[$selectedBlockIndex]['type'], ['text'], true))
                            @include('custom-pages.text-fields', ['path' => "blocks.{$selectedBlockIndex}"])
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'statistic')
                            @include('custom-pages.statistic-fields', ['path' => "blocks.{$selectedBlockIndex}"])
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'container')
                            @include('custom-pages.background-fields', [
                                'valuePath' => "blocks.{$selectedBlockIndex}.data.background",
                                'label' => __('Element background'),
                                'presetHexes' => ['white' => '#FFFFFF', 'soft' => '#F4F4F5', 'accent' => '#4F46E5'],
                                'presetLabels' => ['white' => 'White', 'soft' => 'Soft gray', 'accent' => 'Accent'],
                                'onChange' => 'applyBlockBackground',
                                'onPreset' => 'setBlockBackground',
                            ])
                            <flux:select wire:model.live="blocks.{{ $selectedBlockIndex }}.data.padding" :label="__('Padding')">
                                <flux:select.option value="small">{{ __('Small') }}</flux:select.option>
                                <flux:select.option value="medium">{{ __('Medium') }}</flux:select.option>
                                <flux:select.option value="large">{{ __('Large') }}</flux:select.option>
                            </flux:select>
                            <flux:select wire:model.live="blocks.{{ $selectedBlockIndex }}.data.vertical_alignment" :label="__('Vertical alignment')">
                                <flux:select.option value="top">{{ __('Top') }}</flux:select.option>
                                <flux:select.option value="middle">{{ __('Middle') }}</flux:select.option>
                                <flux:select.option value="bottom">{{ __('Bottom') }}</flux:select.option>
                            </flux:select>
                            <flux:select wire:change="setContainerColumns({{ $selectedBlockIndex }}, $event.target.value)" :label="__('Columns')">
                                <flux:select.option value="1">{{ __('1 column') }}</flux:select.option>
                                <flux:select.option value="2">{{ __('2 columns') }}</flux:select.option>
                            </flux:select>
                            @foreach ($blocks[$selectedBlockIndex]['data']['columns'] ?? [] as $columnIndex => $column)
                                <div class="space-y-2 rounded-xl border border-dashed border-zinc-300 p-3 dark:border-zinc-600">
                                    <flux:text class="font-semibold">{{ __('Column :number', ['number' => $columnIndex + 1]) }}</flux:text>
                                    <div wire:sort="sortNestedBlock" class="space-y-1">
                                        @foreach ($column['blocks'] ?? [] as $nestedIndex => $nestedBlock)
                                            <div wire:sort:item="{{ $nestedBlock['id'] }}" wire:key="nested-block-{{ $nestedBlock['id'] }}" class="flex items-center gap-1">
                                                <flux:icon wire:sort:handle name="bars-3" class="size-4 cursor-grab text-zinc-400" />
                                                <flux:button wire:click="selectNestedBlock({{ $selectedBlockIndex }}, {{ $columnIndex }}, {{ $nestedIndex }})" size="sm" variant="ghost" class="min-w-0 flex-1 justify-start">{{ $nestedBlock['type'] }}</flux:button>
                                                <flux:button wire:click="removeNestedBlock({{ $selectedBlockIndex }}, {{ $columnIndex }}, {{ $nestedIndex }})" icon="trash" size="sm" square :aria-label="__('Remove nested block')" />
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="grid gap-2">
                                        @foreach ([['text', 'Text'], ['statistic', 'Statistic'], ['image', 'Image'], ['video', 'YouTube video'], ['gallery', 'Gallery'], ['youtube_playlist', 'YouTube Playlist'], ['internal_embed', 'Internal Content'], ['button', 'Button'], ['embed', 'Embed HTML']] as [$type, $label])
                                            <flux:button wire:click="addBlockToContainer({{ $selectedBlockIndex }}, {{ $columnIndex }}, '{{ $type }}')" size="sm" variant="outline">{{ __('Add :element', ['element' => __($label)]) }}</flux:button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'image')
                            @include('custom-pages.image-fields', ['path' => "blocks.{$selectedBlockIndex}"])
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'video')
                            <flux:input wire:model.live="blocks.{{ $selectedBlockIndex }}.data.url" :label="__('YouTube URL')" type="url" placeholder="https://youtube.com/watch?v=..." />
                            <flux:input wire:model.live="blocks.{{ $selectedBlockIndex }}.data.title" :label="__('Video title')" />
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'gallery')
                            @include('custom-pages.gallery-fields', ['path' => "blocks.{$selectedBlockIndex}"])
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'youtube_playlist')
                            @include('custom-pages.youtube-playlist-fields', ['path' => "blocks.{$selectedBlockIndex}"])
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'internal_embed')
                            @include('custom-pages.internal-embed-fields', ['path' => "blocks.{$selectedBlockIndex}"])
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'button')
                            @include('custom-pages.button-fields', ['path' => "blocks.{$selectedBlockIndex}"])
                        @elseif ($blocks[$selectedBlockIndex]['type'] === 'embed')
                            <flux:textarea wire:model.live="blocks.{{ $selectedBlockIndex }}.data.html" :label="__('Embed HTML')" rows="8" />
                        @endif
                            </div>
                        @endif
                    </div>
                @endif

                <div>
                    <button type="button" wire:click="toggleAside('addElement')" aria-expanded="{{ $addElementOpen ? 'true' : 'false' }}" class="flex w-full items-center justify-between gap-2 px-1 py-0.5 text-left">
                        <flux:heading size="sm">{{ __('Add element') }}</flux:heading>
                        <flux:icon name="chevron-down" class="{{ $addElementOpen ? '' : '-rotate-90' }} size-4 shrink-0 text-zinc-400 transition-transform" />
                    </button>
                    @if ($addElementOpen)
                        <div class="mt-4 space-y-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                            <div class="grid gap-2">
                                @foreach ([['container', 'squares-2x2', 'Container'], ['text', 'bars-3-bottom-left', 'Text'], ['statistic', 'chart-bar', 'Statistic'], ['image', 'photo', 'Image'], ['video', 'video-camera', 'YouTube video'], ['gallery', 'photo', 'Gallery'], ['youtube_playlist', 'play-circle', 'YouTube Playlist'], ['internal_embed', 'rectangle-stack', 'Internal Content'], ['button', 'cursor-arrow-rays', 'Button'], ['embed', 'code-bracket', 'Embed HTML']] as [$type, $icon, $label])
                                    <flux:button wire:click="addBlock('{{ $type }}')" variant="outline" icon="{{ $icon }}" class="justify-start">{{ __($label) }}</flux:button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                @if ($pageId)
                    <flux:button wire:click="deletePage" wire:confirm="{{ __('Delete this page?') }}" variant="danger" icon="trash" :disabled="auth()->user()?->isViewOnly()">{{ __('Delete page') }}</flux:button>
                @endif
            </aside>
        </div>

        @if ($showPreview)
            <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 p-4 sm:p-8" wire:key="page-preview">
                <div class="mx-auto w-full max-w-4xl">
                    <div class="mb-3 flex items-center justify-between gap-4">
                        <flux:heading size="lg" class="text-white">{{ __('Preview') }}</flux:heading>
                        <flux:button wire:click="$set('showPreview', false)" variant="filled" icon="x-mark">{{ __('Close') }}</flux:button>
                    </div>

                    @php
                        $previewHasInline = (bool) preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $backgroundColor);
                        $previewBackground = $previewHasInline ? '' : match ($backgroundColor) {
                            'white', 'transparent' => 'bg-white',
                            'indigo' => 'bg-indigo-50',
                            default => 'bg-slate-100',
                        };
                        $previewTitleAlignment = match ($titleAlignment) {
                            'center' => 'text-center',
                            'right' => 'text-right',
                            default => 'text-left',
                        };
                    @endphp

                    <div class="overflow-hidden rounded-2xl shadow-2xl {{ $previewBackground }}" @if ($previewHasInline) style="background-color: {{ $backgroundColor }}" @endif>
                        <div class="space-y-6 px-6 py-10 sm:px-10">
                            <h1 class="text-4xl font-black tracking-tight text-slate-900 {{ $previewTitleAlignment }} sm:text-5xl">{{ $title ?: __('Untitled page') }}</h1>
                            @foreach ($blocks as $previewBlock)
                                <x-custom-page-block :block="$previewBlock" />
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @include('custom-pages.gallery-script')
        @endif
</section>
