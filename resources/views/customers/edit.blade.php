<x-layouts.app title="Edit customer">
    <x-page-header :title="'Edit '.$customer->name" description="Update this customer's details." />
    @include('customers._form')
</x-layouts.app>
