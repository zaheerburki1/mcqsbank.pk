@extends('layouts.app')
@section('title', $title.' MCQs — PAKMCQSBANK.P')
@section('content')<div class="wrap page"><div class="page-head"><div class="eyebrow">Focused practice</div><h1 class="page-title">{{ $title }} MCQs</h1><p class="muted">{{ $description ?: 'Practice curated questions and build stronger exam readiness.' }}</p></div>@include('partials.mcq-list', ['mcqs' => $mcqs])<div class="pagination">{{ $mcqs->links() }}</div></div>@endsection
