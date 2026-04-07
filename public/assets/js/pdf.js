// 自动生成文件名，支持项目名+日期等
function getPDFFileName(name) {
	const s = document.getElementById('c-station_id_text')?.value || '未知项目'
	const d = document.getElementById('logDate')?.value || '未知日期'
	return `${s}_`+name+`_${d}`;
}

/**
 * 通用导出PDF函数，可以用于任意页面
 * @param {string} formSelector - 你要导出的表单（或主容器）选择器，如"#add-form"
 * @param {string} filename - 导出的文件名，无需加.pdf后缀
 */
async function exportFormToPDF(formSelector, filename) {
	const container = document.querySelector(formSelector);
	if (!container) return alert('未找到表单容器，请检查选择器');

	// 1. 给容器临时加通用样式 class
	container.classList.add('pdf-export-style');

	// 2. 处理所有input/textarea/有placeholder控件，去掉placeholder  
	const tempPlaceholders = [];
	container.querySelectorAll('input, textarea').forEach(el => {
		// 屏蔽placeholder（防止提示词被截图）
		tempPlaceholders.push({el, val: el.placeholder});
		el.placeholder = '';
		// 增加高度、字体
		el.style.minHeight = '36px';
		el.style.height = Math.max(el.offsetHeight, 36) + 'px';
		el.style.lineHeight = el.style.height;
		el.style.fontSize = '16px';
		el.style.padding = '0 10px';
		el.style.boxSizing = 'border-box';
		el.style.verticalAlign = 'middle';
	});

	// 3. 处理所有select，转成宽度自动适应的span并记录原元素用于还原
	const replacedSelects = [];
	container.querySelectorAll('select').forEach(sel => {
		const val = sel.options[sel.selectedIndex]?.text || '';
		// 不显示请选
		const text = /请选择/.test(val) ? '' : val;
		// 计算宽度，让span能撑住内容
		const tempSpan = document.createElement('span');
		tempSpan.innerText = text;
		tempSpan.style.cssText = `
			display: inline-block;
			min-width: ${Math.max(sel.offsetWidth, 80)}px;
			padding: 0 10px;
			font-size: 16px;
			min-height: 36px;
			line-height: 36px;
			vertical-align: middle;
			border: 1px solid #888;
			background:#fff;
			color:#333;
			box-sizing: border-box;
		`;
		sel.style.display = 'none';
		sel.parentNode.insertBefore(tempSpan, sel);
		replacedSelects.push({sel, tempSpan});
	});

	// 4. 处理表格td/th等单元格，让内容垂直居中不裁切、字体可读
	const cellNodes = container.querySelectorAll('th,td');
	const tempCellStyles = [];
	cellNodes.forEach(cell => {
		tempCellStyles.push({el:cell, style:cell.getAttribute('style')});
		cell.style.verticalAlign = 'middle';
		cell.style.lineHeight = '1.8';
		cell.style.fontSize = '16px';
		cell.style.paddingTop = '10px';
		cell.style.paddingBottom = '10px';
		cell.style.boxSizing = 'border-box';
	});

	// 5. 补充，让form整体字体大一号，行距高一点
	const origFontSize = container.style.fontSize;
	container.style.fontSize = '16px';
	container.style.lineHeight = '1.7';

	// 6. 截图
	const canvas = await html2canvas(container, {
		scale: 2,
		scrollY: -window.scrollY,
		useCORS: true,
		backgroundColor:'#fff',
		ignoreElements: function(element) {
			// 自身或父节点有.nopdf类名则忽略
			return element.closest && element.closest('.nopdf');
		}
	});
	const imgData = canvas.toDataURL('image/jpeg', 1.0);
	const pdf = new jspdf.jsPDF('p', 'mm', 'a4');
	const pageWidth = pdf.internal.pageSize.getWidth();
	const pageHeight = pdf.internal.pageSize.getHeight();
	const imgWidth = pageWidth;
	const imgHeight = canvas.height * (pageWidth / canvas.width);

	if (imgHeight <= pageHeight) {
		pdf.addImage(imgData, 'JPEG', 0, 0, imgWidth, imgHeight);
	} else {
		let pos = 0;
		while (pos < imgHeight) {
			pdf.addImage(imgData, 'JPEG', 0, -pos, imgWidth, imgHeight);
			pos += pageHeight;
			if (pos < imgHeight) pdf.addPage();
		}
	}
	pdf.save(filename.replace(/[\\/:*?"<>|]/g,'')+'.pdf');
	
	// 7. 还原所有元素状态
	container.classList.remove('pdf-export-style');
	// 恢复input/textarea
	tempPlaceholders.forEach(obj => obj.el.placeholder = obj.val);
	container.querySelectorAll('input, textarea').forEach(el => {
		el.style.minHeight = '';
		el.style.height = '';
		el.style.lineHeight = '';
		el.style.fontSize = '';
		el.style.padding = '';
		el.style.boxSizing = '';
		el.style.verticalAlign = '';
	});
	// select还原
	replacedSelects.forEach(({sel, tempSpan}) => {
		sel.style.display = '';
		tempSpan.parentNode && tempSpan.parentNode.removeChild(tempSpan);
	});
	// 单元格还原
	tempCellStyles.forEach(({el, style}) => {
		if (style) el.setAttribute('style', style);
		else el.removeAttribute('style');
	});
	// form整体字体
	container.style.fontSize = origFontSize || '';
	container.style.lineHeight = '';
}