<!doctype html><html lang="th"><head>@include('back-end.layout.header')</head><body data-sidebar="dark"><div id="layout-wrapper">
@include('back-end.layout.header-menu') @include('back-end.layout.sidebar')
<div class="main-content"><div class="page-content"><div class="container-fluid">
@include('back-end.layout.breadcrumb')
<div class="d-flex gap-2 flex-wrap mb-3"><a class="btn btn-outline-secondary" href="{{ url('webpanel/customer') }}">ทะเบียนลูกค้า</a><a class="btn btn-outline-primary" href="{{ route('webpanel.frontend-members') }}">สมาชิกหน้าบ้าน</a>@if(\App\Helpers\Helper::canViewAllCustomers())<a class="btn btn-outline-primary" href="{{ route('webpanel.product-prices') }}">ราคาสินค้า B2C / B2B</a>@endif</div>
@if($errors->any())<div class="alert alert-danger" data-frontend-feedback>{{ $errors->first() }}</div>@endif
@if(session('frontend.status'))<div class="alert alert-success" data-frontend-feedback>{{ session('frontend.status') }}</div>@endif
@yield('member-content')
</div></div></div></div>
@include('back-end.layout.script')
@php require resource_path('views/frontend/partials/sweetalert.php'); @endphp
</body></html>