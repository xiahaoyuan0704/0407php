define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'deviceinfo/index' + location.search,
                    add_url: 'deviceinfo/add',
                    edit_url: 'deviceinfo/edit',
                    del_url: 'deviceinfo/del',
                    multi_url: 'deviceinfo/multi',
                    import_url: 'deviceinfo/import',
                    table: 'deviceinfo',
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
                        {field: 'pid', title: __('Pid')},
                        {field: 'device_id', title: __('Device_id')},
                        {field: 'device.device_name', title: __('Device.device_name'), operate: 'LIKE'},
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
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
                    index_url: 'deviceinfo/list/ids/'+ Config.device_id + location.search,
                    add_url: 'deviceinfo/add/device_id/'+ Config.device_id,
                    edit_url: 'deviceinfo/edit/device_id/'+ Config.device_id,
                    del_url: 'deviceinfo/del',
                    multi_url: 'deviceinfo/multi',
                    import_url: 'deviceinfo/import',
                    table: 'deviceinfo',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
				url: $.fn.bootstrapTable.defaults.extend.index_url,
				pk: 'id',
				sortName: 'id',
				sortOrder: 'asc',       // 升序
				escape: false,
				columns: [
					[
						{checkbox: true},
						{field: 'id', title: __('Id')},
						{field: 'name', title: __('Name'), operate: 'LIKE'},
						// {field: 'device_id', title: __('Device_id')},
						// {field: 'device.device_name', title: __('Device.device_name'), operate: 'LIKE'},
						// {field: 'point.point_id', title: __('Point_id')},
						{field: 'point.parameter_name', title: __('Point.name')},
						// 类型
						{
							field: 'category', 
							title: '类型',
							searchList: {"1":"基础属性", "2":"常规信号", "3":"告警数据", "4":"故障数据"},
							formatter: function(value){
								var map = {1:"基础属性", 2:"常规信号", 3:"告警数据", 4:"故障数据"};
								return map[value] ? map[value] : value;
							}
						},
						// 级别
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
								if(row.category==3 || row.category==4){
									return levelText[value] ? levelText[value] : '';
								}else{
									return '';
								}
							}
						},
						{field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
					]
				]
			});

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        add: function () {
			
			// 分类与等级对应关系
			var alarmLevels = [
				{value:1, text:'一般'},
				{value:2, text:'紧急'},
				{value:3, text:'严重'}
			];
			var faultLevels = [
				{value:4, text:'轻微'},
				{value:5, text:'普通'},
				{value:6, text:'严重'}
			];

			function updateLevelOptions(cat) {
				var $levelGroup = $('#level-group');
				var $level = $('#c-level');
				$level.empty();
				if(cat==3){ //告警
					$.each(alarmLevels, function(i,v){
						$level.append('<option value="'+v.value+'">'+v.text+'</option>');
					});
					$levelGroup.show();
				}else if(cat==4){//故障
					$.each(faultLevels, function(i,v){
						$level.append('<option value="'+v.value+'">'+v.text+'</option>');
					});
					$levelGroup.show();
				}else{
					$levelGroup.hide();
				}
			}

			$('#c-category').change(function(){
				var val = $(this).val();
				updateLevelOptions(parseInt(val));
			});

			// 默认加载一次
			updateLevelOptions(parseInt($('#c-category').val()));
            Controller.api.bindevent();
        },
        edit: function () {			// 分类与等级对应关系
			
			var alarmLevels = [
				{value:1, text:'一般'},
				{value:2, text:'紧急'},
				{value:3, text:'严重'}
			];
			var faultLevels = [
				{value:4, text:'轻微'},
				{value:5, text:'普通'},
				{value:6, text:'严重'}
			];

			// 从隐藏input里获取初始值
			var currentCategory = parseInt($('#default-category').val(), 10) || 1;
			var currentLevel = parseInt($('#default-level').val(), 10) || 0;

			function updateLevelOptions(cat, sel) {
				var $levelGroup = $('#level-group');
				var $level = $('#c-level');
				$level.empty();

				if(cat==3){
					$.each(alarmLevels, function(i,v){
						$level.append('<option value="'+v.value+'" '+((sel==v.value)?'selected="selected"':'')+'>'+v.text+'</option>');
					});
					$levelGroup.show();
				}else if(cat==4){
					$.each(faultLevels, function(i,v){
						$level.append('<option value="'+v.value+'" '+((sel==v.value)?'selected="selected"':'')+'>'+v.text+'</option>');
					});
					$levelGroup.show();
				}else{
					$levelGroup.hide();
				}
			}

			// 联动
			$('#c-category').change(function(){
				var val = parseInt($(this).val(), 10);
				updateLevelOptions(val, 0);
			});

			// 初始化
			updateLevelOptions(currentCategory, currentLevel);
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
