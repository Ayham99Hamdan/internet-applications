@extends('layout.app')

@section('breadcrumbs-item')
  <li class="breadcrumb-item">
    <a href="/users" class="text-muted">السمتخدمين</a>
  </li>
@endsection

@section('content')
        <!--begin::Card-->
        <div class="card card-custom">
            <div class="card-header flex-wrap border-0 pt-6 pb-0">
                <div class="card-title">
                    <h3 class="card-label">المستخدمين</h3>
                </div>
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
                                url: APP_URL + "/users/data",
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
                            field: "f_name",
                            title: "@lang('table.f_name')",
                        },

                        {
                            field: "l_name",
                            title: "@lang('table.l_name')",
                        },
                        {
                            field: "mobile",
                            title: "@lang('table.mobile')",
                        },

                        {
                            field: "role",
                            title: "@lang('table.role')",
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
                    url: `/sliders/${itemId}`,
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
