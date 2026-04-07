
var handheld_input = {

	'input[name=_stock_id_edit]': function(e) {
		
		e.onkeydown = function(ev) {
  			ev = ev||window.event;
  			key = ev.keyCode||ev.which;
 	  		if(key == 13) {
 	  			var old_item = $(e).attr('_last');
 	  			var qty_input = $('input[name=qty]');

 	  			if($(e).val() != old_item)
 	  				qty_input.val(0);

 	  			var old_val = parseInt(qty_input.val());
 	  			
 	  			qty_input.val(old_val+1);
 	  			e.setAttribute('_last', $(e).val());
				e.select();

				return false;
			}
			return true;
	  	}
	}
}

Behaviour.register(handheld_input);
