@extends('studio')
@section('main')
<form class="panel login" method="post" action="/login">@csrf
<div class="loginicon">@include('art',['i'=>4])</div><b>{{app(\App\SiteSettings::class)->labels()['brand'][0]}}</b>
<h2>{{$setup?'Buat akun admin':'Masuk ke Studio'}}</h2>
<p>{{$setup?'Siapkan akun pertama untuk mengelola situs lokal ini. Gunakan kata sandi khusus untuk pengembangan.':'Kelola tulisan, riset, dan halaman personal.'}}</p>
<label>Email<input type="email" name="email" required autocomplete="username"></label>
<label>Kata sandi<input type="password" name="password" autocomplete="{{$setup?'new-password':'current-password'}}" required></label>
@if($setup)<small>Minimal 12 karakter</small><label>Ulangi kata sandi<input required type="password" name="password_confirmation" autocomplete="new-password"></label>@endif
<button class="btn">{{$setup?'Buat akun':'Masuk'}} →</button></form>
@endsection