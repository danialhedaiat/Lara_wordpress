(function($){
    'use strict';
    var months=['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'];
    var selected={};
    var view={jy:1400,jm:1};

    function idiv(a,b){ return Math.floor(a/b); }
    function j2g(jy,jm,jd){
        jy += 1595;
        var days=-355668+365*jy+idiv(jy,33)*8+idiv((jy%33)+3,4)+jd+((jm<7)?(jm-1)*31:((jm-7)*30+186));
        var gy=400*idiv(days,146097); days%=146097;
        if(days>36524){ gy+=100*idiv(--days,36524); days%=36524; if(days>=365)days++; }
        gy+=4*idiv(days,1461); days%=1461;
        if(days>365){ gy+=idiv(days-1,365); days=(days-1)%365; }
        var gd=days+1;
        var sal=[0,31,((gy%4===0&&gy%100!==0)||(gy%400===0))?29:28,31,30,31,30,31,31,30,31,30,31];
        var gm=1; for(;gm<=12&&gd>sal[gm];gm++)gd-=sal[gm];
        return [gy,gm,gd];
    }
    function key(jy,jm,jd){ return jy+'/'+String(jm).padStart(2,'0')+'/'+String(jd).padStart(2,'0'); }
    function fa(v){ return String(v).replace(/0/g,'۰').replace(/1/g,'۱').replace(/2/g,'۲').replace(/3/g,'۳').replace(/4/g,'۴').replace(/5/g,'۵').replace(/6/g,'۶').replace(/7/g,'۷').replace(/8/g,'۸').replace(/9/g,'۹'); }
    function monthLength(jy,jm){
        var nextJy=jy, nextJm=jm+1; if(nextJm===13){nextJm=1;nextJy++;}
        var a=j2g(jy,jm,1), b=j2g(nextJy,nextJm,1);
        return Math.round((Date.UTC(b[0],b[1]-1,b[2])-Date.UTC(a[0],a[1]-1,a[2]))/86400000);
    }
    function startIndex(jy,jm){
        var g=j2g(jy,jm,1), d=new Date(Date.UTC(g[0],g[1]-1,g[2])).getUTCDay();
        return (d+1)%7; // Saturday=0 ... Friday=6
    }
    function sync(){
        var arr=Object.keys(selected).sort();
        $('#tdt_excluded_jalali').val(arr.join(','));
        var $chips=$('#tdt-disabled-chips').empty();
        if(!arr.length){ $('<span/>',{'class':'tdt-no-disabled',text:'هنوز تاریخی غیرفعال نشده است.'}).appendTo($chips); return; }
        $.each(arr,function(_,k){
            var $c=$('<button/>',{type:'button','class':'tdt-date-chip','data-key':k});
            $c.append($('<span/>',{text:fa(k)})).append($('<b/>',{text:'×'}));
            $chips.append($c);
        });
    }
    function render(){
        $('.tdt-cal-title').text(months[view.jm-1]+' '+fa(view.jy));
        var $cal=$('#tdt-admin-calendar').empty(), blanks=startIndex(view.jy,view.jm), len=monthLength(view.jy,view.jm);
        for(var i=0;i<blanks;i++)$cal.append('<span class="tdt-cal-blank"></span>');
        for(var d=1;d<=len;d++){
            var k=key(view.jy,view.jm,d);
            var cls='tdt-cal-day'+(selected[k]?' is-disabled':'');
            $cal.append($('<button/>',{type:'button','class':cls,'data-key':k,text:fa(d)}));
        }
    }
    function init(){
        if(!window.TDTAdmin)return;
        $.each(TDTAdmin.excluded||[],function(_,k){ selected[String(k)]=true; });
        view.jy=parseInt(TDTAdmin.today.jy,10); view.jm=parseInt(TDTAdmin.today.jm,10);
        render(); sync();
    }
    $(document).on('click','.tdt-cal-day',function(){ var k=$(this).data('key'); if(selected[k])delete selected[k];else selected[k]=true; render(); sync(); });
    $(document).on('click','.tdt-date-chip',function(){ delete selected[$(this).data('key')]; render(); sync(); });
    $(document).on('click','.tdt-clear-disabled',function(){ selected={}; render(); sync(); });
    $(document).on('click','.tdt-cal-prev',function(){ view.jm--; if(view.jm<1){view.jm=12;view.jy--;} render(); });
    $(document).on('click','.tdt-cal-next',function(){ view.jm++; if(view.jm>12){view.jm=1;view.jy++;} render(); });
    $(init);
})(jQuery);
