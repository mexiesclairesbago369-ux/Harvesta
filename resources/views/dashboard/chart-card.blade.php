@props(['id', 'title', 'aria', 'headers', 'rows', 'empty' => false, 'tall' => false])
<x-card :title="$title">
    @if ($empty)
        <x-empty-state icon="heroicon-o-chart-bar-square" title="No sales yet" class="!py-8">
            This chart fills in once sales are recorded.
        </x-empty-state>
    @else
        <div @class(['relative', 'h-64 sm:h-72' => ! $tall, 'h-80' => $tall])>
            <canvas id="{{ $id }}" role="img" aria-label="{{ $aria }}"></canvas>
        </div>
        <details class="mt-4 text-sm">
            <summary class="cursor-pointer text-muted hover:text-ink focus-visible:outline-2 focus-visible:outline-gold">View as table</summary>
            <div class="mt-3 max-h-64 overflow-auto">
                <table class="num w-full text-left">
                    <thead class="text-muted">
                        <tr class="[&>th]:py-1.5 [&>th]:pr-4 [&>th]:font-medium">
                            @foreach ($headers as $h)
                                <th scope="col" @class(['text-right' => ! $loop->first])>{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $row)
                            <tr class="[&>td]:py-1.5 [&>td]:pr-4">
                                @foreach ($row as $cell)
                                    <td @class(['text-right' => ! $loop->first])>{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</x-card>
