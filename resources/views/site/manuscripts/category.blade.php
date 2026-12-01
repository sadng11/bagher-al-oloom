@extends('site.app')
@section('title', $category->title . ' - اسناد، منابع و کتب خطی')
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
                        <h3 class="mb-0">{{ $category->short_title }}</h3>
                        @include('site.partials.breadcrumb', [
                            'crumb_data' => [
                                route('manuscripts.index') => 'اسناد، منابع و کتب خطی',
                                $category->short_title,
                            ],
                        ])
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="our-services" class="padding bglight">
        <div class="container">
            <div class="ms-main-box mt-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h4 class="mb-1">{{ $category->title }}</h4>
                        @if(filled($category->description))
                            <p class="text-muted small mb-0">{{ $category->description }}</p>
                        @endif
                    </div>
                    <a href="{{ route('manuscripts.index') }}" class="ms-back-link">
                        <i class="fa fa-arrow-right ms-1" aria-hidden="true"></i>
                        بازگشت به همه بخش‌ها
                    </a>
                </div>

                <form id="manuscripts-filter"
                      method="GET"
                      action="{{ route('manuscripts.category', ['category' => $category->slug]) }}"
                      class="row g-3 align-items-end mb-4">
                    <div class="col-md-6">
                        <label for="manuscript-search" class="form-label">جستجو</label>
                        <input type="text"
                               name="q"
                               id="manuscript-search"
                               class="form-control"
                               value="{{ $search }}"
                               placeholder="جستجو بر اساس عنوان سند، نام صاحب اثر یا توضیحات...">
                    </div>
                    <div class="col-md-4">
                        <label for="sort" class="form-label">ترتیب</label>
                        <select name="sort" id="sort" class="form-select form-control">
                            <option value="-id" @selected($sort === '-id')>جدیدترین</option>
                            <option value="+id" @selected($sort === '+id')>قدیمی‌ترین</option>
                            <option value="-views" @selected($sort === '-views')>پربازدیدترین</option>
                            <option value="-downloads" @selected($sort === '-downloads')>پردانلودترین</option>
                            <option value="+title" @selected($sort === '+title')>عنوان صعودی</option>
                            <option value="-title" @selected($sort === '-title')>عنوان نزولی</option>
                            <option value="+sort_order" @selected($sort === '+sort_order')>ترتیب نمایش</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="button gradient-btn w-100">جستجو</button>
                    </div>
                </form>

                <div class="row g-3">
                    @forelse($data as $item)
                        @php
                            $types = $item->publishedFiles->pluck('file_type')->unique()->values();
                            $totalSizeBytes = (int) $item->publishedFiles->sum('file_size');
                        @endphp
                        <div class="col-12">
                            <a href="{{ route('manuscripts.show', ['manuscript' => $item->id]) }}" class="ms-item-link">
                                <div class="card ms-item-card">
                                    <div class="card-body">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                            <div>
                                                <h5 class="ms-item-title mb-1">{{ $item->title }}</h5>
                                                @if($item->display_author !== '')
                                                    <div class="text-muted small">
                                                        صاحب اثر / محقق: {{ $item->display_author }}
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="d-flex flex-wrap gap-1">
                                                @if($types->contains('pdf'))
                                                    <span class="ms-type-badge ms-type-pdf">PDF</span>
                                                @endif
                                                @if($types->contains('image'))
                                                    <span class="ms-type-badge ms-type-image">تصاویر نسخه</span>
                                                @endif
                                                @if($types->contains('document'))
                                                    <span class="ms-type-badge ms-type-doc">Word</span>
                                                @endif
                                                @if(filled($item->external_url))
                                                    <span class="ms-type-badge ms-type-link">لینک خارجی</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-footer text-muted d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                                        <span>
                                            <i class="fa fa-paperclip me-1" aria-hidden="true"></i>
                                            {{ number_format((int) $item->published_files_count) }} فایل
                                            @if($totalSizeBytes > 0)
                                                · {{ $totalSizeBytes >= 1048576 ? number_format($totalSizeBytes / 1048576, 2) . ' MB' : number_format($totalSizeBytes / 1024, 1) . ' KB' }}
                                            @endif
                                        </span>
                                        <div class="d-flex gap-3">
                                            <span><i class="fa fa-eye me-1" aria-hidden="true"></i> بازدید: {{ number_format((int) $item->views) }}</span>
                                            <span><i class="fa fa-download me-1" aria-hidden="true"></i> دانلود: {{ number_format((int) $item->downloads) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @empty
                        @include('site.partials.empty_result')
                    @endforelse
                </div>

                @if($data->hasPages())
                    <div class="row mt-4">
                        <div class="col-12 d-flex justify-content-center">
                            {{ $data->links('pagination::bootstrap-5') }}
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
            .ms-back-link {
                display: inline-flex;
                align-items: center;
                padding: 0.35rem 0.9rem;
                background: #f1f5f9;
                border: 1px solid #cbd5e1;
                color: #334155;
                font-size: 0.875rem;
                font-weight: 600;
                text-decoration: none;
            }
            .ms-back-link:hover {
                background: #24cdd5;
                border-color: #24cdd5;
                color: #ffffff;
            }
            .ms-item-link { text-decoration: none; color: inherit; display: block; }
            .ms-item-card { transition: border-color 0.2s ease, box-shadow 0.2s ease; }
            .ms-item-link:hover .ms-item-card {
                border-color: #24cdd5;
                box-shadow: 0 6px 18px rgba(15, 23, 42, 0.07);
            }
            .ms-item-title { font-size: 1rem; font-weight: 700; color: #0f172a; }
            .ms-type-badge {
                display: inline-flex;
                align-items: center;
                padding: 0.22rem 0.65rem;
                font-size: 0.76rem;
                font-weight: 600;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                color: #334155;
            }
            .ms-type-pdf { border-color: rgba(220, 38, 38, 0.28); background: rgba(220, 38, 38, 0.08); color: #b91c1c; }
            .ms-type-image { border-color: rgba(36, 205, 213, 0.45); background: rgba(36, 205, 213, 0.12); color: #0e7490; }
            .ms-type-doc { border-color: rgba(81, 146, 225, 0.4); background: rgba(81, 146, 225, 0.12); color: #1d4ed8; }
            .ms-type-link { border-color: #cbd5e1; background: #f1f5f9; color: #475569; }
        </style>
    @endpush

    @push('script')
        <script>
            $(document).ready(function () {
                $('#sort').on('change', function () {
                    $('#manuscripts-filter').submit();
                });
            });
        </script>
    @endpush
@endsection
