define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'xinxi/index' + location.search,
                    add_url: 'xinxi/add',
                    edit_url: 'xinxi/edit',
                    del_url: 'xinxi/del',
                    multi_url: 'xinxi/multi',
                    import_url: 'xinxi/import',
                    table: 'xinxi',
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
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'type', title: __('Type')},
                        {field: 'ids', title: __('Ids'), operate: 'LIKE'},
                        {field: 'type.name', title: __('Type.name'), operate: 'LIKE'},
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        add: function () {
            $("body").on('click', ".btn-embossed", function(){
                window.parent.location.reload();
            })
            Controller.api.bindevent();
        },
        edit: function () {
            $("body").on('click', ".btn-embossed", function(){
                window.parent.location.reload();
            })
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
