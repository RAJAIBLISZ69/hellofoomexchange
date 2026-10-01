@props(['active' => 'home'])

<header>
    <div class="shell header-in">
        <a class="brand" href="{{ url('/') }}"><span class="brand-mark"><b>F</b></span>FOOMEX</a>
        <nav>
            <a @class(['active' => $active === 'home']) href="{{ url('/') }}">Home</a>
            <a @class(['active' => $active === 'markets']) href="{{ route('markets') }}">Market</a>
            <a href="{{ url('/') }}#swap">Converter</a>
        </nav>
        <div class="head-actions">
            @auth
                <button class="btn btn-acid" data-wallet-account>{{ auth()->user()->name }}</button>
            @else
                <button class="btn btn-acid" data-wallet>Connect Wallet</button>
            @endauth
        </div>
    </div>
</header>
