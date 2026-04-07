let radius = 10000; // 圆的半径
Cesium.Ion.defaultAccessToken = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJqdGkiOiIyNTc1ODdkMy0zODIxLTQ0ODYtOGJlZS1kNGE1MDc2MzhhYmIiLCJpZCI6NzMyNDksImlhdCI6MTYzNjY5ODQ1NH0.bVvqSmzsKXWzsIYB68JA6WKXKh-N9HncXeAjVc_V8Ws";

Cesium.IonResource.fromAssetId(1).then(function(resource) {
  const terrainProvider = new Cesium.CesiumTerrainProvider({
    url: resource
  });
  // viewer 必须已初始化，可以这样用
  viewer.terrainProvider = terrainProvider;
});
const imageryProvider0 = new Cesium.UrlTemplateImageryProvider({
    url: 'https://server.arcgisonline.com/arcgis/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', // 你的本地瓦片服务URL
    maximumLevel: 20, // 根据你的瓦片数据设置
});
// const imageryProvider0 = new Cesium.UrlTemplateImageryProvider({
    // url: 'https://webrd04.is.autonavi.com/appmaptile?lang=zh_cn&size=1&scale=1&style=7&x={x}&y={y}&z={z}', // 你的本地瓦片服务URL
    // maximumLevel: 20, // 根据你的瓦片数据设置
// });
viewer.imageryLayers.addImageryProvider(imageryProvider0);

const imageryProvider1 = new Cesium.UrlTemplateImageryProvider({
    url: 'https://thematic.geoq.cn/arcgis/rest/services/ThematicMaps/administrative_division_boundaryandlabel/MapServer/tile/{z}/{y}/{x}', // 你的本地瓦片服务URL
    maximumLevel: 20, // 根据你的瓦片数据设置
});
viewer.imageryLayers.addImageryProvider(imageryProvider1);