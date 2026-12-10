@extends('prints.layout')

@section('title', 'Customer '.$customer->code)
@section('doc', 'Customer')
@section('docno', $customer->code)

@section('body')
<table>
    <tbody>
        <tr><th style="width: 180px;">Customer</th><td>{{ $customer->name }}</td></tr>
        <tr><th>Contact person</th><td>{{ $customer->contact_person ?: '—' }}</td></tr>
        <tr><th>Phone</th><td>{{ $customer->phone ?: '—' }}</td></tr>
        <tr><th>Email</th><td>{{ $customer->email ?: '—' }}</td></tr>
        <tr><th>GST number</th><td>{{ $customer->gst_number ?: '—' }}</td></tr>
        <tr><th>Address</th><td>{{ $customer->address ?: '—' }}</td></tr>
        <tr><th>City</th><td>{{ $customer->cityRelation->name ?? '—' }}</td></tr>
        <tr><th>State</th><td>{{ $customer->stateRelation->name ?? '—' }}</td></tr>
        <tr><th>Country</th><td>{{ $customer->country->name ?? '—' }}</td></tr>
        <tr><th>Pincode</th><td>{{ $customer->pincode ?: '—' }}</td></tr>
        <tr><th>Status</th><td>{{ $customer->is_active ? 'Active' : 'Inactive' }}</td></tr>
    </tbody>
</table>
@endsection
