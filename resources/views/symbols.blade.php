<svg aria-hidden="true" style="display:none" xmlns="http://www.w3.org/2000/svg">
@foreach([
'sound'=>'M9 18V5l11-2v13M9 18a3 3 0 1 1-3-3h3M20 16a3 3 0 1 1-3-3h3',

'grid'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
'pen'=>'M4 16L17 3l4 4L8 20l-5 1zM14 6l4 4M13 21h8',
'book'=>'M12 6Q8 3 2 5v14q6-2 10 1 4-3 10-1V5q-6-2-10 1v14',
'pages'=>'M6 6h10l4 4v11H6zM16 6v5h4M3 17V3h12M10 15h6',
'tag'=>'M3 3h9l10 10-9 9L3 12zM8 7a1 1 0 1 0 0 2 1 1 0 1 0 0-2',
'home'=>'M2 11L12 3l10 8M5 10v11h5v-6h4v6h5V10',
'pixel'=>'M8 3h8v4h5v10h-5v4H8v-4H3V7h5zM9 10v3m6-3v3',
'image'=>'M3 3h18v18H3zM3 17l5-5 4 4 4-6 5 6M9 8a1 1 0 1 0-2 0 1 1 0 1 0 2 0',
'list'=>'M3 6h18M3 12h18M3 18h18',
'settings'=>'M3 7h6m4 0h8M3 17h10m4 0h4M13 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0M17 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
'type'=>'M4 8V4h16v4m-8-4v16m-4 0h8',
'open'=>'M6 18L18 6M6 6h12v12',
'out'=>'M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5',
'search'=>'M17 10a7 7 0 1 0-14 0 7 7 0 1 0 14 0M15 15l6 6',
'check'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M8 12l3 3 5-6',
'clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2',
'plus'=>'M12 4v16M4 12h16',
'eye'=>'M2 12Q12-4 22 12 12 28 2 12M15 12a3 3 0 1 1-6 0 3 3 0 1 1 6 0'
] as $name=>$d)
<symbol id="ic-{{$name}}" viewBox="0 0 24 24"><path d="{{$d}}"/></symbol>
@endforeach</svg>