<x-layouts::app.webpublico :title="$title ?? null">
    <flux:toast.group>
        <flux:toast />
    </flux:toast.group>
    {{ $slot }}
</x-layouts::app.webpublico>