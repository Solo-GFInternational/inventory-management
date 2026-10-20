@extends('layouts.auth')
@section('title', 'Sign in')
@section('form-action', route('login'))
@section('heading', 'Inventory Management System')
@section('subheading', $organizationName)

@section('content')
    @if ($scannedCode)
        <div class="flex items-start gap-2 rounded-lg bg-sky-50 px-3 py-2 text-sm text-sky-800 ring-1 ring-sky-600/20" role="status">
            <x-icon name="qr-code" class="mt-px size-5 text-sky-600" />
            <span>Sign in to view item <span class="font-mono font-semibold">{{ $scannedCode }}</span>.</span>
        </div>
    @endif

    <div>
        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
               class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 transition outline-none focus:border-brand-navy focus:ring-1 focus:ring-brand-navy">
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
        <div class="relative mt-1" data-password-field>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="block w-full rounded-md border border-slate-300 bg-white px-3.5 py-2.5 pr-10 text-sm text-slate-900 transition outline-none focus:border-brand-navy focus:ring-1 focus:ring-brand-navy">
            <button type="button" data-password-toggle aria-label="Show password"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600">
                <span data-icon-show><x-icon name="eye" /></span>
                <span data-icon-hide hidden><x-icon name="eye-slash" /></span>
            </button>
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 accent-brand-navy focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-navy">
        Remember me
    </label>

    <button type="submit" class="w-full rounded-md bg-brand-navy px-4 py-2 text-sm font-medium text-white transition outline-none hover:bg-[#274b78] focus-visible:bg-[#274b78] focus-visible:ring-2 focus-visible:ring-brand-navy/40">
        Sign in
    </button>
@endsection
