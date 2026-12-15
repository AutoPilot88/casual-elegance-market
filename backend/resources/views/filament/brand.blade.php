{{-- Filament ships only its own CSS (no arbitrary Tailwind utilities) → inline styles --}}
<div style="display:flex;align-items:center;gap:.5rem;height:2.25rem;min-width:0">
    <img src="/images/logo-128.png" alt="" width="36" height="36" style="width:2.25rem;height:2.25rem;flex-shrink:0;display:block">
    <span style="font-size:1.0625rem;font-weight:600;letter-spacing:-.01em;line-height:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" class="text-gray-950 dark:text-white">{{ config('shop.name') }}</span>
</div>
