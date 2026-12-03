
<!DOCTYPE html>
<html lang="ar" dir="ar">
	<!--begin::Head-->
	<head>
		@include('layout.partials.header')
        <link href="assets/css/login.rtl.min.css" rel="stylesheet" type="text/css" />
	</head>
	<!--end::Head-->
	<!--begin::Body-->
	<body id="kt_body" class="header-fixed header-mobile-fixed subheader-enabled page-loading" direction="rtl" dir="rtl" style="direction: rtl">
		<!--begin::Main-->
		<!--begin::Main-->
		<div class="d-flex flex-column flex-root">
			<!--begin::Login-->
			<div class="login login-3 login-signin-on d-flex flex-row-fluid" id="kt_login">
				<div class="d-flex flex-center bgi-size-cover bgi-no-repeat flex-row-fluid" style="background-image: url(assets/media/bg/bg-1.jpg);">
					<div class="login-form text-center text-white p-7 position-relative overflow-hidden">
						<!--begin::Login Header-->
						<div class="d-flex flex-center mb-15">
							<a href="#">
								<img src="assets/media/logos/logo-letter-9.png" class="max-h-100px" alt="" />
							</a>
						</div>
						<!--end::Login Header-->
						<!--begin::Login Sign in form-->
						<div class="login-signin">
							<div class="mb-20">
								<h3>تسجيل الدخول للوحة التحكم</h3>
								<p class="opacity-60 font-weight-bold">أدخل معلومات تسجيل الدخول :</p>
							</div>
							<form class="form" id="kt_login_signin_form" method="POST" action="{{route('login')}}">
                                @csrf
								<div class="form-group">
									<input class="form-control h-auto text-white placeholder-white opacity-70 bg-dark-o-70 rounded-pill border-0 py-4 px-8 mb-5" type="text" placeholder="رقم الموبايل" name="mobile" autocomplete="off" />
								</div>
								<div class="form-group">
									<input class="form-control h-auto text-white placeholder-white opacity-70 bg-dark-o-70 rounded-pill border-0 py-4 px-8 mb-5" type="password" placeholder="كلمة السر" name="password" />
								</div>
                                @error('error')
                                    <div class="fv-help-block fv-plugins-message-container text-danger">{{$message}}</div>
                                @enderror
								<div class="form-group d-flex flex-wrap justify-content-between align-items-center px-8">
									<div class="checkbox-inline">
										<label class="checkbox checkbox-outline checkbox-white text-white m-0">
										<input type="checkbox" name="remember" />
										<span></span>تذكرني</label>
									</div>
								</div>
								<div class="form-group text-center mt-10">
									<button id="kt_login_signin_submit" class="btn btn-pill btn-outline-white font-weight-bold opacity-90 px-15 py-3">تسجيل الدخول</button>
								</div>
							</form>
						</div>
						<!--end::Login Sign in form-->
					</div>
				</div>
			</div>
			<!--end::Login-->
		</div>
		<!--end::Main-->
		<!--end::Main-->

        @include('layout.partials.toastr')
		@include('layout.partials.scripts')

		<script src="assets/js/login.min.js"></script>
		<!--end::Page Scripts-->
	</body>
	<!--end::Body-->
</html>
