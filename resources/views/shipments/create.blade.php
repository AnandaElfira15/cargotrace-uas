@extends('layouts.app')
@section('title', 'New shipment')
@section('heading', 'New Shipment')
@section('subheading', 'Status starts as CREATED and changes only through tracking events.')
@section('content')
@include('shipments._form', ['action' => route('shipments.store')])
@endsection
