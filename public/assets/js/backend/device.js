define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'device/index' + location.search,
                    add_url: 'device/add',
                    edit_url: 'device/edit',
                    del_url: 'device/del',
                    multi_url: 'device/multi',
                    import_url: 'device/import',
                    table: 'device',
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
                        {field: 'device_name', title: __('Device_name'), operate: 'LIKE'},
                        {field: 'device_type', title: __('Device_type'), operate: 'LIKE'},
                        {field: 'device_use', title: __('Device_use'), operate: 'LIKE'},
                        {field: 'product_name', title: __('Product_name'), operate: 'LIKE'},
                        {field: 'device_model', title: __('Device_model'), operate: 'LIKE'},
                        {field: 'rated_power', title: __('Rated_power'), operate: 'LIKE'},
                        {field: 'rated_voltage', title: __('Rated_voltage'), operate: 'LIKE'},
                        {field: 'rated_electric_current', title: __('Rated_electric_current'), operate: 'LIKE'},
                        {field: 'factory_name', title: __('Factory_name'), operate: 'LIKE'},
                        {field: 'move_name', title: __('Move_name'), operate: 'LIKE'},
                        // {field: 'station_id', title: __('Station_id')},
                        // {field: 'config', title: __('Config'), operate: 'LIKE'},
                        {field: 'station.name', title: __('Station.name'), operate: 'LIKE'},
                        {field: 'station.company', title: __('Station.company'), operate: 'LIKE'},
                        {field: 'station.user_company', title: __('Station.user_company'), operate: 'LIKE'},
                        {
                            field: 'operate', 
                            title: __('Operate'), 
                            table: table,
                                buttons: [
                                    {
                                        name: 'list',
                                        text: __('点表信息绑定'),
                                        title: __('点表信息绑定'),
                                        classname: 'btn btn-xs btn-primary btn-dialog',
                                        icon: 'fa fa-list',
                                        url: 'deviceinfo/list',
										extend: 'data-area=\'["60%","80%"]\'',
                                        callback: function (data) {
                                            Layer.alert("接收到回传数据：" + JSON.stringify(data), {title: "回传数据"});
                                        },
                                        visible: function (row) {
                                            //返回true时按钮显示,返回false隐藏
                                            return true;
                                        }
                                    },
                                ],
                            events: Table.api.events.operate, 
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        list: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'device/list' + location.search,
                    add_url: 'device/add',
                    edit_url: 'device/edit',
                    del_url: 'device/del',
                    multi_url: 'device/multi',
                    import_url: 'device/import',
                    table: 'device',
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
                        // {field: 'id', title: __('Id')},
                        {field: 'status', title: __('Status'), operate: 'LIKE'},
                        {field: 'device_name', title: __('Device_name'), operate: 'LIKE'},
                        {field: 'device_type', title: __('Device_type'), operate: 'LIKE'},
                        {field: 'device_use', title: __('Device_use'), operate: 'LIKE'},
                        // {field: 'product_name', title: __('Product_name'), operate: 'LIKE'},
                        // {field: 'device_model', title: __('Device_model'), operate: 'LIKE'},
                        {field: 'rated_power', title: __('Rated_power'), operate: 'LIKE'},
                        {field: 'dangri', title: __('Dangri'), operate: 'LIKE'},
                        {field: 'leiji', title: __('Leiji'), operate: 'LIKE'},
                        {field: 'gonglv', title: __('Fadian'), operate: 'LIKE'},
                        // {field: 'factory_name', title: __('Factory_name'), operate: 'LIKE'},
                        // {field: 'move_name', title: __('Move_name'), operate: 'LIKE'},
                        // {field: 'station_id', title: __('Station_id')},
                        // {field: 'config', title: __('Config'), operate: 'LIKE'},
                        {field: 'station.name', title: __('Station.name'), operate: 'LIKE'},
                        {field: 'station.company', title: __('Station.company'), operate: 'LIKE'},
                        {field: 'station.user_company', title: __('Station.user_company'), operate: 'LIKE'},
                        {
                            field: 'operate', 
                            title: __('Operate'), 
                            table: table,
                                buttons: [
                                    {
                                        name: 'list',
                                        text: __('电表信息绑定'),
                                        title: __('电表信息绑定'),
                                        classname: 'btn btn-xs btn-primary btn-dialog',
                                        icon: 'fa fa-list',
                                        url: 'deviceinfo/list',
                                        callback: function (data) {
                                            Layer.alert("接收到回传数据：" + JSON.stringify(data), {title: "回传数据"});
                                        },
                                        visible: function (row) {
                                            //返回true时按钮显示,返回false隐藏
                                            return true;
                                        }
                                    },
                                ],
                            events: Table.api.events.operate, 
                            formatter: Table.api.formatter.operate
                        }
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
        config: function () {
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
