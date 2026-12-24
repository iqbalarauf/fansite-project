@php
    $base = $path;
    $contentType = (string) (data_get($this, "{$base}.data.content_type") ?? 'magazine');

    if (! in_array($contentType, ['magazine', 'trivia', 'merchandise'], true)) {
        $contentType = 'magazine';
    }

    $options = match ($contentType) {
        'trivia' => $this->triviaOptions,
        'merchandise' => $this->merchandiseOptions,
        default => $this->magazineOptions,
    };
@endphp

<flux:select wire:model.live="{{ $base }}.data.content_type" :label="__('Content type')">
    @foreach (['magazine' => 'Magazine', 'trivia' => 'Trivia', 'merchandise' => 'Merchandise Product'] as $value => $label)
        <flux:select.option value="{{ $value }}">{{ __($label) }}</flux:select.option>
    @endforeach
</flux:select>
<flux:error name="{{ $base }}.data.content_type" />

<flux:select wire:model.live="{{ $base }}.data.item_id" :label="__('Content')">
    <flux:select.option value="">{{ __('Select content') }}</flux:select.option>
    @foreach ($options as $id => $label)
        <flux:select.option value="{{ $id }}">{{ $label }}</flux:select.option>
    @endforeach
</flux:select>
<flux:error name="{{ $base }}.data.item_id" />

<flux:text class="text-xs text-zinc-500 dark:text-zinc-400">
    {{ __('Embed satu konten internal (magazine, trivia, atau merchandise product) sebagai kartu di halaman publik.') }}
</flux:text>
