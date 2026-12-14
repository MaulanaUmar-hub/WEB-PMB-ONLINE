<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Formulir pendaftaran') - Portal pendaftar</title>
    <style>
        :root {
            --bg: #d9d9d9;
            --panel: #c2c2c2;
            --field: #ececec;
            --ink: #1d1d1d;
            --muted: #5b5b5b;
            --line: #9b9b9b;
            --dark: #4b4b4b;
            --bar: #f3f3f3;
            --ok: #2f6b3a;
            --bad: #9b2c2c;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font: 14px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        a { color: inherit; }

        /* Topbar */
        .topbar {
            display: flex; justify-content: space-between; align-items: center; gap: 16px;
            padding: 10px 24px; background: var(--bar); border-bottom: 1px solid var(--line);
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .logo {
            width: 44px; height: 44px; border-radius: 50%; background: var(--panel);
            display: grid; place-items: center; font-size: 9px; font-weight: 700; color: var(--muted);
        }
        .brand-name { font-size: 12px; font-weight: 700; letter-spacing: .02em; }
        .brand-sub { font-size: 12px; color: var(--muted); }
        .user { display: flex; align-items: center; gap: 10px; }
        .avatar {
            width: 34px; height: 34px; border-radius: 50%; background: var(--dark); color: #fff;
            display: grid; place-items: center; font-size: 12px; font-weight: 700;
        }
        .user-text { display: flex; flex-direction: column; line-height: 1.25; }
        .user-text strong { font-size: 13px; }
        .user-text span { font-size: 11px; color: var(--muted); }

        /* Breadcrumb */
        .crumbs {
            padding: 6px 24px; background: var(--panel); font-size: 11px; color: var(--muted);
            display: flex; gap: 6px; flex-wrap: wrap;
        }
        .crumbs a { text-decoration: none; }

        /* Layout */
        .shell {
            display: grid; grid-template-columns: 200px minmax(0, 1fr); gap: 24px;
            max-width: 1100px; margin: 0 auto; padding: 20px 24px 48px;
        }
        .side { display: flex; flex-direction: column; gap: 6px; align-self: start; }
        .side-link {
            display: block; padding: 9px 12px; border-radius: 4px; background: #c8c8c8;
            text-decoration: none; font-weight: 500;
        }
        .side-link .num { opacity: .65; margin-right: 8px; font-size: 12px; }
        .side-link.on { background: var(--dark); color: #fff; }

        .content h1 { margin: 0 0 4px; font-size: 22px; }
        .lead { margin: 0 0 16px; color: var(--muted); font-size: 13px; }

        /* Stepper */
        .steps {
            list-style: none; display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 8px; padding: 0; margin: 0 0 20px;
        }
        .step {
            display: block; padding: 10px 14px; border-radius: 4px; background: var(--panel);
            text-decoration: none; font-weight: 600; font-size: 13px;
        }
        .step b { margin-right: 8px; }
        .step.on { background: var(--dark); color: #fff; }
        .step.done { background: #a9a9a9; }
        .step.off { background: #cfcfcf; color: var(--muted); }

        /* Flash */
        .flash {
            padding: 10px 14px; border-radius: 4px; margin-bottom: 16px;
            background: var(--field); border-left: 4px solid var(--line); font-size: 13px;
        }
        .flash.ok { border-left-color: var(--ok); }
        .flash.bad { border-left-color: var(--bad); }

        /* Card & form */
        .card { background: var(--panel); border-radius: 6px; padding: 20px 24px; margin-bottom: 20px; }
        .card h2 { margin: 0 0 16px; font-size: 15px; }
        .field { margin-bottom: 14px; }
        .field label, .field .label {
            display: block; margin-bottom: 4px; font-size: 12px; font-weight: 600;
        }
        .field input, .field select, .field textarea {
            width: 100%; padding: 10px 12px; background: var(--field);
            border: 1px solid transparent; border-radius: 4px; font: inherit; color: inherit;
        }
        .field textarea { resize: vertical; }
        .field input:focus, .field select:focus, .field textarea:focus {
            outline: 2px solid var(--dark); outline-offset: 1px;
        }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .hint { display: block; margin-top: 4px; color: var(--muted); font-size: 12px; }
        .err { display: block; margin-top: 4px; color: var(--bad); font-size: 12px; font-weight: 600; }
        .schedule { margin: 6px 0 0; padding-left: 18px; font-size: 12px; color: var(--muted); }

        /* Ringkasan data (halaman konfirmasi) */
        .card-head { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; }
        .card-head h2 { margin: 0 0 16px; }
        .link-small { font-size: 12px; font-weight: 600; }
        .data { display: grid; grid-template-columns: 180px minmax(0, 1fr); gap: 8px 16px; margin: 0; }
        .data dt { font-size: 12px; font-weight: 600; color: var(--muted); padding-top: 8px; }
        .data dd { margin: 0; padding: 8px 12px; background: var(--field); border-radius: 4px; overflow-wrap: anywhere; }

        /* Buttons */
        .actions { display: flex; justify-content: flex-end; gap: 10px; }
        .btn {
            display: inline-block; padding: 9px 18px; border: 0; border-radius: 4px;
            font: inherit; font-weight: 600; cursor: pointer; text-decoration: none;
        }
        .btn-ghost { background: #b0b0b0; color: var(--ink); }
        .btn-dark { background: var(--dark); color: #fff; }

        /* Dashboard */
        .data.compact { grid-template-columns: 110px minmax(0, 1fr); }
        .progress { height: 10px; background: var(--field); border-radius: 99px; overflow: hidden; margin: 8px 0 4px; }
        .progress span { display: block; height: 100%; background: var(--dark); }
        .card.next { background: var(--dark); color: #fff; }
        .card.next .tag { background: #fff; color: var(--ink); }
        .card.next h2 { margin: 10px 0 4px; font-size: 18px; }
        .card.next p { margin: 0 0 14px; color: #e0e0e0; }
        .card.next .btn { background: #fff; color: var(--ink); }
        .card.success { background: var(--field); border-left: 6px solid var(--ok); }
        .card.success h2 { font-size: 18px; }
        .step-row {
            display: grid; grid-template-columns: 40px minmax(0, 1fr) auto; gap: 12px; align-items: center;
            background: var(--panel); border-radius: 6px; padding: 14px 18px; margin-bottom: 10px;
        }
        .step-row .no { font-weight: 700; color: var(--muted); }
        .step-row.done .no { color: var(--ok); }
        .step-row h3 { margin: 0; font-size: 14px; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .step-row p { margin: 2px 0 0; font-size: 12px; color: var(--muted); }
        .step-row .aksi { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; text-align: right; }
        .badge.on { background: var(--dark); color: #fff; }
        .badge.ok { background: var(--ok); color: #fff; }

        /* Halaman pembayaran */
        .grid-2 { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 20px; align-items: start; }
        .badge, .tag {
            display: inline-block; padding: 2px 8px; border-radius: 3px; background: var(--field);
            font-size: 10px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
        }
        .va {
            font: 600 24px/1.3 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            letter-spacing: .08em; margin: 2px 0 10px; overflow-wrap: anywhere;
        }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .sub { margin: 0 0 4px; color: var(--muted); font-size: 12px; }
        .note { background: var(--panel); border-radius: 6px; padding: 12px 14px; margin-bottom: 12px; font-size: 12px; }
        .note p { margin: 6px 0 0; }
        .thumb { display: block; max-width: 240px; width: 100%; border-radius: 4px; margin: 6px 0 14px; }
        .ok-box { padding: 8px 12px; border-radius: 4px; background: var(--field); border-left: 4px solid var(--ok); margin-bottom: 12px; font-size: 13px; }

        @media (max-width: 860px) {
            .shell, .grid-2 { grid-template-columns: 1fr; }
            .side { flex-direction: row; flex-wrap: wrap; }
        }
        @media (max-width: 560px) {
            .row, .steps, .data, .data.compact { grid-template-columns: 1fr; }
            .data dt { padding-top: 0; }
            .step-row { grid-template-columns: 32px minmax(0, 1fr); }
            .step-row .aksi { grid-column: 2; align-items: flex-start; text-align: left; }
            .user-text { display: none; }
            .topbar, .crumbs { padding-left: 16px; padding-right: 16px; }
            .shell { padding-left: 16px; padding-right: 16px; }
        }
    </style>
</head>
<body>
@php
    $namaUser = auth()->user()->name ?? '';
    $inisial = collect(preg_split('/\s+/', trim($namaUser)))->filter()->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
    $step = (int) trim($__env->yieldContent('step', 1));
    $langkah = [
        1 => ['Biodata', 'biodata.input'],
        2 => ['Pendaftaran', 'daftar.seleksi'],
        3 => ['Konfirmasi', 'konfirmasi'],
    ];
@endphp

<header class="topbar">
    <div class="brand">
        <div class="logo">LOGO</div>
        <div>
            <div class="brand-name">UNIVERSITAS NURDIN HAMZAH</div>
            <div class="brand-sub">Portal pendaftar</div>
        </div>
    </div>
    <div class="user">
        <div class="avatar">{{ $inisial }}</div>
        <div class="user-text">
            <strong>{{ $namaUser }}</strong>
            <span>Calon mahasiswa</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost">Keluar</button>
        </form>
    </div>
</header>

<nav class="crumbs">
    <a href="{{ route('dashboard') }}">Portal pendaftar</a>
    <span>&rsaquo;</span>
    @hasSection('step')
        <span>Formulir pendaftaran</span>
        <span>&rsaquo;</span>
    @endif
    <span>@yield('crumb')</span>
</nav>

<div class="shell">
    <aside class="side">
        <a href="{{ route('dashboard') }}" class="side-link {{ request()->routeIs('dashboard') ? 'on' : '' }}"><span class="num">01</span>Beranda</a>
        <a href="{{ route('biodata.input') }}" class="side-link {{ request()->routeIs('biodata.input', 'daftar.seleksi', 'konfirmasi') ? 'on' : '' }}"><span class="num">02</span>Formulir pendaftaran</a>
        <a href="{{ route('pembayaran') }}" class="side-link {{ request()->routeIs('pembayaran') ? 'on' : '' }}"><span class="num">03</span>Pembayaran</a>
    </aside>

    <main class="content">
        <h1>@yield('heading', 'Formulir pendaftaran')</h1>
        <p class="lead">@yield('lead')</p>

        @if (session('success'))
            <div class="flash ok">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="flash bad">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="flash bad">Ada isian yang belum sesuai. Periksa kembali pesan di bawah kolom yang bersangkutan.</div>
        @endif

        @hasSection('step')
        <ol class="steps">
            @foreach ($langkah as $i => $item)
                <li>
                    @if ($i <= $step)
                        <a href="{{ route($item[1]) }}" class="step {{ $i === $step ? 'on' : 'done' }}"><b>0{{ $i }}</b>{{ $item[0] }}</a>
                    @else
                        <span class="step off"><b>0{{ $i }}</b>{{ $item[0] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>