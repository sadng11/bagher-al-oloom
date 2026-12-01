@extends('site.app')
@section('title', 'اسناد، منابع و کتب خطی')
@section('content')
    <section id="main-banner-page"
             class="position-relative page-header service-detail-header section-nav-smooth parallax">
        <div class="overlay overlay-dark opacity-7 z-index-1"></div>
        <div class="container">
            <div class="row shift-tole">
                <div class="col-lg-8 offset-lg-2">
                    <div class="page-titles whitecolor text-center padding_top padding_bottom">
                    </div>
                </div>
            </div>
            <div class="gradient-bg title-wrap">
                <div class="row">
                    <div class="col-lg-12 col-md-12 whitecolor d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h3 class="mb-0">اسناد، منابع و کتب خطی</h3>
                        @include('site.partials.breadcrumb', ['crumb_data' => ['اسناد، منابع و کتب خطی']])
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php
        $mainScholars = $categories->where('is_scholar_group', false)->values();
        $scholarsGroup = $categories->firstWhere('is_scholar_group', true);
    @endphp

    <section id="our-services" class="padding bglight">
        <div class="container">
            <div class="ms-main-box mt-3">
                <p class="ms-intro">
                    برای مشاهده و مطالعه اسناد، منابع و کتب خطی، بخش مورد نظر خود را انتخاب نمایید.
                </p>

                <div class="ms-group">
                    <div class="ms-group-header">
                        <h4 class="ms-group-title">علمای اصلی</h4>
                        <span class="ms-group-hint">۴ بخش اصلی</span>
                    </div>
                    <div class="row g-3">
                        @foreach($mainScholars as $category)
                            <div class="col-md-6">
                                <a href="{{ route('manuscripts.category', ['category' => $category->slug]) }}"
                                   class="ms-category-card">
                                    <div class="ms-category-content">
                                        <div class="ms-category-title">{{ $category->title }}</div>
                                        @if(filled($category->description))
                                            <div class="ms-category-desc">{{ \Illuminate\Support\Str::limit($category->description, 110) }}</div>
                                        @endif
                                        <div class="ms-category-meta">
                                            <i class="fa fa-book ms-1" aria-hidden="true"></i>
                                            {{ number_format((int) $category->published_manuscripts_count) }} عنوان ثبت‌شده
                                        </div>
                                    </div>
                                    <i class="fa fa-angle-left ms-category-arrow" aria-hidden="true"></i>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if($scholarsGroup)
                    <div class="ms-group">
                        <div class="ms-group-header">
                            <h4 class="ms-group-title">سایر منابع</h4>
                        </div>
                        <div class="row g-3">
                            <div class="col-12">
                                <a href="{{ route('manuscripts.category', ['category' => $scholarsGroup->slug]) }}"
                                   class="ms-category-card ms-category-highlight">
                                    <div class="ms-category-content">
                                        <div class="ms-category-title">{{ $scholarsGroup->title }}</div>
                                        @if(filled($scholarsGroup->description))
                                            <div class="ms-category-desc">{{ \Illuminate\Support\Str::limit($scholarsGroup->description, 160) }}</div>
                                        @else
                                            <div class="ms-category-desc">مجموعه اسناد، منابع و کتب خطی سایر علما و محققین</div>
                                        @endif
                                        <div class="ms-category-meta">
                                            <i class="fa fa-book ms-1" aria-hidden="true"></i>
                                            {{ number_format((int) $scholarsGroup->published_manuscripts_count) }} عنوان ثبت‌شده
                                        </div>
                                    </div>
                                    <i class="fa fa-angle-left ms-category-arrow" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @push('style')
        <style>
            .title-wrap .breadcrumb { margin-bottom: 0; }
            .ms-main-box {
                background: #ffffff;
                border: 1px solid rgba(0, 0, 0, 0.125);
                padding: 1.5rem;
            }
            .ms-intro {
                font-size: 0.95rem;
                color: #475569;
                line-height: 1.8;
                margin-bottom: 1.25rem;
                padding-bottom: 1rem;
                border-bottom: 1px solid #e2e8f0;
            }
            .ms-group { margin-bottom: 1.75rem; }
            .ms-group:last-child { margin-bottom: 0; }
            .ms-group-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 0.9rem;
                padding-right: 0.75rem;
                border-right: 3px solid #24cdd5;
            }
            .ms-group-title {
                font-size: 1.05rem;
                font-weight: 700;
                color: #1e293b;
                margin: 0;
            }
            .ms-group-hint { font-size: 0.82rem; color: #64748b; }
            .ms-category-card {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 1rem;
                height: 100%;
                padding: 1.1rem 1.2rem;
                background: #ffffff;
                border: 1px solid #dee2e6;
                color: #1e293b;
                text-decoration: none;
                transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
            }
            .ms-category-card:hover,
            .ms-category-card:focus-visible {
                border-color: #24cdd5;
                background: #f8fafc;
                color: #0f172a;
                box-shadow: 0 4px 14px rgba(36, 205, 213, 0.14);
            }
            .ms-category-highlight { background: #f8fafc; }
            .ms-category-title {
                font-size: 1rem;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.6;
            }
            .ms-category-desc {
                font-size: 0.86rem;
                color: #64748b;
                margin-top: 0.35rem;
                line-height: 1.7;
            }
            .ms-category-meta {
                font-size: 0.82rem;
                color: #0e7490;
                font-weight: 600;
                margin-top: 0.55rem;
            }
            .ms-category-arrow {
                color: #24cdd5;
                font-size: 1.1rem;
                flex-shrink: 0;
            }
        </style>
    @endpush
@endsection
