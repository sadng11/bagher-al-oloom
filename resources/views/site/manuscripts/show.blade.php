@extends('site.app')
@section('title', $manuscript->title)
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
                        <h3 class="mb-0">{{ $manuscript->title }}</h3>
                        @include('site.partials.breadcrumb', [
                            'crumb_data' => [
                                route('manuscripts.index') => 'اسناد، منابع و کتب خطی',
                                route('manuscripts.category', ['category' => $category->slug]) => $category->short_title,
                                $manuscript->title,
                            ],
                        ])
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php
        $hasPdf = $pdfFiles->isNotEmpty();
        $hasImages = $imageFiles->isNotEmpty();
        $hasDocs = $documentFiles->isNotEmpty();
        $hasExternal = filled($manuscript->external_url);
        $hasAnyResource = $hasPdf || $hasImages || $hasDocs || $hasExternal;

        $availableSections = [];
        if ($hasPdf) {
            $availableSections[] = 'pdf';
        }
        if ($hasImages) {
            $availableSections[] = 'images';
        }
        if ($hasDocs) {
            $availableSections[] = 'docs';
        }
        if ($hasExternal) {
            $availableSections[] = 'external';
        }
        $defaultTab = $availableSections[0] ?? null;
    @endphp

    <section id="our-services" class="padding bglight">
        <div class="container">
            <div class="ms-detail-box whitebox mt-3">
                <div class="ms-detail-header">
                    <div class="ms-header-top">
                        <a href="{{ route('manuscripts.category', ['category' => $category->slug]) }}" class="ms-back-link">
                            <i class="fa fa-arrow-right ms-1" aria-hidden="true"></i>
                            بازگشت به {{ $category->short_title }}
                        </a>
                        <div class="ms-stats-group">
                            <span class="ms-stat-badge">
                                <i class="fa fa-eye ms-1" aria-hidden="true"></i>
                                بازدید: {{ number_format((int) $manuscript->views) }}
                            </span>
                            <span class="ms-stat-badge">
                                <i class="fa fa-download ms-1" aria-hidden="true"></i>
                                دانلود: {{ number_format((int) $manuscript->downloads) }}
                            </span>
                        </div>
                    </div>

                    <div class="ms-title-row">
                        <h2 class="ms-detail-title">{{ $manuscript->title }}</h2>
                        @if($manuscript->display_author !== '')
                            <div class="ms-author-meta">
                                <i class="fa fa-user-tie ms-1" aria-hidden="true"></i>
                                صاحب اثر / محقق: <strong>{{ $manuscript->display_author }}</strong>
                            </div>
                        @endif
                    </div>

                    @if(filled($manuscript->description))
                        <div class="ms-detail-desc">
                            {!! $manuscript->description !!}
                        </div>
                    @endif
                </div>

                @if($hasAnyResource)
                    @if(count($availableSections) > 1)
                        <div class="ms-tabs-nav" role="tablist" aria-label="بخش‌های منابع پیوست">
                            @if($hasPdf)
                                <button type="button"
                                        class="ms-tab-btn {{ $defaultTab === 'pdf' ? 'is-active' : '' }}"
                                        data-ms-tab="pdf"
                                        role="tab"
                                        aria-selected="{{ $defaultTab === 'pdf' ? 'true' : 'false' }}">
                                    <i class="fa fa-file-pdf ms-1" aria-hidden="true"></i>
                                    فایل‌های PDF
                                    <span class="ms-tab-count">{{ $pdfFiles->count() }}</span>
                                </button>
                            @endif
                            @if($hasImages)
                                <button type="button"
                                        class="ms-tab-btn {{ $defaultTab === 'images' ? 'is-active' : '' }}"
                                        data-ms-tab="images"
                                        role="tab"
                                        aria-selected="{{ $defaultTab === 'images' ? 'true' : 'false' }}">
                                    <i class="fa fa-images ms-1" aria-hidden="true"></i>
                                    تصاویر صفحات نسخه
                                    <span class="ms-tab-count">{{ $imageFiles->count() }}</span>
                                </button>
                            @endif
                            @if($hasDocs)
                                <button type="button"
                                        class="ms-tab-btn {{ $defaultTab === 'docs' ? 'is-active' : '' }}"
                                        data-ms-tab="docs"
                                        role="tab"
                                        aria-selected="{{ $defaultTab === 'docs' ? 'true' : 'false' }}">
                                    <i class="fa fa-file-word ms-1" aria-hidden="true"></i>
                                    فایل‌های متنی (Word)
                                    <span class="ms-tab-count">{{ $documentFiles->count() }}</span>
                                </button>
                            @endif
                            @if($hasExternal)
                                <button type="button"
                                        class="ms-tab-btn {{ $defaultTab === 'external' ? 'is-active' : '' }}"
                                        data-ms-tab="external"
                                        role="tab"
                                        aria-selected="{{ $defaultTab === 'external' ? 'true' : 'false' }}">
                                    <i class="fa fa-link ms-1" aria-hidden="true"></i>
                                    لینک دسترسی خارجی
                                </button>
                            @endif
                        </div>
                    @endif

                    @if($hasPdf)
                        <div class="ms-tab-panel {{ $defaultTab === 'pdf' ? 'is-active' : '' }}" data-ms-panel="pdf">
                            <div class="ms-panel-box">
                                <div class="ms-section-heading">
                                    <div>
                                        <h4><i class="fa fa-file-pdf ms-2" aria-hidden="true"></i>فایل‌های PDF</h4>
                                        <p class="ms-section-sub mb-0">دریافت مستقیم نسخه اصلی فایل‌های PDF با پشتیبانی از ادامه دانلود (Resume)</p>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    @foreach($pdfFiles as $pdf)
                                        <div class="{{ $pdfFiles->count() === 1 ? 'col-12' : 'col-md-6' }}">
                                            <div class="ms-resource-card">
                                                <div class="ms-resource-info">
                                                    <span class="ms-resource-icon">
                                                        <i class="fa fa-file-pdf" aria-hidden="true"></i>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <div class="ms-resource-title">{{ $pdf->display_title }}</div>
                                                        <div class="ms-resource-meta">
                                                            <span>فرمت: PDF</span>
                                                            <span>·</span>
                                                            <span>حجم: {{ $pdf->human_file_size }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <a href="{{ $pdf->download_url }}" class="ms-btn ms-btn-gradient">
                                                    <i class="fa fa-download ms-1" aria-hidden="true"></i>
                                                    دانلود فایل
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($hasImages)
                        <div class="ms-tab-panel {{ $defaultTab === 'images' ? 'is-active' : '' }}" data-ms-panel="images">
                            <div class="ms-panel-box">
                                <div class="ms-section-heading">
                                    <div>
                                        <h4><i class="fa fa-images ms-2" aria-hidden="true"></i>تصاویر صفحات نسخه خطی ({{ number_format($imageFiles->count()) }} صفحه)</h4>
                                        <p class="ms-section-sub mb-0">برای بزرگ‌نمایی و ورق زدن روی تصویر کلیک کنید (کیفیت اصلی محفوظ است)</p>
                                    </div>
                                </div>

                                <div class="ms-pages-grid">
                                    @foreach($imageFiles as $img)
                                        <figure class="ms-page-tile">
                                            <a href="{{ $img->serve_url }}"
                                               data-fancybox="manuscript-{{ $manuscript->id }}"
                                               data-caption="{{ e($img->display_title) }}"
                                               class="ms-page-link">
                                                <img src="{{ $img->thumbnail_url }}"
                                                     alt="{{ e($img->display_title) }}"
                                                     loading="lazy"
                                                     decoding="async"
                                                     class="ms-page-img">
                                                <span class="ms-page-zoom" aria-hidden="true">
                                                    <span class="ms-page-zoom-circle">
                                                        <i class="fa fa-search-plus"></i>
                                                    </span>
                                                </span>
                                            </a>
                                            <figcaption class="ms-page-caption">
                                                <div class="ms-page-title text-truncate" title="{{ $img->display_title }}">
                                                    {{ $img->display_title }}
                                                </div>
                                                <div class="ms-page-footer">
                                                    <span class="ms-file-size-pill">{{ $img->human_file_size }}</span>
                                                    <a href="{{ $img->download_url }}" class="ms-page-dl-link" title="دریافت نسخه اصلی">
                                                        <i class="fa fa-download ms-1" aria-hidden="true"></i>دریافت
                                                    </a>
                                                </div>
                                            </figcaption>
                                        </figure>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($hasDocs)
                        <div class="ms-tab-panel {{ $defaultTab === 'docs' ? 'is-active' : '' }}" data-ms-panel="docs">
                            <div class="ms-panel-box">
                                <div class="ms-section-heading">
                                    <div>
                                        <h4><i class="fa fa-file-word ms-2" aria-hidden="true"></i>فایل‌های متنی (Word)</h4>
                                        <p class="ms-section-sub mb-0">دریافت نسخه اصلی مستندات متنی</p>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    @foreach($documentFiles as $doc)
                                        <div class="{{ $documentFiles->count() === 1 ? 'col-12' : 'col-md-6' }}">
                                            <div class="ms-resource-card">
                                                <div class="ms-resource-info">
                                                    <span class="ms-resource-icon">
                                                        <i class="fa fa-file-word" aria-hidden="true"></i>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <div class="ms-resource-title">{{ $doc->display_title }}</div>
                                                        <div class="ms-resource-meta">
                                                            <span>فرمت: {{ strtoupper((string) $doc->extension) }}</span>
                                                            <span>·</span>
                                                            <span>حجم: {{ $doc->human_file_size }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <a href="{{ $doc->download_url }}" class="ms-btn ms-btn-gradient">
                                                    <i class="fa fa-download ms-1" aria-hidden="true"></i>
                                                    دانلود فایل
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($hasExternal)
                        <div class="ms-tab-panel {{ $defaultTab === 'external' ? 'is-active' : '' }}" data-ms-panel="external">
                            <div class="ms-panel-box">
                                <div class="ms-section-heading">
                                    <div>
                                        <h4><i class="fa fa-link ms-2" aria-hidden="true"></i>لینک دسترسی مستقیم خارجی</h4>
                                        <p class="ms-section-sub mb-0">مشاهده یا دریافت فایل از سرور مرجع خارجی</p>
                                    </div>
                                </div>

                                <div class="ms-resource-card">
                                    <div class="ms-resource-info">
                                        <span class="ms-resource-icon">
                                            <i class="fa fa-external-link-alt" aria-hidden="true"></i>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="ms-resource-title">لینک دریافت از سرور خارجی</div>
                                            <div class="ms-resource-meta text-truncate" style="max-width: 520px;" dir="ltr">
                                                {{ $manuscript->external_url }}
                                            </div>
                                        </div>
                                    </div>
                                    <a href="{{ $manuscript->external_url }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="ms-btn ms-btn-gradient">
                                        <i class="fa fa-external-link-alt ms-1" aria-hidden="true"></i>
                                        باز کردن لینک
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                @else
                    @include('site.partials.empty_result')
                @endif
            </div>
        </div>
    </section>

    @push('style')
        <style>
            .title-wrap .breadcrumb { margin-bottom: 0; }

            .ms-detail-box {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                padding: 1.75rem;
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            }

            .ms-detail-header {
                padding-bottom: 1.25rem;
                margin-bottom: 1.5rem;
                border-bottom: 1px solid #e2e8f0;
            }

            .ms-header-top {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 0.75rem;
                margin-bottom: 1.1rem;
            }

            .ms-back-link {
                display: inline-flex;
                align-items: center;
                padding: 0.42rem 0.95rem;
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                color: #334155;
                font-size: 0.86rem;
                font-weight: 600;
                text-decoration: none;
                transition: all 0.2s ease;
            }
            .ms-back-link:hover {
                background: #24cdd5;
                border-color: #24cdd5;
                color: #ffffff;
            }

            .ms-stats-group {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
            }

            .ms-stat-badge {
                display: inline-flex;
                align-items: center;
                padding: 0.4rem 0.85rem;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                color: #475569;
                font-size: 0.84rem;
                font-weight: 500;
            }

            .ms-detail-title {
                font-size: 1.35rem;
                font-weight: 700;
                color: #0f172a;
                margin: 0 0 0.45rem;
                line-height: 1.55;
            }

            .ms-author-meta {
                font-size: 0.9rem;
                color: #475569;
            }

            .ms-detail-desc {
                margin-top: 1rem;
                padding: 1rem 1.15rem;
                background: #f8fafc;
                border-right: 3px solid #24cdd5;
                font-size: 0.94rem;
                color: #334155;
                line-height: 1.85;
            }

            .ms-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 0.25rem;
                padding: 0.48rem 1.05rem;
                font-size: 0.85rem;
                font-weight: 600;
                text-decoration: none;
                border: 1px solid transparent;
                cursor: pointer;
                transition: all 0.25s ease;
                white-space: nowrap;
            }

            .ms-btn-gradient {
                background: linear-gradient(90deg, #5192e1 0%, #24cdd5 100%);
                color: #ffffff !important;
            }
            .ms-btn-gradient:hover {
                opacity: 0.92;
                box-shadow: 0 6px 16px rgba(36, 205, 213, 0.28);
                color: #ffffff !important;
            }

            .ms-tabs-nav {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
                margin-bottom: 1.25rem;
                padding-bottom: 0.85rem;
                border-bottom: 1px solid #e2e8f0;
            }

            .ms-tab-btn {
                display: inline-flex;
                align-items: center;
                gap: 0.45rem;
                padding: 0.58rem 1.1rem;
                background: #f8fafc;
                border: 1px solid #cbd5e1;
                color: #334155;
                font-size: 0.9rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
            }
            .ms-tab-btn:hover {
                border-color: #24cdd5;
                color: #0f172a;
            }
            .ms-tab-btn.is-active {
                background: linear-gradient(90deg, #5192e1 0%, #24cdd5 100%);
                border-color: transparent;
                color: #ffffff;
            }

            .ms-tab-count {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 22px;
                height: 22px;
                padding: 0 6px;
                font-size: 0.76rem;
                background: rgba(15, 23, 42, 0.09);
            }
            .ms-tab-btn.is-active .ms-tab-count {
                background: rgba(255, 255, 255, 0.22);
                color: #ffffff;
            }

            .ms-tab-panel { display: none; }
            .ms-tab-panel.is-active { display: block; }

            .ms-panel-box {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                padding: 1.35rem;
            }

            .ms-section-heading {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 0.5rem;
                margin-bottom: 1.15rem;
                padding-right: 0.85rem;
                border-right: 3px solid #24cdd5;
            }
            .ms-section-heading h4 {
                font-size: 1.05rem;
                font-weight: 700;
                margin: 0 0 0.2rem;
                color: #0f172a;
            }
            .ms-section-heading h4 i { color: #24cdd5; }
            .ms-section-sub { font-size: 0.84rem; color: #64748b; }

            .ms-file-size-pill {
                display: inline-block;
                padding: 0.15rem 0.55rem;
                font-size: 0.78rem;
                background: #e2e8f0;
                color: #334155;
                font-weight: 600;
            }

            .ms-pages-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(148px, 168px));
                gap: 0.85rem;
            }
            @media (max-width: 575px) {
                .ms-pages-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 0.65rem;
                }
            }
            .ms-page-tile {
                margin: 0;
                height: 100%;
                border: 1px solid #e2e8f0;
                background: #ffffff;
                display: flex;
                flex-direction: column;
                transition: transform 0.2s ease, box-shadow 0.2s ease;
            }
            .ms-page-tile:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 18px rgba(15, 23, 42, 0.08);
            }
            .ms-page-link {
                position: relative;
                display: block;
                aspect-ratio: 1 / 1;
                overflow: hidden;
                background: #f1f5f9;
            }
            .ms-page-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                transition: transform 0.3s ease;
            }
            .ms-page-tile:hover .ms-page-img { transform: scale(1.04); }
            .ms-page-zoom {
                position: absolute;
                inset: 0;
                background: radial-gradient(rgba(36, 205, 213, 0.7), rgba(81, 146, 225, 0.78));
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                transition: opacity 0.2s ease;
            }
            .ms-page-link:hover .ms-page-zoom { opacity: 1; }
            .ms-page-zoom-circle {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: #ffffff;
                color: #1e293b;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 0.95rem;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            }
            .ms-page-caption {
                padding: 0.55rem 0.65rem;
                border-top: 1px solid #e2e8f0;
                background: #ffffff;
                display: flex;
                flex-direction: column;
                gap: 0.35rem;
                flex: 1;
            }
            .ms-page-title { font-size: 0.8rem; font-weight: 600; color: #0f172a; }
            .ms-page-footer {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 0.25rem;
                margin-top: auto;
            }
            .ms-page-footer .ms-file-size-pill {
                font-size: 0.72rem;
                padding: 0.1rem 0.4rem;
            }
            .ms-page-dl-link {
                font-size: 0.76rem;
                font-weight: 600;
                color: #0e7490;
                text-decoration: none;
                white-space: nowrap;
            }
            .ms-page-dl-link:hover { color: #5192e1; text-decoration: underline; }

            .ms-resource-card {
                height: 100%;
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: center;
                gap: 1rem;
                padding: 1.05rem 1.15rem;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
            }
            .ms-resource-info {
                display: flex;
                align-items: center;
                gap: 0.85rem;
                min-width: 0;
                flex: 1;
            }
            .ms-resource-icon {
                width: 44px;
                height: 44px;
                flex-shrink: 0;
                background: linear-gradient(135deg, #5192e1 0%, #24cdd5 100%);
                color: #ffffff;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 1.15rem;
            }
            .ms-resource-title {
                font-size: 0.94rem;
                font-weight: 700;
                color: #0f172a;
                word-break: break-word;
            }
            .ms-resource-meta {
                display: flex;
                flex-wrap: wrap;
                gap: 0.4rem;
                font-size: 0.8rem;
                color: #64748b;
                margin-top: 0.2rem;
            }

            @media (max-width: 767px) {
                .ms-detail-box { padding: 1.1rem; }
                .ms-panel-box { padding: 0.95rem; }
            }
        </style>
    @endpush

    @push('script')
        <script>
            $(document).ready(function () {
                $('[data-fancybox="manuscript-{{ $manuscript->id }}"]').fancybox({
                    buttons: ['zoom', 'slideShow', 'fullScreen', 'thumbs', 'close'],
                    loop: true
                });

                const tabBtns = document.querySelectorAll('[data-ms-tab]');
                const tabPanels = document.querySelectorAll('[data-ms-panel]');

                tabBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const target = btn.getAttribute('data-ms-tab');
                        tabBtns.forEach(function (b) {
                            const active = b.getAttribute('data-ms-tab') === target;
                            b.classList.toggle('is-active', active);
                            b.setAttribute('aria-selected', active ? 'true' : 'false');
                        });
                        tabPanels.forEach(function (p) {
                            p.classList.toggle('is-active', p.getAttribute('data-ms-panel') === target);
                        });
                    });
                });
            });
        </script>
    @endpush
@endsection
