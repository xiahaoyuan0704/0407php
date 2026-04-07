let radius = 10000; // 圆的半径

const imageryProvider0 = new Cesium.UrlTemplateImageryProvider({
    url: 'http://localhost:9003/image/wmts/iulOVpjM/{z}/{x}/{y}', // 你的本地瓦片服务URL
    maximumLevel: 3, // 根据你的瓦片数据设置
});
viewer.imageryLayers.addImageryProvider(imageryProvider0);

// 瓦片数据的范围，用西南角和东北角的经纬度定义江西区域

var jiangxiRectangle = Cesium.Rectangle.fromDegrees(113.659057617188,26.823120117188,117.037353515625 ,30.058593750000);
const imageryProvider = new Cesium.UrlTemplateImageryProvider({
    url: 'http://localhost:9003/image/wmts/yu1gVaiq/{z}/{x}/{y}', // 你的本地瓦片服务URL
    maximumLevel: 13, // 根据你的瓦片数据设置
    rectangle: jiangxiRectangle,
});
viewer.imageryLayers.addImageryProvider(imageryProvider);

var yinghuoRectangle = Cesium.Rectangle.fromDegrees(114.677696228027,27.966728210449,114.920082092285 ,28.192291259766);
const imageryProvider1 = new Cesium.UrlTemplateImageryProvider({
    url: 'http://localhost:9003/image/wmts/1oQ5aPt4/{z}/{x}/{y}', // 你的本地瓦片服务URL
    maximumLevel: 18, // 根据你的瓦片数据设置
    rectangle: yinghuoRectangle,
});
viewer.imageryLayers.addImageryProvider(imageryProvider1);

var zhangjiaRectangle = Cesium.Rectangle.fromDegrees(115.731954574585,28.694057464600,115.799074172974,28.756542205811);
const imageryProvider2 = new Cesium.UrlTemplateImageryProvider({
    url: 'http://localhost:9003/image/wmts/BW2l9isg/{z}/{x}/{y}', // 你的本地瓦片服务URL
    maximumLevel: 19, // 根据你的瓦片数据设置
    rectangle: zhangjiaRectangle,
});
viewer.imageryLayers.addImageryProvider(imageryProvider2);


//定义并初始化 terrainProvider
var terrainProvider = new Cesium.CesiumTerrainProvider({
    url: 'http://localhost:9003/terrain/AMlixW9T' // 替换为您的地形服务器URL
});

// 将viewer的terrainProvider设置为新定义的terrainProvider
viewer.terrainProvider = terrainProvider;