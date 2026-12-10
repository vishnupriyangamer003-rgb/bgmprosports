<header>
    {!! Theme::partial('header.top', ['colorMode' => 'light', 'headerTopClass' => 'container-fluid px-2 px-lg-3', 'showUserMenu' => true]) !!}

    <div
        id="header-sticky"
        class="tp-header-area tp-header-sticky has-dark-logo tp-header-height header-main"
        {!! Theme::partial('header.sticky-data') !!}
    >
        <div class="tp-header-bottom-3 px-2 px-lg-3" style="background-color: {{ $headerMainBackgroundColor }}; color: {{ $headerMainTextColor }}">
            <div class="container-fluid">
                <div class="row g-2 align-items-center justify-content-between flex-nowrap">
                    <div class="col-auto ps-0">
                        {!! Theme::partial('header.logo', ['hasLogoLight' => true, 'logoHeight' => 84]) !!}
                    </div>
                    <div class="col d-none d-xl-flex justify-content-center min-w-0">
                        <div class="main-menu menu-style-3 p-relative d-flex align-items-center justify-content-center w-100">
                            <nav class="tp-main-menu-content">
                                {!! Menu::renderMenuLocation('main-menu', ['view' => 'main-menu']) !!}
                            </nav>
                        </div>
                        @if(is_plugin_active('ecommerce'))
                            <div class="tp-category-menu-wrapper d-none">
                                <nav class="tp-category-menu-content">
                                    {!! Theme::partial('header.categories-dropdown') !!}
                                </nav>
                            </div>
                        @endif
                    </div>
                    <div class="col-auto">
                        {!! Theme::partial('header.actions', ['class' => 'justify-content-end', 'showSearchButton' => true, 'mobileMenuBreakpoint' => 'xl']) !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
