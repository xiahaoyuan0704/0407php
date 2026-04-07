define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'form/index/ids/'+Config.ids + location.search,
                    add_url: 'form/add/type_id/'+Config.ids,
                    edit_url: 'form/edit',
                    del_url: 'form/del',
                    multi_url: 'form/multi',
                    import_url: 'form/import',
                    table: 'form',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {field: 'station.name', title: __('站点')},
                        {field: 'types.name', title: __('Type_id')},
                        {field: 'submit_time', title: __('Submit_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'admin.nickname', title: __('Admin_id')},
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });
			table.on('post-body.bs.table', function (e, settings, json, xhr) {
			   $(".btn-editone,.btn-edit").data("area", ["100%", "100%"]);
			});
			table.on('post-body.bs.table', function (e, settings, json, xhr) {
			   $(".btn-editone,.btn-add").data("area", ["100%", "100%"]);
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
