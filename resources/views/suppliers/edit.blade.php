<x-layouts.app title="Edit supplier">
    <x-page-header :title="'Edit '.$supplier->name" description="Update this supplier's contact details." />
    @include('suppliers._form')
</x-layouts.app>
