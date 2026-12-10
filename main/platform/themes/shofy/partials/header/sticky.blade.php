<div
    id="header-sticky-2"
    class="tp-header-sticky-area"
    style="background-color: var(--header-sticky-background-color); color: var(--header-sticky-text-color);"
    {!! Theme::partial('header.sticky-data') !!}
>
    <div class="container">
        <div class="tp-mega-menu-wrapper p-relative">
            <div class="row g-2 align-items-center justify-content-between flex-nowrap">
                <div class="col-auto ps-0">
                    {!! Theme::partial('header.logo', ['defaultIsDark' => theme_option('header_sticky_logo_type', 'default') === 'default', 'logoHeight' => 58]) !!}
                </div>
                <div class="col d-none d-xl-flex justify-content-center min-w-0">
                    <div class="tp-header-sticky-menu main-menu menu-style-1 w-100">
                        <nav id="mobile-menu">
                            {!! Menu::renderMenuLocation('main-menu', ['view' => 'main-menu']) !!}
                        </nav>
                    </div>
                </div>
                <div class="col-auto">
                    {!! Theme::partial('header.actions', ['class' => 'justify-content-end', 'mobileMenuBreakpoint' => 'xl']) !!}
                </div>
            </div>
        </div>
    </div>
</div>
