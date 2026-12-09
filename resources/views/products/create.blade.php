<x-layouts.app title="Add product">
    <x-page-header title="Add product" description="New products start with no stock. Receive a delivery to add stock." />
    @include('products._form', ['action' => route('products.store'), 'submitLabel' => 'Add product'])
</x-layouts.app>
