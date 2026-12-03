@extends('layout.app')

@section('breadcrumbs-item')
  <li class="breadcrumb-item">
    <a href="/products" class="text-muted">المنتجات</a>
  </li>
@endsection

@section('content')
        <!--begin::Card-->
        <div class="card card-custom">
            <div class="card-header flex-wrap border-0 pt-6 pb-0">
                <div class="card-title">
                    <h3 class="card-label">المنتجات</h3>
                </div>
                <div class="card-toolbar">
                    <!--begin::Dropdown-->
                    <div class="dropdown dropdown-inline mr-2">
                        <!--end::Dropdown Menu-->
                    </div>
                    <!--end::Dropdown-->
                    <!--begin::Button-->
                    <a href="{{route('products.create')}}" class="btn btn-primary font-weight-bolder">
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
                </div>
            </div>
            <div class="card-body">
                <!--begin: Search Form-->
                <!--begin::Search Form-->
                <div class="mb-7">
                    <div class="row align-items-center">
                        <div class="col-lg-9 col-xl-8">
                            <div class="row align-items-center">
                                {{-- <div class="col-md-4 my-2 my-md-0">
                                    <div class="input-icon">
                                        <input type="text" class="form-control" placeholder="Search..." id="kt_datatable_search_query" />
                                        <span>
                                            <i class="flaticon2-search-1 text-muted"></i>
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-4 my-2 my-md-0">
                                    <div class="d-flex align-items-center">
                                        <label class="mr-3 mb-0 d-none d-md-block">Status:</label>
                                        <select class="form-control" id="kt_datatable_search_status">
                                            <option value="">All</option>
                                            <option value="1">Pending</option>
                                            <option value="2">Delivered</option>
                                            <option value="3">Canceled</option>
                                            <option value="4">Success</option>
                                            <option value="5">Info</option>
                                            <option value="6">Danger</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4 my-2 my-md-0">
                                    <div class="d-flex align-items-center">
                                        <label class="mr-3 mb-0 d-none d-md-block">Type:</label>
                                        <select class="form-control" id="kt_datatable_search_type">
                                            <option value="">All</option>
                                            <option value="1">Online</option>
                                            <option value="2">Retail</option>
                                            <option value="3">Direct</option>
                                        </select>
                                    </div>
                                </div> --}}
                            </div>
                        </div>
                        {{-- <div class="col-lg-3 col-xl-4 mt-5 mt-lg-0">
                            <a href="#" class="btn btn-light-primary px-6 font-weight-bold">Search</a>
                        </div> --}}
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
                                 <h5 class="modal-title" id="deleteModalLabel">@lang('titles.confirm_delete')</h5>
                                 <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                     <span aria-hidden="true">&times;</span>
                                 </button>
                             </div>
                             <div class="modal-body">
                                 @lang('titles.delete_question')
                             </div>
                             <div class="modal-footer">
                                 <button type="button" class="btn btn-secondary"
                                     data-dismiss="modal">@lang('titles.cancel')</button>
                                 <button type="button" class="btn btn-danger"
                                     id="confirmDeleteBtn">@lang('titles.confirm_delete')</button>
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
                                url: APP_URL + "/products/data",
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
                            field: "name",
                            title: "@lang('table.name')",
                        },
                        {
                            field: "categroy",
                            title: "@lang('table.category')",
                            template: function(row) {
                                return row.category.name
                            }
                        },
                        {
                            field: "is_active",
                            title: "@lang('table.active')",
                        },
                        {
                            field: "price",
                            title: "@lang('table.price')",
                        },
                        {
                            field: "quantity",
                            title: "@lang('table.quantity')",
                        },
                        {
                            field: "image",
                            title: "@lang('table.image')",
                            sortable: false,
                            width: 250,
                            overflow: "visible",
                            autoHide: false,
                            template: function(row) {
                                return '<div class="symbol symbol-100 symbol-xxl-100 mr-5 align-self-start align-self-xxl-center"><div class="symbol-label" style="background-image:url(' + row.image?.url +')"></div></div>'
                            }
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

                                return '<a href="javascript:;" class="btn  btn-danger px-2 mx-1 btn-delete w-100" title="Delete" data-id="' +row.id +'">حذف</a>'
                                + '<a href="/products/'+ row.id +'" class="btn  btn-success px-2 mx-1  btn-update w-100" title="Update" >تعديل</a> <a href="products/add-stock-page/'+ row.id +'" class="btn  btn-secondary px-2 mx-1  btn-update w-100" title="add-stock" >إضافة كمية</a>'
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
            $("#kt_datatable").on("click", ".btn-delete", function() {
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
                    type: "DELETE",
                    url: `/products/${itemId}`,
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

        </script>
@endsection
