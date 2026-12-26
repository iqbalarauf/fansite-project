<?php

use App\Support\ImageOptimizer;
use App\Support\LinkUrl;
use App\Support\SettingsStore;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Pop-Up Information')] class extends Component
{
    use WithFileUploads;

    public bool $enabled = false;

    public ?string $imagePath = null;

    public mixed $imageUpload = null;

    public string $title = '';

    public string $description = '';

    public bool $buttonEnabled = false;

    public string $buttonLabel = '';

    public string $buttonUrl = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $settings = DB::table('app_settings')->pluck('value', 'key')->all();

        $this->enabled = filter_var($settings['popup_information_enabled'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
        $this->imagePath = $settings['popup_information_image'] ?? null;
        $this->title = (string) ($settings['popup_information_title'] ?? '');
        $this->description = (string) ($settings['popup_information_description'] ?? '');
        $this->buttonEnabled = filter_var($settings['popup_information_button_enabled'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
        $this->buttonLabel = (string) ($settings['popup_information_button_label'] ?? '');
        $this->buttonUrl = (string) ($settings['popup_information_button_url'] ?? '');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403);

        $this->title = trim($this->title);
        $this->description = trim($this->description);
        $this->buttonLabel = trim($this->buttonLabel);
        $this->buttonUrl = trim($this->buttonUrl);

        $this->validate([
            'enabled' => ['boolean'],
            'imageUpload' => ['nullable', 'image', 'max:3072', 'dimensions:max_width=8000,max_height=8000'],
            'title' => [Rule::requiredIf(fn (): bool => $this->enabled), 'nullable', 'string', 'max:255'],
            'description' => [Rule::requiredIf(fn (): bool => $this->enabled), 'nullable', 'string', 'max:2000'],
            'buttonEnabled' => ['boolean'],
            'buttonLabel' => [Rule::requiredIf(fn (): bool => $this->enabled && $this->buttonEnabled), 'nullable', 'string', 'max:100'],
            'buttonUrl' => [Rule::requiredIf(fn (): bool => $this->enabled && $this->buttonEnabled), 'nullable', 'string', 'max:500'],
        ], [
            'imageUpload.image' => 'Berkas harus berupa gambar.',
            'imageUpload.max' => 'Ukuran gambar maksimal 3MB.',
            'title.required' => 'Judul pop-up wajib diisi saat pop-up ditampilkan.',
            'title.max' => 'Judul pop-up maksimal 255 karakter.',
            'description.required' => 'Keterangan pop-up wajib diisi saat pop-up ditampilkan.',
            'description.max' => 'Keterangan pop-up maksimal 2000 karakter.',
            'buttonLabel.required' => 'Label tombol wajib diisi saat tombol ditampilkan.',
            'buttonLabel.max' => 'Label tombol maksimal 100 karakter.',
            'buttonUrl.required' => 'Link tombol wajib diisi saat tombol ditampilkan.',
            'buttonUrl.max' => 'Link tombol maksimal 500 karakter.',
        ]);

        if ($this->buttonEnabled && $this->buttonUrl !== '' && ! LinkUrl::isValid($this->buttonUrl)) {
            $this->addError('buttonUrl', __('Masukkan URL http(s) atau path internal (/...).'));

            return;
        }

        if ($this->imageUpload) {
            if ($this->imagePath) {
                Storage::disk('public')->delete($this->imagePath);
            }

            $this->imagePath = ImageOptimizer::store($this->imageUpload, 'app/popup-information');
            $this->imageUpload = null;
        }

        SettingsStore::setApp([
            'popup_information_enabled' => $this->enabled ? 'true' : 'false',
            'popup_information_image' => $this->imagePath,
            'popup_information_title' => $this->title,
            'popup_information_description' => $this->description,
            'popup_information_button_enabled' => $this->buttonEnabled ? 'true' : 'false',
            'popup_information_button_label' => $this->buttonLabel,
            'popup_information_button_url' => $this->buttonUrl,
        ]);

        Flux::toast(variant: 'success', text: __('Pop-Up Information settings updated.'));
    }

    public function imagePreviewUrl(): ?string
    {
        if ($this->imageUpload) {
            return $this->imageUpload->temporaryUrl();
        }

        if ($this->imagePath) {
            return Storage::disk('public')->url($this->imagePath);
        }

        return null;
    }
}; ?>

<section class="w-full">
    <div>
        <flux:heading level="1" size="xl">{{ __('Pop-Up Information') }}</flux:heading>
        <flux:subheading>{{ __('Atur pop-up informasi yang tampil saat pengunjung pertama kali membuka website.') }}</flux:subheading>
    </div>

    <div class="mt-5 w-full">
        @if (auth()->user()?->isSuperAdmin())
            <form wire:submit="save" class="space-y-6">
                <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <div>
                        <flux:heading size="sm">{{ __('Tampilan Pop-Up') }}</flux:heading>
                        <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Aktifkan untuk menampilkan pop-up satu kali pada kunjungan pertama pengunjung.') }}</flux:text>
                    </div>

                    <div class="flex items-center justify-between gap-4 rounded-lg border border-dashed border-zinc-300 p-4 dark:border-zinc-600">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ __('Tampilkan Pop-Up') }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Pop-up ditutup pengunjung akan ditandai sudah dilihat di browser tersebut.') }}</p>
                        </div>
                        <flux:switch wire:model.live="enabled" :aria-label="__('Tampilkan Pop-Up')" class="shrink-0" />
                    </div>
                    @error('enabled')
                        <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <div>
                        <flux:heading size="sm">{{ __('Konten Pop-Up') }}</flux:heading>
                        <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Gambar bersifat opsional. Judul dan keterangan wajib diisi saat pop-up ditampilkan.') }}</flux:text>
                    </div>

                    <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                        <div class="flex flex-col gap-2">
                            <flux:label>{{ __('Gambar Pop-Up') }}</flux:label>
                            @if ($this->imagePreviewUrl())
                                <img src="{{ $this->imagePreviewUrl() }}" alt="Pop-Up Image" class="h-auto max-h-64 w-full rounded-lg border border-zinc-200 object-contain dark:border-zinc-700">
                            @else
                                <div class="flex aspect-video w-full items-center justify-center rounded-lg border border-dashed border-zinc-300 text-xs text-zinc-400 dark:border-zinc-600">
                                    <flux:icon.photo variant="micro" />
                                </div>
                            @endif
                            <input type="file" wire:model="imageUpload" accept="image/*" class="block w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm dark:border-zinc-600 dark:bg-zinc-800">
                            @error('imageUpload')
                                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-4">
                            <div>
                                <flux:input wire:model="title" :label="__('Judul')" type="text" placeholder="Informasi Penting" maxlength="255" />
                                @error('title')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <flux:textarea wire:model="description" :label="__('Keterangan')" rows="5" placeholder="Tulis informasi yang ingin disampaikan kepada pengunjung..." maxlength="2000" />
                                @error('description')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                    <div>
                        <flux:heading size="sm">{{ __('Custom Button') }}</flux:heading>
                        <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Tombol tambahan pada pop-up. Toggle untuk menampilkan atau menyembunyikan tombol.') }}</flux:text>
                    </div>

                    <div class="flex items-center justify-between gap-4 rounded-lg border border-dashed border-zinc-300 p-4 dark:border-zinc-600">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-zinc-700 dark:text-zinc-200">{{ __('Tampilkan Tombol') }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Tombol dapat diarahkan ke URL eksternal atau halaman internal.') }}</p>
                        </div>
                        <flux:switch wire:model.live="buttonEnabled" :aria-label="__('Tampilkan Tombol')" class="shrink-0" />
                    </div>
                    @error('buttonEnabled')
                        <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    @if ($buttonEnabled)
                        <div class="grid gap-4 md:grid-cols-2">
                            <div>
                                <flux:input wire:model="buttonLabel" :label="__('Label Tombol')" type="text" placeholder="Lihat Jadwal" maxlength="100" />
                                @error('buttonLabel')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <flux:input wire:model="buttonUrl" :label="__('Link / URL')" type="text" placeholder="https://contoh.com atau /schedule" maxlength="500" />
                                @error('buttonUrl')
                                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
                </div>
            </form>
        @else
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Pengaturan Pop-Up Information hanya dapat diubah oleh Super Admin.') }}</p>
        @endif
    </div>
</section>
