<x-layouts.app :title="'Edit '.$product->name">
    <x-page-header :title="'Edit '.$product->name" description="Stock changes through deliveries and adjustments, not here." />
    @include('products._form', ['action' => route('products.update', $product), 'method' => 'PATCH', 'submitLabel' => 'Save changes'])
</x-layouts.app>
