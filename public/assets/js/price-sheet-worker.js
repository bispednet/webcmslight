/* This worker only reads strings and cached numeric values. No formula evaluation or HTML rendering. */
'use strict';
importScripts('/assets/vendor/price-lists/xlsx.full.min.js');
self.onmessage=({data})=>{
    try {
        const {buffer,csv}=data;
        const bytes=new Uint8Array(buffer);
        let source=bytes;
        if(csv) {
            try {source=new TextDecoder('utf-8',{fatal:true}).decode(bytes)}
            catch {source=new TextDecoder('windows-1252').decode(bytes)}
        } else if(!((bytes[0]===0x50 && bytes[1]===0x4b)||(bytes[0]===0xd0 && bytes[1]===0xcf))) throw Error();
        const book=XLSX.read(source,{
            type:csv?'string':'array',raw:true,cellFormula:true,cellHTML:false,bookVBA:false,
            cellStyles:true,cellDates:true,UTC:true,sheetRows:1001,dense:true
        });
        if(book.SheetNames.length>24) throw Error();
        let size=0;
        const sheets=[];
        for(const [number,name] of book.SheetNames.entries()){
            if(book.Workbook?.Sheets?.[number]?.Hidden)continue;
            const ws=book.Sheets[name];
            if(!ws?.['!ref'])continue;
            const range=XLSX.utils.decode_range(ws['!ref']);
            if(range.e.c>=100 || ws['!fullref'] || range.e.r>1000)throw Error();
            const rows=[];
            for(let r=range.s.r;r<=range.e.r;r++){
                if(ws['!rows']?.[r]?.hidden)continue;
                const line=[];
                for(let c=range.s.c;c<=range.e.c;c++){
                    const cell=ws['!data']?.[r]?.[c]||ws[XLSX.utils.encode_cell({r,c})];
                    let text='';
                    if(!ws['!cols']?.[c]?.hidden && cell && !cell.f && !cell.F && cell.t!=='e'){
                        text=cell.v instanceof Date?cell.v.toISOString().slice(0,10):String(cell.v??'').trim();
                        if(text.startsWith('='))text='';
                    }
                    size+=text.length;
                    if(size>1500000||text.length>5000)throw Error();
                    line.push(text);
                }
                if(line.some(Boolean))rows.push({pos:r+1,line});
            }
            if(rows.length>=2)sheets.push({name,number:number+1,rows});
        }
        self.postMessage(sheets);
    } catch {self.postMessage(null)}
};
