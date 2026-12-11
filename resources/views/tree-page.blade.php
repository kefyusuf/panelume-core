@extends('fastpanel::layouts.panel')

@section('title', ucfirst($resource))
@section('pageTitle', ucfirst($resource))

@section('content')
    <fp-tree nodes='{{ json_encode($treeNodes) }}'></fp-tree>
@endsection
