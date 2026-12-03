@extends('layout.app')

@section('breadcrumbs-item')
    <li class="breadcrumb-item">
        <a href="/products" class="text-muted">المنتجات</a>
    </li>
@endsection

@section('content')
								<div class="card card-custom card-sticky" id="kt_page_sticky_card">
									<div class="card-header">
										<div class="card-title">
											<h3 class="card-label"> اضافة كمية
											<i class="mr-2"></i>
											</h3>
										</div>
										<div class="card-toolbar">
											<a href="javascript:history.back()" class="btn btn-light-primary font-weight-bolder mr-2">
											<i class="ki ki-long-arrow-back icon-sm"></i>رجوع</a>
											<div class="btn-group">
												<button type="submit" form="kt_form" class="btn btn-primary font-weight-bolder">
												<i class="ki ki-check icon-sm"></i>حفظ</button>

											</div>
										</div>
									</div>
									<div class="card-body">
										<!--begin::Form-->
										<form class="form" id="kt_form" method="POST" action="{{route('products.addstock', $id)}}" enctype="multipart/form-data">
                                            @csrf
											<div class="row">
												<div class="col-xl-2"></div>
												<div class="col-xl-8">
													<div class="my-5">
														<h3 class="text-dark font-weight-bold mb-10">المنتج :</h3>
                                                        <div class="form-group row">
															<label class="col-3">@lang('table.quantity')</label>
															<div class="col-9">
																<input class="form-control form-control-solid" required type="number" placeholder="مثال : 10" name="quantity" />
															</div>
														</div>

                                                    </div>
													</div>
												</div>
											</div>
										</form>
										<!--end::Form-->
									</div>
								</div>
								<!--end::Card-->
@endsection

@section('after.scripts')
<script src="{{asset('assets/js/image-input.min.js')}}"></script>
@endsection
