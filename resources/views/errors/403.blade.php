@extends('errors.layout')

@section('code', '403')
@section('icon', 'lock-closed')
@section('title', __('This is not yours to open'))
@section('message', __('This belongs to another account. Reviewers are private, so only the person who made one can open it.'))
