define(['jquery', 'bootstrap', 'backend', 'table', 'form', 'template', 'echarts', 'echarts-theme'], function ($, undefined, Backend, Table, Form, Template, Echarts) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'station/index' + location.search,
                    add_url: 'station/add',
                    edit_url: 'station/edit',
                    del_url: 'station/del',
                    multi_url: 'station/multi',
                    import_url: 'station/import',
                    table: 'station',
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
                        {field: 'status', title: __('Status')},
                        {
                            field: 'name', 
                            title: __('Name'),
                            operate: 'LIKE',
                            formatter: function (value, row, index) {
                                if (value == '') {
                                    value = '无';
                                }
                                return "<a href='javascript:void(0);' data-id='" + row.id + "' class='show-detail'>" + value + "</a>";
                            }, 
                            cellStyle: function () {return {css: {"min-width": "150px","white-space":"pre-line","word-wrap":"break-word","word-break":"break-all"}}}},
                        {field: 'type', title: __('Type'), operate: 'LIKE'},
                        {field: 'rated_power_generation', title: __('Rated_power_generation'), operate: 'LIKE'},
                        {field: 'rated_energy_storage', title: __('Rated_energy_storage'), operate: 'LIKE'},
                        {field: 'daily_power_generation', title: __('Daily_power_generation'), operate: 'LIKE'},
                        {field: 'accumulated_power_generation', title: __('Accumulated_power_generation'), operate: 'LIKE'},
                        {field: 'power_generation', title: __('Power_generation'), operate: 'LIKE'},
                        {field: 'site_address', title: __('Site_address'), operate: 'LIKE',cellStyle: function () {return {css: {"min-width": "160px","white-space":"pre-line","word-wrap":"break-word","word-break":"break-all"}}}},
                        {field: 'operation_time_text', title: __('Operation_time'), operate: 'LIKE'},
                        {field: 'contacts', title: __('Contacts'), operate: 'LIKE'},
                        {field: 'phone', title: __('Phone'), operate: 'LIKE'},
                        {field: 'company', title: __('Company'), operate: 'LIKE',cellStyle: function () {return {css: {"min-width": "120px","white-space":"pre-line","word-wrap":"break-word","word-break":"break-all"}}}},
                        {field: 'user_company', title: __('User_company'), operate: 'LIKE',cellStyle: function () {return {css: {"min-width": "120px","white-space":"pre-line","word-wrap":"break-word","word-break":"break-all"}}}},
                        
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });

            //必须默认触发shown.bs.tab事件
            $('ul.nav-tabs li.active a[data-toggle="tab"]').trigger("shown.bs.tab");
            $(document).on('click', '.show-detail', function (data) {
                var area = ['100%', '100%'];
                var options = {
                    shadeClose : false,
                    shade      : [0.3, '#393D49'],
                    area       : area,
                    callback   : function (value) {
                        //在回调函数里可以调用你的业务代码实现前端的各种逻辑和效果
                        console.log(value);
                    }
                };
                Fast.api.open("station/site?ids=" + $(this).data('id'), '站点信息', options);
            });
			
			$(function(){
				$.getJSON('/fast.php/station/statistics', function(res){
					if(res && res.gonglv){
						var html = '';
						html += `<div class="col-xs-2">
									<div class="stats-item">
										<div class="title">当前功率</div>
										<div class="value">${res.gonglv.value}<small>${res.gonglv.unit}</small></div>
									</div>
								 </div>`;
						html += `<div class="col-xs-2">
									<div class="stats-item">
										<div class="title">当日发电</div>
										<div class="value">${res.dangri.value}<small>${res.dangri.unit}</small></div>
										<div class="sub">收益 ${res.dangrishouyi.value} ${res.dangrishouyi.unit}</div>
									</div>
								 </div>`;
						html += `<div class="col-xs-2">
									<div class="stats-item">
										<div class="title">累计发电</div>
										<div class="value">${res.leiji.value}<small>${res.leiji.unit}</small></div>
										<div class="sub">收益 ${res.leijishouyi.value} ${res.leijishouyi.unit}</div>
									</div>
								 </div>`;
						html += `<div class="col-xs-2">
									<div class="stats-item primary">
										<div class="title">减少碳排放</div>
										<div class="value">${res.tanpai.value}<small>${res.tanpai.unit}</small></div>
									</div>
								 </div>`;
						html += `<div class="col-xs-2">
									<div class="stats-item primary">
										<div class="title">等效植树</div>
										<div class="value">${res.dengxiao.value}<small>${res.dengxiao.unit}</small></div>
									</div>
								 </div>`;
						html += `<div class="col-xs-2">
									<div class="stats-item primary">
										<div class="title">节约标准煤</div>
										<div class="value">${res.jieyue.value}<small>${res.jieyue.unit}</small></div>
									</div>
								 </div>`;

						$('#statsGroup').html(html);
						
						var html1 = '';
						html1 += `<div class="col-xs-4">
									<div class="stats-item danger">
										<div class="title">当前功率</div>
										<div class="value">0.00<small>MW</small></div>
									</div>
								</div>`;
						html1 += `
								<div class="col-xs-4">
									<div class="stats-item">
										<div class="title">当日用电</div>
										<div class="value">${res.dangrifanxiang.value}<small> ${res.dangrifanxiang.unit}</small></div>
										<div class="sub">当日费用 ${res.dangrifanxiangshouyi.value} ${res.dangrifanxiangshouyi.unit}</div>
									</div>
								</div>`;
						html1 += `<div class="col-xs-4">
									<div class="stats-item">
										<div class="title">累计用电</div>
										<div class="value">${res.fanxiang.value}<small> ${res.fanxiang.unit}</small></div>
										<div class="sub">累计费用 ${res.fanxiangshouyi.value} ${res.fanxiangshouyi.unit}</div>
									</div>
								</div>`;
						$('#statsYongdian').html(html1);
					}else{
						$('#statsGroup').html('<div class="text-danger">获取统计数据失败</div>');
					}
				}).fail(function(){
					$('#statsGroup').html('<div class="text-danger">网络异常，请刷新重试。</div>');
				});
			});

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        list: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'station/list' + location.search,
                    table: 'station',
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
                        {
                            field: 'name', 
                            title: __('Name'),
                            operate: 'LIKE'
						},
                        {field: 'type', title: __('Type'), operate: 'LIKE'},
                        {field: 'operation_time_text', title: __('Operation_time'), operate: 'LIKE'},

                        {
                            field: 'operate', 
                            title: __('Operate'), 
                            table: table,
                                buttons: [
                                    {
                                        name: 'list',
                                        text: __('配置点表'),
                                        title: __('配置点表'),
                                        classname: 'btn btn-xs btn-primary btn-dialog',
                                        icon: 'fa',
                                        url: 'point/index',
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
        add: function () {
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.bindevent();
        },
        large: function () {

            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'station/index' + location.search,
                    table: 'station',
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
				pagination: false, // 关闭分页功能
                columns: [
                    [
                        {
                            field: 'name',title: __('Name'),operate: 'LIKE',
                            cellStyle: function () {return {css: {"min-width": "150px","white-space":"pre-line","word-wrap":"break-word","word-break":"break-all"}}}
                        },
                        {field: 'tianqi', title: __('天气')},
                        {
                            field: 'status',
                            title: __('Status'),
                            cellStyle: function (value, row, index) {
                                return getCellStyleByStatus(row.status);
                            }
                        },
                        {field: 'tian', title: __('安全运行天数')},
                        {field: 'power_generation', title: __('实时功率')},
                        {field: 'rated_power_generation', title: __('额定功率')},
                        {field: 'daily_power_generation', title: __('日发电量')},
                        {field: 'station_price', title: __('日收益')},
                        {
                            field: 'id', 
                            title: __('操作'),
                            formatter: function (value, row, index) {
                                if (value == '') {
                                    value = '无';
                                }
                                return "<a href='javascript:void(0);' data-id='" + row.id + "' class='show-detail'>前往站点</a>";
                            }, 
                        },
                    ]
                ]
            });

            function getCellStyleByStatus(status) {
				let color = '';
				switch (status) {
					case '正常':
						color = '#28d08a';
						break;
					case '告警':
						color = '#ca4246';
						break;
					case '异常':
						color = '#c48d10';
						break;
					case '离线':
						color = '#666769';
						break;
					default:
						break;
				}
				return {
					css: {
						'color': color
					}
				};
			}    

            //必须默认触发shown.bs.tab事件
            $('ul.nav-tabs li.active a[data-toggle="tab"]').trigger("shown.bs.tab");
            $(document).on('click', '.show-detail', function (data) {
                var area = ['100%', '100%'];
                var options = {
                    shadeClose : false,
                    shade      : [0.3, '#393D49'],
                    area       : area,
                    callback   : function (value) {
                        //在回调函数里可以调用你的业务代码实现前端的各种逻辑和效果
                        console.log(value);
                    }
                };
                Fast.api.open("station/site?ids=" + $(this).data('id'), '站点信息', options);
            });

            // 获取链接和下拉菜单元素
            const yearDropdown = document.getElementById('year-dropdown');

            // 给下拉菜单添加 change 事件监听器，处理选择年份的操作
            yearDropdown.addEventListener('change', function () {
                const selectedYear = this.value;
                getlargexinfo(selectedYear)
              // 在这里可以添加你想要执行的其他操作，比如更新页面内容等
            });
            var year = $("#year-dropdown").val();
            getlargexinfo(year)

            function getlargexinfo(year){
                $.ajax({
                    url: '/fast.php/ajax/getlargexinfo',
                    method: 'GET',
                    dataType: 'json',
                    data:{'year':year},
                    success: function(res) {
                        $("#zongfa").html(res.data.kpi.p_total_station)
                        $("#zongfa_u").html(res.data.kpi.p_total_station_unit)
                        $("#zongshou").html(res.data.kpi.p_total_station_price)
                        $("#zongshou_u").html(res.data.kpi.p_total_station_price_unit)
                        $("#jieyue").html(res.data.kpi.p_total_station_shangwang)
                        $("#jieyue_u").html(res.data.kpi.p_total_station_shangwang_unit)
                        $("#jianpai").html(res.data.kpi.p_total_station_ziyong)
                        $("#jianpai_u").html(res.data.kpi.p_total_station_ziyong_unit)
						
                        $("#tan").html(res.data.kpi.p_total_station_tan)
                        $("#tan_u").html(res.data.kpi.p_total_station_tan_unit)
                        $("#tree").html(res.data.kpi.p_total_station_tree)
                        $("#tree_u").html(res.data.kpi.p_total_station_tree_unit)
						
                        $("#righttop_con_num").html(res.data.status.总数+'<span style="font-size:12px;">个</span>');
                        $("#righttop_con_num1").html(res.data.status.正常+'<span style="font-size:12px;">个</span>');
                        $("#righttop_con_num2").html(res.data.status.告警+'<span style="font-size:12px;">个</span>');
                        $("#righttop_con_num3").html(res.data.status.故障+'<span style="font-size:12px;">个</span>');
                        $("#righttop_con_num4").html(res.data.status.离线+'<span style="font-size:12px;">个</span>');
						renderWeather(res.data.tianqi);
                        tubiao(res.data);
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.error('Failed to fetch data:', textStatus, errorThrown);
                    }
                });  
            }
			
			// 渲染天气组件
			function renderWeather(tianqi) {
				// 天气类型与 FastAdmin 图标映射（核心）
				const weatherIconMap = {
					"晴": "fa-sun-o",
					"多云": "fa-cloud",
					"阴": "fa-cloud",
					"小雨": "fa-tint",
					"中雨": "fa-tint",
					"大雨": "fa-tint",
					"暴雨": "fa-tint",
					"雷阵雨": "fa-bolt",
					"雪": "fa-snowflake-o",
					"雾": "fa-cloud"
					// 可根据实际需求补充更多天气类型
				};
				// 1. 图标映射（默认用多云图标）
				const iconClass = weatherIconMap[tianqi.textDay] || "fa-cloud";
				document.getElementById("weatherIcon").className = `fa ${iconClass}`;
				
				// 2. 填充数据
				document.getElementById("weatherDate").textContent = tianqi.textDay;
				document.getElementById("weatherTemp").textContent = `${tianqi.tempMin}~${tianqi.tempMax}℃`;
				document.getElementById("weatherDesc").textContent = tianqi.windDirDay+tianqi.windScaleDay+'级';
			}
			
            function tubiao(data){
				
				var dinaliangChart = Echarts.init(document.getElementById('dinaliang-chart'), 'walden');
				// 配置图表选项
				var option = {
					tooltip: {
						trigger: 'axis',
						axisPointer: {
							type: 'shadow'
						},
						formatter: function(params) {
							let html = params[0].name + '<br>';
							let total = 0;
							params.forEach(param => {
								html += `${param.marker} ${param.seriesName}: ${param.value} MWh<br>`;
								total += param.value;
							});
							return html;
						}
					},
					legend: {
						top: '5%'
					},
					grid: {
						left: '3%',
						right: '11%',
						bottom: '10%',
						top: '15%',
						containLabel: true,
						show: false,
					},
					xAxis: {
						type: 'value',
						name: 'MWh',
						boundaryGap: [0, 0.01],
						splitLine:{
							show:true,
							lineStyle:{
								color:'#cccccc80',
								width:1,
								type:'solid',
							}
						},
					},
					yAxis: {
						type: 'category',
						name: '站点',
						data: data.p_trend.p_name,
						splitLine: {
							show: false
						},
						axisLine: {
							show: false
						},
						axisTick: {
							show: false
						},
						axisLabel: {
							formatter: function (value) {
								if (value.length > 8) {
									return value.slice(0, 5) + '...';
								}
								return value;
							}
						}
					},
					// 改为堆叠柱状图配置 - 柱子上无数字，添加了渐变效果和更细的柱宽
					series: [
						{
							name: '发电总量',
							type: 'bar',
							stack: 'energy', // 相同的堆叠名称
							// 使用渐变色
							itemStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 1, 0, [
									{ offset: 0, color: '#69b1ffcc' },
									{ offset: 1, color: '#0a64ffcc' }
								])
							},
							data: data.p_trend.p_income,
							barMaxWidth: 10, // 减小柱宽，使柱子更细
							// 明确不显示数字标签
							label: { show: false }
						},
						{
							name: '上网电量',
							type: 'bar',
							stack: 'energy', // 相同的堆叠名称
							// 使用渐变色
							itemStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 1, 0, [
									{ offset: 0, color: '#7eedc3cc' },
									{ offset: 1, color: '#28d08acc' }
								])
							},
							data: data.p_trend.p_shangwang,
							barMaxWidth: 10, // 减小柱宽，使柱子更细
							// 明确不显示数字标签
							label: { show: false }
						},
						{
							name: '自用电量',
							type: 'bar',
							stack: 'energy', // 相同的堆叠名称
							// 使用渐变色
							itemStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 1, 0, [
									{ offset: 0, color: '#f0f996cc' },
									{ offset: 1, color: '#d2ea00cc' }
								])
							},
							data: data.p_trend.p_ziyong,
							barMaxWidth: 10, // 减小柱宽，使柱子更细
							// 明确不显示数字标签
							label: { show: false }
						}
					]
				};
				// 使用刚指定的配置项和数据显示图表。
				dinaliangChart.setOption(option); 

				// 监听窗口大小变化事件
				window.addEventListener('resize', function () {
					dinaliangChart.resize();
				});

				
				var shouyiChart = Echarts.init(document.getElementById('shouyi-chart'), 'walden');
				// 配置图表选项 - 堆叠柱状图（无数字标签）
				var option = {
					tooltip: {
						trigger: 'axis',
						axisPointer: { type: 'shadow' },
						formatter: function(params) {
							let html = params[0].name + '<br>';
							let total = 0;
							params.forEach(param => {
								html += `${param.marker} ${param.seriesName}: ${param.value} 万元<br>`;
								total += param.value;
							});
							// html += `<strong>${params[0].marker.replace('series','')} 总计: ${total.toFixed(0)} 万元</strong>`;
							return html;
						}
					},
					legend: {
						top: '5%'
					},
					grid: {
						left: '3%',
						right: '11%',
						bottom: '10%',
						top: '15%',
						containLabel: true,
						show: false,
					},
					xAxis: {
						type: 'value',
						name: '万元',
						boundaryGap: [0, 0.01],
						splitLine:{
							show:true,
							lineStyle:{
								color:'#cccccc80',
								width:1,
								type:'solid',
							}
						},
					},
					yAxis: {
						type: 'category',
						name: '站点',
						data: data.p_trend.p_name,
						splitLine: { show: false },
						axisLine: { show: false },
						axisTick: { show: false },
						axisLabel: {
							formatter: function (value) {
								if (value.length > 8) {
									return value.slice(0, 5) + '...';
								}
								return value;
							}
						}
					},
					// 改为堆叠柱状图配置，添加渐变效果和细柱形
					series: [
						{
							name: '发电总收益',
							type: 'bar',
							stack: 'revenue', // 相同的堆叠名称
							itemStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 1, 0, [
									{ offset: 0, color: '#0a64ff' },
									{ offset: 1, color: '#69b1ff' }
								])
							},
							data: data.p_trend.p_power,
							barMaxWidth: 10, // 更细的柱形
							label: { show: false } // 不显示数字标签
						},
						{
							name: '上网收益',
							type: 'bar',
							stack: 'revenue', // 相同的堆叠名称
							itemStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 1, 0, [
									{ offset: 0, color: '#28d08a' },
									{ offset: 1, color: '#7eedc3' }
								])
							},
							data: data.p_trend.p_shangwang_power,
							barMaxWidth: 10, // 更细的柱形
							label: { show: false } // 不显示数字标签
						},
						{
							name: '自用收益',
							type: 'bar',
							stack: 'revenue', // 相同的堆叠名称
							itemStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 1, 0, [
									{ offset: 0, color: '#d2ea00' },
									{ offset: 1, color: '#f0f996' }
								])
							},
							data: data.p_trend.p_ziyong_power,
							barMaxWidth: 10, // 更细的柱形
							label: { show: false } // 不显示数字标签
						}
					]
				};
				// 使用刚指定的配置项和数据显示图表。
				shouyiChart.setOption(option); 

				// 监听窗口大小变化事件
				window.addEventListener('resize', function () {
					shouyiChart.resize();
				});
					

                var fadianChart = Echarts.init(document.getElementById('fadian-chart'), 'walden');
				// 配置图表选项 - 折线图版本（调整粗细后）
				var option = {
					legend: {
						data: ['发电总量', '上网电量', '自用电量'],
						top: '5%'
					},
					grid: {
						left: '3%',
						right: '11%',
						bottom: '10%',
						top: '10%', 
						containLabel: true,
						show: false 
					},
					// x 轴配置（月份）
					xAxis: {
						name: '月份',
						type: 'category',
						data: data.shier_months_last_data.months,
						axisLabel: {
							interval: 0,
							rotate: 30 // 旋转标签避免重叠
						},
						splitLine: { show: false },
						axisLine: { show: true },
						axisTick: { show: true }
					},
					// y 轴配置（电量）
					yAxis: {
						name: '电量（MWh）',
						type: 'value',
						splitLine: {
							show: true,
							lineStyle: {
								color: '#cccccc80',
								width: 1,
								type: 'solid',
							}
						},
					},
					// 提示框配置
					tooltip: {
						trigger: 'axis',
						formatter: function(params) {
							let html = params[0].axisValue + '<br>';
							params.forEach(param => {
								html += `<span style="display:inline-block;margin-right:5px;border-radius:50%;width:10px;height:10px;background-color:${param.color}"></span>
										 ${param.seriesName}: ${param.value} GWh<br>`;
							});
							return html;
						}
					},
					// 系列配置 - 调整线条粗细和数据点大小
					series: [
						{
							name: '发电总量',
							type: 'line',
							smooth: true,
							symbol: 'circle',
							symbolSize: 6, // 数据点缩小（原8）
							lineStyle: {
								width: 1, // 线条变细（原4）
								shadowColor: 'rgba(10,100,255,0.2)', // 阴影减弱
								shadowBlur: 6, // 阴影范围缩小
								shadowOffsetY: 3 // 阴影偏移减小
							},
							itemStyle: {
								color: '#0a64ff',
								borderWidth: 1,
							},
							areaStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 0, 1, [
									{ offset: 0, color: 'rgba(10,100,255,0.5)' },
									{ offset: 1, color: 'rgba(10,100,255,0.01)' }
								])
							},
							data: data.shier_months_last_data.month_yue,
						},
						{
							name: '上网电量',
							type: 'line',
							smooth: true,
							symbol: 'circle',
							symbolSize: 6, // 数据点缩小
							lineStyle: {
								width: 1, // 线条变细
								shadowColor: 'rgba(40,208,138,0.2)',
								shadowBlur: 6,
								shadowOffsetY: 3
							},
							itemStyle: {
								color: '#28d08a',
								borderWidth: 1,
							},
							areaStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 0, 1, [
									{ offset: 0, color: 'rgba(40,208,138,0.5)' },
									{ offset: 1, color: 'rgba(40,208,138,0.01)' }
								])
							},
							data: data.shier_months_last_data.month_shangwang,
						},
						{
							name: '自用电量',
							type: 'line',
							smooth: true,
							symbol: 'circle',
							symbolSize: 6, // 数据点缩小
							lineStyle: {
								width: 1, // 线条变细
								shadowColor: 'rgba(210,234,0,0.2)',
								shadowBlur: 6,
								shadowOffsetY: 3
							},
							itemStyle: {
								color: '#d2ea00',
								borderWidth: 1,
							},
							areaStyle: {
								color: new Echarts.graphic.LinearGradient(0, 0, 0, 1, [
									{ offset: 0, color: 'rgba(210,234,0,0.5)' },
									{ offset: 1, color: 'rgba(210,234,0,0.01)' }
								])
							},
							data: data.shier_months_last_data.month_ziyong,
						}
					],
					// 数据缩放功能保持不变
					dataZoom: [{
						type: 'inside',
						start: 0,
						end: 100,
						zoomLock: false
					}, {
						type: 'slider',
						show: true,
						bottom: '5%',
						height: 15,
						start: 0,
						end: 100
					}]
				};

				// 使用刚指定的配置项和数据显示图表。
				fadianChart.setOption(option); 

				// 监听窗口大小变化事件
				window.addEventListener('resize', function () {
					fadianChart.resize();
				});

                $(".pull-top-left a").click(function(){
					console.log(111)
                    setTimeout(function() {
                        dinaliangChart.resize();
                        shouyiChart.resize();
                    }, 100);
                })

                var gaojingChart = Echarts.init(document.getElementById('gaojing-chart'), 'walden');
                // 配置图表选项
                var option = {
                  tooltip: {
                    trigger: 'axis',
                    axisPointer: {
                      type: 'cross',
                      label: {
                        backgroundColor: '#6a7985'
                      }
                    }
                  },
                  legend: {
                    data: ['一般', '紧急', '严重']
                  },
                  toolbox: {
                    feature: {
                      saveAsImage: {}
                    }
                  },
                  grid: {
                    left: '3%',
                    right: '4%',
                    bottom: '10%',
                    containLabel: true
                  },
                  xAxis: [
                    {
                      type: 'category',
                      boundaryGap: false,
                        // 去掉 y 轴的网格线
                        splitLine: {
                            show: false
                        },
                        // 去掉 y 轴的轴线
                        axisLine: {
                            show: false
                        },
                        // 去掉 y 轴的刻度
                        axisTick: {
                            show: false
                        },
                      data: data.alarm_trend.months
                    }
                  ],
                  yAxis: [
                    {
                        splitLine:{
                            show:true,
                            lineStyle:{
                                color:['#cccccc80'],
                                width:1,
                                type:'solid',
                            }
                        },
                      type: 'value'
                    }
                  ],
                  series: [
                    {
                      name: '一般',
                      type: 'line',
                      smooth: true,
                      lineStyle: {
                        width: 0
                      },
                      areaStyle: {},
                      emphasis: {
                        focus: 'series'
                      },
                      color:'#32b7e9',
                      data: data.alarm_trend.alarm_level_1
                    },
                    {
                      name: '紧急',
                      type: 'line',
                      smooth: true,
                      lineStyle: {
                        width: 0
                      },
                      areaStyle: {},
                      emphasis: {
                        focus: 'series'
                      },
                      color:'#ffd800',
                      data: data.alarm_trend.alarm_level_2
                    },
                    {
                      name: '严重',
                      type: 'line',
                      smooth: true,
                      lineStyle: {
                        width: 0
                      },
                      stack: 'Total',
                      areaStyle: {},
                      emphasis: {
                        focus: 'series'
                      },
                      color:'#fb4d4d',
                      data: data.alarm_trend.alarm_level_3
                    }
                  ]
                };
                // 使用刚指定的配置项和数据显示图表。
                gaojingChart.setOption(option); 

                // 监听窗口大小变化事件
                window.addEventListener('resize', function () {
                    // 调用 ECharts 实例的 resize 方法
                    gaojingChart.resize();
                });
				var shishiChart = Echarts.init(document.getElementById('shishi-chart'), 'walden');

				// 检查所有数据是否都为0
				const allZero = data.alarm.every(item => item.value === 0);

				// 根据数据情况设置颜色和数据
				const itemStyle = allZero ? 
					{ color: '#cccccc' } : 
					{ normal: { color: (params) => ['#32b7e9cc', '#ffd800cc', '#fb4d4dcc'][params.dataIndex] } };

				const chartData = allZero ? 
					[{value: 0, name: '无数据'}] : 
					data.alarm;

				// 配置图表选项 - 修改了label和labelLine配置
				var option = {
					tooltip: { trigger: 'item' },
					legend: { top: '5%', left: 'center' },
					series: [{
						name: '数量',
						type: 'pie',
						radius: ['40%', '70%'],
						avoidLabelOverlap: true,  // 重要：开启标签重叠避免
						label: {
							show: true,  // 现在显示标签
							position: 'outside',  // 标签显示在外部
							formatter: '{b}: {c} ({d}%)',  // 显示名称、数值和百分比
							alignTo: 'none',
							bleedMargin: 5
						},
						labelLine: {
							show: true,  // 显示连接线
							length: 10,  // 第一段线长度
							length2: 15, // 第二段线长度
							smooth: true // 平滑曲线
						},
						emphasis: {
							label: {
								show: true,
								fontSize: 18,
								fontWeight: 'bold'
							}
						},
						itemStyle,
						data: chartData
					}]
				};

				// 使用配置显示图表
				shishiChart.setOption(option); 

				// 监听窗口大小变化事件
				window.addEventListener('resize', function() {
					shishiChart.resize();
				});
            }
            Controller.api.bindevent();
        },
        site : function (){
            // 初始化表格参数配置
            Table.api.init({});
            $('.stafflist').popover({
                placement : 'bottom',
                trigger : 'hover'
            });
            //绑定事件
            $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                var panel = $($(this).attr("href"));
                if (panel.length > 0) {
                    Controller.tabledetail[panel.attr("id")].call(this);
                    $(this).on('click', function (e) {
                        $($(this).attr("href")).find(".btn-refresh").trigger("click");
                    });
                }
                
                //移除绑定的事件
                $(this).unbind('shown.bs.tab');
            });
            //必须默认触发shown.bs.tab事件
            $('ul.nav-tabs li.active a[data-toggle="tab"]').trigger("shown.bs.tab");
            $(document).on('click', '.show-business-detail', function (data) {
                var area = [$(window).width() > 1200 ? '1200px' : '95%', $(window).height() > 800 ? '800px' : '95%'];
                var options = {
                    shadeClose : false,
                    shade      : [0.3, '#393D49'],
                    area       : area,
                    callback   : function (value) {
                        //在回调函数里可以调用你的业务代码实现前端的各种逻辑和效果
                        console.log(value);
                    }
                };
                Fast.api.open("qingdongams/customer/business/detail?ids=" + $(this).data('id'), '商机', options);
            }).on('click',".btn-seas",function(){//放入公海
                var id=$('#ids').val();
                Layer.confirm('确定将当前客户放入公海吗？', {
                    btn: ['确定','取消'],
                    title: '提示',
                },function(index, layero){
                    Fast.api.ajax("qingdongams/customer/customer/seas?ids="+id,function(data,ret){
                        if(ret.code == 1){
                            Layer.close(index);
                            parent.location.reload();
                        }
                    },function(data,ret){
                    });

                });
            }).on('click',".btn-change",function(){//转移客户
                var id=$('#ids').val();
                Fast.api.open("qingdongams/customer/customer/change?ids="+id, "转移客户",{
                    shadeClose: false,
                    shade: false,
                    maxmin: false,
                    moveOut: false,
                    scrollbars:false,
                    area:["400px","350px"],
                    callback:function () {
                        location.reload()
                    }
                });
            }).on('click','.btn-send-email',function () {
                var $this=$(this);
                var ids=$('#ids').val();
                var url=$this.data('url'),title=$this.data('title'),types=$this.data('types');
                Fast.api.open(url+"?ids="+ids+"&type="+types, title,{
                    shadeClose: false,
                    shade: false,
                    maxmin: false,
                    moveOut: false,
                    scrollbars:false,
                    'area':[
                        $(window).width() > 800 ? '600px' : '400px',
                        $(window).height() > 600 ? '500px' : '400px'
                    ],
                    callback:function(value){
                        Form.events.plupload("#plupload-local");
                        //   在这里可以接收弹出层中使用`Fast.api.close(data)`进行回传数据
                    },
                });
            }).on('click','.btn-send-sms',function () {
                var $this=$(this);
                var ids=$('#ids').val();
                var url=$this.data('url'),title=$this.data('title'),types=$this.data('types');
                Fast.api.open(url+"?ids="+ids+"&type="+types, title,{
                    shadeClose: false,
                    shade: false,
                    maxmin: false,
                    moveOut: false,
                    scrollbars:false,
                    'area':[
                        $(window).width() > 800 ? '600px' : '400px',
                        $(window).height() > 600 ? '500px' : '400px'
                    ],
                    callback:function(value){
                        Form.events.plupload("#plupload-local");
                        //   在这里可以接收弹出层中使用`Fast.api.close(data)`进行回传数据
                    },
                });
            }).on('click', '.btn-word', function (data) {
                //导出word
                var area = [$(window).width() > 1200 ? '1200px' : '70%', $(window).height() > 800 ? '800px' : '80%'];
                var options = {
                    shadeClose : false,
                    shade      : [0.3, '#393D49'],
                    area       : area,
                    callback   : function (value) {
                        //在回调函数里可以调用你的业务代码实现前端的各种逻辑和效果
                        window.location.href = value.file;
                    }
                };
                Fast.api.open("qingdongams/customer/customer/words?ids=" + $(this).data('id'), '导出word', options);
            });
            $(document).on('click', '.show-workorder-detail', function () {
                var id = $(this).data('id');
                var area = [$(window).width() > 1200 ? '1200px' : '95%', $(window).height() > 800 ? '800px' : '95%'];
                var options = {
                    shadeClose: false,
                    shade: [0.3, '#393D49'],
                    area: area,
                };
                Fast.api.open("qingdongams/workorder/workorder/detail?ids=" + id, '工单详情', options);
            }).on('click', '.show-quote-detail', function () {
                var id = $(this).data('id');
                var area = [$(window).width() > 1200 ? '1200px' : '95%', $(window).height() > 800 ? '800px' : '95%'];
                var options = {
                    shadeClose: false,
                    shade: [0.3, '#393D49'],
                    area: area,
                };
                Fast.api.open("qingdongams/customer/quote/detail?ids=" + id, '报价单详情', options);
            }).on('click', '.show-customer-product-detail', function () {
                var id = $(this).data('id');
                var area = [$(window).width() > 1200 ? '1200px' : '95%', $(window).height() > 800 ? '800px' : '95%'];
                var options = {
                    shadeClose: false,
                    shade: [0.3, '#393D49'],
                    area: area,
                };
                Fast.api.open("qingdongams/customer/customer_product/detail?ids=" + id, '客户产品详情', options);
            }).on('click', '.show-consume-detail', function () {
                var id = $(this).data('id');
                var area = [$(window).width() > 1200 ? '1200px' : '95%', $(window).height() > 800 ? '800px' : '95%'];
                var options = {
                    shadeClose: false,
                    shade: [0.3, '#393D49'],
                    area: area,
                };
                Fast.api.open("qingdongams/finance/consume/detail?ids=" + id, '费用详情', options);
            });
            $.ajax({
                url: '/fast.php/ajax/getAlarm',
                method: 'GET',
                dataType: 'json',
                data:{'station_id':Config.ids},
                success: function(res) {
                    gaojing(res)
                    const alertData = res.data.alarmlist
                    const alertList = document.getElementById('alertList');
                    alertData.forEach(data => {
                        const listItem = document.createElement('li');
                        listItem.classList.add('alert-item');

                        const leftContent = document.createElement('div');
                        leftContent.classList.add('flex', 'items-center');

                        const circle = document.createElement('span');
                        circle.classList.add('alert-circle');

                        if (data.level === '一般') {
                            circle.classList.add('alert-circle-yellow');
                        } else if (data.level === '紧急') {
                            circle.classList.add('alert-circle-orange');
                        } else if (data.level === '严重') {
                            circle.classList.add('alert-circle-red');
                        }

                        const deviceName = document.createElement('span');
                        deviceName.textContent = data.device.device_name;
                        deviceName.classList.add('alert-device-name');

                        const description = document.createElement('span');
                        description.textContent = data.describe;
                        description.classList.add('alert-description');

                        leftContent.appendChild(circle);
                        leftContent.appendChild(deviceName);
                        leftContent.appendChild(description);

                        const timeAndState = document.createElement('span');
                        timeAndState.textContent = data.state;
                        timeAndState.classList.add('alert-state-button');

                        listItem.appendChild(leftContent);
                        listItem.appendChild(timeAndState);
                        alertList.appendChild(listItem);
                    });
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    console.error('Failed to fetch data:', textStatus, errorThrown);
                }
            });
            function gaojing(res){
                var gaojingChart = Echarts.init(document.getElementById('gaojing-chart'), 'walden');

				// 检查所有数据是否都为0
				const allZero = res.data.alarm.every(item => item.value === 0);

				// 根据数据情况设置颜色和数据
				const itemStyle = allZero ? 
					{ color: '#cccccc' } : 
					{ normal: { color: (params) => ['#32b7e9', '#ffd800', '#fb4d4d'][params.dataIndex] } };

				const chartData = allZero ? 
					[{value: 0, name: '无数据'}] : 
					res.data.alarm;

				// 配置图表选项
				var option = {
					tooltip: { trigger: 'item' },
					legend: { top: '5%', left: 'center' },
					series: [{
						name: '数量',
						type: 'pie',
						radius: ['40%', '70%'],
						avoidLabelOverlap: false,
						label: { show: false, position: 'center' },
						emphasis: { label: { show: true, fontSize: 40, fontWeight: 'bold' } },
						labelLine: { show: false },
						itemStyle,
						data: chartData
					}]
				};

				// 使用配置显示图表
				gaojingChart.setOption(option);

				// 响应窗口大小变化
				window.addEventListener('resize', () => gaojingChart.resize());

                var jinriChart = Echarts.init(document.getElementById('jinri-chart'), 'walden');
                    // 配置图表选项
                    var option = {
                      grid: {
                        left: '3%',
                        right: '4%',
                        bottom: '10%',
                        top: '10%',
                        containLabel: true
                      },
                      xAxis: {
                        type: 'category',
                        data: ['昨日', '今日']
                      },
                      yAxis: {
                        type: 'value'
                      },
                      series: [
                        {
                            data: res.data.tian,
                            type: 'line',
                            smooth: true
                        }
                      ]
                    };
                    // 使用刚指定的配置项和数据显示图表。
                    jinriChart.setOption(option); 

                    // 监听窗口大小变化事件
                    window.addEventListener('resize', function () {
                        // 调用 ECharts 实例的 resize 方法
                        jinriChart.resize();
                    });

            }
			
			$('#c-operation_day').blur(function () {
				getsiteinfo()
			});
			
			getsiteinfo()
			function getsiteinfo() {
				Fast.api.ajax({
					url: '/fast.php/ajax/getsiteinfo',
					method: 'GET',
					dataType: 'json',
					data: {
						'station_id': Config.ids,
						'day': $('#c-operation_day').val()
					}
				}, function (res, ret) {
					// res 已直接是数据对象，无需 .data
					$("#ri_total_station").html(res.ri.ri_total_station)
					$("#ri_total_station_price").html(res.ri.ri_total_station_price)
					$("#ri_total_station_unit").html(res.ri.ri_total_station_unit)
					$("#ri_total_station_price_unit").html(res.ri.ri_total_station_price_unit)
					$("#yue_total_station").html(res.yue.yue_total_station)
					$("#yue_total_station_price").html(res.yue.yue_total_station_price)
					$("#yue_total_station_unit").html(res.yue.yue_total_station_unit)
					$("#yue_total_station_price_unit").html(res.yue.yue_total_station_price_unit)
					$("#nian_total_station").html(res.nian.nian_total_station)
					$("#nian_total_station_price").html(res.nian.nian_total_station_price)
					$("#nian_total_station_unit").html(res.nian.nian_total_station_unit)
					$("#nian_total_station_price_unit").html(res.nian.nian_total_station_price_unit)
					$("#zong_total_station").html(res.zong.zong_total_station)
					$("#zong_total_station_price").html(res.zong.zong_total_station_price)
					$("#zong_total_station_unit").html(res.zong.zong_total_station_unit)
					$("#zong_total_station_price_unit").html(res.zong.zong_total_station_price_unit)
					
					$("#yong_ri_total_station").html(res.yongri.ri_total_station)
					$("#yong_ri_total_station_price").html(res.yongri.ri_total_station_price)
					$("#yong_ri_total_station_unit").html(res.yongri.ri_total_station_unit)
					$("#yong_ri_total_station_price_unit").html(res.yongri.ri_total_station_price_unit)
					$("#yong_yue_total_station").html(res.yongyue.yue_total_station)
					$("#yong_yue_total_station_price").html(res.yongyue.yue_total_station_price)
					$("#yong_yue_total_station_unit").html(res.yongyue.yue_total_station_unit)
					$("#yong_yue_total_station_price_unit").html(res.yongyue.yue_total_station_price_unit)
					$("#yong_nian_total_station").html(res.yongnian.nian_total_station)
					$("#yong_nian_total_station_price").html(res.yongnian.nian_total_station_price)
					$("#yong_nian_total_station_unit").html(res.yongnian.nian_total_station_unit)
					$("#yong_nian_total_station_price_unit").html(res.yongnian.nian_total_station_price_unit)
					$("#yong_zong_total_station").html(res.yongzong.zong_total_station)
					$("#yong_zong_total_station_price").html(res.yongzong.zong_total_station_price)
					$("#yong_zong_total_station_unit").html(res.yongzong.zong_total_station_unit)
					$("#yong_zong_total_station_price_unit").html(res.yongzong.zong_total_station_price_unit)

					$("#ss_gl").html(res.gl.ss_gl)
					$("#ss_gl_unit").html(res.gl.ss_gl_unit)
					$("#rijian_total_station_price").html(res.gl.rijian_total_station_price)
					$("#rijiang_total_station_price_unit").html(res.gl.rijiang_total_station_price_unit)
					$("#rijie_total_station").html(res.gl.rijie_total_station)
					$("#rijie_total_station_unit").html(res.gl.rijie_total_station_unit)
					$("#rijian_total_station").html(res.gl.rijian_total_station)
					$("#rijian_total_station_unit").html(res.gl.rijian_total_station_unit)
					return false;
				}, function (res, ret) {
					// fail 回调
					console.error('Failed to fetch data:', ret.msg || ret);
					return false; // 阻止FastAdmin默认的弹窗提示
				});
			}


            document.addEventListener('DOMContentLoaded', function () {
                const alertList = document.getElementById('alertList');
                const scrollList = document.getElementById('scrollList');

                if (alertList.children.length > 10) {
                    scrollList.style.overflowY = 'auto';
                } else {
                    scrollList.style.overflowY = 'hidden';
                }
            });
        },
        tabledetail    : {
            record:function (){
               // 记录当前激活的按钮
                let activeButton = $('a[data-time-type="day"]');

                gengxing('day');
                // 点击按钮切换显示内容
                $('a[data-time-type]').on('click', function () {
                    // 如果点击的是当前激活的按钮，不做处理
                    if ($(this).is(activeButton)) {
                        return;
                    }

                    var timeType = $(this).data('time-type');
                    gengxing(timeType);
                    // 隐藏所有表单组
                    $('.form-group[data-time-type]').hide();
                    // 显示对应时间类型的表单组
                    $('.form-group[data-time-type="' + timeType + '"]').show();

                    // 移除所有按钮的激活样式
                    $('a[data-time-type]').removeClass('active-btn');
                    // 为当前点击的按钮添加激活样式
                    $(this).addClass('active-btn');

                    // 更新当前激活的按钮
                    activeButton = $(this);
                });
                var timety = 'day';
                $('#c-operation_time-day').blur(function () {
                    gengxing('day')
                });
                $('#c-operation_time-month').blur(function () {
                    gengxing('month')
                });
                $('#c-operation_time-year').blur(function () {
                    gengxing('year')
                });
				gongLvGengxing('gonglv')
                $('#c-operation_time-gonglv').blur(function () {
                    gongLvGengxing('gonglv')
                });
				var gonglvChart = Echarts.init(document.getElementById('gonglv-chart'), 'walden');
				var gonglv1Chart = Echarts.init(document.getElementById('gonglv1-chart'), 'walden');
				
				function gongLvGengxing(timeType){
					date = $("#c-operation_time-gonglv").val();
					Fast.api.ajax({
                        url: '/fast.php/ajax/getgonglvDataByInterval',
                        method: 'GET',
                        dataType: 'json',
                        data:{'station_id':Config.ids,'time':timeType,'date':date},
					}, function (res, ret) {
						gonglv1(ret.gonglv)
						return false;
					}, function (res, ret) {
						// fail 回调
						console.error('Failed to fetch data:', ret.msg || ret);
						return false; // 阻止FastAdmin默认的弹窗提示
					});
				}
                function gengxing(timeType){
                    timety = timeType
                    var date = '';
                    if(timeType == 'day'){
                        date = $("#c-operation_time-day").val();
                    }else if(timeType == 'month'){
                        date = $("#c-operation_time-month").val();
                    }else if(timeType == 'year'){
                        date = $("#c-operation_time-year").val();
                    }
					Fast.api.ajax({
                        url: '/fast.php/ajax/getPowerDataByInterval',
                        method: 'GET',
                        dataType: 'json',
                        data:{'station_id':Config.ids,'time':timeType,'date':date},
					}, function (res, ret) {
						gonglv(res)
						// 发电量
						$("#ri_total_station1").text(ret.fa.value || 0);
						$("#ri_total_station_unit1").text(ret.fa.unit || "");
						// 标题
						$("#ri_total_station1").parent().next().text(ret.fa.title || "");

						// 收益
						$("#ri_total_station_price1").text(ret.shou.value || 0);
						$("#ri_total_station_price_unit1").text(ret.shou.unit || "");
						$("#ri_total_station_price1").parent().next().text(ret.shou.title || "");

						// 满发小时数
						$("#ri_total_station_time").text(ret.man.value || 0);
						// 满发小时默认为h，单位可选动态
						$("#ri_total_station_time").next().text(ret.man.unit || "");
						$("#ri_total_station_time").parent().next().text(ret.man.title || "");
						
						return false;
					}, function (res, ret) {
						// fail 回调
						console.error('Failed to fetch data:', ret.msg || ret);
						return false; // 阻止FastAdmin默认的弹窗提示
					});
                }
                function gonglv(data){
                    // 配置图表选项
                    var option = {
                        tooltip: {
                            // 触发类型为 axis 时，鼠标悬停在某一列数据上时会显示该列所有系列的数据信息
                            // 这里设置为 'axis' 适用于折线图等，当鼠标悬停在某一 x 轴类目上时，显示对应 y 轴数值
                            trigger: 'axis',
                            // 指示器类型，设置为 'line' 表示鼠标悬停时显示垂直于 x 轴的辅助线
                            axisPointer: {
                                type: 'line'
                            }
                        },
                        grid: {
                            left: '3%',
                            right: '4%',
                            bottom: '10%',
                            top: '10%',
                            containLabel: true
                        },
                        xAxis: {
                            type: 'category',
                            data: data.time
                        },
                        yAxis: {
                            type: 'value'
                        },
                        series: [
                            {
                                data: data.value,
                                type: 'line',
                                smooth: true
                            }
                        ]
                    };
                    // 使用刚指定的配置项和数据显示图表。
                    gonglvChart.setOption(option); 

                    // 监听窗口大小变化事件
                    window.addEventListener('resize', function () {
                        // 调用 ECharts 实例的 resize 方法
                        gonglvChart.resize();
                    });

                    $(".nav-tabs li").on('click', function (e) {
                        setTimeout(function() {
                            gonglvChart.resize();
                        }, 200);
                    })
                }
				
                function gonglv1(data){
					if(data.time.length == 0){
						return;
					}
                    // 配置图表选项
                    var option = {
                        tooltip: {
                            // 触发类型为 axis 时，鼠标悬停在某一列数据上时会显示该列所有系列的数据信息
                            // 这里设置为 'axis' 适用于折线图等，当鼠标悬停在某一 x 轴类目上时，显示对应 y 轴数值
                            trigger: 'axis',
                            // 指示器类型，设置为 'line' 表示鼠标悬停时显示垂直于 x 轴的辅助线
                            axisPointer: {
                                type: 'line'
                            }
                        },
                        grid: {
                            left: '3%',
                            right: '4%',
                            bottom: '10%',
                            top: '10%',
                            containLabel: true
                        },
                        xAxis: {
                            type: 'category',
                            data: data.time
                        },
                        yAxis: {
                            type: 'value'
                        },
                        series: [
                            {
                                data: data.value,
                                type: 'line',
                                smooth: true
                            }
                        ]
                    };
                    // 使用刚指定的配置项和数据显示图表。
                    gonglv1Chart.setOption(option); 

                    // 监听窗口大小变化事件
                    window.addEventListener('resize', function () {
                        // 调用 ECharts 实例的 resize 方法
                        gonglv1Chart.resize();
                    });

                    $(".nav-tabs li").on('click', function (e) {
                        setTimeout(function() {
                            gonglv1Chart.resize();
                        }, 200);
                    })
                }
				
				
				$(".type-switch-btn").click(function () {
					$(".type-switch-btn").removeClass("active btn-info").addClass("btn-default");
					$(this).addClass("active btn-info").removeClass("btn-default");
					var type = $(this).data("type");
					if(type === "dianlianginfo") {
						$(".dianlianginfo").show();
						$(".gonglvinfo").hide();
						setTimeout(function(){
							gonglvChart.resize();
						}, 200);  // 200ms后（页面已显示），图表正确resize
					} else {
						$(".dianlianginfo").hide();
						$(".gonglvinfo").show();
						setTimeout(function(){
							gonglv1Chart.resize();
						}, 200);
					}
				});

                
                
                Controller.api.bindevent();
            },
            basic: function () {
                Table.api.init({
                    
                });
                //支出管理
                var table = $("#table");
                // 初始化表格
                table.bootstrapTable({
                    url          : 'device/list?ids='+Config.ids,
                    pk           : 'id',
                    sortName     : 'id',
                    toolbar: "#toolbar_records",
                    operate      : false,
                    search       : false,
                    visible      : false,
                    showColumns  : false,
                    showExport   : false,
                    showToggle   : false,
                    extend: {
                        index_url: 'device/list' + location.search,
                        table: 'station',
                    },
                    columns: [
                        [
                            // {checkbox: true},
                            {field: 'status', title: __('设备状态')},
                            {field: 'device_name', title: __('设备名称')},
                            {field: 'device_type', title: __('设备类型')},
                            {field: 'device_use', title: __('接入类型')},
                            {field: 'rated_power', title: __('额定功率')},
                            {field: 'dangri', title: __('当日发电')},
                            {field: 'leiji', title: __('累计发电')},
                            {field: 'gonglv', title: __('发电功率')},
                        ]
                    ]
                });
                // 为表格绑定事件
                Table.api.bindevent(table);
                Controller.api.bindevent();
            },
			
            contacts:function (){
                Table.api.init({
                    
                });

                let activeButton = $('a[data-time-type1="day"]');

                // 点击按钮切换显示内容
                $('a[data-time-type1]').on('click', function () {
                    // 如果点击的是当前激活的按钮，不做处理
                    if ($(this).is(activeButton)) {
                        return;
                    }

                    var timeType = $(this).data('time-type1');
                    gengxing1(timeType);
                    // 隐藏所有表单组
                    $('.form-group[data-time-type1]').hide();
                    // 显示对应时间类型的表单组
                    $('.form-group[data-time-type1="' + timeType + '"]').show();

                    // 移除所有按钮的激活样式
                    $('a[data-time-type1]').removeClass('active-btn');
                    // 为当前点击的按钮添加激活样式
                    $(this).addClass('active-btn');

                    // 更新当前激活的按钮
                    activeButton = $(this);
                });

                var date = '';
                var timety1 = 'day';
                var table = $("#time-table");
                gengxing1(timety1);
                $('#c-operation_time-day1').blur(function () {
                    gengxing1(timety1)
                });
                $('#c-operation_time-month1').blur(function () {
                    gengxing1(timety1)
                });
                $('#c-operation_time-year1').blur(function () {
                    gengxing1(timety1)
                });
				
				gongLvGengxing('gonglv')
                $('#c-operation_time-gonglv1').blur(function () {
                    gongLvGengxing('gonglv')
                });
				var biggonglvChart = Echarts.init(document.getElementById('biggonglv-chart'), 'walden');
                var biggonglv1Chart = Echarts.init(document.getElementById('biggonglv1-chart'), 'walden');
				
				function gongLvGengxing(timeType){
					date = $("#c-operation_time-gonglv1").val();
					Fast.api.ajax({
                        url: '/fast.php/ajax/getgonglvDataByInterval',
                        method: 'GET',
                        dataType: 'json',
                        data:{'station_id':Config.ids,'time':timeType,'date':date},
					}, function (res, ret) {
						biggonglv1(ret.gonglv)
						return false;
					}, function (res, ret) {
						// fail 回调
						console.error('Failed to fetch data:', ret.msg || ret);
						return false; // 阻止FastAdmin默认的弹窗提示
					});
				}
				
                function gengxing1(timeType){
                    timety1 = timeType
                    if(timeType == 'day'){
                        date = $("#c-operation_time-day1").val();
                    }else if(timeType == 'month'){
                        date = $("#c-operation_time-month1").val();
                    }else if(timeType == 'year'){
                        date = $("#c-operation_time-year1").val();
                    }
					Fast.api.ajax({
                        url: '/fast.php/ajax/getPowerDataByInterval',
                        method: 'GET',
                        dataType: 'json',
                        data:{'station_id':Config.ids,'time':timeType,'date':date},
					}, function (res, ret) {
						 biggonglv(res)
						 
						// 发电量
						$("#ri_total_station2").text(ret.fa.value || 0);
						$("#ri_total_station_unit2").text(ret.fa.unit || "");
						// 标题
						$("#ri_total_station2").parent().next().text(ret.fa.title || "");

						// 收益
						$("#ri_total_station_price2").text(ret.shou.value || 0);
						$("#ri_total_station_price_unit2").text(ret.shou.unit || "");
						$("#ri_total_station_price2").parent().next().text(ret.shou.title || "");

						// 满发小时数
						$("#ri_total_station_time2").text(ret.man.value || 0);
						// 满发小时默认为h，单位可选动态
						$("#ri_total_station_time2").next().text(ret.man.unit || "");
						$("#ri_total_station_time2").parent().next().text(ret.man.title || "");
						return false;
					}, function (res, ret) {
						// fail 回调
						console.error('Failed to fetch data:', ret.msg || ret);
						return false; // 阻止FastAdmin默认的弹窗提示
					});

                    table.bootstrapTable('refreshOptions', {
                        url: 'ajax/getPowerDataByInterval?station_id=' + Config.ids + '&date=' + date
                    });
                    // 重新加载表格数据
                    table.bootstrapTable('refresh');
                }
				
                function biggonglv(data){
                    // 配置图表选项
                    var option = {
                        tooltip: {
                            // 触发类型为 axis 时，鼠标悬停在某一列数据上时会显示该列所有系列的数据信息
                            // 这里设置为 'axis' 适用于折线图等，当鼠标悬停在某一 x 轴类目上时，显示对应 y 轴数值
                            trigger: 'axis',
                            // 指示器类型，设置为 'line' 表示鼠标悬停时显示垂直于 x 轴的辅助线
                            axisPointer: {
                                type: 'line'
                            }
                        },
                        grid: {
                            left: '3%',
                            right: '4%',
                            bottom: '10%',
                            top: '10%',
                            containLabel: true
                        },
                        xAxis: {
                            type: 'category',
                            data: data.time
                        },
                        yAxis: {
                            type: 'value'
                        },
                        series: [
                            {
                                data: data.value,
                                type: 'line',
                                smooth: true
                            }
                        ]
                    };
                    // 使用刚指定的配置项和数据显示图表。
                    biggonglvChart.setOption(option); 

                    // 监听窗口大小变化事件
                    window.addEventListener('resize', function () {
                        // 调用 ECharts 实例的 resize 方法
                        biggonglvChart.resize();
                    });

                    $(".nav-tabs li").on('click', function (e) {
                        setTimeout(function() {
                            biggonglvChart.resize();
                        }, 200);
                    })
                }
				
                function biggonglv1(data){
					if(data.time.length == 0){
						return;
					}
                    // 配置图表选项
                    var option = {
                        tooltip: {
                            // 触发类型为 axis 时，鼠标悬停在某一列数据上时会显示该列所有系列的数据信息
                            // 这里设置为 'axis' 适用于折线图等，当鼠标悬停在某一 x 轴类目上时，显示对应 y 轴数值
                            trigger: 'axis',
                            // 指示器类型，设置为 'line' 表示鼠标悬停时显示垂直于 x 轴的辅助线
                            axisPointer: {
                                type: 'line'
                            }
                        },
                        grid: {
                            left: '3%',
                            right: '4%',
                            bottom: '10%',
                            top: '10%',
                            containLabel: true
                        },
                        xAxis: {
                            type: 'category',
                            data: data.time
                        },
                        yAxis: {
                            type: 'value'
                        },
                        series: [
                            {
                                data: data.value,
                                type: 'line',
                                smooth: true
                            }
                        ]
                    };
                    // 使用刚指定的配置项和数据显示图表。
                    biggonglv1Chart.setOption(option); 

                    // 监听窗口大小变化事件
                    window.addEventListener('resize', function () {
                        // 调用 ECharts 实例的 resize 方法
                        biggonglv1Chart.resize();
                    });

                    $(".nav-tabs li").on('click', function (e) {
                        setTimeout(function() {
                            biggonglv1Chart.resize();
                        }, 200);
                    })
                }
				
				
				$(".type-switch-btn1").click(function () {
					$(".type-switch-btn1").removeClass("active btn-info1").addClass("btn-default1");
					$(this).addClass("active btn-info1").removeClass("btn-default1");
					var type = $(this).data("type");
					console.log(type)
					if(type === "dianlianginfo1") {
						$(".dianlianginfo1").show();
						$(".gonglvinfo1").hide();
						setTimeout(function(){
							biggonglvChart.resize();
						}, 200);  // 200ms后（页面已显示），图表正确resize
					} else {
						$(".dianlianginfo1").hide();
						$(".gonglvinfo1").show();
						setTimeout(function(){
							biggonglv1Chart.resize();
						}, 200);
					}
				});
				
                // 初始化表格
                table.bootstrapTable({
                    url          : 'ajax/getPowerDataByInterval?station_id='+Config.ids+'&date='+date,
                    pk           : 'id',
                    sortName     : 'id',
                    toolbar      : "#toolbar_time",
                    operate      : false,
                    search       : false,
                    commonSearch : false,
                    visible      : false,
                    showColumns  : false,
                    showExport   : true,
                    showToggle   : false,
                    extend: {
                        index_url: 'ajax/getPowerDataByInterval',
                        table: 'station',
                    },
                    columns: [
                        [
                            {checkbox: true},
                            {field: 'time', title: __('时间（时）')},
                            {field: 'value', title: __('发电量（kWh）')},
                        ]
                    ]
                });
                Table.api.bindevent(table);
                Controller.api.bindevent();
            },
            settings7:function (){

                Table.api.init({
                    
                });
                //支出管理
                var table = $("#jinggao-table");
                // 初始化表格
                table.bootstrapTable({
                    url          : 'alarm/index?ids='+Config.ids,
                    pk           : 'id',
                    sortName     : 'id',
                    toolbar      : "#toolbar_jinggao",
                    operate      : false,
                    search       : false,
                    visible      : false,
                    showColumns  : false,
                    showExport   : false,
                    showToggle   : false,
                    extend: {
                        index_url: 'alarm/index' + location.search,
                        table: 'station',
                    },
                    columns: [
                        [
                            // {checkbox: true},
                            {field: 'add_time', title: __('发生时间')},
                            {field: 'device.device_name', title: __('设备名称')},
							{
								field: 'level',
								title: '告警级别',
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
                            {field: 'describe', title: __('告警描述')},
                            {field: 'state', title: __('告警状态')},
                            {field: 'end_time', title: __('消失时间')},
                            //{field: 'fault', title: __('是否消失')},
                        ]
                    ]
                });
                // 为表格绑定事件
                Table.api.bindevent(table);
                Controller.api.bindevent();
            },
            guzhang:function (){

                Table.api.init({
                    
                });
                //支出管理
                var table = $("#guzhang-table");
                // 初始化表格
                table.bootstrapTable({
                    url          : 'fault/index?ids='+Config.ids,
                    pk           : 'id',
                    sortName     : 'id',
                    toolbar      : "#toolbar_guzhang",
                    operate      : false,
                    search       : false,
                    visible      : false,
                    showColumns  : false,
                    showExport   : false,
                    showToggle   : false,
                    extend: {
                        index_url: 'fault/index' + location.search,
                        table: 'station',
                    },
                    columns: [
                        [
                            // {checkbox: true},
                            {field: 'add_time', title: __('发生时间')},
                            {field: 'device.device_name', title: __('设备名称')},
							{
								field: 'level',
								title: '故障级别',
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
                            {field: 'describe', title: __('故障描述')},
                            {field: 'fault_state', title: __('故障状态')},
                            {field: 'end_time', title: __('消失时间')},
                            //{field: 'fault', title: __('是否消失')},
                        ]
                    ]
                });
                // 为表格绑定事件
                Table.api.bindevent(table);
                Controller.api.bindevent();
            },
            drawing:function (){

				// 初始化表格参数配置
				Table.api.init({
				});
                //支出管理
                var table = $("#drawing-table");
                // 初始化表格
                table.bootstrapTable({
                    url          : 'drawing/index?ids='+Config.ids,
                    pk           : 'id',
                    sortName     : 'id',
                    toolbar      : "#toolbar_drawing",
                    operate      : false,
                    search       : false,
                    visible      : false,
                    showColumns  : false,
                    showExport   : false,
                    showToggle   : false,
                    extend: {
						index_url: 'drawing/index' + location.search,
						add_url: 'drawing/add?station_id='+Config.ids,
						edit_url: 'drawing/edit',
						del_url: 'drawing/del',
						multi_url: 'drawing/multi',
						import_url: 'drawing/import',
						table: 'drawing',
					},
                    columns: [
                        [
							{checkbox: true},
							{field: 'id', title: __('Id')},
							{field: 'name', title: __('图纸名称'), operate: 'LIKE'},
							//{field: 'station_id', title: __('Station_id')},
							{
								field: 'url',
								title: __('预览'),
								operate: 'LIKE',
								formatter: function (value, row, index) {
									var html = '';
									var mimetype = row.mimetype || '';
									var fullurl = row.fullurl || '';
									var thumb_style = row.thumb_style || '';
									var imagetype = row.imagetype || '';

										html = '<a href="' + row.url + '" target="_blank">' +
											   '<img src="' + Fast.api.fixurl("ajax/icon") + "?suffix=" + imagetype + '" alt="" style="max-height:30px;max-width:30px">' +
											   '</a>';
									
									return '<div style="width:30px;margin:0 auto;text-align:center;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;">' + html + '</div>';
								}
							},
							{field: 'addtime', title: __('添加时间'), operate:'RANGE', addclass:'datetimerange', autocomplete:false},
							//{field: 'station.name', title: __('Station.name'), operate: 'LIKE'},
							{field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                        ]
                    ]
                });
                // 为表格绑定事件
                Table.api.bindevent(table);
                Controller.api.bindevent();
            },
            quote:function (){
                function updateData() {
                    $.ajax({
                        url: '/fast.php/ajax/getData',
                        method: 'GET',
                        dataType: 'json',
                        data:{'station_id':Config.ids},
                        success: function(data) {
                            console.log(data)
                            // 填充A组数据
                            const groupA = data.A;
                            for (let i = 0; i < groupA.length; i++) {
                                document.getElementById(`svg_A${i + 1}`).textContent = groupA[i];
                            }
                            // 填充B组数据
                            const groupB = data.B;
                            for (let i = 0; i < groupB.length; i++) {
                                document.getElementById(`svg_B${i + 1}`).textContent = groupB[i];
                            }
                            // 填充C组数据
                            const groupC = data.C;
                            for (let i = 0; i < groupC.length; i++) {
                                document.getElementById(`svg_C${i + 1}`).textContent = groupC[i];
                            }
                            // 填充D组数据
                            const groupD = data.D;
                            for (let i = 0; i < groupD.length; i++) {
                                document.getElementById(`svg_D${i + 1}`).textContent = groupD[i];
                            }
                            // 填充E组数据
                            const groupE = data.E;
                            for (let i = 0; i < groupE.length; i++) {
                                document.getElementById(`svg_E${i + 1}`).textContent = groupE[i];
                            }
                            // 填充F组数据
                            const groupF = data.F;
                            for (let i = 0; i < groupF.length; i++) {
                                document.getElementById(`svg_F${i + 1}`).textContent = groupF[i];
                            }
                            // 填充G组数据
                            const groupG = data.G;
                            for (let i = 0; i < groupG.length; i++) {
                                document.getElementById(`svg_G${i + 1}`).textContent = groupG[i];
                            }
                            // 填充H组数据
                            const groupH = data.H;
                            for (let i = 0; i < groupH.length; i++) {
                                document.getElementById(`svg_H${i + 1}`).textContent = groupH[i];
                            }
                            // 填充I组数据
                            const groupI = data.I;
                            for (let i = 0; i < groupI.length; i++) {
                                document.getElementById(`svg_I${i + 1}`).textContent = groupI[i];
                            }
                        },
                        error: function(jqXHR, textStatus, errorThrown) {
                            console.error('Failed to fetch data:', textStatus, errorThrown);
                        }
                    }); 
                }
                // 页面加载后首次获取数据
                updateData();
                // 每三秒（3000毫秒）更新一次数据
                setInterval(updateData, 3000);

                Controller.api.bindevent();
            },
			
			product: function () {
				Table.api.init({
						
				});
				// 视频列表
				var table = $("#zhibo-table");
				// 初始化表格
				table.bootstrapTable({
					url: 'ajax/list?ids=' + Config.ids,
					pk: 'id',
					sortName: 'id',
					toolbar: "#toolbar_zhibo",
					operate: false,
					search: false,
					visible: false,
					showColumns: false,
					showExport: false,
					showToggle: false,
					extend: {
						index_url: 'ajax/list' + location.search,
						table: 'station',
					},
					columns: [
						[
							{ checkbox: true },
							{ field: 'channelNo', title: __('编号') },
							{ field: 'channelName', title: __('视频名称') },
							{
								field: 'status',
								title: __('状态'),
								formatter: function (value, row, index) {
									if (value == -1) {
										return "未关联";
									} else if (value == 0) {
										return "离线";
									} else if (value == 1) {
										return "在线";
									}
								},
							},
						]
					]
				});

				// 处理多选框选中事件
				const allVideos = {};
				var video = 'video-item';

				// 处理多选框选中事件
				table.on('check.bs.table uncheck.bs.table check-all.bs.table uncheck-all.bs.table', function () {
					const selectedRows = table.bootstrapTable('getSelections');
					const videoContainer = $('#video-container');
					const selectedChannelNos = selectedRows.map(row => row.channelNo);

					// 隐藏未选中的视频
					Object.keys(allVideos).forEach(channelNo => {
						if (!selectedChannelNos.includes(channelNo)) {
							allVideos[channelNo].hide();
						}
					});

					// 显示新选中的视频
					selectedRows.forEach(row => {
						const channelNo = row.channelNo;
						if (!allVideos[channelNo]) {
							const videoUrl = `https://open.ys7.com/ezopen/h5/iframe?url=ezopen://open.ys7.com/` + Config.device_serial + `/${channelNo}.live&autoplay=1&accessToken=` + Config.access_token;
							const videoItem = $(`<iframe class="`+video+`" src="${videoUrl}" id="ysOpenDevice-${channelNo}" allowfullscreen style="display: none;"></iframe>`);
							videoContainer.append(videoItem);
							allVideos[channelNo] = videoItem;
						}
						allVideos[channelNo].show();
					});
				});

				// 点击按钮切换视频展示数量
				$('#openOneBtn').click(function () {
					var videoContainer = $('#video-container');
					// 取消表格中所有多选框的选中状态
					table.bootstrapTable('uncheckAll');
					// 清空视频容器中的所有视频
					videoContainer.empty();
					// 清空已添加视频的记录
					Object.keys(allVideos).forEach(channelNo => {
						allVideos[channelNo].remove();
						delete allVideos[channelNo];
					});
					video = 'video-item2';
				});

				$('#openFourBtn').click(function () {
					var videoContainer = $('#video-container');
					// 取消表格中所有多选框的选中状态
					table.bootstrapTable('uncheckAll');
					// 清空视频容器中的所有视频
					videoContainer.empty();
					// 清空已添加视频的记录
					Object.keys(allVideos).forEach(channelNo => {
						allVideos[channelNo].remove();
						delete allVideos[channelNo];
					});
					video = 'video-item1';
				});

				$('#openNineBtn').click(function () {
					var videoContainer = $('#video-container');
					// 取消表格中所有多选框的选中状态
					table.bootstrapTable('uncheckAll');
					// 清空视频容器中的所有视频
					videoContainer.empty();
					// 清空已添加视频的记录
					Object.keys(allVideos).forEach(channelNo => {
						allVideos[channelNo].remove();
						delete allVideos[channelNo];
					});
					video = 'video-item';
				});
				// 为表格绑定事件
				Table.api.bindevent(table);
				Controller.api.bindevent();
			},
        },
		videoall: function () {
            Table.api.init({
                extend: {
                    index_url: "ajax/video_list",
                }
            });

            var table = $("#zhibo-table");

            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                sortName: '',
                escape: true,
                pagination: false,
                search: false,
                commonSearch: false,
                columns: [
                    [
                        // {field: 'state', checkbox: true}, //可加多选
						{checkbox: true},
                        {field: 'channelName', title: '站点/通道', align: 'left', formatter: Controller.api.formatter.title},
                        {field: 'channelNo', title: '通道号'},
                        {
                            field: 'status',
                            title: '状态',
                            formatter: function (value, row) {
                                if (typeof value == 'undefined') return '';
                                if (value == -1) return '未关联';
                                if (value == 0) return '离线';
                                if (value == 1) return '在线';
                                return value;
                            }
                        }
                    ]
                ],
                rowAttributes: function (row, index) {
					var attrs = {
						'data-id': row.id,
						'data-pid': row.pid
					};
					// 初始隐藏子节点
					if (row.pid != 99) {
						attrs.style = "display:none";
					}
					return attrs;
				},
				selectable: function (row, index) {
					return row.pid != 99;
				},
            });

            // 点击展开/收起
            table.on('post-body.bs.table', function () {
                $("a.btn-node-sub", this).off('click').on('click', function () {
                    var status = $(this).data("shown") ? true : false;
                    var id = $(this).data("id");
                    $("tr[data-pid='" + id + "']").toggle(!status);
					console.log( $("tr[data-pid='" + id + "']"))
                    $(this).data("shown", !status);
                    $("i", this).toggleClass("fa-caret-down", !status).toggleClass("fa-caret-right", status);
                    return false;
                });
            });

			const allVideos = {};
			var video = 'video-item';

			function updateVideos() {
				const selectedRows = table.bootstrapTable('getSelections');
				const videoContainer = $('#video-container');
				const selectedIds = selectedRows.map(row => row.id);

				// 隐藏未选中的视频
				Object.keys(allVideos).forEach(id => {
					if (!selectedIds.includes(id)) {
						allVideos[id].hide();
					}
				});
				console.log(selectedRows)
				// 显示新选中的视频
				selectedRows.forEach(row => {
					if(row.pid != 99){
						const id = row.id;
						if (!allVideos[id]) {
							Controller.api.showVideo(row.device_serial, row.channelNo, id, video, allVideos, videoContainer);
						}
						allVideos[id].show();
					}
				});
			}

			Controller.api.showVideo = function(device_serial, channelNo, id, video, allVideos, container){
				if (allVideos[id]) return;
				var videoUrl = `https://open.ys7.com/ezopen/h5/iframe?url=ezopen://open.ys7.com/`
					+ device_serial + `/` + channelNo +
					`.live&autoplay=1&accessToken=` + Config.access_token;
				var videoItem = $(`<iframe class="${video}" src="${videoUrl}" id="ysOpenDevice-${id}" allowfullscreen style="display:none;"></iframe>`);
				container.append(videoItem);
				allVideos[id] = videoItem;
			};

			table.on('check.bs.table uncheck.bs.table check-all.bs.table uncheck-all.bs.table', updateVideos);

			// 点击按钮切换视频展示数量
			$('#openOneBtn').click(function () {
				var videoContainer = $('#video-container');
				// 取消表格中所有多选框的选中状态
				table.bootstrapTable('uncheckAll');
				// 清空视频容器中的所有视频
				videoContainer.empty();
				// 清空已添加视频的记录
				Object.keys(allVideos).forEach(channelNo => {
					allVideos[channelNo].remove();
					delete allVideos[channelNo];
				});
				video = 'video-item2';
			});

			$('#openFourBtn').click(function () {
				var videoContainer = $('#video-container');
				// 取消表格中所有多选框的选中状态
				table.bootstrapTable('uncheckAll');
				// 清空视频容器中的所有视频
				videoContainer.empty();
				// 清空已添加视频的记录
				Object.keys(allVideos).forEach(channelNo => {
					allVideos[channelNo].remove();
					delete allVideos[channelNo];
				});
				video = 'video-item1';
			});

			$('#openNineBtn').click(function () {
				var videoContainer = $('#video-container');
				// 取消表格中所有多选框的选中状态
				table.bootstrapTable('uncheckAll');
				// 清空视频容器中的所有视频
				videoContainer.empty();
				// 清空已添加视频的记录
				Object.keys(allVideos).forEach(channelNo => {
					allVideos[channelNo].remove();
					delete allVideos[channelNo];
				});
				video = 'video-item';
			});

            Table.api.bindevent(table);
        },
        
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            },
            formatter: {
                thumb: function (value, row, index) {
                    var html = '';
                    if (row.mimetype.indexOf("image") > -1) {
                        html = '<a href="' + row.fullurl + '" target="_blank"><img src="' + row.fullurl + row.thumb_style + '" alt="" style="max-height:60px;max-width:120px"></a>';
                    } else {
                        html = '<a href="' + row.fullurl + '" target="_blank"><img src="' + Fast.api.fixurl("ajax/icon") + "?suffix=" + row.imagetype + '" alt="" style="max-height:90px;max-width:120px"></a>';
                    }
                    return '<div style="width:120px;margin:0 auto;text-align:center;overflow:hidden;white-space: nowrap;text-overflow: ellipsis;">' + html + '</div>';
                },
				title: function (value, row, index) {
                    // 父节点有展开图标
                    if (row.pid == 99) {
                        // 展开按钮左置
                        var caret = '<i class="fa fa-caret-right"></i>';
                        return '<a href="javascript:;" data-id="' + row.id +
                               '" data-pid="' + row.pid +
                               '" class="text-primary btn-node-sub">' + caret + (row.channelName || '') + '</a>';
                    } else {
                        // 子节点直接显示视频名（或通道名）
                        return row.channelName || "";
                    }
                },
            },
            // 视频播放方法示例
            showVideo: function (device_serial, channelNo) {
                // 在你的视频容器插入iframe（可自定用法）
                var videoUrl = "https://open.ys7.com/ezopen/h5/iframe?url=ezopen://open.ys7.com/" +
                    device_serial + "/" + channelNo + ".live&autoplay=1&accessToken=" + Config.access_token;
                $("#video-container").html('<iframe class="video-iframe" allowfullscreen src="' + videoUrl + '" style="width:100%;height:500px;"></iframe>');
            }
        }
    };
    return Controller;
});
