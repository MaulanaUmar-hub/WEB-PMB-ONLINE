<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - PMB Universitas Nurdin Hamzah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>

<header class="auth-header">
    <div class="auth-header__inner">
        <a class="auth-header__brand" href="{{ route('landing') }}">
            <img src="https://thumb.wikimedia.org/wikipedia/commons/thumb/7/78/UNH_Jmb.jpg/250px-UNH_Jmb.jpg" alt="Logo Universitas Nurdin Hamzah">
            <span>Universitas Nurdin Hamzah<br>PMB UNH</span>
        </a>
        <nav class="auth-header__nav">
            <a href="{{ route('landing') }}">Beranda</a>
            <a href="{{ route('landing') }}#prodi">Program Studi</a>
            <a href="{{ route('landing') }}#jalur">RPL</a>
            <span><span aria-hidden="true">🇮🇩</span> ID</span>
        </nav>
        @yield('header-action')
    </div>
</header>

<main class="auth-main">
    <section class="auth-form">
        <div class="auth-form__inner">
            @yield('content')
            <p class="auth-footer">&copy; Universitas Nurdin Hamzah - PMB 2027/2028</p>
        </div>
    </section>

    <aside class="auth-side">
        @if (file_exists(public_path('images/poster-pmb.jpg')))
            <img class="auth-poster" src="{{ asset('images/poster-pmb.jpg') }}" alt="Poster PMB">
        @else
            <div class="auth-poster">Poster PMB</div>
        @endif
    </aside>
</main>

<script>
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.classList.toggle('is-visible', show);
            button.setAttribute('aria-pressed', show);
        });
    });
</script>
</body>
</html>
