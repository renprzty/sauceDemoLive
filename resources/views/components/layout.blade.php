@props(['title','description','path'=>'/'])
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · Rendy Prasetyo</title><meta name="description" content="{{ $description }}">
<link rel="canonical" href="{{ rtrim(config('app.url'), '/') . $path }}">
<meta property="og:type" content="website"><meta property="og:title" content="{{ $title }} · Rendy Prasetyo"><meta property="og:description" content="{{ $description }}"><meta property="og:url" content="{{ rtrim(config('app.url'), '/') . $path }}"><meta property="og:image" content="{{ asset('media/share.png') }}"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/media/icon.png">
<script nonce="{{ Vite::cspNonce() }}">try{const t=localStorage.getItem('theme');if(t==='dark'||t==='light')document.documentElement.dataset.theme=t}catch{}</script>
@if($path === '/')
@php($person = ['@context'=>'https://schema.org','@type'=>'Person','name'=>config('portfolio.name'),'url'=>config('app.url'),'sameAs'=>[config('portfolio.github')]])
<script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">@json($person)</script>
@endif
@vite(['resources/css/app.css','resources/js/app.js'])
</head><body><a class="skip" href="#main">Skip to content</a>
<header x-data="navigation"><div class="wrap mast"><a class="brand" href="/#home"><span class="mark" aria-hidden="true">rp.</span> Rendy Prasetyo</a>
<button class="menu" type="button" x-on:click="toggle" x-bind:aria-expanded="expanded" aria-controls="navigation">Menu</button>
<nav id="navigation" aria-label="Main" x-bind:class="state" x-on:keydown.escape="closeMenu">@foreach(['home'=>'Home','case-study'=>'Case Study','about'=>'About','contact'=>'Contact'] as $id=>$label)<a data-nav="{{ $id }}" href="/#{{ $id }}" x-on:click="close">{{ $label }}</a>@endforeach</nav>
<button class="theme" type="button" x-data="themeSwitch" x-on:click="toggle" aria-label="Toggle dark theme" x-bind:aria-pressed="dark"><span aria-hidden="true">◐</span></button></div></header>
<main id="main" tabindex="-1">{{ $slot }}</main>
<footer><div class="wrap foot"><a class="brand" href="/#home"><span class="mark">rp.</span> Rendy Prasetyo</a>@unless(config("app.static_export"))<a href="/privacy">Privacy note</a>@endunless<a href="#main">Back to top ↑</a></div></footer></body></html>
