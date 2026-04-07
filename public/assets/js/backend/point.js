define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'point/index/ids/'+ Config.ids + location.search,
                    add_url: 'point/add/ids/'+ Config.ids,
                    edit_url: 'point/edit',
                    del_url: 'point/del',
                    multi_url: 'point/multi',
                    import_url: 'point/import',
                    table: 'point',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
				sortName: 'id',
				sortOrder: 'asc',       // 升序
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id'),visible: false},
                        {field: 'point_id', title: __('Point_id'), operate: 'LIKE'},
                        {field: 'parameter_name', title: __('Parameter_name'), operate: 'LIKE'},
                        {field: 'type', title: __('Type'), operate: '='},
                        {field: 'typename', title: __('Type'), operate: '='},
                        {field: 'value', title: __('实时数据')},
                        {field: 'station.name', title: __('站点名称')},
                        {
							field: 'is_realtime',
							title: __('数据存储'),
							operate: 'LIKE',
							formatter: function (value, row, index) {
								var text = value == 0 ? '历史' : '实时';
								var colorClass = value == 0 ? 'label label-success' : 'label label-danger';
								return "<a href='javascript:void(0);' data-id='" + row.id + "' class='show-detail'><span class='" + colorClass + "'>" + text + "</span></a>";
							}
						},
                        {
							field: 'need_sms',
							title: __('短信告警'),
							operate: 'LIKE',
							formatter: function (value, row, index) {
								var text = value == 0 ? '不发信息' : '发信息';
								var colorClass = value == 0 ? 'label label-danger' : 'label label-success';
								return "<a href='javascript:void(0);' data-id='" + row.id + "' class='show-detail'><span class='" + colorClass + "'>" + text + "</span></a>";
							}
						},
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });
			require(['jquery'], function($){ 
				$(document).ready(function(){ 
					$('.nav-tabs[data-field="type"] a[data-value]:eq(0)').trigger('click'); 
				}); 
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
