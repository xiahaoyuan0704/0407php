define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'fault/index' + location.search,
                    add_url: 'fault/add',
                    //edit_url: 'fault/edit',
                    //del_url: 'fault/del',
                    multi_url: 'fault/multi',
                    import_url: 'fault/import',
                    table: 'fault',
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
                        {field: 'add_time', title: __('Add_time'), operate: 'LIKE'},
                        {field: 'station.name', title: __('Station.name'), operate: 'LIKE'},
                        {field: 'device.device_name', title: __('Device.device_name'), operate: 'LIKE'},
                        // {field: 'device_id', title: __('Device_id')},
                        // {field: 'station_id', title: __('Station_id')},
                        {
							field: 'level',
							title: '级别',
							searchList: {"1":"一般", "2":"紧急", "3":"严重", "4":"轻微", "5":"普通", "6":"严重"},
							formatter: function(value,row){
								var levelText = {
									1: '一般',
									2: '紧急',
									3: '严重',
									4: '轻微',
									5: '普通',
									6: '严重'
								};
								// 仅在有类别且level不为0才渲染
								return levelText[value] ? levelText[value] : '';
							}
						},
                        {field: 'describe', title: __('Describe'), operate: 'LIKE'},
                        // {field: 'fault_img', title: __('Fault_img'), operate: 'LIKE'},
                        {field: 'fault_state', title: __('Fault_state'), operate: 'LIKE'},
                        {field: 'end_time', title: __('End_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false},
                        {field: 'station.company', title: __('Station.company'), operate: 'LIKE'},
                        {field: 'station.user_company', title: __('Station.user_company'), operate: 'LIKE'},
						{
							field: 'operate',
							title: __('Operate'),
							table: table,
							events: Table.api.events.operate,
							buttons: [
								{
									name: 'ajax',
									text: __('立即处理'),
									title: __('立即处理'),
									classname: 'btn btn-xs btn-success btn-magic btn-ajax',
									icon: 'fa',
									url: 'fault/updateFault',
									confirm: '请问该告警是否已处理?',
									success: function (data, ret) {
										$(".btn-refresh").trigger("click");
									},
									error: function (data, ret) {
										Layer.alert(ret.msg);
										return false;
									}
								}
							],
							formatter: function (value, row, index) {
								if (row.fault_state === '已处理') {
									// 渲染灰色不可点按钮
									return '<a class="btn btn-xs btn-default disabled" href="javascript:;">已处理</a>';
								} else if (row.fault_state === '未处理') {
									// 调用 FastAdmin 默认formatter渲染“立即处理”按钮（可点）
									return Table.api.formatter.operate.call(this, value, row, index);
								} else {
									return '-';
								}
							}
						}
                        // {field: 'result', title: __('Result'), operate: 'LIKE'},
                        // {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        add: function () {
            Controller.api.bindevent();
        },
        edit: function () {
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
