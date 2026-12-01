<!-- header -->

@php
    $navItems = [
        [
            'label' => 'صفحه اصلی',
            'href' => URL::to('/'),
            'active' => request()->is('/'),
        ],
        [
            'label' => 'کتابخانه',
            'href' => route('library', ['sort' => '-id']),
            'active' => request()->routeIs('library', 'library.*'),
        ],
        [
            'label' => 'آثار علما و محققین',
            'href' => route('scholar_works.index'),
            'active' => request()->routeIs('scholar_works.*'),
        ],
        [
            'label' => 'اسناد، منابع و کتب خطی',
            'href' => route('manuscripts.index'),
            'active' => request()->routeIs('manuscripts.*'),
        ],
        [
            'label' => 'اعمال شرعی',
            'href' => route('religious_practices.index'),
            'active' => request()->routeIs('religious_practices.*'),
        ],
        [
            'label' => 'توصیه های مهم از بزرگان دین',
            'href' => route('content', ['type' => 'advices']),
            'active' => request()->routeIs('content') && request()->route('type') === 'advices',
        ],
        [
            'label' => 'مدرس مهدیه باقر العلوم',
            'href' => route('sound_category', ['sort' => '-id']),
            'active' => request()->routeIs('sound_category', 'sound_category.*', 'sound.*'),
        ],
        [
            'label' => 'تصاویر',
            'href' => route('images.index'),
            'active' => request()->routeIs('images.*'),
        ],
        [
            'label' => 'درباره ما',
            'href' => route('content', ['type' => 'about_us']),
            'active' => request()->routeIs('content') && request()->route('type') === 'about_us',
        ],
        [
            'label' => 'تماس با ما',
            'href' => route('contact'),
            'active' => request()->routeIs('contact'),
        ],
        [
            'label' => 'جستجو',
            'href' => route('search'),
            'active' => request()->routeIs('search'),
            'icon' => 'fa-search',
        ],
    ];
@endphp

<header class="site-header" id="header">
    <nav class="navbar navbar-expand-xl transparent-bg bg-transparent darkcolor static-nav mt-sm-4 mt-2"
         aria-label="منوی اصلی">
        <div class="container bg-white border-radius-50 position-relative">
            <a class="navbar-brand" href="{{ URL::to('/') }}">
                <img src="{{ asset('site/images/logo.png') }}" alt="{{ config('app.name') }}" class="logo-default">
                <img src="{{ asset('site/images/logo.png') }}" alt="{{ config('app.name') }}" class="logo-scrolled">
            </a>
            <div class="collapse navbar-collapse" id="site-primary-nav">
                <ul class="navbar-nav mx-auto">
                    @foreach($navItems as $item)
                        <li class="nav-item">
                            <a class="nav-link{{ $item['active'] ? ' active' : '' }}"
                               href="{{ $item['href'] }}"@if($item['active']) aria-current="page"@endif>
                                @if(!empty($item['icon']))
                                    <i class="fa {{ $item['icon'] }} nav-link-icon" aria-hidden="true"></i>
                                @endif
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <!--side menu open button-->

            <button type="button"
                    class="d-inline-flex d-xl-none sidemenu_btn"
                    id="sidemenu_toggle"
                    aria-controls="site-side-menu"
                    aria-expanded="false">
                <i class="fa fa-bars" aria-hidden="true"></i>
                <span>منوی اصلی</span>
            </button>
        </div>
    </nav>
    <!-- side menu -->
    <div class="side-menu opacity-0 gradient-bg" id="site-side-menu">
        <div class="overlay"></div>
        <div class="inner-wrapper">
            <span class="btn-close btn-close-no-padding" id="btn_sideNavClose" role="button" tabindex="0" aria-label="بستن منو"><i></i><i></i></span>
            <nav class="side-nav w-100" aria-label="منوی موبایل">
                <ul class="navbar-nav">
                    @foreach($navItems as $item)
                        <li class="nav-item">
                            <a class="nav-link{{ $item['active'] ? ' active' : '' }}"
                               href="{{ $item['href'] }}"@if($item['active']) aria-current="page"@endif>
                                @if(!empty($item['icon']))
                                    <i class="fa {{ $item['icon'] }} nav-link-icon" aria-hidden="true"></i>
                                @endif
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <div class="side-footer w-100">
                @include('site.partials.footer')
            </div>
        </div>
    </div>
    <div id="close_side_menu" class="tooltip"></div>
    <!-- End side menu -->
</header>


<!-- header -->

@push('script')
    <script>
        (function () {
            var toggle = document.getElementById('sidemenu_toggle');
            var sideMenu = document.getElementById('site-side-menu');
            var closeBtn = document.getElementById('btn_sideNavClose');
            var backdrop = document.getElementById('close_side_menu');

            function syncExpanded() {
                if (toggle && sideMenu) {
                    toggle.setAttribute('aria-expanded', sideMenu.classList.contains('side-menu-active') ? 'true' : 'false');
                }
            }

            if (toggle) {
                toggle.addEventListener('click', function () {
                    setTimeout(syncExpanded, 0);
                });
            }
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    setTimeout(syncExpanded, 0);
                });
                closeBtn.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        closeBtn.click();
                    }
                });
            }
            if (backdrop) {
                backdrop.addEventListener('click', function () {
                    setTimeout(syncExpanded, 0);
                });
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    setTimeout(syncExpanded, 0);
                }
            });
        })();
    </script>
@endpush
