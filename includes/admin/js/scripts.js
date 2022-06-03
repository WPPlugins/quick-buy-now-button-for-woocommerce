(function ($) {
	$( function() {

		// Global custom redirect URL field Hide/Show
		$( 'select#wbnb_redirect_location' ).on( 'change', function() {
			if ( 'custom' === $( this ).val() ) {
				$( this ).closest('tr').next( 'tr' ).show();
			} else {
				$( this ).closest('tr').next( 'tr' ).hide();
			}
		}).trigger( 'change' );
		
	});
})(jQuery);