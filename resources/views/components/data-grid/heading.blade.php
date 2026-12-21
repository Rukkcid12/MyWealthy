@props(['label', 'field' => null, 'align' => 'left'])

<th scope="col" {{ $attributes->class(['px-4 py-3.5 font-bold', $align === 'right' ? 'text-right' : 'text-left']) }}>
    <span class="inline-flex items-center gap-1.5">
        {{ $label }}
        @if ($field)
            <button type="button" x-show="showColumnFilters" x-cloak @click="open('{{ $field }}')"
                aria-label="Filter kolom {{ $label }}" title="Filter {{ $label }}"
                class="rounded-md p-1 text-teal-600 hover:bg-teal-100 dark:text-teal-300 dark:hover:bg-teal-900/40">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5" aria-hidden="true"><path d="M4 7h16M7 12h10m-7 5h4" stroke-linecap="round"/></svg>
            </button>
        @endif
    </span>
</th>
