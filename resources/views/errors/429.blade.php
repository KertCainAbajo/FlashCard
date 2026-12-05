@extends('errors.layout')

@section('code', '429')
@section('icon', 'hand-raised')
@section('title', __('Slow down a little'))
@section('message', __('Too many requests in a short time. Wait a minute, then try again.'))
