@extends('layout.app')

@section('breadcrumbs-item')
    <li class="breadcrumb-item">
        <a href="/orders" class="text-muted">الطلبات</a>
    </li>
@endsection

@section('content')

<div class="col-xl-12">
										<!--begin::List Widget 1-->
										<div class="card card-custom card-stretch gutter-b">
											<!--begin::Header-->
											<div class="card-header border-0 pt-5">
												<h3 class="card-title align-items-start flex-column">
													<span class="card-label font-weight-bolder text-dark">تفاصيل الطلب</span>

													<span class="text-muted mt-3 font-weight-bold font-size-sm">{{$order->orderItems->count()}} * منتج</span>
												</h3>

											</div>

											<!--end::Header-->
											<!--begin::Body-->
											<div class="card-body pt-8">
                                                @foreach ($order->orderItems as $item)
                                                    <!--begin::Item-->
												<div class="d-flex align-items-center mb-10">
													<!--begin::Symbol-->
													<div class="symbol symbol-40 symbol-light-primary mr-5">
														<span class="symbol-label">

															<span class="svg-icon svg-icon-xl svg-icon-primary">

																<div class="symbol symbol-50 symbol-xxl-50 mr-5 align-self-start align-self-xxl-center"><div class="symbol-label" style="background-image:url({{$item->product->file?->original_url}})"></div></div>
															</span>
														</span>
													</div>
													<!--end::Symbol-->
													<!--begin::Text-->
													<div class="d-flex flex-column font-weight-bold">
														<a href="#" class="text-dark text-hover-primary mb-1 font-size-lg">{{$item->product->name}}</a>
														<span class="text-muted">الكمية * {{$item->quantity}}</span>
													</div>
													<!--end::Text-->
												</div>
												<!--end::Item-->
                                                @endforeach



											</div>
											<!--end::Body-->
										</div>
										<!--end::List Widget 1-->
									</div>
@endsection

@section('after.scripts')
<script src="{{asset('assets/js/image-input.min.js')}}"></script>
@endsection
