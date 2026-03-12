// Minimal Chart stub supporting 'line', 'bar' and 'doughnut' charts with update()
// Compatible with basic usage in this project
(function(global){
  function getCtx(input){
    if (!input) return null;
    if (typeof input.getContext === 'function') return input.getContext('2d');
    if (input.canvas) return input;
    return null;
  }
  function Chart(input, config){
    this.ctx = getCtx(input);
    if (!this.ctx) {
      try{
        var c=document.createElement('canvas');
        c.width=600; c.height=240;
        this.ctx=c.getContext('2d');
        this.canvas=c;
        console.warn('Canvas 2D context not found; using fallback offscreen canvas');
      }catch(e){
        return;
      }
    }
    this.canvas = this.ctx.canvas;
    this.config = config || {};
    this.type = (this.config.type||'bar').toLowerCase();
    this.data = this.config.data || { labels: [], datasets: [] };
    this.options = this.config.options || {};
    this.update = this.render.bind(this);
    this.render();
  }
  Chart.prototype.clear = function(){
    this.ctx.clearRect(0,0,this.canvas.width,this.canvas.height);
  };
  Chart.prototype.getPadding = function(){
    return { left: 40, right: 20, top: 20, bottom: 40 };
  };
  Chart.prototype.scaleY = function(max, h, padding){
    return function(v){ return padding.top + (h - padding.top - padding.bottom) * (1 - (max? v/max : 0)); };
  };
  Chart.prototype.renderAxes = function(padding){
    const w = this.canvas.width, h = this.canvas.height;
    this.ctx.strokeStyle = '#2a313d';
    this.ctx.lineWidth = 1;
    // X axis
    this.ctx.beginPath();
    this.ctx.moveTo(padding.left, h - padding.bottom);
    this.ctx.lineTo(w - padding.right, h - padding.bottom);
    this.ctx.stroke();
    // Y axis
    this.ctx.beginPath();
    this.ctx.moveTo(padding.left, h - padding.bottom);
    this.ctx.lineTo(padding.left, padding.top);
    this.ctx.stroke();
  };
  Chart.prototype.renderBars = function(){
    const labels = this.data.labels || [];
    const ds = this.data.datasets[0] || { data: [], backgroundColor: '#60a5fa' };
    const data = ds.data || [];
    const colors = Array.isArray(ds.backgroundColor) ? ds.backgroundColor : null;
    const w = this.canvas.width, h = this.canvas.height;
    const pad = this.getPadding();
    this.renderAxes(pad);
    const innerW = w - pad.left - pad.right;
    const innerH = h - pad.top - pad.bottom;
    const n = Math.max(1, data.length);
    const barGap = 12;
    const barW = Math.max(8, Math.floor((innerW - (n-1)*barGap)/n));
    const max = Math.max.apply(null, data.concat([1]));
    const y = this.scaleY(max, h, pad);
    let x = pad.left;
    for (let i=0;i<n;i++){
      const val = data[i]||0;
      const top = y(val);
      const rectH = (h - pad.bottom) - top;
      this.ctx.fillStyle = colors ? (colors[i]||colors[0]) : (ds.backgroundColor || '#60a5fa');
      this.ctx.fillRect(x, top, barW, rectH);
      x += barW + barGap;
    }
  };
  Chart.prototype.renderLine = function(){
    const labels = this.data.labels || [];
    const ds = this.data.datasets[0] || { data: [], borderColor: '#60a5fa' };
    const data = ds.data || [];
    const w = this.canvas.width, h = this.canvas.height;
    const pad = this.getPadding();
    this.renderAxes(pad);
    const innerW = w - pad.left - pad.right;
    const n = Math.max(1, data.length);
    const stepX = (n>1) ? innerW/(n-1) : innerW;
    const max = Math.max.apply(null, data.concat([1]));
    const y = this.scaleY(max, h, pad);
    this.ctx.strokeStyle = ds.borderColor || '#60a5fa';
    this.ctx.lineWidth = 2;
    this.ctx.beginPath();
    for (let i=0;i<n;i++){
      const xx = pad.left + stepX*i;
      const yy = y(data[i]||0);
      if (i===0) this.ctx.moveTo(xx, yy); else this.ctx.lineTo(xx, yy);
    }
    this.ctx.stroke();
  };
  Chart.prototype.renderDoughnut = function(){
    const ds = this.data.datasets[0] || { data: [], backgroundColor: ['#60a5fa','#34d399','#f59e0b'] };
    const data = ds.data || [];
    const colors = Array.isArray(ds.backgroundColor) ? ds.backgroundColor : ['#60a5fa','#34d399','#f59e0b'];
    const w = this.canvas.width, h = this.canvas.height;
    const cx = w/2, cy = h/2;
    const radius = Math.min(w,h)/2 - 20;
    const innerR = radius * 0.55;
    const total = data.reduce((a,b)=>a+(b||0),0) || 1;
    let start = -Math.PI/2;
    for (let i=0;i<data.length;i++){
      const val = data[i]||0;
      const angle = (val/total) * Math.PI*2;
      this.ctx.beginPath();
      this.ctx.moveTo(cx, cy);
      this.ctx.arc(cx, cy, radius, start, start+angle);
      this.ctx.closePath();
      this.ctx.fillStyle = colors[i%colors.length];
      this.ctx.fill();
      start += angle;
    }
    // inner hole
    this.ctx.globalCompositeOperation = 'destination-out';
    this.ctx.beginPath();
    this.ctx.arc(cx, cy, innerR, 0, Math.PI*2);
    this.ctx.fill();
    this.ctx.globalCompositeOperation = 'source-over';
  };
  Chart.prototype.render = function(){
    try{
      this.clear();
      if (this.type === 'bar') this.renderBars();
      else if (this.type === 'doughnut') this.renderDoughnut();
      else this.renderLine();
    }catch(e){
      console.warn('Chart render error', e);
    }
  };
  global.Chart = Chart;
})(window);
