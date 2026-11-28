@extends('layouts.app')
@section('title', 'Edit '.$shipment->shipment_number)
@section('heading', 'Edit '.$shipment->shipment_number)
@section('subheading')Current status: @include('partials.pill', ['v' => $shipment->status])@endsection
@section('content')
@include('shipments._form', ['action' => route('shipments.update', $shipment)])
@endsection
