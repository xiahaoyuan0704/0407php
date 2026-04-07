define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'sheet/index' + location.search,
                    add_url: 'sheet/add',
                    edit_url: 'sheet/edit',
                    del_url: 'sheet/del',
                    multi_url: 'sheet/multi',
                    import_url: 'sheet/import',
                    table: 'sheet',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        // {field: 'station_id', title: __('Station_id')},
                        // {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'station.name', title: __('Station.name'), operate: 'LIKE'},
                        {field: 'account_number', title: __('Account_number'), operate: 'LIKE'},
                        {field: 'cycle', title: __('Cycle'), operate: 'LIKE'},
                        {field: 'asset_number1', title: __('Asset_number1'), operate: 'LIKE'},
                        {field: 'asset_number2', title: __('Asset_number2'), operate: 'LIKE'},
                        {field: 'z_peak', title: __('Z_peak'), operate:'BETWEEN'},
                        {field: 'z_flat', title: __('Z_flat'), operate:'BETWEEN'},
                        {field: 'z_valley', title: __('Z_valley'), operate:'BETWEEN'},
                        {field: 'z_assemble', title: __('Z_assemble'), operate:'BETWEEN'},
                        {field: 'f_peak', title: __('F_peak'), operate:'BETWEEN'},
                        {field: 'f_flat', title: __('F_flat'), operate:'BETWEEN'},
                        {field: 'f_valley', title: __('F_valley'), operate:'BETWEEN'},
                        {field: 'f_assemble', title: __('F_assemble'), operate:'BETWEEN'},
                        {field: 'meter_reader', title: __('Meter_reader'), operate: 'LIKE'},
                        {field: 'yield_electricity_name', title: __('Yield_electricity_name'), operate: 'LIKE'},
                        {field: 'yield_electricity_bank', title: __('Yield_electricity_bank'), operate: 'LIKE'},
                        {field: 'yield_electricity_account', title: __('Yield_electricity_account'), operate: 'LIKE'},
                        {field: 'yield_electricity_person', title: __('Yield_electricity_person'), operate: 'LIKE'},
                        {field: 'yield_electricity_time', title: __('Yield_electricity_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false},
                        {field: 'use_electricity_name', title: __('Use_electricity_name'), operate: 'LIKE'},
                        {field: 'use_electricity_person', title: __('Use_electricity_person'), operate: 'LIKE'},
                        {field: 'use_electricity_time', title: __('Use_electricity_time'), operate: 'LIKE'},
                        {field: 'addtime', title: __('Addtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false},
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });
            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        add: function () {
            $(document).ready(function () {
                $('#c-station_id').on('change', function (e, value, name, $element) {
                    // 根据选择的 recipient_id 获取对应的个人信息
                    $.ajax({
                        url: "sheet/getInfo", // 假设这个接口根据 recipient_id 获取详细信息
                        type: "GET",
                        data: { station_id:  $('#c-station_id').val() },
                        dataType: "json",
                        success: function (data) {
                            if (data.data) {
                                $('#e4').val(data.data.z_peak);
                                $('#e5').val(data.data.z_flat);
                                $('#e6').val(data.data.z_valley);
                                $('#e7').val(data.data.z_assemble);
                                $('#e8').val(data.data.f_peak);
                                $('#e9').val(data.data.f_flat);
                                $('#e10').val(data.data.f_valley);
                                $('#e11').val(data.data.f_assemble);
                                calculate()
                            } else {
                                $('#e4').val('0');
                                $('#e5').val('0');
                                $('#e6').val('0');
                                $('#e7').val('0');
                                $('#e8').val('0');
                                $('#e9').val('0');
                                $('#e10').val('0');
                                $('#e11').val('0');
                                calculate()
                            }
                        },
                        error: function () {
                            console.log('请求出错');
                        }
                    });
					
					// Ajax 查station表的 account_number（需你后端支持此接口）
					$.get("station/getAccountNumber", {station_id: $('#c-station_id').val()}, function(res){
						// 假设返回如 {code:1, account_number:"XXXX"}
						if(res && res.account_number){
							$("input[name='row[account_number]']").val(res.account_number);
							$('#d4').val(res.data.z_peak);
							$('#d5').val(res.data.z_flat);
							$('#d6').val(res.data.z_valley);
							$('#d7').val(res.data.z_assemble);
							$('#d8').val(res.data.f_peak);
							$('#d9').val(res.data.f_flat);
							$('#d10').val(res.data.f_valley);
							$('#d11').val(res.data.f_assemble);
						}else{
							$("input[name='row[account_number]']").val('');
						}
					},"json");
                });
            });
            Controller.api.bindevent();
        },
        edit: function () {
			
            $(document).ready(function () {
                $('#c-station_id').on('change', function (e, value, name, $element) {
                    // 根据选择的 recipient_id 获取对应的个人信息
                    $.ajax({
                        url: "sheet/getInfo", // 假设这个接口根据 recipient_id 获取详细信息
                        type: "GET",
                        data: { station_id:  $('#c-station_id').val() },
                        dataType: "json",
                        success: function (data) {
                            if (data.data) {
                                $('#e4').val(data.data.z_peak);
                                $('#e5').val(data.data.z_flat);
                                $('#e6').val(data.data.z_valley);
                                $('#e7').val(data.data.z_assemble);
                                $('#e8').val(data.data.f_peak);
                                $('#e9').val(data.data.f_flat);
                                $('#e10').val(data.data.f_valley);
                                $('#e11').val(data.data.f_assemble);
                                calculate()
                            } else {
                                $('#e4').val('0');
                                $('#e5').val('0');
                                $('#e6').val('0');
                                $('#e7').val('0');
                                $('#e8').val('0');
                                $('#e9').val('0');
                                $('#e10').val('0');
                                $('#e11').val('0');
                                calculate()
                            }
                        },
                        error: function () {
                            console.log('请求出错');
                        }
                    });
					
					// Ajax 查station表的 account_number（需你后端支持此接口）
					$.get("station/getAccountNumber", {station_id: $('#c-station_id').val()}, function(res){
						// 假设返回如 {code:1, account_number:"XXXX"}
						if(res && res.account_number){
							$("input[name='row[account_number]']").val(res.account_number);
							$('#d4').val(res.data.z_peak);
							$('#d5').val(res.data.z_flat);
							$('#d6').val(res.data.z_valley);
							$('#d7').val(res.data.z_assemble);
							$('#d8').val(res.data.f_peak);
							$('#d9').val(res.data.f_flat);
							$('#d10').val(res.data.f_valley);
							$('#d11').val(res.data.f_assemble);
						}else{
							$("input[name='row[account_number]']").val('');
						}
					},"json");
                });
            });
			
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            }
        }
    };
    return Controller;
});
