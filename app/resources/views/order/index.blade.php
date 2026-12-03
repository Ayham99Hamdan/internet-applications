@extends('layout.app')

@section('breadcrumbs-item')
  <li class="breadcrumb-item">
    <a href="/orders" class="text-muted">الطلبات</a>
  </li>
@endsection

@section('content')

        <!--begin::Card-->
        <div class="card card-custom">
            <div class="card-header flex-wrap border-0 pt-6 pb-0">
                <div class="card-title">
                    <h3 class="card-label">الطلبات</h3>
                </div>
                {{-- <div class="card-toolbar">
                    <!--begin::Dropdown-->
                    <div class="dropdown dropdown-inline mr-2">
                        <!--end::Dropdown Menu-->
                    </div>
                    <!--end::Dropdown-->
                    <!--begin::Button-->
                    <a href="{{route('orders.create')}}" class="btn btn-primary font-weight-bolder">
                    <span class="svg-icon svg-icon-md">
                        <!--begin::Svg Icon | path:assets/media/svg/icons/Design/Flatten.svg-->
                        <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="24px" height="24px" viewBox="0 0 24 24" version="1.1">
                            <g stroke="none" stroke-width="1" fill="none" fill-rule="evenodd">
                                <rect x="0" y="0" width="24" height="24" />
                                <circle fill="#000000" cx="9" cy="15" r="6" />
                                <path d="M8.8012943,7.00241953 C9.83837775,5.20768121 11.7781543,4 14,4 C17.3137085,4 20,6.6862915 20,10 C20,12.2218457 18.7923188,14.1616223 16.9975805,15.1987057 C16.9991904,15.1326658 17,15.0664274 17,15 C17,10.581722 13.418278,7 9,7 C8.93357256,7 8.86733422,7.00080962 8.8012943,7.00241953 Z" fill="#000000" opacity="0.3" />
                            </g>
                        </svg>
                        <!--end::Svg Icon-->
                    </span>إضافة منتج جديد</a>
                    <!--end::Button-->
                </div> --}}
            </div>
            <div class="card-body">
                <!--begin: Search Form-->
                <!--begin::Search Form-->
                <div class="mb-7">
                    <div class="row align-items-center">
                        <div class="col-lg-9 col-xl-8">
                            <div class="row align-items-center">

                            </div>
                        </div>
                    </div>
                </div>
                <!--end::Search Form-->
                <!--end: Search Form-->
                <!--begin: Datatable-->
                <div class="datatable datatable-bordered datatable-head-custom" id="kt_datatable"></div>
                <!--end: Datatable-->
            </div>
        </div>
        <!--end::Card-->
         <!-- Modal for Deleting Item -->
                 <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog"
                     aria-labelledby="deleteModalLabel" aria-hidden="true">
                     <div class="modal-dialog" role="document">
                         <div class="modal-content">
                             <div class="modal-header">
                                 <h5 class="modal-title" id="deleteModalLabel">@lang('titles.cancel_confirm')</h5>
                                 <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                     <span aria-hidden="true">&times;</span>
                                 </button>
                             </div>
                             <div class="modal-body">
                                 @lang('titles.cancel_question')
                             </div>
                             <div class="modal-footer">
                                 <button type="button" class="btn btn-secondary"
                                     data-dismiss="modal">@lang('titles.cancel')</button>
                                 <button type="button" class="btn btn-danger"
                                     id="confirmDeleteBtn">@lang('titles.cancel_confirm')</button>
                             </div>
                         </div>
                     </div>
                 </div>
@endsection

@section('after.scripts')
        <script>
            "use strict";
        // Class definition

        var KTDatatableRemoteAjaxDemo = (function() {
            // Private functions

            // basic demo
            var demo = function() {
                var datatable = $("#kt_datatable").KTDatatable({
                    // datasource definition
                    data: {
                        type: "remote",
                        source: {
                            read: {
                                url: APP_URL + "/orders/data",
                                // sample custom headers
                                headers: {
                                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr(
                                        "content"
                                    ), // Using jQuery
                                    // OR (if you don't use jQuery)
                                    // 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                map: function(raw) {
                                    // sample data mapping
                                    var dataSet = raw;
                                    if (typeof raw.data !== "undefined") {
                                        dataSet = raw.data;
                                    }
                                    return dataSet;
                                },
                            },
                        },
                        pageSize: 10,
                        serverPaging: true,
                        serverFiltering: true,
                        serverSorting: true,
                    },

                    // layout definition
                    layout: {
                        scroll: false,
                        footer: false,
                    },

                    // column sorting
                    sortable: true,

                    pagination: true,

                    // search: {
                    //     input: $("#kt_datatable_search_query"),
                    //     key: "generalSearch",
                    // },

                    // columns definition
                    columns: [{
                            field: "id",
                            title: "#",
                            sortable: "asc",
                            width: 30,
                            type: "number",
                            selector: false,
                            textAlign: "center",
                        },
                        {
                            field: "user",
                            title: "@lang('table.user')",
                            template: function(row) {
                                return row.user.f_name + ' ' + row.user.l_name
                            }
                        },
                        {
                            field: "part_cost",
                            title: "@lang('table.part_cost')"
                        },
                        {
                            field: "full_cost",
                            title: "@lang('table.full_cost')",
                        },
                        {
                            field: "status",
                            title: "@lang('table.status')",
                        },
                        {
                            field: "cancel_reason",
                            title: "@lang('table.cancel_reason')",
                        },
                        {
                            field: "created_at",
                            title: "@lang('table.created_at')",
                            template: function(row){
                                return row.created_at.date
                            }
                        },
                        {
                            field: "actions",
                            title: "@lang('table.actions')",
                            sortable: false,
                            overflow: "visible",
                            autoHide: false,
                            template: function(row) {
                                var cancel = '<a href="javascript:;" class="btn  btn-danger px-2 mx-1 btn-cancel w-100" title="Delete" data-id="' +row.id +'">الغاء</a>';
                                var done = '<a href="/orders/success/' + row.id + '" class="btn  btn-primary px-2 mx-1 btn-done w-100" title="done" data-id="' +row.id +'">تسليم الطلب</a>';
                                var details = '<a href="/orders/details/' + row.id + '" class="btn  btn-secondary px-2 mx-1 btn-details w-100" title="details" data-id="' +row.id +'"> تفاصيل</a>'

                                if(row.status != 'canceled' && row.status != 'success')
                                {
                                    return cancel + done + details;
                                }

                            return  details ;
                            }
                        },

                    ],
                });
            };

            return {
                // public functions
                init: function() {
                    demo();
                },
            };
        })();

         jQuery(document).ready(function() {
            KTDatatableRemoteAjaxDemo.init();

            // Handle the delete button click
            $("#kt_datatable").on("click", ".btn-cancel", function() {
                const itemId = $(this).data("id"); // Get the id of the item to be deleted
                $("#deleteModal").data("itemId", itemId); // Store the id in the modal for later use

                // Show the confirmation modal
                $("#deleteModal").modal("show");
            });

            // Handle the confirm delete button click
            $("#confirmDeleteBtn").on("click", function() {
                const itemId = $("#deleteModal").data("itemId"); // Get the id from the modal

                const csrfToken = $('meta[name="csrf-token"]').attr("content");

                $.ajax({
                    type: "post",
                    url: `/orders/cancel/${itemId}`,
                    headers: {
                        "X-CSRF-TOKEN": csrfToken,
                    },
                    success: function(response) {
                        $("#deleteModal").modal("hide");
                        location.reload(); // Reload the page
                    },
                    error: function(error) {
                        $("#deleteModal").modal("hide"); // Close the modal
                    },
                });

            });
         });

         // Listen for newly created orders
document.addEventListener('DOMContentLoaded', function () {
    if (!window.Echo) {
        console.error('Laravel Echo is not initialized');
        return;
    }

    window.Echo.private('admin.orders')
        .subscribed(() => {
            console.log('Successfully subscribed to admin.orders');
        })
        .error((error) => {
            console.error('Channel subscription failed:', error);
        })
        .listen('.order.created', function (event) {
            console.log('New order received:', event);
            $('#kt_datatable').KTDatatable('reload');
        });
});
        </script>
@endsection
