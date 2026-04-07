<?php

namespace app\admin\model;

use think\Model;
use think\Db;


class Deviceinfo extends Model
{

    

    

    // 表名
    protected $name = 'deviceinfo';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];



    public function device()
    {
        return $this->belongsTo('Device', 'device_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function point()
    {
        return $this->belongsTo('Point', 'point_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function getDeviceInfo($name,$stationId,$deviceId){
        $data = [];
        $deviceiModel = new \app\admin\model\Device;
        $deviceinfoModel = new \app\admin\model\Deviceinfo;
        $device = $deviceiModel->where(['station_id'=>$stationId,'id'=>$deviceId])->order('id DESC')->find();
        return Deviceinfo::alias('d')  
            ->where(['d.name' => ['in', $name], 'i.site_id' => $stationId, 'd.device_id' => $deviceId])  
            ->join('point p', 'd.point_id = p.id')  
            ->join('iec_data i', 'p.point_id = i.point_id AND p.type = i.typeid')  
            ->field('i.value, d.name')  
            ->order('i.record_time DESC')  
            ->group('d.name')  // 按计量类型分组  
            ->find();  
    }

    public function getDeviceFindMonthInfo($names, $stationId, $deviceId, $start_month, $end_month) {  
        return Deviceinfo::alias('d')  
            ->where(['d.name' => ['in', $names], 'i.site_id' => $stationId, 'd.device_id' => $deviceId])  
            ->join('point p', 'd.point_id = p.id')  
            ->join('iec_data i', 'p.point_id = i.point_id AND p.type = i.typeid')  
            ->where('i.record_time', 'between', [$start_month, $end_month])  
            ->field('i.value, d.name')  
            ->order('i.record_time DESC')  
            ->group('d.name')  // 按计量类型分组  
            ->find();  
    } 

    public function getDeviceMonthInfo($names, $stationId, $deviceId, $start_month, $end_month) {  
        return Deviceinfo::alias('d')  
            ->where(['d.name' => ['in', $names], 'i.site_id' => $stationId, 'd.device_id' => $deviceId])  
            ->join('point p', 'd.point_id = p.id')  
            ->join('iec_data i', 'p.point_id = i.point_id AND p.type = i.typeid')  
            ->where('i.record_time', 'between', [$start_month, $end_month])  
            ->field('i.value, d.name')  
            ->order('i.record_time DESC')  
            ->group('d.name')  // 按计量类型分组  
            ->select();  
    } 

	public function getAllStationList($names = [], $stationId, $start_time, $end_time) {
		$pointTypeList = Deviceinfo::alias('d')
			->join('device dev', 'd.device_id = dev.id')
			->join('point p', 'd.point_id = p.id')
			->where('d.name', $names)
			->where('dev.station_id', $stationId)
			->field('p.point_id, p.type')
			->select();
		$pointTypeMap = [];
		foreach ($pointTypeList as $row) {
			$key = $row['point_id'] . '_' . $row['type'];
			$pointTypeMap[$key] = true;
		}
		$pointIds = array_column($pointTypeList, 'point_id');

		$data = Db::name('iec_data')
			->whereIn('point_id', $pointIds)
			->where('site_id', $stationId)
			->where('record_time', 'between', [$start_time, $end_time])
			->field('record_time, value, point_id, typeid')
			->order('record_time ASC')
			->select();

		// 只要符合“点号+类型”全等的数据
		$cleanData = [];
		foreach ($data as $row) {
			$key = $row['point_id'] . '_' . $row['typeid'];
			if (isset($pointTypeMap[$key])) {
				$cleanData[] = $row;
			}
		}
		return $cleanData;
	}
	
	public function getDayStation15MinSum($names, $stationId, $start_time , $end_time)
	{
		// 1) 查 11 个点（point_id + typeid）
		$pointTypeList = Deviceinfo::alias('d')
			->join('device dev', 'd.device_id = dev.id')
			->join('point p',   'd.point_id = p.id')
			->whereIn('d.name', $names)
			->where('dev.station_id', $stationId)
			->field('p.point_id, p.type AS typeid')
			->select();

		if (empty($pointTypeList)) {
			// 返回空的 96 个桶，或直接空数组，按你业务需要
			return [];
		}

		$pointIds = array_column($pointTypeList, 'point_id');
		$typeIds  = array_column($pointTypeList, 'typeid');

		// 为了初始化每个桶的设备清单，组装设备 key 列表
		$deviceKeys = [];
		foreach ($pointTypeList as $pt) {
			$deviceKeys[] = $pt['point_id'] . '|' . $pt['typeid'];
		}

		// 2) 初始化当天 96 个 15 分钟桶（键格式 'Y-m-d H:i'，例如 '2025-08-28 00:00'）
		$bucketInterval = 15 * 60; // 900 秒
		$startTs = strtotime($start_time);
		$endTs   = strtotime($end_time);
		// 注意：最后一个桶从 23:45 到 24:00（不含），所以循环到 < start+24h
		$allBuckets = []; // [bucket => [deviceKey => value]]
		for ($t = $startTs; $t < $startTs + 24 * 3600; $t += $bucketInterval) {
			$bucketKey = date('Y-m-d H:i', $t);
			$allBuckets[$bucketKey] = array_fill_keys($deviceKeys, 0.0);
		}

		// 3) 子查询：每个点、每个 15 分钟桶的最新 record_time
		// time_bucket 是 'YYYY-MM-DD HH:MM:SS'（整到 15 分钟），后面转成 'Y-m-d H:i' 当作桶键
		$subQuery = Db::name('iec_data')
			->field([
				"point_id",
				"typeid",
				"FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(record_time)/900)*900) AS time_bucket",
				"MAX(record_time) AS max_time"
			])
			->where('site_id', $stationId)
			->whereIn('point_id', $pointIds)
			->whereIn('typeid',  $typeIds)
			->whereTime('record_time', 'between', [$start_time, $end_time])
			->group('point_id, typeid, time_bucket')
			->buildSql();

		// 4) 主查询：回表取最新记录的 value
		$rows = Db::name('iec_data')->alias('a')
			->join([$subQuery => 'sub'], 'a.point_id = sub.point_id AND a.typeid = sub.typeid AND a.record_time = sub.max_time')
			->where('a.site_id', $stationId)
			->field('a.point_id, a.typeid, a.value, sub.time_bucket')
			->select();

		// 5) 将查询结果填入桶（覆盖默认 0）
		foreach ($rows as $row) {
			// sub.time_bucket 是 'Y-m-d H:i:s'（如 00:15:00），我们取 'Y-m-d H:i' 用作桶键
			$bucketKey = substr($row['time_bucket'], 0, 16);
			if (!isset($allBuckets[$bucketKey])) {
				// 理论上不会发生，保护性判断
				continue;
			}
			$deviceKey = $row['point_id'] . '|' . $row['typeid'];
			if (isset($allBuckets[$bucketKey][$deviceKey])) {
				$allBuckets[$bucketKey][$deviceKey] = (float)$row['value'];
			}
		}

		// 6) 对每个桶求和，得到最终序列
		$result = []; // [bucket => sum]
		foreach ($allBuckets as $bucketKey => $deviceValues) {
			$result[$bucketKey] = array_sum($deviceValues);
		}

		ksort($result);
		return $result;
	}
	
	public function getDayStationList($names = [], $stationId, $start_time, $end_time)
	{
		// 1. 查询所有点id+类型
		$pointTypeList = Deviceinfo::alias('d')
			->join('device dev', 'd.device_id = dev.id')
			->join('point p', 'd.point_id = p.id')
			->where('d.name', $names)
			->where('dev.station_id', $stationId)
			->field('p.point_id, p.type')
			->select();

		if (empty($pointTypeList)) {
			return []; // 没有配置点
		}

		// 2. 得到所有点id、类型
		$pointIdTypeArr = [];
		foreach ($pointTypeList as $pt) {
			$pointIdTypeArr[] = [
				'point_id' => $pt['point_id'],
				'typeid'   => $pt['type'],
			];
		}
		$pointIds = array_column($pointIdTypeArr, 'point_id');
		$typeIds  = array_column($pointIdTypeArr, 'typeid');

		// 3. 查本月所有满足条件的数据（而非聚合）
		$data = Db::name('iec_data')
			->field([
				"point_id",
				"typeid",
				"value",
				"record_time"
			])
			->whereIn('point_id', $pointIds)
			->whereIn('typeid', $typeIds)
			->where('site_id', $stationId)
			->where('record_time', 'between', [$start_time, $end_time])
			->order('point_id ASC, typeid ASC, record_time DESC') // 时间倒序后处理方便
			->select();

		// 4. 代码层处理：每点每天只保留最后一条
		$latestPerDay = [];
		foreach ($data as $row) {
			$day = date('Y-m-d H:i', strtotime($row['record_time']));
			$k = $day . '_' . $row['point_id'] . '_' . $row['typeid'];
			if (!isset($latestPerDay[$k])) {
				$latestPerDay[$k] = $row; // 第一次出现，就是当天最新
			}
		}

		// 5. 按天把“所有点的最后一条”累加
		$daily_result = [];
		foreach ($latestPerDay as $row) {
			$day = date('Y-m-d H:i', strtotime($row['record_time']));
			if (!isset($daily_result[$day])) $daily_result[$day] = 0;
			$daily_result[$day] += $row['value'];
		}

		return $daily_result;
	}
	
	
	
	public function getMonthStationList($names = [], $stationId, $start_time, $end_time)
	{
		// 1. 查询所有点id+类型
		$pointTypeList = Deviceinfo::alias('d')
			->join('device dev', 'd.device_id = dev.id')
			->join('point p', 'd.point_id = p.id')
			->where('d.name', $names)
			->where('dev.station_id', $stationId)
			->field('p.point_id, p.type')
			->select();

		if (empty($pointTypeList)) {
			return []; // 没有配置点
		}

		// 2. 得到所有点id、类型
		$pointIdTypeArr = [];
		foreach ($pointTypeList as $pt) {
			$pointIdTypeArr[] = [
				'point_id' => $pt['point_id'],
				'typeid'   => $pt['type'],
			];
		}
		$pointIds = array_column($pointIdTypeArr, 'point_id');
		$typeIds  = array_column($pointIdTypeArr, 'typeid');

		// 3. 查本月所有满足条件的数据（而非聚合）
		$data = Db::name('iec_data')
			->field([
				"point_id",
				"typeid",
				"value",
				"record_time"
			])
			->whereIn('point_id', $pointIds)
			->whereIn('typeid', $typeIds)
			->where('site_id', $stationId)
			->where('record_time', 'between', [$start_time, $end_time])
			->order('point_id ASC, typeid ASC, record_time DESC') // 时间倒序后处理方便
			->select();

		// 4. 代码层处理：每点每天只保留最后一条
		$latestPerDay = [];
		foreach ($data as $row) {
			$day = date('Y-m-d', strtotime($row['record_time']));
			$k = $day . '_' . $row['point_id'] . '_' . $row['typeid'];
			if (!isset($latestPerDay[$k])) {
				$latestPerDay[$k] = $row; // 第一次出现，就是当天最新
			}
		}

		// 5. 按天把“所有点的最后一条”累加
		$daily_result = [];
		foreach ($latestPerDay as $row) {
			$day = date('Y-m-d', strtotime($row['record_time']));
			if (!isset($daily_result[$day])) $daily_result[$day] = 0;
			$daily_result[$day] += $row['value'];
		}

		return $daily_result;
	}
	
	public function getYearStationList($names = [], $stationId, $start_time, $end_time)
	{
		// 1. 查询所有点id+类型
		$pointTypeList = Deviceinfo::alias('d')
			->join('device dev', 'd.device_id = dev.id')
			->join('point p', 'd.point_id = p.id')
			->where('d.name', $names)
			->where('dev.station_id', $stationId)
			->field('p.point_id, p.type')
			->select();

		if (empty($pointTypeList)) {
			return []; // 没有配置点
		}

		// 2. 得到所有点id、类型
		$pointIdTypeArr = [];
		foreach ($pointTypeList as $pt) {
			$pointIdTypeArr[] = [
				'point_id' => $pt['point_id'],
				'typeid'   => $pt['type'],
			];
		}
		$pointIds = array_column($pointIdTypeArr, 'point_id');
		$typeIds  = array_column($pointIdTypeArr, 'typeid');

		// 3. 查本年所有满足条件的数据（而非聚合）
		$data = Db::name('iec_data')
			->field([
				"point_id",
				"typeid",
				"value",
				"record_time"
			])
			->whereIn('point_id', $pointIds)
			->whereIn('typeid', $typeIds)
			->where('site_id', $stationId)
			->where('record_time', 'between', [$start_time, $end_time])
			->order('point_id ASC, typeid ASC, record_time DESC') // 时间倒序后处理方便
			->select();

		// 4. 代码层处理：每点每天只保留最后一条
		$latestPerDay = [];
		foreach ($data as $row) {
			$day = date('Y-m', strtotime($row['record_time']));
			$k = $day . '_' . $row['point_id'] . '_' . $row['typeid'];
			if (!isset($latestPerDay[$k])) {
				$latestPerDay[$k] = $row; // 第一次出现，就是当天最新
			}
		}

		// 5. 按天把“所有点的最后一条”累加
		$daily_result = [];
		foreach ($latestPerDay as $row) {
			$day = date('Y-m', strtotime($row['record_time']));
			if (!isset($daily_result[$day])) $daily_result[$day] = 0;
			$daily_result[$day] += $row['value'];
		}

		return $daily_result;
	}


    public function getStationSum($name, $stationId, $start, $end)
	{
		$deviceIds = \app\admin\model\Device::where('station_id', $stationId)->column('id');
		if (empty($deviceIds)) return 0;

		$deviceinfos = \app\admin\model\Deviceinfo::whereIn('device_id', $deviceIds)
			->where('name', $name)
			->where('point_id', '>', 0)
			->field('point_id')
			->select();
		if (!$deviceinfos) return 0;

		$pointIdList = array_unique(array_column($deviceinfos, 'point_id'));
		if (empty($pointIdList)) return 0;

		// 查对应point_point_id和type
		$points = \app\admin\model\Point::whereIn('id', $pointIdList)
			->field('id,point_id,type')
			->select();
		if (!$points) return 0;
		$ptArr = [];
		foreach ($points as $p) {
			$ptArr[] = [
				'iec_point_id' => $p['point_id'],
				'typeid' => $p['type'],
			];
		}
		if (empty($ptArr)) return 0;

		// 用sql UNION优化: 组装条件
		$unionSql = [];
		foreach ($ptArr as $p) {
			// 防SQL注入此处略，精确定义业务安全
			$unionSql[] = "(SELECT value FROM iec_data 
				WHERE site_id={$stationId} 
				  AND point_id=".(int)$p['iec_point_id']."
				  AND typeid=".(int)$p['typeid']."
				  AND record_time BETWEEN '{$start}' AND '{$end}'
				ORDER BY record_time DESC LIMIT 1)";
		}
		if (!$unionSql) return 0;

		$fullSql = implode(' UNION ALL ', $unionSql);

		// 外部用sum包裹
		$wrap = "SELECT SUM(value) AS total FROM ({$fullSql}) tmp";

		$row = Db::query($wrap);
		return $row && isset($row[0]['total']) ? floatval($row[0]['total']) : 0;
	}
	
	public function getStationsSum($metric, $stationIds, $start, $end) {
		if (empty($stationIds)) return [];
		
		// 1. 批量获取设备IDs
		$deviceIds = Db::name('device')
			->where('station_id', 'in', $stationIds)
			->column('id');
			
		if (empty($deviceIds)) return [];
		
		// 2. 获取测点信息
		$points = Db::name('deviceinfo')
			->alias('di')
			->join('point p', 'di.point_id = p.id AND p.id > 0')
			->where('di.name', $metric)
			->where('di.device_id', 'in', $deviceIds)
			->field('p.id, p.point_id as iec_point_id, p.type as typeid, d.station_id')
			->join('device d', 'd.id = di.device_id')
			->select();
			
		if (empty($points)) return [];
		
		// 3. 按站点分组测点
		$groupedPoints = [];
		foreach ($points as $point) {
			$stationId = $point['station_id'];
			if (!isset($groupedPoints[$stationId])) {
				$groupedPoints[$stationId] = [];
			}
			$groupedPoints[$stationId][] = [
				'iec_point_id' => $point['iec_point_id'],
				'typeid' => $point['typeid']
			];
		}
		
		// 4. 处理每个站点的数据
		$results = [];
		foreach ($groupedPoints as $stationId => $points) {
			$unionSqls = [];
			
			foreach ($points as $point) {
				$iecPointId = (int)$point['iec_point_id'];
				$typeid = (int)$point['typeid'];
				
				$unionSqls[] = "(SELECT value 
					FROM iec_data 
					WHERE site_id = $stationId
					  AND point_id = $iecPointId
					  AND typeid = $typeid
					  AND record_time BETWEEN '$start' AND '$end'
					ORDER BY record_time DESC 
					LIMIT 1)";
			}
			
			if (empty($unionSqls)) {
				$results[$stationId] = 0;
				continue;
			}
			
			$sql = "SELECT SUM(value) AS total FROM (" . implode(' UNION ALL ', $unionSqls) . ") tmp";
			$row = Db::query($sql);
			$results[$stationId] = $row && isset($row[0]['total']) ? (float)$row[0]['total'] : 0;
		}
		
		// 处理没有数据的站点
		foreach ($stationIds as $stationId) {
			if (!isset($results[$stationId])) {
				$results[$stationId] = 0;
			}
		}
		
		return $results;
	}
	
	/**
	 * 批量获取多个站点的指定类型数据的总和，每个点取区间内最新一条再累加
	 * @param string $name
	 * @param array $stationIds
	 * @param string $start
	 * @param string $end
	 * @return array [stationId => sum_value, ...]
	 */
	public function getBatchStationSum($name, $stationIds, $start, $end) {
		if (empty($stationIds)) return [];

		// 1. 找出所有目标站的设备id
		$deviceList = Db::name('device')
			->whereIn('station_id', $stationIds)
			->field('id,station_id')
			->select();
		if (!$deviceList) return [];

		$deviceId2station = [];
		foreach($deviceList as $item){
			$deviceId2station[$item['id']] = $item['station_id'];
		}
		$deviceIds = array_keys($deviceId2station);

		// 2. 找出与统计业务有关的point_id
		$devinfoList = Db::name('deviceinfo')
			->whereIn('device_id', $deviceIds)
			->where('name', $name)
			->where('point_id', '>', 0)
			->field('device_id, point_id')
			->select();

		if (!$devinfoList) return [];

		$pointDeviceStationList = []; // [ [device_id, point_id, station_id] ...]
		$pointIds = [];
		foreach($devinfoList as $di){
			$pointDeviceStationList[] = [
				'device_id' => $di['device_id'],
				'point_id'  => $di['point_id'],
				'station_id'=> $deviceId2station[$di['device_id']]
			];
			$pointIds[] = $di['point_id'];
		}

		$pointIds = array_unique($pointIds);

		// 3. 取所有point_id的type/typeid
		$pointTypeList = Db::name('point')
			->whereIn('id', $pointIds)
			->field('id, point_id, type')
			->select();
		$id2pointType = [];
		foreach($pointTypeList as $pt){
			$id2pointType[$pt['id']] = [$pt['point_id'], $pt['type']];
		}

		// 4. 构建批量条件，得到每个“站-点-类型”关联
		$sitePointTypeArr = []; // [ [station_id, point_id, typeid], ... ]
		foreach($pointDeviceStationList as $item) {
			if(isset($id2pointType[$item['point_id']])){
				[$iec_point_id, $typeid] = $id2pointType[$item['point_id']];
				$sitePointTypeArr[] = [
					'station_id' => $item['station_id'],
					'iec_point_id' => $iec_point_id,
					'typeid' => $typeid
				];
			}
		}

		if (empty($sitePointTypeArr)) return [];

		// 5. 拼接where条件
		// 得到所有合法 (site_id, point_id, typeid) 组合
		$whereGroup = [];
		foreach ($sitePointTypeArr as $it) {
			$whereGroup[] = " (site_id='{$it['station_id']}' AND point_id='{$it['iec_point_id']}' AND typeid='{$it['typeid']}') ";
		}
		$whereCombine = implode(' OR ', $whereGroup);

		// 用子查询+max(record_time) 保证每组只查最新一条
		$sql = "
		SELECT main.site_id, main.point_id, main.typeid, main.value ,main.record_time
		FROM iec_data main
		INNER JOIN (
			SELECT site_id, point_id, typeid, MAX(record_time) AS recent_time
			FROM iec_data
			WHERE 
				({$whereCombine})
				AND record_time BETWEEN '{$start}' AND '{$end}'
			GROUP BY site_id, point_id, typeid
		) sub
		ON main.site_id=sub.site_id
		   AND main.point_id=sub.point_id
		   AND main.typeid=sub.typeid
		   AND main.record_time=sub.recent_time
		";

		$rows = Db::query($sql);
		// 假定 $rows 是SQL查出来的二维数组
		$uniqueRows = [];
		foreach ($rows as $row) {
			// 用字符串做唯一标识
			$key = $row['site_id'] . '_' . $row['point_id'] . '_' . $row['typeid'] . '_' . $row['record_time'];
			// 只存每组的第一条
			if (!isset($uniqueRows[$key])) {
				$uniqueRows[$key] = $row;
			}
		}
		// 需要按索引数组输出
		$uniqueList = array_values($uniqueRows);
		$rows = $uniqueList;
		// 6. 按站点累加
		$stationData = [];
		foreach($stationIds as $sid) $stationData[$sid] = 0;

		foreach($rows as $r){
			$sid = $r['site_id'];
			$stationData[$sid] += floatval($r['value']);
		}
		return $stationData;
	}
	

    public function getSum($names, $start, $end) {
		$deviceIds = \app\admin\model\Device::column('id');
		if (empty($deviceIds)) return 0;

		$deviceinfos = \app\admin\model\Deviceinfo::whereIn('device_id', $deviceIds)
			->where('name', $name)
			->where('point_id', '>', 0)
			->field('point_id')
			->select();
		if (!$deviceinfos) return 0;

		$pointIdList = array_unique(array_column($deviceinfos, 'point_id'));
		if (empty($pointIdList)) return 0;

		// 查对应point_point_id和type
		$points = \app\admin\model\Point::whereIn('id', $pointIdList)
			->field('id,point_id,type')
			->select();
		if (!$points) return 0;
		$ptArr = [];
		foreach ($points as $p) {
			$ptArr[] = [
				'iec_point_id' => $p['point_id'],
				'typeid' => $p['type'],
				'site_id' => $p['site_id'],
			];
		}
		if (empty($ptArr)) return 0;

		// 用sql UNION优化: 组装条件
		$unionSql = [];
		foreach ($ptArr as $p) {
			// 防SQL注入此处略，精确定义业务安全
			$unionSql[] = "(SELECT value FROM iec_data 
				WHERE site_id=".(int)$p['site_id']."
				  AND point_id=".(int)$p['iec_point_id']."
				  AND typeid=".(int)$p['typeid']."
				  AND record_time BETWEEN '{$start}' AND '{$end}'
				ORDER BY record_time DESC LIMIT 1)";
		}
		if (!$unionSql) return 0;

		$fullSql = implode(' UNION ALL ', $unionSql);

		// 外部用sum包裹
		$wrap = "SELECT SUM(value) AS total FROM ({$fullSql}) tmp";

		$row = Db::query($wrap);
		return $row && isset($row[0]['total']) ? floatval($row[0]['total']) : 0;
    }

    


    public function getDeviceSum($name, $stationId, $start, $end ,$device_id)
	{

		$deviceinfos = \app\admin\model\Deviceinfo::whereIn('device_id', $device_id)
			->where('name', $name)
			->where('point_id', '>', 0)
			->field('point_id')
			->select();
		if (!$deviceinfos) return 0;

		$pointIdList = array_unique(array_column($deviceinfos, 'point_id'));
		if (empty($pointIdList)) return 0;

		// 查对应point_point_id和type
		$points = \app\admin\model\Point::whereIn('id', $pointIdList)
			->field('id,point_id,type')
			->select();
		if (!$points) return 0;
		$ptArr = [];
		foreach ($points as $p) {
			$ptArr[] = [
				'iec_point_id' => $p['point_id'],
				'typeid' => $p['type'],
			];
		}
		if (empty($ptArr)) return 0;

		// 用sql UNION优化: 组装条件
		$unionSql = [];
		foreach ($ptArr as $p) {
			// 防SQL注入此处略，精确定义业务安全
			$unionSql[] = "(SELECT value FROM iec_data 
				WHERE site_id={$stationId} 
				  AND point_id=".(int)$p['iec_point_id']."
				  AND typeid=".(int)$p['typeid']."
				  AND record_time BETWEEN '{$start}' AND '{$end}'
				ORDER BY record_time DESC LIMIT 1)";
		}
		if (!$unionSql) return 0;

		$fullSql = implode(' UNION ALL ', $unionSql);

		// 外部用sum包裹
		$wrap = "SELECT SUM(value) AS total FROM ({$fullSql}) tmp";

		$row = Db::query($wrap);
		return $row && isset($row[0]['total']) ? floatval($row[0]['total']) : 0;
	}
}
