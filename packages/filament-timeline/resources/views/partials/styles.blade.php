<style>
    .scrollbar-hide::-webkit-scrollbar {
        display: none;
    }
    .scrollbar-hide {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    .tl-fade-left {
        background: linear-gradient(to right, white 0%, color-mix(in srgb, white 80%, transparent) 50%, transparent 100%);
    }
    .tl-fade-right {
        background: linear-gradient(to left, white 0%, color-mix(in srgb, white 80%, transparent) 50%, transparent 100%);
    }
    .dark .tl-fade-left {
        background: linear-gradient(to right, var(--color-gray-900) 0%, color-mix(in srgb, var(--color-gray-900) 80%, transparent) 50%, transparent 100%);
    }
    .dark .tl-fade-right {
        background: linear-gradient(to left, var(--color-gray-900) 0%, color-mix(in srgb, var(--color-gray-900) 80%, transparent) 50%, transparent 100%);
    }
</style>
