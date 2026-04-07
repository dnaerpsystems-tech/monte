
var scripturl = document.currentScript;
var str = JSON.stringify(scripturl.outerHTML);
var path = str.split('src=\\"').pop().split('/modules')[0];

if(typeof jQuery == 'undefined')
    document.write("<script language='javascript' type='text/javascript' src='"+path+"/modules/import_inventory_reconciliation/js/jquery-1.10.2.min.js'></script>");
