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
											<h3 class="card-label"> تعديل المنتج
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
										<form class="form" id="kt_form" method="POST" action="{{route('products.update', $product->id)}}" enctype="multipart/form-data">
                                            @csrf
											<div class="row">
												<div class="col-xl-2"></div>
												<div class="col-xl-8">
													<div class="my-5">
														<h3 class="text-dark font-weight-bold mb-10">المنتج :</h3>
                                                        <div class="form-group row">
															<label class="col-3">@lang('table.name')</label>
															<div class="col-9">
																<input class="form-control form-control-solid" required type="text" placeholder="مثال : passat 2003" name="name" value="{{$product->name}}"/>
															</div>
														</div>
                                                        <div class="form-group row">
															<label class="col-3">@lang('table.price')</label>
															<div class="col-9">
																<input class="form-control form-control-solid" required type="number" placeholder="200000" step="1" name="price" value="{{$product->price}}"/>
															</div>
														</div>
														<div class="form-group row">
															<label class="col-3">@lang('table.category')</label>
															<div class="col-9">
																<select name="category_id" class="form-control selectpicker">
                                                                    @foreach ($categories as $category)
                                                                        <option @selected($product->category_id == $category->id) value="{{$category->id}}">{{$category->name}}</option>
                                                                    @endforeach
                                                                </select>
															</div>
														</div>
                                                        <div class="form-group row">
                                                        <label class="col-xl-3 col-lg-3 col-form-label text-right">صورة المنتج</label>
                                                        <div class="col-lg-9 col-xl-6">
                                                            <div class="image-input image-input-empty image-input-outline" id="image" style="background-image: url({{$product->file->original_url ?? null}})">
                                                                <div class="image-input-wrapper"></div>
                                                                <label class="btn btn-xs btn-icon btn-circle btn-white btn-hover-text-primary btn-shadow" data-action="change" data-toggle="tooltip" title="" data-original-title="تغيير">
                                                                    <i class="ki ki-plus icon-xs text-muted"></i>
                                                                    <input type="file" name="image" accept=".png, .jpg, .jpeg" />
                                                                    <input type="hidden" name="profile_avatar_remove" />
                                                                </label>
                                                                <span class="btn btn-xs btn-icon btn-circle btn-white btn-hover-text-primary btn-shadow" data-action="cancel" data-toggle="tooltip" title="إلغاء">
                                                                    <i class="ki ki-bold-close icon-xs text-muted"></i>
                                                                </span>
                                                                <span class="btn btn-xs btn-icon btn-circle btn-white btn-hover-text-primary btn-shadow" data-action="remove" data-toggle="tooltip" title="إزالة">
                                                                    <i class="ki ki-bold-close icon-xs text-muted"></i>
                                                                </span>
                                                            </div>
                                                            <span class="form-text text-muted"></span>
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
