<?php
// ThinkPHP 通常用 Composer 自动加载，先引入
require __DIR__ . '/vendor/autoload.php';
// 如果是 ThinkPHP 6，还需要初始化应用
require __DIR__ . '/thinkphp/base.php';

// 此时可以用 use
use think\facade\Db;

##########################################
// -- 以下是处理逻辑 --
##########################################

// 获取所有 is_realtime=1 的点（point_id）
$points = Db::name('point')->where('is_realtime', 1)->column('point_id');
$total = count($points);
echo "共需处理 $total 个 point_id\n";

// 依次处理每个 point_id
$no = 0;
foreach ($points as $point_id) {
    $latest = Db::name('iec_data')
        ->where('point_id', $point_id)
        ->order('id', 'desc')
        ->value('id');
    if (!$latest) {
        echo "[$no/$total] point_id=$point_id 无数据，跳过。\n";
        continue;
    }
    $deleted = 0;
    $batch = 1000;
    do {
        $count = Db::name('iec_data')
            ->where('point_id', $point_id)
            ->where('id', '<>', $latest)
            ->limit($batch)
            ->delete();
        $deleted += $count;
        if ($count > 0) {
            echo "point_id=$point_id 已删除 $deleted 条...\n";
        }
    } while ($count == $batch);

    $no++;
    echo "point_id=$point_id 清理完成，共删除 $deleted 条 [$no/$total]\n";exit;
}

echo "所有实时数据清理完成！\n";